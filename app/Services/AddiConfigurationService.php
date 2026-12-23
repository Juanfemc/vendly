<?php

namespace App\Services;

use App\Models\StorePaymentAccount;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AddiConfigurationService
{
    public function verifyAlly(StorePaymentAccount $account): array
    {
        $allySlug = (string) ($account->addiSettings()['ally_slug'] ?? '');
        $amount = max(1, (int) ($account->addiSettings()['verification_amount'] ?? 100000));

        if ($allySlug === '') {
            return ['valid' => false, 'message' => 'Falta el ally slug de Addi.'];
        }

        $response = Http::acceptJson()
            ->timeout(10)
            ->get($this->configUrl($account, $allySlug, $amount));

        if ($response->failed()) {
            return ['valid' => false, 'message' => 'Addi no pudo validar el ally slug.'];
        }

        $payload = $response->json();

        if (! is_array($payload) || ($payload['isActiveAlly'] ?? false) !== true) {
            return ['valid' => false, 'message' => 'El comercio Addi no está activo para este ambiente.'];
        }

        return ['valid' => true, 'payload' => $payload];
    }

    public function isAvailable(StorePaymentAccount $account, int $amount): bool
    {
        if (! $account->isAddiAllyVerified() || $amount < 1 || ! $this->endpoint($account, 'config')) {
            return false;
        }

        try {
            $payload = $this->configuration($account, $amount);
        } catch (ConnectionException|RequestException) {
            return false;
        }

        return ($payload['isActiveAlly'] ?? false) === true
            && ($payload['policy']['isVisible'] ?? true) === true
            && $amount >= (int) ($payload['minAmount'] ?? 0)
            && $amount <= (int) ($payload['maxAmount'] ?? PHP_INT_MAX);
    }

    public function createApplication(StorePaymentAccount $account, Order $order): array
    {
        $authUrl = $this->endpoint($account, 'auth');
        $applicationUrl = $this->endpoint($account, 'application');

        if (! $authUrl || ! $applicationUrl) {
            throw new \RuntimeException('Addi no tiene configurados los endpoints de autenticación y aplicación.');
        }

        $tokenResponse = Http::asForm()
            ->withBasicAuth((string) $account->public_key, (string) $account->private_key)
            ->timeout(15)
            ->post($authUrl, ['grant_type' => 'client_credentials'])
            ->throw()
            ->json();

        $token = (string) ($tokenResponse['access_token'] ?? '');

        if ($token === '') {
            throw new \RuntimeException('Addi no devolvió un token de acceso.');
        }

        $response = Http::withToken($token)
            ->acceptJson()
            ->asJson()
            ->withOptions(['allow_redirects' => false])
            ->timeout(20)
            ->post($applicationUrl, $this->applicationPayload($account, $order));

        if ($response->status() !== 301) {
            $response->throw();
        }

        $location = $response->header('Location');

        if (! is_string($location) || trim($location) === '') {
            throw new \RuntimeException('Addi no devolvió la URL de redirección.');
        }

        return [
            'redirect_url' => $location,
            'reference' => $order->admin_token,
        ];
    }

    public function applyCallbackToOrder(Order $order, array $payload): bool
    {
        $reference = (string) ($payload['orderId'] ?? $payload['order_id'] ?? $payload['orderID'] ?? '');
        $status = strtolower((string) ($payload['status'] ?? $payload['state'] ?? ''));
        $approvedAmount = (int) round((float) ($payload['approvedAmount'] ?? $payload['approved_amount'] ?? 0));

        if ($reference === '' || ! hash_equals($order->admin_token, $reference)) {
            return false;
        }

        $previousStatus = $order->payment_status;
        $updates = [
            'payment_provider_reference' => $reference,
            'payment_id' => $reference,
            'payment_status' => match ($status) {
                'approved' => Order::PAYMENT_STATUS_APPROVED,
                'rejected', 'declined' => Order::PAYMENT_STATUS_REJECTED,
                'abandoned' => Order::PAYMENT_STATUS_CANCELLED,
                default => Order::PAYMENT_STATUS_PENDING,
            },
        ];

        if ($status === 'approved') {
            if ($approvedAmount !== (int) round((float) $order->total) || $order->payment_status !== Order::PAYMENT_STATUS_PENDING) {
                Log::warning('Addi approval rejected because amount or order state is invalid.', ['order_id' => $order->id, 'approved_amount' => $approvedAmount]);

                return false;
            }

            $updates['status'] = 'pagado';
            $updates['paid_at'] = now();
        }

        if ($status !== 'approved' && $order->status === 'pagado') {
            $updates['status'] = 'pendiente';
            $updates['paid_at'] = null;
        }

        $order->update($updates);

        return $previousStatus !== Order::PAYMENT_STATUS_APPROVED
            && $order->payment_status === Order::PAYMENT_STATUS_APPROVED;
    }

    public function hasValidCallbackCredentials(StorePaymentAccount $account, Request $request): bool
    {
        return filled($account->provider_user_id)
            && filled($account->events_secret)
            && hash_equals((string) $account->provider_user_id, (string) $request->getUser())
            && hash_equals((string) $account->events_secret, (string) $request->getPassword());
    }

    private function configuration(StorePaymentAccount $account, int $amount): array
    {
        $settings = $account->addiSettings();
        $baseUrl = $this->endpoint($account, 'config');

        if (! $baseUrl) {
            throw new \RuntimeException('Addi no tiene configurado el endpoint de disponibilidad.');
        }

        $response = Http::acceptJson()->timeout(10)->get($this->configUrl($account, (string) $settings['ally_slug'], $amount));

        return $response->throw()->json();
    }

    private function applicationPayload(StorePaymentAccount $account, Order $order): array
    {
        $settings = $account->addiSettings();

        return [
            'orderId' => $order->admin_token,
            'allySlug' => $settings['ally_slug'],
            'amount' => (int) round((float) $order->total),
            'currency' => 'COP',
            'callbackUrl' => route('cart.addi.webhook'),
            'redirectionUrl' => route('cart.addi.return', ['order' => $order, 'result' => 'pending']),
            'customer' => [
                'firstName' => $this->firstName($order->customer_name),
                'lastName' => $this->lastName($order->customer_name),
                'phone' => preg_replace('/\D+/', '', (string) $order->customer_phone),
                'documentType' => 'CC',
                'documentNumber' => preg_replace('/\D+/', '', (string) $order->customer_document),
                'email' => $order->customer_email ?? null,
            ],
        ];
    }

    private function firstName(string $name): string
    {
        return trim((string) (preg_split('/\s+/', trim($name))[0] ?? ''));
    }

    private function lastName(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name), 2);

        return trim((string) ($parts[1] ?? ''));
    }

    private function endpoint(StorePaymentAccount $account, string $type): ?string
    {
        $configKey = $type === 'config' ? 'config' : $type;
        $key = $configKey . '_url_' . ($account->mode === StorePaymentAccount::MODE_PRODUCTION ? 'production' : 'sandbox');

        $value = config('services.addi.' . $key);

        return is_string($value) && trim($value) !== '' ? rtrim($value, '/') : null;
    }

    private function configUrl(StorePaymentAccount $account, string $allySlug, int $amount): string
    {
        $base = $account->mode === StorePaymentAccount::MODE_PRODUCTION
            ? config('services.addi.config_url_production')
            : config('services.addi.config_url_sandbox');

        return rtrim($base, '/') . '/allies/' . rawurlencode($allySlug) . '/config?requestedamount=' . $amount;
    }
}
