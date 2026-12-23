<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Jobs\SendTikTokPurchaseEvent;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreLanding;
use App\Models\StorePaymentAccount;
use App\Models\ColombiaLocation;
use App\Services\AdminUpdateService;
use App\Services\AddiConfigurationService;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\DiscountCouponService;
use App\Services\MercadoPagoCheckoutService;
use App\Services\MercadoPagoOAuthService;
use App\Services\StoreNotificationService;
use App\Services\StorefrontUrlService;
use App\Services\WompiCheckoutService;
use App\Services\WhatsAppOrderMessageBuilder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Throwable;

class CartController extends Controller
{
    public function __construct(
        private CartService $cartService,
        private CheckoutService $checkoutService,
        private DiscountCouponService $discountCouponService,
        private WhatsAppOrderMessageBuilder $whatsAppOrderMessageBuilder,
        private AdminUpdateService $adminUpdateService,
        private StoreNotificationService $storeNotificationService,
        private MercadoPagoCheckoutService $mercadoPagoCheckoutService,
        private MercadoPagoOAuthService $mercadoPagoOAuthService,
        private WompiCheckoutService $wompiCheckoutService,
        private AddiConfigurationService $addiConfigurationService,
        private StorefrontUrlService $storefrontUrls,
    ) {
    }

    public function add(Request $request, $id)
    {
        $product = Product::with('store.user')->findOrFail($id);
        $quantity = $this->cartService->requestedQuantity($request);
        [$cart, $message] = $this->cartService->addProduct(
            $product,
            $quantity,
            $this->cartService->requestedOptions($request, $product),
        );

        if ($message) {
            if ($request->expectsJson()) {
                return response()->json($this->cartService->responsePayload($cart, null, $message), 422);
            }

            return back()->with('error', $message);
        }

        if ($request->expectsJson()) {
            return response()->json(array_merge(
                $this->cartService->responsePayload($cart, null, 'Producto agregado'),
                [
                    'meta_event' => [
                        'event' => 'AddToCart',
                        'payload' => $this->metaProductPayload($product, $quantity),
                    ],
                ],
            ));
        }

        return back()->with('success', 'Producto agregado');
    }

    public function buyNow(Request $request, $id)
    {
        $product = Product::with('store.user')->findOrFail($id);
        [, $message] = $this->cartService->addProduct(
            $product,
            $this->cartService->requestedQuantity($request),
            $this->cartService->requestedOptions($request, $product),
        );

        if ($message) {
            return back()->with('error', $message);
        }

        return redirect()->route('cart.index', ['store' => $product->store?->slug])->with('success', 'Producto agregado');
    }

    public function index(Request $request)
    {
        $store = $this->cartService->storeForRequest($request);
        $cart = $this->cartService->cartForStore($store);
        $total = $this->cartService->total($cart);
        $shippingMethods = $store && ! $store->isReservationStore()
            ? collect($store->shippingMethods())
                ->map(fn (array $method) => array_merge($method, [
                    'checkout_cost' => $store->shippingCostForSubtotal($method, $total),
                ]))
                ->values()
                ->all()
            : [];
        $hasOldDeliveryCity = filled(old('city')) || filled(old('city_code'));
        $localDelivery = $store && ! $store->isReservationStore() && $store->localDeliveryEnabled() && $hasOldDeliveryCity
            ? $store->deliveryByCity(old('city'), $total, old('city_code'))
            : null;
        $colombiaDepartments = ColombiaLocation::departmentsForSelect();
        $colombiaLocations = ColombiaLocation::citiesForSelect();
        $whatsappAvailable = $store?->acceptsWhatsappCheckout() ?? false;
        $mercadoPagoAccount = $store?->mercadoPagoAccount()->first();
        $onlineCurrencySupported = ($store?->currencyCode() ?? 'COP') === 'COP';
        $mercadoPagoAvailable = $onlineCurrencySupported && ($store?->allowsOnlinePayments() ?? false)
            && ($mercadoPagoAccount?->isConnected() ?? false);
        $wompiAccount = $store?->wompiAccount()->first();
        $wompiAvailable = $onlineCurrencySupported && ($store?->allowsOnlinePayments() ?? false)
            && ($wompiAccount?->isWompiReady() ?? false);
        $addiAccount = $store?->addiAccount()->first();
        $addiAvailable = $onlineCurrencySupported && ($store?->allowsOnlinePayments() ?? false)
            && ($addiAccount && $this->addiConfigurationService->isAvailable($addiAccount, (int) round($total)));
        $isSingleProductLandingCheckout = $this->isSingleProductLandingCheckout($store);
        $shippingMethodCollection = collect($shippingMethods);
        $firstShippingMethod = $shippingMethodCollection->first();
        $selectedShippingKey = old('shipping_method', $firstShippingMethod['key'] ?? null);
        $selectedShipping = $shippingMethodCollection->firstWhere('key', (string) $selectedShippingKey) ?? $firstShippingMethod;
        $initialShippingCost = (float) (($localDelivery['cost'] ?? null) ?? ($selectedShipping['checkout_cost'] ?? 0));
        $discount = $this->discountPreviewForView($store, old('discount_code'), $total, $initialShippingCost);

        return view('cart_checkout', compact('cart', 'store', 'total', 'shippingMethods', 'localDelivery', 'colombiaDepartments', 'colombiaLocations', 'whatsappAvailable', 'mercadoPagoAvailable', 'wompiAvailable', 'addiAvailable', 'discount', 'isSingleProductLandingCheckout'));
    }

