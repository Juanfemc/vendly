<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TikTokConversionsApiService
{
    public function __construct(
        private StorefrontUrlService $storefrontUrls,
    ) {
    }

    public function trackPurchase(Order $order): void
    {
        $order->loadMissing(['store', 'items']);
        $store = $order->store;
        $token = trim((string) $store?->tiktok_events_api_token);
        $pixelId = trim((string) $store?->tiktok_pixel_id);

        if (! $store || ! $store->allowsTikTokPixel() || $token === '' || $pixelId === '') {
            return;
        }

        $eventKey = 'tiktok:purchase:' . $store->id . ':' . $order->id;
        $locked = Cache::lock($eventKey . ':lock', 30)->get(function () use ($eventKey, $order, $store, $pixelId, $token): bool {
            if (Cache::has($eventKey)) {
                return true;
            }

            $this->sendPurchase($eventKey, $order, $store, $pixelId, $token);

            return true;
        });

        if ($locked !== true) {
            throw new \RuntimeException('TikTok purchase event is already being processed.');
        }
    }

    public function trackPurchaseByOrderId(int $orderId): void
    {
        $order = Order::find($orderId);
        if ($order) {
            $this->trackPurchase($order);
        }
    }

    private function sendPurchase(string $eventKey, Order $order, $store, string $pixelId, string $token): void
    {
        $contents = $order->items->map(fn ($item) => [
            'content_id' => (string) ($item->product_id ?: $item->id),
            'content_name' => (string) $item->product_name,
            'quantity' => (int) $item->quantity,
            'price' => (float) $item->price,
        ])->values()->all();

        $payload = [
            'event_source' => 'web',
            'event_source_id' => $pixelId,
            'data' => [[
                'event' => 'CompletePayment',
                'event_time' => now()->timestamp,
                'event_id' => 'purchase-' . $order->id,
                'user' => array_filter([
                    'phone' => $this->hashPhone($order->customer_phone),
                    'external_id' => $this->externalId($order->customer_phone, $order->id),
                ]),
                'properties' => [
                    'currency' => $order->currencyCode(),
                    'value' => (float) $order->total,
                    'content_type' => 'product',
                    'contents' => $contents,
                ],
                'page' => [
                    'url' => $this->storefrontUrls->publicHome($store),
                ],
            ]],
        ];

        $testCode = trim((string) $store->tiktok_test_event_code);
        if ($testCode !== '') {
            $payload['test_event_code'] = $testCode;
        }

        try {
            $response = Http::acceptJson()->asJson()->withHeaders(['Access-Token' => $token])->timeout(8)
                ->post(config('services.tiktok.events_api_url'), $payload)->throw();
            $responseData = $response->json();
            if (isset($responseData['code']) && (int) $responseData['code'] !== 0) {
                throw new \RuntimeException('TikTok Events API returned code ' . $responseData['code']);
            }
            Cache::put($eventKey, true, now()->addDays(7));
        } catch (\Throwable $exception) {
            Log::warning('TikTok Events API rejected purchase event.', [
                'store_id' => $store->id,
                'order_id' => $order->id,
                'exception' => $exception::class,
            ]);

            throw $exception;
        }
    }

    private function externalId(?string $phone, int $orderId): string
    {
        $normalized = preg_replace('/\D+/', '', (string) $phone);

        return hash('sha256', $normalized !== '' ? 'customer:' . $normalized : 'order:' . $orderId);
    }

    private function hashPhone(?string $phone): ?string
    {
        $normalized = preg_replace('/\D+/', '', (string) $phone);

        return $normalized !== '' ? hash('sha256', $normalized) : null;
    }
}
