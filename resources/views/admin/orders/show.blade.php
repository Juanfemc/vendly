@extends('layouts.admin')

@section('content')
@php
    $statusOrder = ['pendiente', 'pagado', 'enviado'];
    $currentStatus = $order->status;
    $isReturned = $currentStatus === 'devuelto';
    $currentIndex = array_search($currentStatus, $statusOrder, true);
    $currentIndex = $currentIndex === false ? 0 : $currentIndex;
    $paymentStatus = $order->payment_status ?: \App\Models\Order::PAYMENT_STATUS_NOT_REQUIRED;
    $paymentConfirmed = $paymentStatus === \App\Models\Order::PAYMENT_STATUS_APPROVED;
    $shippingSent = $currentStatus === 'enviado';
    $statusClass = match ($currentStatus) {
        'pagado' => 'is-success',
        'enviado' => 'is-info',
        'devuelto' => 'is-danger',
        default => 'is-warning',
    };
@endphp

<div class="header order-detail-header">
    <div>
        <a href="{{ url('/admin/orders') }}" class="order-detail-back">← Volver a pedidos</a>
        <h2>Pedido #{{ $order->id }}</h2>
        <p class="vendly-page-subtitle">Detalle del pedido, entrega y estado actual.</p>
    </div>
    <span class="vendly-status {{ $statusClass }}">{{ $order->statusLabel() }}</span>
</div>

@if (session('success'))
    <div class="flash success">{{ session('success') }}</div>
@endif