    public function previewCoupon(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'store' => ['nullable', 'string', 'max:255'],
            'discount_code' => ['nullable', 'string', 'max:60'],
            'shipping_method' => ['nullable', 'string', 'max:20'],
            'city' => ['nullable', 'string', 'max:80'],
            'city_code' => ['nullable', 'string', 'max:12'],
        ]);

        $store = $this->cartService->storeForRequest($request);
        $cart = $this->cartService->cartForStore($store);
        $subtotal = $this->cartService->total($cart);

        if (empty($cart) || ! $store) {
            return response()->json([
                'message' => 'El carrito está vacío.',
                'discount_amount' => 0,
                'discount_code' => null,
                'subtotal' => $subtotal,
            ], 422);
        }

        try {
            $shippingCost = $this->couponPreviewShippingCost($store, $validated, $subtotal);
            $discount = $this->discountCouponService->preview($store, $validated['discount_code'] ?? null, $subtotal, $shippingCost);
        } catch (ValidationException $exception) {
            return response()->json([
                'message' => collect($exception->errors())->flatten()->first() ?: 'No se pudo aplicar el cupon.',
                'discount_amount' => 0,
                'discount_code' => null,
                'subtotal' => $subtotal,
            ], 422);
        } catch (Throwable $exception) {
            Log::error('No se pudo previsualizar el cupon de descuento.', [
                'store_id' => $store?->id,
                'code' => $validated['discount_code'] ?? null,
                'exception' => $exception,
            ]);

            return response()->json([
                'message' => 'No se pudo aplicar el cupon. Intenta nuevamente.',
                'discount_amount' => 0,
                'discount_code' => null,
                'subtotal' => $subtotal,
            ], 500);
        }

        return response()->json([
            'message' => $discount['code'] ? 'Cupon aplicado.' : 'Cupon removido.',
            'discount_amount' => (float) $discount['amount'],
            'discount_code' => $discount['code'],
            'subtotal' => $subtotal,
        ]);
    }

    public function updateItem(Request $request, $id)
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        [$cart, $message] = $this->cartService->updateItemQuantitySafely((string) $id, (int) $validated['quantity']);

        if ($message) {
            return response()->json(['message' => $message], $cart === null ? 404 : 422);
        }

        return response()->json($this->cartService->responsePayload($cart, (string) $id, 'Cantidad actualizada'));
    }

    public function removeItem($id)
    {
        $cart = $this->cartService->removeItem((string) $id);

        if ($cart === null) {
            return response()->json(['message' => 'Producto no encontrado en el carrito.'], 404);
        }

        return response()->json($this->cartService->responsePayload($cart, null, 'Producto eliminado del carrito'));
    }

    public function clear(Request $request)
    {
        $store = $this->cartService->storeForRequest($request);

        $this->cartService->forgetCartForStore($store);

        return response()->json([
            'message' => 'Carrito vaciado',
            'cart_count' => 0,
            'cart_is_empty' => true,
            'total' => 0,
            'item_total' => null,
        ]);
    }

    public function whatsappFromCart(CheckoutRequest $request)
    {
        $checkout = $this->checkoutContext($request, requiresWhatsApp: true);

        if ($checkout instanceof RedirectResponse) {
            return $checkout;
        }

        ['validated' => $validated, 'store' => $store, 'cart' => $cart] = $checkout;
        $order = $this->checkoutService->createOrder($store, $cart, $validated);
        $order->load(['items.product', 'store']);

        $this->adminUpdateService->record(
            $store->isReservationStore() ? 'Reserva nueva' : 'Pedido nuevo',
            ($store->isReservationStore() ? 'Reserva #' : 'Pedido #') . $order->id . ' en ' . $store->name . ' por ' . $order->customer_name,
            'pedido',
            '/admin/orders'
        );
        $this->storeNotificationService->notifyNewOrder($order);

        $url = $this->whatsAppOrderMessageBuilder->url($order);

        if (! $url) {
            return redirect()->route('cart.index', ['store' => $store->slug])->with('error', 'La tienda no tiene un WhatsApp configurado.');
        }

        $this->cartService->forgetCartForStore($store);

        return redirect($url);
    }

    public function mercadoPagoFromCart(CheckoutRequest $request)
    {
        $checkout = $this->checkoutContext($request);

        if ($checkout instanceof RedirectResponse) {
            return $checkout;
        }

        ['validated' => $validated, 'store' => $store, 'cart' => $cart] = $checkout;

        if (! $store->allowsOnlinePayments()) {
            return redirect()->route('cart.index', ['store' => $store->slug])->with('error', 'Los pagos en linea estan disponibles solo en el plan Premium.');
        }

        if ($store->currencyCode() !== 'COP') {
            return redirect()->route('cart.index', ['store' => $store->slug])
                ->with('error', 'Los pagos online de esta integración solo están disponibles en COP. Usa WhatsApp para pedidos en ' . $store->currencyCode() . '.');
        }

        $mercadoPagoAccount = $store->mercadoPagoAccount()->first();

        if (! ($mercadoPagoAccount?->isConnected() ?? false)) {
            return redirect()->route('cart.index', ['store' => $store->slug])->with('error', 'Esta tienda todavia no tiene Mercado Pago activo.');
        }

        $paymentData = [
            'payment_method' => Order::PAYMENT_METHOD_MERCADOPAGO,
            'payment_provider' => StorePaymentAccount::PROVIDER_MERCADOPAGO,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
        ];

        if (Order::supportsPaymentExpirationColumn()) {
            $paymentData['payment_expires_at'] = now()->addMinutes(max(1, (int) config('services.mercadopago.payment_expiration_minutes', 60)));
        }

        $order = $this->checkoutService->createOrder($store, $cart, $validated, $paymentData);

        try {
            $preference = $this->mercadoPagoCheckoutService->createPreference($mercadoPagoAccount, $order);
        } catch (ConnectionException|RequestException) {
            $this->checkoutService->deleteOrderAndReleaseStock($order);

            return redirect()->route('cart.index', ['store' => $store->slug])
                ->withInput()
                ->with('error', 'No se pudo iniciar el pago con Mercado Pago. Intenta nuevamente.');
        }

        if (empty($preference['redirect_url'])) {
            $this->checkoutService->deleteOrderAndReleaseStock($order);

            return redirect()->route('cart.index', ['store' => $store->slug])
                ->withInput()
                ->with('error', 'Mercado Pago no devolvio una URL de pago. Intenta nuevamente.');
        }

        $order->update([
            'payment_provider_reference' => $preference['id'],
            'payment_preference_id' => $preference['id'],
        ]);
        $this->storeNotificationService->notifyNewOrder($order);

        $this->cartService->forgetCartForStore($store);

        return redirect()->away($preference['redirect_url']);
    }

    public function mercadoPagoReturn(Order $order, string $result)
    {
        $paymentConfirmationPending = false;

        if ($result === 'success' && request()->filled('payment_id')) {
            try {
                $this->syncMercadoPagoPayment($order, (string) request('payment_id'));
            } catch (ConnectionException|RequestException) {
                $paymentConfirmationPending = true;
            }
        }

        $order->refresh()->loadMissing('store', 'items');
        if ($order->payment_status === Order::PAYMENT_STATUS_APPROVED) {
            SendTikTokPurchaseEvent::dispatch($order->id)->afterResponse();
        }
        $store = $order->store;
        $storeUrl = $store ? $this->storefrontUrls->home($store, request()) : url('/');

        return view('payment_return', compact('order', 'store', 'storeUrl', 'result', 'paymentConfirmationPending'));
    }

    public function wompiFromCart(CheckoutRequest $request)
    {
        $checkout = $this->checkoutContext($request);

        if ($checkout instanceof RedirectResponse) {
            return $checkout;
        }

        ['validated' => $validated, 'store' => $store, 'cart' => $cart] = $checkout;

        if (! $store->allowsOnlinePayments()) {
            return redirect()->route('cart.index', ['store' => $store->slug])->with('error', 'Los pagos en linea estan disponibles solo en el plan Premium.');
        }

        if ($store->currencyCode() !== 'COP') {
            return redirect()->route('cart.index', ['store' => $store->slug])
                ->with('error', 'Los pagos online de esta integración solo están disponibles en COP. Usa WhatsApp para pedidos en ' . $store->currencyCode() . '.');
        }

        $wompiAccount = $store->wompiAccount()->first();

        if (! ($wompiAccount?->isWompiReady() ?? false)) {
            return redirect()->route('cart.index', ['store' => $store->slug])->with('error', 'Esta tienda todavia no tiene Wompi activo.');
        }

        $paymentData = [
            'payment_method' => Order::PAYMENT_METHOD_WOMPI,
            'payment_provider' => StorePaymentAccount::PROVIDER_WOMPI,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
        ];

        if (Order::supportsPaymentExpirationColumn()) {
            $paymentData['payment_expires_at'] = now()->addMinutes(max(1, (int) config('services.wompi.payment_expiration_minutes', 60)));
        }

        $order = $this->checkoutService->createOrder($store, $cart, $validated, $paymentData);
        $checkoutUrl = $this->wompiCheckoutService->checkoutUrl($wompiAccount, $order);

        $order->update([
            'payment_provider_reference' => $order->admin_token,
            'payment_preference_id' => $order->admin_token,
        ]);
        $this->storeNotificationService->notifyNewOrder($order);

        $this->cartService->forgetCartForStore($store);

        return redirect()->away($checkoutUrl);
    }

    public function addiFromCart(CheckoutRequest $request)
    {
        $checkout = $this->checkoutContext($request);

        if ($checkout instanceof RedirectResponse) {
            return $checkout;
        }

        ['validated' => $validated, 'store' => $store, 'cart' => $cart] = $checkout;

        if (! $store->allowsOnlinePayments() || $store->currencyCode() !== 'COP') {
            return redirect()->route('cart.index', ['store' => $store->slug])->with('error', 'Addi solo está disponible para pagos online en COP.');
        }

        $account = $store->addiAccount()->first();

        $paymentData = [
            'payment_method' => Order::PAYMENT_METHOD_ADDI,
            'payment_provider' => StorePaymentAccount::PROVIDER_ADDI,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
        ];

        if (Order::supportsPaymentExpirationColumn()) {
            $paymentData['payment_expires_at'] = now()->addHours(2);
        }

        $order = $this->checkoutService->createOrder($store, $cart, $validated, $paymentData);

        if (! $account || ! $this->addiConfigurationService->isAvailable($account, (int) round((float) $order->total)) ) {
            $this->checkoutService->deleteOrderAndReleaseStock($order);

            return redirect()->route('cart.index', ['store' => $store->slug])
                ->withInput()
                ->with('error', 'Addi no está disponible para el monto final de este pedido.');
        }

        try {
            $application = $this->addiConfigurationService->createApplication($account, $order);
        } catch (ConnectionException|RequestException|\RuntimeException) {
            $this->checkoutService->deleteOrderAndReleaseStock($order);

            return redirect()->route('cart.index', ['store' => $store->slug])
                ->withInput()
                ->with('error', 'No se pudo iniciar el pago con Addi. Intenta nuevamente.');
        }

        $order->update([
            'payment_provider_reference' => $application['reference'],
            'payment_preference_id' => $application['reference'],
        ]);
        $this->storeNotificationService->notifyNewOrder($order);
        $this->cartService->forgetCartForStore($store);

        return redirect()->away($application['redirect_url']);
    }

    public function wompiReturn(Order $order, string $result)
    {
        $paymentConfirmationPending = false;

        $transactionId = request('id') ?: request('transaction_id');

        if (is_string($transactionId) && $transactionId !== '') {
            try {
                $this->syncWompiTransaction($order, $transactionId);
            } catch (ConnectionException|RequestException) {
                $paymentConfirmationPending = true;
            }
        }

        $order->refresh()->loadMissing('store', 'items');
        if ($order->payment_status === Order::PAYMENT_STATUS_APPROVED) {
            SendTikTokPurchaseEvent::dispatch($order->id)->afterResponse();
        }
        $store = $order->store;
        $storeUrl = $store ? $this->storefrontUrls->home($store, request()) : url('/');

        return view('payment_return', compact('order', 'store', 'storeUrl', 'result', 'paymentConfirmationPending'));
    }

    public function addiReturn(Order $order, string $result)
    {
        abort_unless($order->payment_method === Order::PAYMENT_METHOD_ADDI, 404);

        $order->refresh()->loadMissing('store', 'items');
        if ($order->payment_status === Order::PAYMENT_STATUS_APPROVED) {
            SendTikTokPurchaseEvent::dispatch($order->id)->afterResponse();
        }
        $store = $order->store;
        $storeUrl = $store ? $this->storefrontUrls->home($store, request()) : url('/');
        $paymentConfirmationPending = $order->payment_status === Order::PAYMENT_STATUS_PENDING;

        return view('payment_return', compact('order', 'store', 'storeUrl', 'result', 'paymentConfirmationPending'));
    }

    public function mercadoPagoWebhook(Request $request): Response
    {
        if (! $this->hasValidMercadoPagoSignature($request)) {
            return response('Invalid signature', 401);
        }

        $type = $request->input('type') ?: $request->query('type');
        $paymentId = $request->input('data.id') ?: $request->query('data_id') ?: $request->query('id');

        if ($type !== 'payment' || ! $paymentId) {
            return response('Ignored', 200);
        }

        $idempotencyKey = $this->mercadoPagoWebhookIdempotencyKey($request, (string) $paymentId);
        if ($idempotencyKey && Cache::has($idempotencyKey . ':processed')) {
            return response('OK', 200);
        }

        $lockKey = $idempotencyKey ? $idempotencyKey . ':processing' : null;
        if ($lockKey && ! Cache::add($lockKey, true, now()->addMinutes(10))) {
            return response('Processing', 202);
        }

        try {
            $sync = $this->syncMercadoPagoWebhookPayment($request, (string) $paymentId);
        } catch (ConnectionException|RequestException) {
            return response('Payment lookup failed', 502);
        } finally {
            if ($lockKey) {
                Cache::forget($lockKey);
            }
        }

        if (($sync['approved_now'] ?? false) && ($sync['order'] ?? null) instanceof Order) {
            $order = $sync['order'];

            SendTikTokPurchaseEvent::dispatch($order->id)->afterResponse();

            $this->adminUpdateService->record(
                'Pedido pagado',
                'Pedido #' . $order->id . ' fue aprobado por Mercado Pago',
                'pedido',
                '/admin/orders'
            );
        }

        if ($idempotencyKey) {
            Cache::put($idempotencyKey . ':processed', true, now()->addMinutes($this->mercadoPagoWebhookIdempotencyTtl()));
        }

        return response('OK', 200);
    }

    public function wompiWebhook(Request $request): Response
    {
        $transaction = $request->input('data.transaction');

        if (! is_array($transaction)) {
            return response('Ignored', 200);
        }

        $reference = (string) ($transaction['reference'] ?? '');

        if ($reference === '') {
            return response('Ignored', 200);
        }

        $order = Order::where('admin_token', $reference)
            ->where('payment_method', Order::PAYMENT_METHOD_WOMPI)
            ->first();

        if (! $order) {
            return response('Order not found', 404);
        }

        $account = $order->store?->wompiAccount()->first();

        if (! ($account?->isWompiReady() ?? false) || ! $this->wompiCheckoutService->hasValidEventSignature($account, $request)) {
            return response('Invalid signature', 401);
        }

        $idempotencyKey = $this->wompiCheckoutService->eventIdempotencyKey($request);
        if ($idempotencyKey && Cache::has($idempotencyKey . ':processed')) {
            return response('OK', 200);
        }

        $lockKey = $idempotencyKey ? $idempotencyKey . ':processing' : null;
        if ($lockKey && ! Cache::add($lockKey, true, now()->addMinutes(10))) {
            return response('Processing', 202);
        }

        try {
            $approvedNow = $this->wompiCheckoutService->applyTransactionToOrder($order, $transaction);
            $this->checkoutService->releaseStockForUnpaidOnlinePaymentOrder($order->refresh());

            if ($approvedNow) {
                SendTikTokPurchaseEvent::dispatch($order->id)->afterResponse();
                $this->adminUpdateService->record(
                    'Pedido pagado',
                    'Pedido #' . $order->id . ' fue aprobado por Wompi',
                    'pedido',
                    '/admin/orders'
                );
            }

            if ($idempotencyKey) {
                Cache::put($idempotencyKey . ':processed', true, now()->addMinutes($this->wompiWebhookIdempotencyTtl()));
            }
        } finally {
            if ($lockKey) {
                Cache::forget($lockKey);
            }
        }

        return response('OK', 200);
    }

    public function addiWebhook(Request $request): Response
    {
        $payload = $request->all();
        $reference = (string) ($payload['orderId'] ?? $payload['order_id'] ?? $payload['orderID'] ?? '');

        if ($reference === '') {
            return response()->json($payload, 200);
        }

        $order = Order::where('admin_token', $reference)
            ->where('payment_method', Order::PAYMENT_METHOD_ADDI)
            ->first();

        if (! $order) {
            return response()->json($payload, 200);
        }

        $account = $order->store?->addiAccount()->first();

        if (! $account || ! $this->addiConfigurationService->hasValidCallbackCredentials($account, $request)) {
            return response()->json(['error' => 'Invalid callback credentials'], 401);
        }

        $approvedNow = $this->addiConfigurationService->applyCallbackToOrder($order, $payload);
        $this->checkoutService->releaseStockForUnpaidOnlinePaymentOrder($order->refresh());

        if ($approvedNow) {
            SendTikTokPurchaseEvent::dispatch($order->id)->afterResponse();
            $this->adminUpdateService->record('Pedido pagado', 'Pedido #' . $order->id . ' fue aprobado por Addi', 'pedido', '/admin/orders');
        }

        return response()->json($payload, 200);
    }

    private function syncMercadoPagoWebhookPayment(Request $request, string $paymentId): array
    {
        $orderToken = $request->query('order');

        if (is_string($orderToken) && $orderToken !== '') {
            $order = Order::where('admin_token', $orderToken)->first();

            if ($order) {
                return [
                    'order' => $order,
                    'approved_now' => $this->syncMercadoPagoPayment($order, $paymentId),
                ];
            }
        }

        $knownOrder = Order::where('payment_id', $paymentId)
            ->where('payment_method', Order::PAYMENT_METHOD_MERCADOPAGO)
            ->first();

        if ($knownOrder) {
            return [
                'order' => $knownOrder,
                'approved_now' => $this->syncMercadoPagoPayment($knownOrder, $paymentId),
            ];
        }

        foreach ($this->usableMercadoPagoAccounts() as $account) {
            try {
                $payment = $this->mercadoPagoCheckoutService->getPayment($account, $paymentId);
            } catch (RequestException) {
                continue;
            }

            $externalReference = (string) ($payment['external_reference'] ?? '');

            if ($externalReference === '') {
                continue;
            }

            $order = Order::where('admin_token', $externalReference)
                ->where('store_id', $account->store_id)
                ->where('payment_method', Order::PAYMENT_METHOD_MERCADOPAGO)
                ->first();

            if (! $order) {
                continue;
            }

            return [
                'order' => $order,
                'approved_now' => $this->applyMercadoPagoPayment($order, $payment),
            ];
        }

        return ['order' => null, 'approved_now' => false];
    }

    private function usableMercadoPagoAccounts()
    {
        return StorePaymentAccount::where('provider', StorePaymentAccount::PROVIDER_MERCADOPAGO)
            ->where('status', StorePaymentAccount::STATUS_CONNECTED)
            ->get()
            ->map(fn (StorePaymentAccount $account) => $this->mercadoPagoOAuthService->usableAccount($account))
            ->filter();
    }

    private function syncMercadoPagoPayment(Order $order, string $paymentId): bool
    {
        $order->loadMissing('store');
        $account = $this->mercadoPagoOAuthService->usableAccount($order->store?->mercadoPagoAccount()->first());

        if (! $account) {
            return false;
        }

        $wasApproved = $order->payment_status === Order::PAYMENT_STATUS_APPROVED;
        $payment = $this->mercadoPagoCheckoutService->getPayment($account, $paymentId);

        return $this->applyMercadoPagoPayment($order, $payment, $wasApproved);
    }

    private function syncWompiTransaction(Order $order, string $transactionId): bool
    {
        $order->loadMissing('store');
        $account = $order->store?->wompiAccount()->first();

        if (! ($account?->isWompiReady() ?? false)) {
            return false;
        }

        $transaction = $this->wompiCheckoutService->getTransaction($account, $transactionId);
        $approvedNow = $this->wompiCheckoutService->applyTransactionToOrder($order, $transaction);
        $this->checkoutService->releaseStockForUnpaidOnlinePaymentOrder($order->refresh());

        return $approvedNow;
    }

    private function applyMercadoPagoPayment(Order $order, array $payment, ?bool $wasApproved = null): bool
    {
        $wasApproved ??= $order->payment_status === Order::PAYMENT_STATUS_APPROVED;
        $approvedNow = $this->mercadoPagoCheckoutService->applyPaymentToOrder($order, $payment);

        if (! $wasApproved) {
            $this->checkoutService->releaseStockForUnpaidOnlinePaymentOrder($order->refresh());
        }

        return $approvedNow;
    }

    private function metaProductPayload(Product $product, int $quantity = 1): array
    {
        $unitPrice = (float) $product->priceForQuantity($quantity, $product->store);
        $payload = [
            'content_ids' => [(string) $product->id],
            'contents' => [[
                'id' => (string) $product->id,
                'quantity' => $quantity,
                'item_price' => $unitPrice,
            ]],
            'content_name' => $product->name,
            'content_type' => 'product',
            'content_category' => $product->category,
            'value' => $unitPrice * $quantity,
            'currency' => $product->store?->currencyCode() ?? 'COP',
        ];

        return array_filter($payload, fn ($value) => $value !== null && $value !== '');
    }

    private function checkoutContext(CheckoutRequest $request, bool $requiresWhatsApp = false): array|RedirectResponse
    {
        $validated = $request->validated();
        $store = $this->cartService->storeForRequest($request);
        $cart = $this->cartService->cartForStore($store);

        if (empty($cart)) {
            return $this->cartError($store, 'El carrito está vacío.');
        }

        $store = $store ?: $this->cartService->resolveStore($cart);

        if (! $store) {
            return $this->cartError(null, 'No se pudo identificar la tienda del pedido.');
        }

        if (! $store->isAvailable()) {
            return $this->cartError($store, 'Esta tienda no esta disponible para recibir pedidos.');
        }

        if ($requiresWhatsApp && ! $store->acceptsWhatsappCheckout()) {
            return $this->cartError($store, blank($store->whatsapp)
                ? 'La tienda no tiene un WhatsApp configurado.'
                : 'La tienda no tiene WhatsApp activo como metodo de pago.');
        }

        if (! $this->cartService->matchesStore($cart, $store)) {
            return $this->cartError($store, 'El carrito contiene productos de otra tienda. Vacialo e intenta de nuevo.');
        }

        $validated = $this->reservationCheckoutData($request, $store, $validated);

        if ($validated instanceof RedirectResponse) {
            return $validated;
        }

        [$cartIsAvailable, $cartAvailabilityMessage] = $this->cartService->productsAreAvailable($cart, $store);

        if (! $cartIsAvailable) {
            return $this->cartError($store, $cartAvailabilityMessage);
        }

        return compact('validated', 'store', 'cart');
    }

    private function reservationCheckoutData(CheckoutRequest $request, Store $store, array $validated): array|RedirectResponse
    {
        if (! $store->isReservationStore()) {
            return $validated;
        }

        $validated = array_merge($validated, $request->validate(CheckoutRequest::reservationRules()));

        if (! $store->allowsReservationDateTime($validated['reservation_date'] ?? null, $validated['reservation_time'] ?? null)) {
            return $this->cartError($store, 'La fecha u hora seleccionada no esta dentro de la agenda disponible.', withInput: true);
        }

        return $validated;
    }

    private function cartError(?Store $store, ?string $message, bool $withInput = false): RedirectResponse
    {
        $redirect = redirect()->route('cart.index', $store ? ['store' => $store->slug] : []);
        $redirect = $redirect->with('error', $message ?: 'No se pudo procesar el carrito. Intenta de nuevo.');

        return $withInput ? $redirect->withInput() : $redirect;
    }

    private function discountPreviewForView(?Store $store, mixed $code, float $subtotal, float $shippingCost = 0): array
    {
        if (! $store || ! is_string($code) || trim($code) === '') {
            return ['code' => null, 'amount' => 0];
        }

        try {
            return $this->discountCouponService->preview($store, $code, $subtotal, $shippingCost);
        } catch (ValidationException) {
            return ['code' => null, 'amount' => 0];
        }
    }

    private function couponPreviewShippingCost(Store $store, array $validated, float $subtotal): float
    {
        if ($store->isReservationStore()) {
            return 0;
        }

        if ($store->localDeliveryEnabled()) {
            if (blank($validated['city'] ?? null) && blank($validated['city_code'] ?? null)) {
                return 0;
            }

            return (float) ($store->deliveryByCity(
                $validated['city'] ?? null,
                $subtotal,
                $validated['city_code'] ?? null,
            )['cost'] ?? 0);
        }

        $method = $store->shippingMethodByKey($validated['shipping_method'] ?? null);

        return $method ? $store->shippingCostForSubtotal($method, $subtotal) : 0;
    }

    private function isSingleProductLandingCheckout(?Store $store): bool
    {
        if (! $store || ! StoreLanding::supportsTable()) {
            return false;
        }

        $landing = $store->singleProductLanding()->first();

        return $landing?->isPubliclyActive() ?? false;
    }

    private function hasValidMercadoPagoSignature(Request $request): bool
    {
        $secret = config('services.mercadopago.webhook_secret');

        if (! $secret) {
            if (app()->environment('production')) {
                Log::warning('Mercado Pago webhook rejected because the signing secret is not configured.');

                return false;
            }

            return true;
        }

        $signature = (string) $request->header('x-signature');
        $requestId = (string) $request->header('x-request-id');

        if ($signature === '' || $requestId === '') {
            return false;
        }

        $parts = collect(explode(',', $signature))
            ->mapWithKeys(function (string $part) {
                [$key, $value] = array_pad(explode('=', trim($part), 2), 2, null);

                return $key && $value ? [$key => $value] : [];
            });

        $timestamp = $parts->get('ts');
        $receivedHash = $parts->get('v1');
        $dataId = $request->input('data.id') ?: $request->query('data_id') ?: $request->query('id');

        if (! $timestamp || ! $receivedHash || ! $dataId) {
            return false;
        }

        if (! $this->freshMercadoPagoTimestamp((string) $timestamp)) {
            return false;
        }

        $manifest = "id:{$dataId};request-id:{$requestId};ts:{$timestamp};";
        $expectedHash = hash_hmac('sha256', $manifest, $secret);

        return hash_equals($expectedHash, $receivedHash);
    }

    private function freshMercadoPagoTimestamp(string $timestamp): bool
    {
        $timestamp = trim($timestamp);

        if ($timestamp === '' || ! ctype_digit($timestamp)) {
            return false;
        }

        $value = (int) $timestamp;
        $eventTime = $value > 1000000000000
            ? \Carbon\Carbon::createFromTimestampMs($value)
            : \Carbon\Carbon::createFromTimestamp($value);
        $tolerance = max(1, (int) config('services.mercadopago.webhook_tolerance_minutes', 5));

        return $eventTime->betweenIncluded(
            now()->subMinutes($tolerance),
            now()->addMinutes($tolerance),
        );
    }

    private function mercadoPagoWebhookIdempotencyKey(Request $request, string $paymentId): ?string
    {
        $requestId = (string) $request->header('x-request-id');

        if ($requestId === '' || $paymentId === '') {
            return null;
        }

        return 'mercadopago:webhook:' . hash('sha256', $requestId . '|' . $paymentId);
    }

    private function wompiWebhookIdempotencyTtl(): int
    {
        return max(10, (int) config('services.wompi.webhook_idempotency_ttl_minutes', 1440));
    }

    private function mercadoPagoWebhookIdempotencyTtl(): int
    {
        return max(10, (int) config('services.mercadopago.webhook_idempotency_ttl_minutes', 1440));
    }
}
