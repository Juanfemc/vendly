<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finalizar compra</title>
    @php
        $isSingleProductLandingCheckout = (bool) ($isSingleProductLandingCheckout ?? false);
        $brandTheme = \App\Support\BrandTheme::from($store?->brand_color);
    @endphp
    @include('storefront.partials.root-theme', ['responsiveProductColumns' => 2])
    <link rel="stylesheet" href="{{ asset('css/cart-checkout.css') }}?v={{ filemtime(public_path('css/cart-checkout.css')) }}">
    @if($isSingleProductLandingCheckout)
        <link rel="stylesheet" href="{{ asset('css/cart-single-product-landing-checkout.css') }}?v={{ filemtime(public_path('css/cart-single-product-landing-checkout.css')) }}">
    @endif
    @include('storefront.partials.meta-pixel', ['store' => $store])
    @if($store?->isTechnologyStore() && ! $isSingleProductLandingCheckout)
        <link rel="stylesheet" href="{{ asset('css/storefront.css') }}?v={{ filemtime(public_path('css/storefront.css')) }}">
        <link rel="stylesheet" href="{{ asset('css/storefront-technology.css') }}?v={{ filemtime(public_path('css/storefront-technology.css')) }}">
    @endif
    @if($store?->isFashionStore() && ! $isSingleProductLandingCheckout)
        <link rel="stylesheet" href="{{ asset('css/storefront.css') }}?v={{ filemtime(public_path('css/storefront.css')) }}">
        <link rel="stylesheet" href="{{ asset('css/storefront-fashion.css') }}?v={{ filemtime(public_path('css/storefront-fashion.css')) }}">
    @endif
