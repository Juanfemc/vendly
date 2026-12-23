<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesStoreProfile;
use App\Models\Store;
use Illuminate\Foundation\Http\FormRequest;

class StoreSettingsRequest extends FormRequest
{
    use ValidatesStoreProfile;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $store = $this->user()?->store ?? $this->user()?->stores()->first();

        $normalized = [
            'business_type' => $store?->business_type ?: 'store',
            'subdomain' => Store::normalizeSubdomain($this->input('subdomain')),
        ];

        if ($this->exists('custom_domain')) {
            $normalized['custom_domain'] = Store::normalizeCustomDomain($this->input('custom_domain'));
        }

        $this->merge($normalized);
    }

    public function rules(): array
    {
        return $this->storeProfileRules();
    }

    public function settingsData(): array
    {
        $data = $this->storeProfileData([
            'name',
            'business_type',
            'currency_code',
            'subdomain',
            'custom_domain',
            'promo_modal_enabled',
            'promo_modal_link',
            'promo_modal_frequency',
            'whatsapp',
            'location',
            'business_hours',
            'announcement_items',
            'free_shipping_minimum',
            'global_discount_enabled',
            'global_discount_type',
            'global_discount_value',
            'global_discount_label',
            'shipping_methods',
            'show_shipping_options_at_checkout_start',
            'checkout_fields',
            'local_delivery_area',
            'local_delivery_city_code',
            'local_delivery_cost',
            'outside_delivery_cost',
            'reservation_available_days',
            'reservation_time_start',
            'reservation_time_end',
            'shop_copy',
            'mission',
            'vision',
            'brand_color',
            'background_color',
            'text_color',
            'font_family',
            'responsive_product_columns',
            'color_variant_display',
            'show_fashion_delivery_times',
            'show_fashion_size_filter',
            'show_hero_products_action',
            'show_hero_overlay',
            'hero_overlay_eyebrow',
            'hero_overlay_title',
            'hero_overlay_subtitle',
            'hero_overlay_button_text',
            'hero_overlay_button_url',
            'instagram_url',
            'facebook_url',
            'tiktok_url',
            'meta_pixel_id',
            'require_terms_acceptance',
            'terms_title',
            'terms_content',
            'terms_url',
            'terms_version',
        ]);

        if (! Store::supportsCurrencyColumn()) {
            unset($data['currency_code']);
        }

        return $data;
    }
}
