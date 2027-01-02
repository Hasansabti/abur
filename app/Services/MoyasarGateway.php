<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class MoyasarGateway
{
    public function mode(): string
    {
        $mode = strtolower(trim((string) config('services.moyasar.mode', 'test')));

        return $mode === 'live' ? 'live' : 'test';
    }

    public function publishableKey(): string
    {
        $this->assertReady();

        return (string) config('services.moyasar.publishable_key');
    }

    public function secretKey(): string
    {
        $this->assertReady();

        return (string) config('services.moyasar.secret_key');
    }

    public function webhookSecret(): string
    {
        return (string) config('services.moyasar.webhook_secret');
    }

    /**
     * Live mode accepts only pk_live_ / sk_live_. Test mode accepts only pk_test_ / sk_test_.
     * Keys are never chosen in code; they come from the environment.
     */
    public function assertReady(): void
    {
        $mode = $this->mode();
        $publishable = (string) config('services.moyasar.publishable_key');
        $secret = (string) config('services.moyasar.secret_key');
        $publishablePrefix = $mode === 'live' ? 'pk_live_' : 'pk_test_';
        $secretPrefix = $mode === 'live' ? 'sk_live_' : 'sk_test_';

        if ($publishable === '' || $secret === '') {
            throw new RuntimeException('مفاتيح ميسر غير مكتملة في إعدادات الخادم.');
        }

        if (!str_starts_with($publishable, $publishablePrefix) || !str_starts_with($secret, $secretPrefix)) {
            throw new RuntimeException('مفاتيح ميسر لا تطابق الوضع المحدد (' . $mode . ').');
        }

        if ($mode === 'live' && $this->webhookSecret() === '') {
            throw new RuntimeException('سر ويبهوك ميسر غير مضبوط لوضع التشغيل الفعلي.');
        }
    }

    /**
     * @return array{success: bool, message?: string, data?: array}
     */
    public function refund(string $paymentId, float $amountInRiyal): array
    {
        try {
            $response = Http::withBasicAuth($this->secretKey(), '')
                ->timeout(20)
                ->post('https://api.moyasar.com/v1/payments/' . $paymentId . '/refund', [
                    'amount' => (int) round($amountInRiyal * 100),
                ]);

            if ($response->successful()) {
                return ['success' => true, 'data' => $response->json()];
            }

            Log::error('Moyasar Refund Error: ' . $response->body());

            return [
                'success' => false,
                'message' => $response->json('message') ?? 'فشلت عملية الاسترداد من ميسر',
            ];
        } catch (\Throwable $e) {
            Log::error('Moyasar refund exception: ' . $e->getMessage());

            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}