</head>
@php
    $page = $store ? \App\View\Models\StorefrontPageViewModel::from($store) : null;
    $canManageStore = $page?->canManageStore ?? false;
    $isRestaurant = $store?->isRestaurant() ?? false;
    $isTechnologyStore = $store?->isTechnologyStore() ?? false;
    $isFashionStore = $store?->isFashionStore() ?? false;
    $isReservationStore = $store?->isReservationStore() ?? false;
    $businessLabel = $isRestaurant ? 'restaurante' : ($isReservationStore ? 'negocio de reservas' : 'tienda');
    $cartLabel = $isRestaurant ? 'pedido' : ($isReservationStore ? 'reserva' : 'carrito');
    $itemsLabel = $isRestaurant ? 'platos' : ($isReservationStore ? 'servicios' : 'productos');
    $itemLabel = $isRestaurant ? 'plato' : ($isReservationStore ? 'servicio' : 'producto');
    $brandTheme = \App\Support\BrandTheme::from($store?->brand_color);
    $currencyCode = $store?->currencyCode() ?? 'COP';
    $storefrontUrls = app(\App\Services\StorefrontUrlService::class);
    $storeHomeUrl = $store ? $storefrontUrls->publicHome($store) : url('/');
    $cartCount = collect($cart)->sum('quantity');
    $instagramUrl = $page?->instagramUrl;
    $facebookUrl = $page?->facebookUrl;
    $tiktokUrl = $page?->tiktokUrl;
    $showAboutSection = $store && trim((string) $store->mission) !== '' && trim((string) $store->vision) !== '';
    $shippingMethods = collect($shippingMethods ?? []);
    $colombiaDepartments = collect($colombiaDepartments ?? []);
    $colombiaLocations = collect($colombiaLocations ?? []);
    $usesColombiaLocations = $colombiaDepartments->isNotEmpty() && $colombiaLocations->isNotEmpty();
    $localDelivery = $localDelivery ?? null;
    $hasLocalDelivery = (bool) ($store?->localDeliveryEnabled() ?? false);
    $checkoutFieldEnabled = fn (string $field): bool => $store?->checkoutFieldEnabled($field) ?? true;
    $checkoutFieldRequired = fn (string $field): bool => $store?->checkoutFieldRequired($field) ?? false;
    $checkoutRequired = fn (string $field): string => $checkoutFieldRequired($field) ? 'required' : '';
    $checkoutLocationEnabled = $checkoutFieldEnabled('city');
    $checkoutLocationRequired = $checkoutFieldRequired('city');
    $shouldPreselectShipping = ! ($isFashionStore && ! $isSingleProductLandingCheckout && ! $hasLocalDelivery);
    $selectedShippingKey = old('shipping_method', $shouldPreselectShipping ? ($shippingMethods->first()['key'] ?? null) : null);
    $selectedShipping = filled($selectedShippingKey)
        ? $shippingMethods->firstWhere('key', (string) $selectedShippingKey)
        : null;
    $selectedShipping = $selectedShipping ?? ($shouldPreselectShipping ? $shippingMethods->first() : null);
    $shippingCost = (float) (($localDelivery['cost'] ?? null) ?? ($selectedShipping['checkout_cost'] ?? 0));
    $activeShippingMethods = $shippingMethods;
    $selectableShippingMethods = $hasLocalDelivery ? collect() : $shippingMethods;
    $awaitingShippingSelection = ! $hasLocalDelivery && $selectableShippingMethods->isNotEmpty() && blank($selectedShippingKey);
    $showShippingOptionsAtCheckoutStart = $store?->show_shipping_options_at_checkout_start === true
        && $activeShippingMethods->isNotEmpty();
    $discount = $discount ?? ['code' => null, 'amount' => 0];
    $discountAmount = (float) ($discount['amount'] ?? 0);
    $checkoutTotal = max(0, $total + $shippingCost - $discountAmount);
    $hasShippingCost = $hasLocalDelivery || $shippingMethods->isNotEmpty();
    $hasSelectedDeliveryCity = $checkoutLocationEnabled && ($usesColombiaLocations
        ? filled(old('city_code'))
        : filled(old('city')));
    $whatsappAvailable = (bool) ($whatsappAvailable ?? ($store?->acceptsWhatsappCheckout() ?? false));
    $mercadoPagoAvailable = (bool) ($mercadoPagoAvailable ?? false);
    $wompiAvailable = (bool) ($wompiAvailable ?? false);
    $addiAvailable = (bool) ($addiAvailable ?? false);
    $whatsappPaymentLabel = $isRestaurant ? 'Enviar pedido por WhatsApp' : ($isReservationStore ? 'Solicitar reserva por WhatsApp' : 'Finalizar pedido por WhatsApp');
    $defaultPaymentAction = $whatsappAvailable
        ? route('cart.whatsapp', ['store' => $store?->slug])
        : ($mercadoPagoAvailable
            ? route('cart.mercadopago', ['store' => $store?->slug])
            : ($wompiAvailable ? route('cart.wompi', ['store' => $store?->slug]) : ($addiAvailable ? route('cart.addi', ['store' => $store?->slug]) : route('cart.whatsapp', ['store' => $store?->slug]))));
    $defaultPaymentLabel = $whatsappAvailable
        ? $whatsappPaymentLabel
        : ($mercadoPagoAvailable ? 'Pagar con Mercado Pago' : ($wompiAvailable ? 'Pagar con Wompi' : ($addiAvailable ? 'Pagar con Addi' : 'Sin métodos de pago activos')));
    $hasPaymentOptions = $whatsappAvailable || $mercadoPagoAvailable || $wompiAvailable || $addiAvailable;
    $availablePaymentNames = collect([
        $whatsappAvailable ? 'WhatsApp' : null,
        $mercadoPagoAvailable ? 'Mercado Pago' : null,
        $wompiAvailable ? 'Wompi' : null,
        $addiAvailable ? 'Addi' : null,
    ])->filter()->values();
    $technologyCheckoutPaymentCopy = $hasPaymentOptions
        ? 'Confirma tus datos, elige el envío y paga con ' . $availablePaymentNames->join(', ', ' o ') . '.'
        : 'Confirma tus datos y revisa la tienda antes de finalizar: no hay métodos de pago activos.';
    $metaCartContents = collect($cart)
        ->map(function (array $item) {
            $productId = (string) ($item['product_id'] ?? '');

            return [
                'id' => $productId,
                'quantity' => (int) ($item['quantity'] ?? 1),
                'item_price' => (float) ($item['price'] ?? 0),
            ];
        })
        ->filter(fn (array $item) => $item['id'] !== '')
        ->values();
    $metaCheckoutPayload = [
        'content_ids' => $metaCartContents->pluck('id')->values()->all(),
        'contents' => $metaCartContents->all(),
        'content_type' => 'product',
        'num_items' => (int) $cartCount,
        'value' => (float) $checkoutTotal,
        'currency' => $currencyCode,
    ];
    $metaCheckoutEventKey = 'checkout-' . sha1(json_encode([
        'store_id' => $store?->id,
        'contents' => $metaCheckoutPayload['contents'],
        'value' => $metaCheckoutPayload['value'],
    ]));
