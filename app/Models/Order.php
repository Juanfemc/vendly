<?php

namespace App\Models;

use App\Models\Concerns\HasAdminRouteKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Order extends Model
{
    use HasAdminRouteKey;

    private static ?bool $supportsStatusHistoryTable = null;

    protected static function booted(): void
    {
        static::created(function (Order $order) {
            $order->recordStatusHistory('Pedido recibido.');
        });

        static::updated(function (Order $order) {
            if (! $order->wasChanged(['status', 'payment_status'])) {
                return;
            }

            $order->recordStatusHistory('Estado del pedido actualizado.');
        });
    }

    public const PAYMENT_METHOD_WHATSAPP = 'whatsapp';
    public const PAYMENT_METHOD_MERCADOPAGO = 'mercadopago';
    public const PAYMENT_METHOD_WOMPI = 'wompi';
    public const PAYMENT_METHOD_ADDI = 'addi';

    public const PAYMENT_STATUS_NOT_REQUIRED = 'not_required';
    public const PAYMENT_STATUS_PENDING = 'pending';
    public const PAYMENT_STATUS_PARTIAL = 'partial';
    public const PAYMENT_STATUS_APPROVED = 'approved';
    public const PAYMENT_STATUS_REJECTED = 'rejected';
    public const PAYMENT_STATUS_CANCELLED = 'cancelled';
    public const PAYMENT_STATUS_EXPIRED = 'expired';
    public const PAYMENT_STATUS_REFUNDED = 'refunded';

    public const STATUSES = [
        'pendiente' => 'Pendiente',
        'pagado' => 'Pagado',
        'enviado' => 'Enviado',
        'devuelto' => 'Devuelto',
    ];

    public const STOCK_RESTORABLE_STATUSES = [
        'pendiente',
        'devuelto',
    ];

    public const PAYMENT_METHOD_LABELS = [
        self::PAYMENT_METHOD_WHATSAPP => 'WhatsApp',
        self::PAYMENT_METHOD_MERCADOPAGO => 'Mercado Pago',
        self::PAYMENT_METHOD_WOMPI => 'Wompi',
        self::PAYMENT_METHOD_ADDI => 'Addi',
    ];

    public const PAYMENT_STATUS_LABELS = [
        self::PAYMENT_STATUS_NOT_REQUIRED => 'No requerido',
        self::PAYMENT_STATUS_PENDING => 'Pendiente',
        self::PAYMENT_STATUS_PARTIAL => 'Pago parcial',
        self::PAYMENT_STATUS_APPROVED => 'Pagado',
        self::PAYMENT_STATUS_REJECTED => 'Rechazado',
        self::PAYMENT_STATUS_CANCELLED => 'Cancelado',
        self::PAYMENT_STATUS_EXPIRED => 'Vencido',
        self::PAYMENT_STATUS_REFUNDED => 'Reembolsado',
    ];

    protected $fillable = [
        'customer_name',
        'customer_phone',
        'customer_address',
        'customer_neighborhood',
        'customer_city',
        'customer_document',
        'reservation_date',
        'reservation_time',
        'notes',
        'shipping_method',
        'shipping_cost',
        'shipping_carrier',
        'tracking_number',
        'tracking_url',
        'shipped_at',
        'status',
        'payment_method',
        'payment_provider',
        'payment_status',
        'payment_provider_reference',
        'payment_preference_id',
        'payment_id',
        'paid_at',
        'payment_expires_at',
        'discount_coupon_id',
        'discount_code',
        'discount_amount',
        'discount_snapshot',
        'terms_accepted_at',
        'terms_version',
        'terms_snapshot',
        'terms_url',
        'terms_ip_hash',
        'terms_user_agent_hash',
        'stock_restored_at',
        'stock_restored_by',
        'total',
        'currency_code',
        'store_id',
        'admin_token',
    ];

    protected $casts = [
        'reservation_date' => 'date',
        'shipping_cost' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'payment_expires_at' => 'datetime',
        'shipped_at' => 'datetime',
        'terms_accepted_at' => 'datetime',
        'stock_restored_at' => 'datetime',
    ];

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function currencyCode(): string
    {
        $code = strtoupper((string) ($this->currency_code ?? $this->store?->currencyCode() ?? Store::DEFAULT_CURRENCY));

        return array_key_exists($code, Store::CURRENCIES) ? $code : Store::DEFAULT_CURRENCY;
    }

    public function formatMoney(float|int|string|null $amount): string
    {
        $currency = Store::CURRENCIES[$this->currencyCode()];

        return $currency['prefix'] . number_format((float) ($amount ?? 0), $currency['decimals'], $currency['decimal'], $currency['thousands']);
    }

    public static function statusOptions(): array
    {
        return self::STATUSES;
    }

    public static function supportsPaymentExpirationColumn(): bool
    {
        return Schema::hasColumn('orders', 'payment_expires_at');
    }

    public static function supportsCurrencyColumn(): bool
    {
        return Schema::hasColumn('orders', 'currency_code');
    }

    public static function supportsShippingColumns(): bool
    {
        return Schema::hasColumn('orders', 'shipping_method')
            && Schema::hasColumn('orders', 'shipping_cost');
    }

    public static function supportsShippingTrackingColumns(): bool
    {
        return Schema::hasColumn('orders', 'shipping_carrier')
            && Schema::hasColumn('orders', 'tracking_number')
            && Schema::hasColumn('orders', 'tracking_url')
            && Schema::hasColumn('orders', 'shipped_at');
    }

    public static function supportsStatusHistoryTable(): bool
    {
        return self::$supportsStatusHistoryTable ??= Schema::hasTable('order_status_histories');
    }

    public static function supportsTermsAcceptanceColumns(): bool
    {
        return Schema::hasColumn('orders', 'terms_accepted_at')
            && Schema::hasColumn('orders', 'terms_version')
            && Schema::hasColumn('orders', 'terms_snapshot')
            && Schema::hasColumn('orders', 'terms_url')
            && Schema::hasColumn('orders', 'terms_ip_hash')
            && Schema::hasColumn('orders', 'terms_user_agent_hash');
    }

    public static function supportsDiscountColumns(): bool
    {
        return Schema::hasColumn('orders', 'discount_coupon_id')
            && Schema::hasColumn('orders', 'discount_code')
            && Schema::hasColumn('orders', 'discount_amount')
            && Schema::hasColumn('orders', 'discount_snapshot');
    }

    public static function supportsStockRestorationColumns(): bool
    {
        return Schema::hasColumn('orders', 'stock_restored_at')
            && Schema::hasColumn('orders', 'stock_restored_by');
    }

    public function isManualWhatsappOrder(): bool
    {
        return ($this->payment_method ?: self::PAYMENT_METHOD_WHATSAPP) === self::PAYMENT_METHOD_WHATSAPP;
    }

    public function stockRestored(): bool
    {
        return self::supportsStockRestorationColumns() && $this->stock_restored_at !== null;
    }

    public function canRestoreStockManually(): bool
    {
        return self::supportsStockRestorationColumns()
            && $this->isManualWhatsappOrder()
            && ! $this->stockRestored()
            && in_array((string) $this->status, self::STOCK_RESTORABLE_STATUSES, true);
    }

    public function paymentMethodLabel(): string
    {
        return self::PAYMENT_METHOD_LABELS[$this->payment_method] ?? 'WhatsApp';
    }

    public function paymentStatusLabel(): string
    {
        return self::PAYMENT_STATUS_LABELS[$this->payment_status] ?? ucfirst((string) $this->payment_status);
    }

    public function paymentStatusBadgeClass(): string
    {
        return match ($this->payment_status) {
            self::PAYMENT_STATUS_APPROVED => 'resource-badge--success',
            self::PAYMENT_STATUS_EXPIRED,
            self::PAYMENT_STATUS_REFUNDED,
            self::PAYMENT_STATUS_REJECTED,
            self::PAYMENT_STATUS_CANCELLED => 'resource-badge--danger',
            self::PAYMENT_STATUS_PENDING => 'resource-badge--warning',
            self::PAYMENT_STATUS_PARTIAL => 'resource-badge--warning',
            default => '',
        };
    }

    public function items()
    {
        return $this->hasMany(\App\Models\OrderItem::class);
    }

    public function store()
    {
        return $this->belongsTo(\App\Models\Store::class);
    }

    public function discountCoupon()
    {
        return $this->belongsTo(\App\Models\DiscountCoupon::class, 'discount_coupon_id');
    }

    public function statusHistories()
    {
        return $this->hasMany(OrderStatusHistory::class)->latest();
    }

    public function recordStatusHistory(string $note): void
    {
        if (! self::supportsStatusHistoryTable()) {
            return;
        }

        OrderStatusHistory::create([
            'order_id' => $this->id,
            'status' => $this->status,
            'payment_status' => $this->payment_status,
            'changed_by' => auth()->id(),
            'note' => $note,
        ]);
    }

    public function stockRestoredBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'stock_restored_by');
    }
}
