<?php

namespace App\Jobs;

use App\Services\TikTokConversionsApiService;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendTikTokPurchaseEvent implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 20;

    public function __construct(public int $orderId)
    {
    }

    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function handle(TikTokConversionsApiService $tikTokConversions): void
    {
        $tikTokConversions->trackPurchaseByOrderId($this->orderId);
    }

    public function failed(Throwable $exception): void
    {
        Log::warning('No se pudo enviar la compra a TikTok Events API.', [
            'order_id' => $this->orderId,
            'exception' => $exception::class,
        ]);
    }
}