@endphp
<body
    class="cart-page {{ $isTechnologyStore && ! $isSingleProductLandingCheckout ? 'cart-page--technology storefront-page--technology storefront-page--minimal-grid' : '' }} {{ $isFashionStore && ! $isSingleProductLandingCheckout ? 'storefront-page storefront-page--fashion cart-page--fashion' : '' }} {{ $isSingleProductLandingCheckout ? 'cart-page--single-product-landing' : '' }}"
    data-csrf="{{ csrf_token() }}"
    data-feedback-updated="{{ $isRestaurant ? 'Pedido actualizado' : ($isReservationStore ? 'Reserva actualizada' : 'Carrito actualizado') }}"
    data-feedback-update-error="{{ $isRestaurant ? 'No se pudo actualizar el pedido.' : ($isReservationStore ? 'No se pudo actualizar la reserva.' : 'No se pudo actualizar el carrito.') }}"
    data-feedback-empty-error="{{ $isRestaurant ? 'No se pudo vaciar el pedido.' : ($isReservationStore ? 'No se pudo vaciar la reserva.' : 'No se pudo vaciar el carrito.') }}"
    data-store-slug="{{ $store?->slug }}"
    data-currency-code="{{ $currencyCode }}"
    data-cart-subtotal="{{ $total }}"
    data-cart-discount="{{ $discountAmount }}"
    data-coupon-preview-url="{{ route('cart.coupon.preview') }}"
    data-free-shipping-minimum="{{ $store?->free_shipping_minimum ?? '' }}"
    data-local-delivery-enabled="{{ $hasLocalDelivery ? '1' : '0' }}"
    data-local-delivery-area="{{ $store?->local_delivery_area ?? '' }}"
    data-local-delivery-city-code="{{ \App\Models\Store::supportsLocalDeliveryCityCodeColumn() ? ($store?->local_delivery_city_code ?? '') : '' }}"
    data-local-delivery-cost="{{ $store?->local_delivery_cost ?? '' }}"
    data-outside-delivery-cost="{{ $store?->outside_delivery_cost ?? '' }}"
    style="--accent: {{ $brandTheme->color }};"
