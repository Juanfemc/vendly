<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRequest;
use App\Http\Requests\StoreConfigurationRequest;
use App\Http\Requests\StoreMetaPixelRequest;
use App\Http\Requests\StoreTikTokPixelRequest;
use App\Http\Requests\StoreSettingsRequest;
use App\Http\Requests\StoreWithUserRequest;
use App\Models\ColombiaLocation;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Services\AdminUpdateService;
use App\Services\AiCreditService;
use App\Services\CustomerFollowupScheduler;
use App\Services\StoreFileService;
use App\Services\StorefrontUrlService;
use App\Services\VendlyMeasurementService;
use App\Support\VendlyMetaPixelEvents;
use Illuminate\Http\RedirectResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class StoreController extends Controller
{
    public function __construct(
        private StoreFileService $storeFileService,
        private AdminUpdateService $adminUpdateService,
        private AiCreditService $aiCreditService,
        private CustomerFollowupScheduler $customerFollowups,
        private StorefrontUrlService $storefrontUrls,
    ) {
    }

    public function index(Request $request)
    {
        $this->authorize('create', Store::class);

        $storeStatus = $this->normalizeStoreStatus($request->query('store_status'));
        $storeSearch = trim((string) $request->query('q', ''));
        $storeFilterOptions = $this->storeStatusLabels();
        $storesQuery = Store::with(['user', 'creatorAdmin'])->latest();

        $this->applyStoreStatusFilter($storesQuery, $storeStatus);
        $this->applyStoreSearch($storesQuery, $storeSearch);

        $stores = $storesQuery->get();
        $storesCount = $stores->count();

        return view('admin.stores.index', compact('stores', 'storeStatus', 'storeSearch', 'storeFilterOptions', 'storesCount'));
    }

    public function create()
    {
        $this->authorize('create', Store::class);

        $users = User::where('role', 'store')
            ->whereDoesntHave('store')
            ->orderBy('name')
            ->get();

        return view('admin.stores.create', compact('users'));
    }

    public function createWithUser()
    {
        $this->authorize('create', Store::class);

        return view('admin.stores.create-with-user');
    }

    public function visits()
    {
        if (! Schema::hasColumn('stores', 'views_count')) {
            $stores = new LengthAwarePaginator([], 0, 10);

            return view('admin.stores.visits', [
                'stores' => $stores,
                'totalVisits' => 0,
                'needsMigration' => true,
            ]);
        }

        if (! auth()->user()?->isAdmin()) {
            $store = auth()->user()?->store ?? auth()->user()?->stores()->first();

            abort_if(! $store, 404);
            abort_unless($store->allowsVisitStats(), 403);

            $stores = new LengthAwarePaginator(collect([$store]), 1, 10);

            return view('admin.stores.visits', [
                'stores' => $stores,
                'totalVisits' => (int) ($store->views_count ?? 0),
                'needsMigration' => false,
                'selectedStore' => $store,
            ]);
        }

        $this->authorize('create', Store::class);

        $stores = Store::with('user')
            ->where('views_count', '>', 0)
            ->orderByDesc('views_count')
            ->orderBy('name')
            ->paginate(10);
        $totalVisits = (int) Store::where('views_count', '>', 0)->sum('views_count');

        return view('admin.stores.visits', [
            'stores' => $stores,
            'totalVisits' => $totalVisits,
            'needsMigration' => false,
        ]);
    }

    public function store(StoreRequest $request)
    {
        $this->authorize('create', Store::class);

        $store = Store::create(array_merge($request->storeData(), $this->storeFileService->storeUploadedImages($request), [
            'created_by_admin_id' => auth()->id(),
        ]));

        $this->adminUpdateService->record(
            'Tienda creada',
            $store->name,
            'tienda',
            route('admin.stores.edit', $store)
        );

        $this->scheduleSubscriptionReminders($store);

        return redirect('/admin/stores')->with('success', 'Tienda creada.');
    }

    public function storeWithUser(StoreWithUserRequest $request): RedirectResponse
    {
        $this->authorize('create', Store::class);

        [$user, $store] = DB::transaction(function () use ($request) {
            $user = User::create([
                ...$request->userData(),
                'password' => Hash::make($request->validated('password')),
                ...$this->activePeriodData($request),
            ]);

            $store = Store::create(array_merge($request->storeData(), $this->storeFileService->storeUploadedImages($request), [
                'user_id' => $user->id,
                'created_by_admin_id' => auth()->id(),
            ]));

            return [$user, $store];
        });

        $this->adminUpdateService->record(
            'Cliente y tienda creados',
            $user->name . ' / ' . $store->name,
            'tienda',
            route('admin.stores.edit', $store)
        );

        $this->scheduleSubscriptionReminders($store);

        return redirect()
            ->route('admin.stores.edit', $store)
            ->with('success', 'Cliente y tienda creados correctamente.');
    }

    public function edit(Store $store)
    {
        $this->authorize('update', $store);

        $users = User::where('role', 'store')
            ->where(function ($query) use ($store) {
                $query
                    ->whereDoesntHave('store')
                    ->orWhere('id', $store->user_id);
            })
            ->orderBy('name')
            ->get();

        return view('admin.stores.edit', compact('store', 'users'));
    }

    public function update(StoreRequest $request, Store $store)
    {
        $this->authorize('update', $store);

        $storeData = $request->storeData();
        $requestedPlan = $storeData['plan'] ?? $store->plan;

        if (! $this->storeCanUsePlan($store, $requestedPlan)) {
            return back()
                ->withInput()
                ->with('error', 'Esta tienda tiene mas productos que los permitidos por el plan ' . Store::planOptions()[$requestedPlan] . '.');
        }

        $store->update($this->storeFileService->replaceUploadedImages($store, $request, $storeData));
        $this->enforcePlanLimits($store);

        $this->adminUpdateService->record(
            'Tienda actualizada',
            $store->name,
            'tienda',
            route('admin.stores.edit', $store)
        );

        $this->scheduleSubscriptionReminders($store->refresh());

        return redirect('/admin/stores')->with('success', 'Tienda actualizada.');
    }

    public function destroy(Store $store)
    {
        $this->authorize('update', $store);

        $this->storeFileService->deleteStoreFiles($store);

        $storeName = $store->name;
        $store->delete();

        $this->adminUpdateService->record('Tienda eliminada', $storeName, 'tienda');

        return redirect('/admin/stores')->with('success', 'Tienda eliminada.');
    }

    public function addAiCredits(Request $request, Store $store): RedirectResponse
    {
        $this->authorize('update', $store);
        abort_unless(auth()->user()?->isAdmin(), 403);
        abort_unless($store->allowsAiContent(), 403);

        $validated = $request->validate([
            'package_key' => ['required', 'string', Rule::in(array_keys(AiCreditService::PACKAGES))],
        ]);

        $transaction = $this->aiCreditService->addPackage($store, $validated['package_key'], auth()->id());

        $this->adminUpdateService->record(
            'Creditos IA agregados',
            $store->name . ' recibio ' . number_format($transaction->amount, 0, ',', '.') . ' creditos IA',
            'tienda',
            route('admin.stores.edit', $store)
        );

        return back()->with('success', 'Creditos IA agregados a ' . $store->name . '.');
    }

    public function activateSubscription(Request $request, Store $store): RedirectResponse
    {
        $this->authorize('update', $store);
        abort_unless(auth()->user()?->isAdmin(), 403);

        $validated = $request->validate([
            'duration_days' => ['required', 'integer', Rule::in(collect(config('plans.cycles'))->pluck('days')->all())],
            'plan' => ['nullable', Rule::in(array_keys(Store::planOptions()))],
        ]);

        $requestedPlan = $validated['plan'] ?? $store->plan ?? Store::PLAN_PRO;

        if (! $this->storeCanUsePlan($store, $requestedPlan)) {
            return back()
                ->with('error', 'Esta tienda tiene mas productos que los permitidos por el plan ' . Store::planOptions()[$requestedPlan] . '.');
        }

        $store->activateSubscription((int) $validated['duration_days'], $requestedPlan);
        $store = $store->refresh();
        $this->enforcePlanLimits($store);
        $store = $store->refresh();

        $this->scheduleSubscriptionReminders($store);

        $this->adminUpdateService->record(
            'Suscripcion activada',
            $store->name . ' quedo activa por ' . (int) $validated['duration_days'] . ' dia(s)',
            'tienda',
            route('admin.stores.edit', $store)
        );

        return back()->with('success', 'Suscripcion activada para ' . $store->name . '.');
    }

    public function settings()
    {
        $store = auth()->user()?->store ?? auth()->user()?->stores()->first();

        abort_if(! $store, 404);
        $this->authorize('update', $store);

        $colombiaLocations = ColombiaLocation::citiesForSelect();
        $storeUrl = $this->storefrontUrls->publicHome($store);

        return view('admin.stores.settings', compact('store', 'colombiaLocations', 'storeUrl'));
    }

    public function updateSettings(StoreSettingsRequest $request)
    {
        $store = auth()->user()?->store ?? auth()->user()?->stores()->first();

        abort_if(! $store, 404);
        $this->authorize('update', $store);

        $newCurrency = strtoupper((string) $request->input('currency_code', $store->currencyCode()));

        if ($newCurrency !== $store->currencyCode()
            && $store->products()->exists()
        ) {
            return back()
                ->withInput()
                ->withErrors([
                    'currency_code' => 'No puedes cambiar la moneda después de crear productos. Ajusta los precios o crea una nueva tienda para evitar vender con valores interpretados en otra moneda.',
                ]);
        }

        $store->update($this->storeFileService->replaceUploadedImages($store, $request, $request->settingsData()));
        $this->enforcePlanLimits($store);
        $store = $store->refresh();

        $this->adminUpdateService->record(
            'Configuracion de tienda actualizada',
            $store->name,
            'tienda',
            route('admin.stores.edit', $store)
        );

        $metaEvents = [];

        if (VendlyMetaPixelEvents::shouldTrackForUser(auth()->user(), $store)) {
            $metaEvents = VendlyMetaPixelEvents::eventsWithHighIntent($store, []);
            app(VendlyMeasurementService::class)->highIntent($store);
        }

        return redirect('/admin/store-settings')
            ->with('meta_pixel_events', $metaEvents)
            ->with('success', 'Configuración de tienda actualizada.');
    }

    public function shippingMethods()
    {
        $store = auth()->user()?->store ?? auth()->user()?->stores()->first();

        abort_if(! $store, 404);
        $this->authorize('update', $store);

        return view('admin.stores.shipping-methods', [
            'store' => $store,
            'colombiaLocations' => ColombiaLocation::citiesForSelect(),
            'shippingMethods' => old('shipping_methods', $store->shipping_methods ?? []),
            'showFashionDeliveryTimes' => (bool) old('show_fashion_delivery_times', $store->showsFashionDeliveryTimes()),
        ]);
    }

    public function updateShippingMethods(Request $request): RedirectResponse
    {
        $store = auth()->user()?->store ?? auth()->user()?->stores()->first();

        abort_if(! $store, 404);
        $this->authorize('update', $store);

        if (! $store->allowsShippingMethods()) {
            return back()->with('error', 'Actualiza tu plan para configurar métodos de envío.');
        }

        $validated = $request->validate([
            'shipping_methods' => ['nullable', 'array', 'max:5'],
            'shipping_methods.*.name' => ['nullable', 'string', 'max:80'],
            'shipping_methods.*.cost' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'shipping_methods.*.delivery_time' => ['nullable', 'string', 'max:80'],
            'local_delivery_area' => ['nullable', 'string', 'max:120'],
            'local_delivery_city_code' => ['nullable', 'string', 'max:12'],
            'local_delivery_cost' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'outside_delivery_cost' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'show_shipping_options_at_checkout_start' => ['nullable', 'boolean'],
            'show_fashion_delivery_times' => ['nullable', 'boolean'],
        ]);

        $shippingMethods = collect($validated['shipping_methods'] ?? [])
            ->map(function (array $method): ?array {
                $name = trim((string) ($method['name'] ?? ''));

                return $name === '' ? null : [
                    'name' => $name,
                    'cost' => max(0, (float) ($method['cost'] ?? 0)),
                    'delivery_time' => trim((string) ($method['delivery_time'] ?? '')),
                ];
            })
            ->filter()
            ->take(5)
            ->values()
            ->all();

        $data = ['shipping_methods' => $shippingMethods];

        if (Store::supportsLocalDeliveryColumns()) {
            $city = null;
            if (Store::supportsLocalDeliveryCityCodeColumn() && filled($validated['local_delivery_city_code'] ?? null)) {
                $city = ColombiaLocation::query()
                    ->where('city_code', $validated['local_delivery_city_code'])
                    ->first();
            }

            $data['local_delivery_area'] = $city?->city_name ?: (trim((string) ($validated['local_delivery_area'] ?? '')) ?: null);
            $data['local_delivery_cost'] = array_key_exists('local_delivery_cost', $validated) ? (float) $validated['local_delivery_cost'] : null;
            $data['outside_delivery_cost'] = array_key_exists('outside_delivery_cost', $validated) ? (float) $validated['outside_delivery_cost'] : null;

            if (Store::supportsLocalDeliveryCityCodeColumn()) {
                $data['local_delivery_city_code'] = $city?->city_code;
            }
        }

        if (Store::supportsCheckoutShippingOptionsCardColumn()) {
            $data['show_shipping_options_at_checkout_start'] = $request->boolean('show_shipping_options_at_checkout_start');
        }

        if (Store::supportsFashionDeliveryTimesColumn()) {
            $data['show_fashion_delivery_times'] = $request->boolean('show_fashion_delivery_times');
        }

        $store->update($data);

        $this->adminUpdateService->record(
            'Métodos de envío actualizados',
            $store->name,
            'tienda',
            route('admin.shipping-methods')
        );

        return redirect()->route('admin.shipping-methods')->with('success', 'Métodos de envío actualizados.');
    }

    public function configuration()
    {
        $store = auth()->user()?->store ?? auth()->user()?->stores()->first();

        abort_if(! $store, 404);
        $this->authorize('update', $store);

        return view('admin.stores.configuration', [
            'store' => $store,
            'storeUrl' => $this->storefrontUrls->publicHome($store),
            'storefrontHost' => parse_url(config('app.url'), PHP_URL_HOST) ?: request()->getHost(),
            'checkoutFieldDefinitions' => Store::supportsCheckoutFieldsColumn() ? Store::checkoutFieldDefinitions() : [],
        ]);
    }

    public function updateConfiguration(StoreConfigurationRequest $request): RedirectResponse
    {
        $store = auth()->user()?->store ?? auth()->user()?->stores()->first();

        abort_if(! $store, 404);
        $this->authorize('update', $store);

        $data = [];

        if (Store::supportsSubdomainColumn()) {
            $data['subdomain'] = $store->allowsSubdomain()
                ? Store::normalizeSubdomain($request->input('subdomain'))
                : null;
        }

        if (Store::supportsCustomDomainColumns()) {
            // Do not clear a configured domain when an unrelated form omits it.
            if ($request->exists('custom_domain')) {
                $customDomain = $store->allowsCustomDomain()
                    ? Store::normalizeCustomDomain($request->input('custom_domain'))
                    : null;
                $previousDomain = Store::normalizeCustomDomain($store->custom_domain);

                $data['custom_domain'] = $customDomain;
                if ($customDomain !== $previousDomain) {
                    $data['custom_domain_status'] = Store::CUSTOM_DOMAIN_PENDING;
                    $data['custom_domain_verified_at'] = null;
                }
            }
        }

        if (Store::supportsCheckoutFieldsColumn()) {
            $data['checkout_fields'] = Store::normalizeCheckoutFields($request->input('checkout_fields', []));
        }

        if (Store::supportsTermsAcceptanceColumns()) {
            $data['require_terms_acceptance'] = $request->boolean('require_terms_acceptance');
            $data['terms_title'] = trim((string) $request->input('terms_title', '')) ?: null;
            $data['terms_content'] = trim((string) $request->input('terms_content', '')) ?: null;
            $data['terms_url'] = trim((string) $request->input('terms_url', '')) ?: null;
            $data['terms_version'] = trim((string) $request->input('terms_version', '')) ?: null;
        }

        $store->update($data);

        $this->adminUpdateService->record(
            'Configuración actualizada',
            $store->name,
            'tienda',
            route('admin.configuration')
        );

        return redirect()->route('admin.configuration')->with('success', 'Configuración actualizada.');
    }

    public function metaPixel()
    {
        $store = auth()->user()?->store ?? auth()->user()?->stores()->first();

        abort_if(! $store, 404);
        $this->authorize('update', $store);

        return view('admin.stores.meta-pixel', compact('store'));
    }

    public function updateMetaPixel(StoreMetaPixelRequest $request): RedirectResponse
    {
        $store = auth()->user()?->store ?? auth()->user()?->stores()->first();

        abort_if(! $store, 404);
        $this->authorize('update', $store);

        if (! Store::supportsMetaPixelColumn()) {
            return back()->withErrors(['meta_pixel_id' => 'Esta función aún no está disponible en la base de datos.']);
        }

        $store->update([
            'meta_pixel_id' => $store->allowsMetaPixel() ? $request->input('meta_pixel_id') : null,
        ]);

        return redirect()->route('admin.integrations.meta-pixel')->with('success', 'Meta Pixel actualizado.');
    }

    public function tikTokPixel()
    {
        $user = auth()->user();
        $store = $user?->store;
        if (request()->filled('store_id')) {
            $store = $user?->stores()->whereKey(request()->integer('store_id'))->first();
        }
        $store ??= $user?->stores()->first();

        abort_if(! $store, 404);
        $this->authorize('update', $store);

        return view('admin.stores.tiktok-pixel', compact('store'));
    }

    public function updateTikTokPixel(StoreTikTokPixelRequest $request): RedirectResponse
    {
        $user = auth()->user();
        $store = $user?->store;
        if ($request->filled('store_id')) {
            $store = $user?->stores()->whereKey($request->integer('store_id'))->first();
        }
        $store ??= $user?->stores()->first();

        abort_if(! $store, 404);
        $this->authorize('update', $store);

        abort_unless(Schema::hasColumn('stores', 'tiktok_pixel_id'), 503);

        $store->forceFill([
            'tiktok_pixel_id' => $store->allowsTikTokPixel() ? $request->input('tiktok_pixel_id') : null,
            'tiktok_events_api_token' => $request->boolean('clear_tiktok_events_api_token')
                ? null
                : (filled($request->input('tiktok_events_api_token'))
                ? $request->input('tiktok_events_api_token')
                : $store->tiktok_events_api_token),
            'tiktok_test_event_code' => $request->input('tiktok_test_event_code'),
        ])->save();

        return redirect()->route('admin.integrations.tiktok-pixel', ['store_id' => $store->id])->with('success', 'TikTok Pixel actualizado.');
    }

    private function enforcePlanLimits(Store $store): void
    {
        if (! $store->allowsCategories()) {
            Product::where('store_id', $store->id)->update(['category' => null]);
        }

        if (! $store->allowsProductGallery()) {
            Product::where('store_id', $store->id)->update(['images' => null]);
        }

        if (Store::supportsShippingMethodsColumn() && ! $store->allowsShippingMethods()) {
            $data = ['shipping_methods' => []];

            if (Store::supportsLocalDeliveryColumns()) {
                $data['local_delivery_area'] = null;
                if (Store::supportsLocalDeliveryCityCodeColumn()) {
                    $data['local_delivery_city_code'] = null;
                }
                $data['local_delivery_cost'] = null;
                $data['outside_delivery_cost'] = null;
            }

            $store->forceFill($data)->save();
        }

        if (! $store->allowsFullCustomization()) {
            $customizationData = [
                'brand_color' => null,
                'background_color' => null,
                'text_color' => Store::automaticTextColorFor(null),
                'font_family' => 'system',
                'responsive_product_columns' => 2,
                'show_hero_products_action' => false,
            ];

            if (Store::supportsColorVariantDisplayColumn()) {
                $customizationData['color_variant_display'] = Store::COLOR_VARIANT_DISPLAY_SWATCH;
            }

            if (Store::supportsFashionDeliveryTimesColumn()) {
                $customizationData['show_fashion_delivery_times'] = false;
            }

            if (Store::supportsFashionSizeFilterColumn()) {
                $customizationData['show_fashion_size_filter'] = true;
            }

            if (Store::supportsHeroOverlayColumns()) {
                $customizationData['show_hero_overlay'] = false;
                $customizationData['hero_overlay_eyebrow'] = null;
                $customizationData['hero_overlay_title'] = null;
                if (Store::supportsHeroOverlaySubtitleColumn()) {
                    $customizationData['hero_overlay_subtitle'] = null;
                }
                $customizationData['hero_overlay_button_text'] = null;
                $customizationData['hero_overlay_button_url'] = null;
            }

            $store->forceFill($customizationData)->save();
        }

        if (Store::supportsCustomDomainColumns() && ! $store->allowsCustomDomain()) {
            $store->forceFill([
                'custom_domain' => null,
                'custom_domain_status' => Store::CUSTOM_DOMAIN_PENDING,
                'custom_domain_verified_at' => null,
            ])->save();
        }
    }

    private function storeCanUsePlan(Store $store, string $plan): bool
    {
        if ($plan === $store->plan) {
            return true;
        }

        $limit = match ($plan) {
            Store::PLAN_BASIC => Store::BASIC_PRODUCT_LIMIT,
            Store::PLAN_PRO => Store::PRO_PRODUCT_LIMIT,
            default => null,
        };

        return $limit === null || $store->products()->count() <= $limit;
    }

    private function normalizeStoreStatus(?string $status): string
    {
        return array_key_exists($status, $this->storeStatusLabels()) ? $status : 'all';
    }

    private function storeStatusLabels(): array
    {
        return [
            'all' => 'Todas',
            'active' => 'Activas',
            'trial' => 'En prueba',
            'paid' => 'Pagas',
        ];
    }

    private function applyStoreStatusFilter(Builder $query, string $status): void
    {
        if ($status === 'all') {
            return;
        }

        $today = now()->toDateString();

        if (! Store::supportsSubscriptionColumns()) {
            if ($status === 'active') {
                $query->where('is_active', true);
            } else {
                $query->whereRaw('1 = 0');
            }

            return;
        }

        match ($status) {
            'active' => $query->publiclyAvailable(),
            'trial' => $query
                ->publiclyAvailable()
                ->where('subscription_status', Store::SUBSCRIPTION_TRIALING)
                ->whereNotNull('trial_ends_at')
                ->whereDate('trial_ends_at', '>=', $today),
            'paid' => $query
                ->publiclyAvailable()
                ->whereIn('plan', [Store::PLAN_PRO, Store::PLAN_PREMIUM])
                ->where(function (Builder $statusQuery) {
                    $statusQuery
                        ->whereNull('subscription_status')
                        ->orWhere('subscription_status', Store::SUBSCRIPTION_ACTIVE);
                })
                ->where(function (Builder $dateQuery) use ($today) {
                    $dateQuery
                        ->whereNull('subscription_ends_at')
                        ->orWhereDate('subscription_ends_at', '>=', $today);
                }),
            default => null,
        };
    }

    private function applyStoreSearch(Builder $query, string $search): void
    {
        if ($search === '') {
            return;
        }

        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';

        $query->where(function (Builder $searchQuery) use ($like) {
            $searchQuery
                ->where('name', 'like', $like)
                ->orWhere('slug', 'like', $like)
                ->orWhere('whatsapp', 'like', $like)
                ->orWhere('business_type', 'like', $like)
                ->orWhereHas('user', function (Builder $userQuery) use ($like) {
                    $userQuery
                        ->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like);
                })
                ->orWhereHas('creatorAdmin', function (Builder $adminQuery) use ($like) {
                    $adminQuery
                        ->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like);
                });
        });
    }

    private function activePeriodData(Request $request): array
    {
        $startsAt = $request->filled('active_starts_at')
            ? Carbon::parse($request->input('active_starts_at'))->toDateString()
            : null;

        $durationDays = $request->filled('active_duration_days')
            ? (int) $request->input('active_duration_days')
            : null;

        return [
            'active_starts_at' => $startsAt,
            'active_duration_days' => $durationDays,
            'active_ends_at' => $startsAt && $durationDays
                ? Carbon::parse($startsAt)->addDays($durationDays)->toDateString()
                : null,
        ];
    }

    private function scheduleSubscriptionReminders(Store $store): void
    {
        try {
            $store = $store->refresh();

            if ($store->subscriptionStatus() !== Store::SUBSCRIPTION_ACTIVE
                || ! $store->subscription_ends_at
                || ! $store->is_active
                || ! $store->user?->isActive()) {
                $this->customerFollowups->cancelPendingSubscriptionReminders(
                    $store,
                    'El plan de la tienda cambio o ya no tiene fecha de vencimiento.',
                );

                return;
            }

            $this->customerFollowups->scheduleSubscriptionReminders($store);
        } catch (\Throwable $exception) {
            Log::warning('No se pudieron programar recordatorios de suscripcion.', [
                'store_id' => $store->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }
    
}