<div class="order-detail-layout">
    <main class="order-detail-main">
        <section class="order-detail-panel order-tracking-panel">
            <div class="order-detail-panel__head">
                <div>
                    <h3>Seguimiento del pedido</h3>
                    <p>Consulta en qué etapa se encuentra la compra.</p>
                </div>
                <span class="order-detail-date">{{ $order->created_at?->format('d M Y, H:i') }}</span>
            </div>

            @if($isReturned)
                <div class="order-alert order-alert--danger">
                    <strong>Pedido devuelto</strong>
                    <span>Este pedido fue marcado como devuelto y ya no continúa en la ruta de entrega.</span>
                </div>
            @else
                <ol class="order-timeline">
                    @foreach([
                        ['key' => 'pendiente', 'label' => 'Pedido recibido', 'description' => 'La compra fue registrada.', 'complete' => $currentStatus !== 'pendiente'],
                        ['key' => 'pagado', 'label' => 'Pago confirmado', 'description' => $paymentConfirmed ? 'El pago está confirmado.' : 'Esperando confirmación del pago.', 'complete' => $paymentConfirmed],
                        ['key' => 'enviado', 'label' => 'En camino', 'description' => $shippingSent ? 'El pedido fue despachado.' : 'Aún no ha sido despachado.', 'complete' => $shippingSent],
                    ] as $stepIndex => $step)
                        @php
                            $isComplete = $step['complete'] && ! ($step['key'] === 'enviado' && ! $shippingSent);
                            $isActive = ($step['key'] === 'pendiente' && ! $paymentConfirmed && ! $shippingSent)
                                || ($step['key'] === 'pagado' && $paymentConfirmed && ! $shippingSent)
                                || ($step['key'] === 'enviado' && $shippingSent);
                        @endphp
                        <li class="order-timeline__step {{ $isActive ? 'is-active' : '' }} {{ $isComplete ? 'is-complete' : '' }}">
                            <span class="order-timeline__marker">{{ $isComplete ? '✓' : $stepIndex + 1 }}</span>
                            <span class="order-timeline__content">
                                <strong>{{ $step['label'] }}</strong>
                                <small>{{ $isActive ? 'Estado actual · ' : '' }}{{ $step['description'] }}</small>
                            </span>
                        </li>
                    @endforeach
                </ol>
            @endif

            <div class="order-shipping-summary">
                <div>
                    <span class="order-detail-eyebrow">Método de envío</span>
                    <strong>{{ $order->shipping_method ?: 'Sin método de envío' }}</strong>
                </div>
                <div>
                    <span class="order-detail-eyebrow">Costo de envío</span>
                    <strong>{{ (float) ($order->shipping_cost ?? 0) > 0 ? $order->formatMoney($order->shipping_cost) : ($order->shipping_method ? 'Gratis' : 'No aplica') }}</strong>
                </div>
                <div class="order-shipping-pending">
                    <span class="order-detail-eyebrow">Guía y transportadora</span>
                    @if($order->tracking_number || $order->shipping_carrier)
                        <strong>{{ $order->shipping_carrier ?: 'Transportadora sin nombre' }}</strong>
                        <small>
                            Guía: {{ $order->tracking_number ?: 'Sin número' }}
                            @if($order->shipped_at) · {{ $order->shipped_at->format('d M Y, H:i') }} @endif
                                @if($order->tracking_url)
                                    · <a href="{{ $order->tracking_url }}" target="_blank" rel="noopener noreferrer" class="order-tracking-link">Rastrear envío</a>
                                @endif
                        </small>
                    @else
                        <strong>Aún no registradas</strong>
                        <small>Agrega estos datos cuando el pedido sea despachado.</small>
                    @endif
                </div>
            </div>

            @if(\App\Models\Order::supportsShippingTrackingColumns())
                <form method="POST" action="{{ route('admin.orders.shipping.update', $order) }}" class="order-shipping-form">
                    @csrf
                    @method('PATCH')
                    <div class="order-shipping-form__head">
                        <div>
                            <strong>Información de rastreo</strong>
                            <small>Guarda la guía para que el equipo pueda consultar el envío.</small>
                        </div>
                    </div>
                    <div class="order-shipping-form__grid">
                        <label class="field-label">Transportadora<input type="text" name="shipping_carrier" value="{{ old('shipping_carrier', $order->shipping_carrier) }}" maxlength="120" placeholder="Ej. Servientrega"></label>
                        <label class="field-label">Número de guía<input type="text" name="tracking_number" value="{{ old('tracking_number', $order->tracking_number) }}" maxlength="120" placeholder="Ej. 123456789"></label>
                        <label class="field-label order-shipping-form__url">URL de rastreo (opcional)<input type="url" name="tracking_url" value="{{ old('tracking_url', $order->tracking_url) }}" maxlength="2048" placeholder="https://..."></label>
                    </div>
                    <button type="submit" class="btn">Guardar envío</button>
                </form>
            @endif
        </section>

        <section class="order-detail-panel">
            <div class="order-detail-panel__head">
                <div>
                    <h3>Productos</h3>
                    <p>{{ $order->items->sum('quantity') }} unidad(es) en este pedido.</p>
                </div>
            </div>
            <div class="order-products-list">
                @forelse($order->items as $item)
                    <article class="order-product-row">
                        <div class="order-product-thumb">
                            @if($item->product?->image)
                                <img src="{{ asset('storage/' . $item->product->image) }}" alt="{{ $item->displayName() }}">
                            @else
                                <span aria-hidden="true">▧</span>
                            @endif
                        </div>
                        <div class="order-product-info">
                            <strong>{{ $item->displayName() }}</strong>
                            <small>
                                Estado del pedido: {{ $order->statusLabel() }} · Cantidad: {{ $item->quantity }}
                                @if($item->size) · Talla: {{ $item->size }} @endif
                                @if($item->color) · Color: {{ $item->color }} @endif
                            </small>
                        </div>
                        <strong>{{ $order->formatMoney((float) $item->price * (int) $item->quantity) }}</strong>
                    </article>
                @empty
                    <div class="order-empty-state">Este pedido no tiene productos asociados.</div>
                @endforelse
            </div>
        </section>

        @if(\App\Models\Order::supportsStatusHistoryTable() && $order->statusHistories->isNotEmpty())
            <section class="order-detail-panel">
                <div class="order-detail-panel__head">
                    <div>
                        <h3>Historial de cambios</h3>
                        <p>Últimas actualizaciones del pedido y del pago.</p>
                    </div>
                </div>
                <ol class="order-history-list">
                    @foreach($order->statusHistories->take(8) as $history)
                        <li>
                            <span class="order-history-dot" aria-hidden="true"></span>
                            <div>
                                <strong>{{ \App\Models\Order::STATUSES[$history->status] ?? ucfirst($history->status) }}</strong>
                                <small>{{ \App\Models\Order::PAYMENT_STATUS_LABELS[$history->payment_status] ?? ucfirst((string) $history->payment_status) }} · {{ $history->created_at?->format('d M Y, H:i') }}</small>
                                @if($history->note)<small>{{ $history->note }}</small>@endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif
    </main>

    <aside class="order-detail-side">
        <section class="order-detail-panel">
            <h3>Cliente y entrega</h3>
            <div class="order-info-list">
                <div><span>Cliente</span><strong>{{ $order->customer_name ?: 'Sin nombre' }}</strong></div>
                <div><span>Teléfono</span><strong>{{ $order->customer_phone ?: 'Sin teléfono' }}</strong></div>
                <div><span>Dirección</span><strong>{{ $order->customer_address ?: 'Sin dirección' }}</strong></div>
                <div><span>Ciudad</span><strong>{{ $order->customer_city ?: 'Sin ciudad' }}</strong></div>
                @if($order->customer_neighborhood)
                    <div><span>Barrio</span><strong>{{ $order->customer_neighborhood }}</strong></div>
                @endif
            </div>
        </section>

        <section class="order-detail-panel">
            <h3>Resumen de pago</h3>
            <div class="order-info-list">
                <div><span>Estado del pago</span><strong>{{ $order->paymentStatusLabel() }}</strong></div>
                <div><span>Método</span><strong>{{ $order->paymentMethodLabel() }}</strong></div>
                @if($order->discount_code && (float) $order->discount_amount > 0)
                    <div><span>Cupón</span><strong>{{ $order->discount_code }} (-{{ $order->formatMoney($order->discount_amount) }})</strong></div>
                @endif
                <div class="order-total-row"><span>Total</span><strong>{{ $order->formatMoney($order->total) }}</strong></div>
            </div>
        </section>

        @if($order->notes)
            <section class="order-detail-panel">
                <h3>Notas del cliente</h3>
                <p class="order-note">{{ $order->notes }}</p>
            </section>
        @endif

        <a href="{{ url('/admin/orders') }}" class="btn btn-secondary order-detail-full-button">Volver a pedidos</a>
    </aside>
</div>
@endsection