>
    @include('storefront.partials.meta-pixel-noscript', ['store' => $store])

    @if($isTechnologyStore && $store && ! $isSingleProductLandingCheckout)
        @include('storefront.partials.header-minimal-grid', [
            'enableAnnouncementRotation' => false,
            'showAnnouncementBar' => false,
            'showCartControl' => false,
            'useCenteredCheckoutHeader' => true,
        ])
    @endif

    @if($isFashionStore && $store && ! $isSingleProductLandingCheckout)
        @include('storefront.partials.fashion-checkout-header')
    @endif

    @if (empty($cart))
        <main class="{{ $isSingleProductLandingCheckout ? 'landing-checkout-shell' : ($isTechnologyStore ? 'tech-checkout-shell shell' : ($isFashionStore ? 'fashion-checkout-shell' : '')) }}">
        <div class="empty-state">
            <h1 class="section-title">Tu {{ $cartLabel }} está vacío</h1>
            <p>No hay {{ $itemsLabel }} agregados todavia.</p>
            @if ($store)
                <a href="{{ $storeHomeUrl }}">Volver al {{ $businessLabel }}</a>
            @endif
        </div>
        </main>
    @else
        <main class="{{ $isSingleProductLandingCheckout ? 'landing-checkout-shell' : ($isTechnologyStore ? 'tech-checkout-shell shell' : ($isFashionStore ? 'fashion-checkout-shell' : '')) }}">
        @if($isFashionStore && ! $isSingleProductLandingCheckout)
            @include('storefront.partials.fashion-checkout')
        @else
        @if($isSingleProductLandingCheckout)
            <section class="landing-checkout-head">
                <a class="landing-checkout-brand" href="{{ $storeHomeUrl }}">
                    @if($store?->logo_image)
                        <img src="{{ asset('storage/' . $store->logo_image) }}" alt="{{ $store->name }}">
                    @else
                        <strong>{{ $store?->name ?? 'Vendly' }}</strong>
                    @endif
                </a>
                <div class="landing-checkout-progress" aria-label="Progreso del checkout">
                    <span class="is-active">1 Datos</span>
                    <span>2 Envío</span>
                    <span>3 Pago</span>
                </div>
                <div class="landing-checkout-secure">Compra segura</div>
            </section>

            <section class="landing-checkout-title">
                <span>Checkout de venta directa</span>
                <h1>Finaliza tu pedido</h1>
                <p>Completa tus datos, elige envío y selecciona cómo quieres pagar.</p>
            </section>
        @endif

        <div class="checkout">
            <main class="checkout-main">
                <div class="checkout-inner">
                    @if (session('error'))
                        <div class="flash-error">{{ session('error') }}</div>
                    @endif

                    @if (session('success'))
                        <div class="flash-success">{{ session('success') }}</div>
                    @endif

                    @if ($errors->any())
                        <div class="errors">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form id="checkoutForm" action="{{ $defaultPaymentAction }}" method="POST">
                        @csrf

                        @if($showShippingOptionsAtCheckoutStart)
                            <section class="checkout-card checkout-shipping-start-card" data-checkout-shipping-start-card>
                                <div class="checkout-section-head">
                                    <span class="checkout-step-badge">i</span>
                                    <div>
                                        <h2 class="section-title">Opciones de envío</h2>
                                        <p>Estos son los métodos disponibles para tu pedido.</p>
                                    </div>
                                </div>

                                <div class="checkout-shipping-info-list">
                                    @foreach($activeShippingMethods as $method)
                                        <div class="checkout-shipping-info-option">
                                            <span class="checkout-shipping-info-copy">
                                                <strong>{{ $method['name'] }}</strong>
                                                <small>{{ ((float) $method['checkout_cost']) > 0 ? 'Costo de envío' : 'Sin costo adicional' }}</small>
                                            </span>
                                            <span class="checkout-shipping-info-price {{ ((float) $method['checkout_cost']) <= 0 ? 'is-free' : '' }}">
                                                {{ ((float) $method['checkout_cost']) > 0 ? $store->formatMoney($method['checkout_cost']) : 'Gratis' }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </section>
                        @endif

                        <section class="checkout-card">
                            <div class="checkout-section-head">
                                <span class="checkout-step-badge">1</span>
                                <div>
                                    <h2 class="section-title">Tus datos</h2>
                                    <p>Te contactaremos por WhatsApp para confirmar {{ $isRestaurant ? 'tu pedido' : ($isReservationStore ? 'tu reserva' : 'la compra') }}.</p>
                                </div>
                            </div>

                            <div class="grid-two field-wrap">
                                <input class="field" type="text" name="name" placeholder="Nombre" value="{{ old('name') }}" autocomplete="given-name" minlength="2" maxlength="80" pattern="^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ .'-]{2,80}$" title="Escribe un nombre válido, solo letras y espacios." required>
                                <input class="field" type="text" name="last_name" placeholder="Apellidos" value="{{ old('last_name') }}" autocomplete="family-name" minlength="2" maxlength="100" pattern="^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ .'-]{2,100}$" title="Escribe apellidos válidos, solo letras y espacios." required>
                            </div>

                            <div class="field-wrap">
                                <input class="field" type="tel" name="phone" placeholder="WhatsApp" value="{{ old('phone') }}" autocomplete="tel" inputmode="tel" minlength="7" maxlength="20" pattern="^[0-9+() -]{7,20}$" title="Escribe un número de teléfono válido. Usa solo números, espacios, +, guiones o paréntesis." required>
                            </div>

                            @if($checkoutFieldEnabled('email'))
                                <div class="field-wrap">
                                    <input class="field" type="email" name="email" placeholder="Correo{{ $checkoutFieldRequired('email') ? '' : ' (opcional)' }}" value="{{ old('email') }}" autocomplete="email" maxlength="120" title="Escribe un correo electrónico válido." {{ $checkoutRequired('email') }}>
                                    <small class="checkout-field-help">Útil para enviarte comprobantes o detalles del pedido.</small>
                                </div>
                            @endif

                            @if($checkoutFieldEnabled('document'))
                                <div class="field-wrap">
                                    <input class="field" type="text" name="document" placeholder="Cédula{{ $checkoutFieldRequired('document') ? '' : ' (opcional)' }}" value="{{ old('document') }}" autocomplete="off" inputmode="numeric" minlength="5" maxlength="20" pattern="^[0-9A-Za-z.-]{5,20}$" title="Escribe un documento válido, sin espacios ni símbolos especiales." {{ $checkoutRequired('document') }}>
                                </div>
                            @endif
                        </section>

                        @if($checkoutFieldEnabled('address') || $checkoutFieldEnabled('apartment') || $checkoutFieldEnabled('neighborhood') || $checkoutLocationEnabled || $hasLocalDelivery || $selectableShippingMethods->isNotEmpty() || $isReservationStore)
                        <section class="checkout-card">
                            <div class="checkout-section-head">
                                <span class="checkout-step-badge">2</span>
                                <div>
                                    <h2 class="section-title">{{ $isReservationStore ? 'Datos de la reserva' : 'Entrega' }}</h2>
                                    <p>{{ $isReservationStore ? 'Elige cuándo quieres agendar y agrega detalles importantes.' : 'Completa solo los datos necesarios para recibir tu compra.' }}</p>
                                </div>
                            </div>

                            @if($checkoutFieldEnabled('address'))
                                <div class="field-wrap">
                                    <input class="field" type="text" name="address" placeholder="Dirección{{ $checkoutFieldRequired('address') ? '' : ' (opcional)' }}" value="{{ old('address') }}" autocomplete="street-address" minlength="5" maxlength="160" pattern="^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ0-9#.,°º/ -]{5,160}$" title="Escribe una dirección válida." {{ $checkoutRequired('address') }}>
                                </div>
                            @endif

                            @if($checkoutFieldEnabled('apartment'))
                                <div class="field-wrap">
                                    <input class="field" type="text" name="apartment" placeholder="Casa, apartamento, referencia{{ $checkoutFieldRequired('apartment') ? '' : ' (opcional)' }}" value="{{ old('apartment') }}" autocomplete="address-line2" maxlength="120" pattern="^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ0-9#.,°º/ -]{0,120}$" title="Usa letras, números y referencias simples." {{ $checkoutRequired('apartment') }}>
                                </div>
                            @endif

                            @if($checkoutFieldEnabled('neighborhood'))
                                <div class="field-wrap">
                                    <input class="field" type="text" name="neighborhood" placeholder="Barrio{{ $checkoutFieldRequired('neighborhood') ? '' : ' (opcional)' }}" value="{{ old('neighborhood') }}" autocomplete="address-level3" maxlength="80" pattern="^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ0-9 .'-]{0,80}$" title="Escribe un barrio válido." {{ $checkoutRequired('neighborhood') }}>
                                </div>
                            @endif

                            @if($checkoutLocationEnabled)
                                @if($usesColombiaLocations)
                                    <div class="grid-two field-wrap">
                                        <select class="field" name="department_code" {{ $checkoutLocationRequired ? 'required' : '' }} data-department-select>
                                            <option value="">Departamento{{ $checkoutLocationRequired ? '' : ' (opcional)' }}</option>
                                            @foreach($colombiaDepartments as $department)
                                                <option value="{{ $department->department_code }}" @selected(old('department_code') === $department->department_code)>{{ $department->department_name }}</option>
                                            @endforeach
                                        </select>

                                        <select class="field" name="city_code" {{ $checkoutLocationRequired ? 'required' : '' }} data-city-select data-city-input disabled>
                                            <option value="">Ciudad / municipio{{ $checkoutLocationRequired ? '' : ' (opcional)' }}</option>
                                            @foreach($colombiaLocations as $location)
                                                <option
                                                    value="{{ $location->city_code }}"
                                                    data-department="{{ $location->department_code }}"
                                                    data-city-name="{{ $location->city_name }}"
                                                    @selected(old('city_code') === $location->city_code)
                                                >{{ $location->city_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @else
                                    <div class="grid-two field-wrap">
                                        <input class="field" type="text" name="city" placeholder="Ciudad{{ $checkoutLocationRequired ? '' : ' (opcional)' }}" value="{{ old('city') }}" autocomplete="address-level2" minlength="2" maxlength="80" pattern="^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ .'-]{2,80}$" title="Escribe una ciudad válida, solo letras y espacios." {{ $checkoutLocationRequired ? 'required' : '' }} data-city-input>
                                        <input class="field" type="text" name="region" placeholder="Provincia / Estado (opcional)" value="{{ old('region') }}" autocomplete="address-level1" maxlength="80" pattern="^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ .'-]{0,80}$" title="Escribe una región válida, solo letras y espacios.">
                                    </div>
                                @endif
                            @endif

                            @if($hasLocalDelivery)
                                <div class="field-wrap local-delivery-preview" data-local-delivery-preview>
                                    <div>
                                        <span data-local-delivery-label>Envío por ciudad</span>
                                        <small>Selecciona la ciudad para calcular el costo de envío.</small>
                                    </div>
                                    <strong data-local-delivery-price>Por calcular</strong>
                                </div>
                            @endif

                            @if($isReservationStore)
                                @php
                                    $scheduleSummary = $store?->reservationScheduleSummary();
                                @endphp

                                @if(trim((string) $store?->business_hours) !== '' || $scheduleSummary)
                                    <div class="field-wrap">
                                        <div class="flash-error" style="background:#f8fafc; color:#475569; border-color:#e2e8f0;">
                                            @if(trim((string) $store?->business_hours) !== '')
                                                Horario de atención:<br>{{ $store->business_hours }}
                                            @endif
                                            @if($scheduleSummary)
                                                @if(trim((string) $store?->business_hours) !== '')<br><br>@endif
                                                {!! nl2br(e($scheduleSummary)) !!}
                                            @endif
                                        </div>
                                    </div>
                                @endif

                                <div class="grid-two field-wrap">
                                    <input class="field" type="date" name="reservation_date" value="{{ old('reservation_date') }}" min="{{ now()->toDateString() }}" required>
                                    <input class="field" type="time" name="reservation_time" value="{{ old('reservation_time') }}" required>
                                </div>
                            @endif

                            @if($selectableShippingMethods->isNotEmpty())
                                <fieldset class="field-wrap shipping-fieldset">
                                    <legend class="checkout-field-label">Método de envío</legend>
                                    <div class="shipping-options">
                                        @foreach($selectableShippingMethods as $method)
                                            <label class="shipping-option">
                                                <input
                                                    type="radio"
                                                    name="shipping_method"
                                                    value="{{ $method['key'] }}"
                                                    data-shipping-option
                                                    data-shipping-cost="{{ $method['cost'] }}"
                                                    @checked((string) $selectedShippingKey === (string) $method['key'])
                                                    required
                                                >
                                                <span class="shipping-option-mark" aria-hidden="true"></span>
                                                <span class="shipping-option-copy">
                                                    <strong>{{ $method['name'] }}</strong>
                                                    <small>{{ ((float) $method['cost']) > 0 ? 'Costo de envío' : 'Sin costo adicional' }}</small>
                                                </span>
                                                <span class="shipping-option-price" data-shipping-price>
                                                    {{ ((float) $method['checkout_cost']) > 0 ? $store->formatMoney($method['checkout_cost']) : 'Gratis' }}
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </fieldset>
                            @endif
                        </section>
                        @endif

                        <section class="checkout-card">
                            <div class="checkout-section-head">
                                <span class="checkout-step-badge">3</span>
                                <div>
                                    <h2 class="section-title">Pago</h2>
                                    <p>Elige cómo quieres completar tu compra.</p>
                                </div>
                            </div>

                            @if($checkoutFieldEnabled('notes'))
                                <div class="field-wrap">
                                    <textarea class="textarea" name="notes" maxlength="500" placeholder="{{ $isRestaurant ? 'Instrucciones del pedido' : ($isReservationStore ? 'Fecha, hora o detalles de la reserva' : 'Notas del pedido') }}{{ $checkoutFieldRequired('notes') ? '' : ' (opcional)' }}" {{ $checkoutRequired('notes') }}>{{ old('notes') }}</textarea>
                                </div>
                            @endif

                            @if($store?->allowsDiscountCoupons())
                                <details class="checkout-coupon field-wrap" {{ old('discount_code', $discount['code'] ?? '') ? 'open' : '' }}>
                                    <summary>¿Tienes un cupón?</summary>
                                    <div class="checkout-coupon-body">
                                        <label class="checkout-field-label" for="discountCode">Cupón de descuento</label>
                                        <div class="checkout-coupon-row">
                                            <input class="field" id="discountCode" type="text" name="discount_code" value="{{ old('discount_code', $discount['code'] ?? '') }}" placeholder="Código de descuento" maxlength="60" pattern="^[A-Za-z0-9_-]{1,60}$" title="El cupón solo puede tener letras, números, guion o guion bajo." data-discount-code>
                                            <button type="button" data-discount-apply>Aplicar</button>
                                        </div>
                                        <p class="checkout-coupon-message" data-discount-message>{{ $discountAmount > 0 ? 'Cupón aplicado.' : '' }}</p>
                                    </div>
                                </details>
                            @endif

                            @include('storefront.partials.checkout-terms', ['store' => $store, 'mode' => $isTechnologyStore ? 'technology' : 'default'])

                            <div class="checkout-payment-options" data-payment-options>
                                @if($whatsappAvailable)
                                    <label class="checkout-payment-option">
                                        <input
                                            type="radio"
                                            name="checkout_payment_choice"
                                            value="whatsapp"
                                            data-payment-choice
                                            data-payment-action="{{ route('cart.whatsapp', ['store' => $store?->slug]) }}"
                                            data-payment-label="{{ $whatsappPaymentLabel }}"
                                            checked
                                        >
                                        <span class="checkout-payment-mark checkout-payment-mark--whatsapp" aria-hidden="true">
                                            <img src="{{ asset('images/icons/payment-whatsapp.svg') }}" alt="">
                                        </span>
                                        <span class="checkout-payment-copy">
                                            <strong>WhatsApp</strong>
                                            <span class="checkout-payment-methods">Coordina pago manual: efectivo, transferencia, Nequi o Daviplata según la tienda.</span>
                                        </span>
                                    </label>
                                @endif

                                @if($mercadoPagoAvailable)
                                    <label class="checkout-payment-option">
                                        <input
                                            type="radio"
                                            name="checkout_payment_choice"
                                            value="mercadopago"
                                            data-payment-choice
                                            data-payment-action="{{ route('cart.mercadopago', ['store' => $store?->slug]) }}"
                                            data-payment-label="Pagar con Mercado Pago"
                                            @checked(! $whatsappAvailable)
                                        >
                                        <span class="checkout-payment-mark checkout-payment-mark--mp" aria-hidden="true">
                                            <img src="{{ asset('images/icons/payment-mercadopago.svg') }}" alt="">
                                        </span>
                                        <span class="checkout-payment-copy">
                                            <strong>Mercado Pago</strong>
                                            <span class="checkout-payment-methods">Tarjetas, PSE y cuenta Mercado Pago según disponibilidad.</span>
                                        </span>
                                    </label>
                                @endif

                                @if($wompiAvailable ?? false)
                                    <label class="checkout-payment-option">
                                        <input
                                            type="radio"
                                            name="checkout_payment_choice"
                                            value="wompi"
                                            data-payment-choice
                                            data-payment-action="{{ route('cart.wompi', ['store' => $store?->slug]) }}"
                                            data-payment-label="Pagar con Wompi"
                                            @checked(! $whatsappAvailable && ! $mercadoPagoAvailable)
                                        >
                                        <span class="checkout-payment-mark checkout-payment-mark--wompi" aria-hidden="true">
                                            <img src="{{ asset('images/icons/payment-wompi.svg') }}" alt="">
                                        </span>
                                        <span class="checkout-payment-copy">
                                            <strong>Wompi</strong>
                                            <span class="checkout-payment-methods">Tarjetas, PSE y billeteras disponibles en Wompi.</span>
                                        </span>
                                    </label>
                                @endif

                                @if($addiAvailable)
                                    <label class="checkout-payment-option">
                                        <input
                                            type="radio"
                                            name="checkout_payment_choice"
                                            value="addi"
                                            data-payment-choice
                                            data-payment-action="{{ route('cart.addi', ['store' => $store?->slug]) }}"
                                            data-payment-label="Pagar con Addi"
                                            @checked(! $whatsappAvailable && ! $mercadoPagoAvailable && ! $wompiAvailable)
                                        >
                                        <span class="checkout-payment-mark" style="color:#f97316;font-weight:900" aria-hidden="true">addi</span>
                                        <span class="checkout-payment-copy">
                                            <strong>Addi</strong>
                                            <span class="checkout-payment-methods">Solicita financiación y paga tu compra a cuotas.</span>
                                        </span>
                                    </label>
                                @endif

                                @if($hasPaymentOptions)
                                    <button class="primary-btn" type="submit" data-payment-submit>
                                        <span>{{ $isTechnologyStore ? 'Confirmar pedido' : $defaultPaymentLabel }}</span>
                                    </button>
                                @else
                                    <p class="checkout-payment-empty">Esta tienda no tiene métodos de pago activos por el momento.</p>
                                @endif
                            </div>
                        </section>
                    </form>
                </div>
            </main>

            <aside class="checkout-side">
                @if($isSingleProductLandingCheckout)
                    <div class="landing-checkout-summary-head">
                        <span>Resumen del pedido</span>
                        <strong>{{ $cartCount }} {{ $cartCount === 1 ? $itemLabel : $itemsLabel }}</strong>
                    </div>
                @elseif($isTechnologyStore)
                    <div class="tech-checkout-summary-head">
                        <h2>Resumen del pedido</h2>
                        <a href="{{ route('cart.index', ['store' => $store?->slug]) }}">Editar carrito</a>
                    </div>
                @endif

                @if ($store && ! $isRestaurant)
                    <div class="cart-store-card">
                        <div class="cart-store-brand">
                            <div class="cart-store-logo-wrap">
                                @if ($store->logo_image)
                                    <img src="{{ asset('storage/' . $store->logo_image) }}" alt="{{ $store->name }}" class="cart-store-logo">
                                @else
                                    <div class="cart-store-logo-fallback">{{ strtoupper(substr($store->name ?? 'T', 0, 1)) }}</div>
                                @endif
                            </div>

                            <div>
                                <div class="cart-store-label">{{ $isReservationStore ? 'Reservas' : 'Tienda' }}</div>
                                <div class="cart-store-name">{{ $store->name }}</div>
                            </div>
                        </div>
                    </div>
                @endif

                @foreach ($cart as $productId => $item)
                    <div class="cart-item" data-cart-item="{{ $productId }}">
                        <div class="cart-thumb-wrap">
                            @if (!empty($item['image']))
                                <img
                                    src="{{ asset('storage/' . $item['image']) }}"
                                    alt="{{ $item['name'] }}"
                                    onerror="this.hidden=true; this.nextElementSibling.hidden=false;"
                                >
                                <span class="fallback-thumb" hidden>{{ strtoupper(substr((string) ($item['name'] ?? 'P'), 0, 1)) }}</span>
                            @else
                                <span class="fallback-thumb">{{ strtoupper(substr((string) ($item['name'] ?? 'P'), 0, 1)) }}</span>
                            @endif
                            <span class="qty-badge" data-role="quantity-badge">{{ $item['quantity'] }}</span>
                        </div>

                        <div>
                            <div class="item-title">{{ $item['name'] }}</div>
                            <div class="item-meta">{{ $store->name ?? ($isRestaurant ? 'Restaurante' : ($isReservationStore ? 'Reservas' : 'Tienda')) }}</div>
                            @if (!empty($item['size']) || !empty($item['color']))
                                <div class="item-meta">
                                    @if (!empty($item['size']))
                                        Talla: {{ $item['size'] }}
                                    @endif
                                    @if (!empty($item['size']) && !empty($item['color']))
                                        /
                                    @endif
                                    @if (!empty($item['color']))
                                        Color: {{ $item['color'] }}
                                    @endif
                                </div>
                            @endif
                            <div class="item-actions">
                                <div class="qty-control">
                                    <button type="button" class="qty-btn" data-action="decrease" data-product-id="{{ $productId }}">-</button>
                                    <span class="qty-value" data-role="quantity">{{ $item['quantity'] }}</span>
                                    <button type="button" class="qty-btn" data-action="increase" data-product-id="{{ $productId }}">+</button>
                                </div>
                                <button type="button" class="remove-btn" data-action="remove" data-product-id="{{ $productId }}">Eliminar</button>
                            </div>
                        </div>

                        <div class="item-price" data-role="item-total">{{ $store->formatMoney($item['price'] * $item['quantity']) }}</div>
                    </div>
                @endforeach

                <div class="summary">
                    <div class="summary-actions">
                        <button type="button" class="clear-cart-btn" id="clearCartButton">Vaciar {{ $cartLabel }}</button>
                    </div>

                    <div class="summary-total">
                        <div class="summary-total-label">{{ $hasShippingCost || $store?->allowsDiscountCoupons() ? 'Subtotal' : 'Total' }}</div>
                        <div class="summary-total-price">
                            <small>{{ $currencyCode }}</small>
                            <strong data-role="total">{{ $store->formatMoney($total) }}</strong>
                        </div>
                    </div>

                    <div class="summary-line {{ $discountAmount > 0 ? '' : 'is-hidden' }}" data-discount-row>
                        <span>Descuento <small data-discount-code-label>{{ $discount['code'] ?? '' }}</small></span>
                        <strong data-role="discount-total">- {{ $store->formatMoney($discountAmount) }}</strong>
                    </div>

                    @if($hasShippingCost)
                        <div class="summary-line">
                            <span>Envío</span>
                            <strong data-role="shipping-total">{{ $hasLocalDelivery && ! $hasSelectedDeliveryCity ? 'Por calcular' : ($shippingCost > 0 ? $store->formatMoney($shippingCost) : 'Gratis') }}</strong>
                        </div>

                        <div class="summary-total summary-total--grand">
                            <div class="summary-total-label">Total</div>
                            <div class="summary-total-price">
                                <small>{{ $currencyCode }}</small>
                                <strong data-role="grand-total">{{ $store->formatMoney($checkoutTotal) }}</strong>
                            </div>
                        </div>
                    @elseif($store?->allowsDiscountCoupons())
                        <div class="summary-total summary-total--grand">
                            <div class="summary-total-label">Total</div>
                            <div class="summary-total-price">
                                <small>{{ $currencyCode }}</small>
                                <strong data-role="grand-total">{{ $store->formatMoney($checkoutTotal) }}</strong>
                            </div>
                        </div>
                    @endif
                </div>
            </aside>
        </div>
        <div class="checkout-mobile-bar" aria-label="Resumen de compra">
            <div>
                <span>Total</span>
                <strong data-role="grand-total">{{ $store->formatMoney($checkoutTotal) }}</strong>
            </div>
            <button type="submit" form="checkoutForm" {{ ($isSingleProductLandingCheckout || $isTechnologyStore) ? 'data-payment-submit' : '' }}>
                <span>{{ $isSingleProductLandingCheckout ? 'Pagar ahora' : ($isRestaurant ? 'Enviar' : ($isReservationStore ? 'Reservar' : 'Finalizar')) }}</span>
            </button>
        </div>
        @endif
        </main>
    @endif

    @if($isTechnologyStore && $store && ! $isSingleProductLandingCheckout)
        @include('storefront.partials.footer-minimal-grid')
    @endif

    @if($isFashionStore && $store && ! $isSingleProductLandingCheckout)
        @include('storefront.partials.footer-fashion')
    @endif

    <div class="cart-feedback" id="cartFeedback" aria-live="polite"></div>

    @if(! empty($cart))
        @include('storefront.partials.meta-pixel-event', [
            'event' => 'InitiateCheckout',
            'payload' => $metaCheckoutPayload,
            'eventKey' => $metaCheckoutEventKey,
        ])
        <script>
            window.vendlyCheckoutMetaPixelPayload = @js($metaCheckoutPayload);
        </script>
    @endif

    <script src="{{ asset('js/cart-checkout.js') }}?v={{ filemtime(public_path('js/cart-checkout.js')) }}" defer></script>
</body>
</html>
