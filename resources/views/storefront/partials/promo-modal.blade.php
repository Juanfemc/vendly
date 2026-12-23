@if(\App\Models\Store::supportsPromoModalColumns()
    && $store->promo_modal_enabled
    && filled($store->promo_modal_image))
    @php
        $promoModalKey = 'vendly-promo-modal-' . $store->id . '-' . ($store->updated_at?->timestamp ?? 'current');
        $promoModalImage = asset('storage/' . $store->promo_modal_image);
        $promoModalLink = trim((string) ($store->promo_modal_link ?? ''));
    @endphp
    <div
        class="store-promo-modal"
        data-promo-modal
        data-promo-modal-key="{{ $promoModalKey }}"
        data-promo-modal-frequency="{{ $store->promo_modal_frequency ?: 'session' }}"
        hidden
    >
        <div class="store-promo-modal__backdrop" data-promo-modal-close></div>
        <section class="store-promo-modal__dialog" role="dialog" aria-modal="true" aria-label="Promoción de la tienda" tabindex="-1">
            <button type="button" class="store-promo-modal__close" data-promo-modal-close aria-label="Cerrar promoción">&times;</button>
            @if($promoModalLink !== '')
                <a href="{{ $promoModalLink }}" class="store-promo-modal__image-link" data-promo-modal-link>
                    <img src="{{ $promoModalImage }}" alt="Promoción de {{ $store->name }}" class="store-promo-modal__image">
                </a>
            @else
                <img src="{{ $promoModalImage }}" alt="Promoción de {{ $store->name }}" class="store-promo-modal__image">
            @endif
        </section>
    </div>
@endif
