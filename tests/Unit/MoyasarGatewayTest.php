<?php

namespace Tests\Unit;

use App\Services\MoyasarGateway;
use RuntimeException;
use Tests\TestCase;

class MoyasarGatewayTest extends TestCase
{
    public function test_live_mode_rejects_test_keys(): void
    {
        config([
            'services.moyasar.mode' => 'live',
            'services.moyasar.publishable_key' => 'pk_test_example',
            'services.moyasar.secret_key' => 'sk_test_example',
            'services.moyasar.webhook_secret' => 'webhook-secret',
        ]);

        $this->expectException(RuntimeException::class);
        app(MoyasarGateway::class)->assertReady();
    }

    public function test_live_mode_accepts_live_keys_and_webhook_secret(): void
    {
        config([
            'services.moyasar.mode' => 'live',
            'services.moyasar.publishable_key' => 'pk_live_example',
            'services.moyasar.secret_key' => 'sk_live_example',
            'services.moyasar.webhook_secret' => 'webhook-secret',
        ]);

        $gateway = app(MoyasarGateway::class);
        $gateway->assertReady();

        $this->assertSame('live', $gateway->mode());
        $this->assertSame('pk_live_example', $gateway->publishableKey());
        $this->assertSame('sk_live_example', $gateway->secretKey());
    }

    public function test_live_mode_requires_webhook_secret(): void
    {
        config([
            'services.moyasar.mode' => 'live',
            'services.moyasar.publishable_key' => 'pk_live_example',
            'services.moyasar.secret_key' => 'sk_live_example',
            'services.moyasar.webhook_secret' => '',
        ]);

        $this->expectException(RuntimeException::class);
        app(MoyasarGateway::class)->assertReady();
    }

    public function test_test_mode_rejects_live_keys(): void
    {
        config([
            'services.moyasar.mode' => 'test',
            'services.moyasar.publishable_key' => 'pk_live_example',
            'services.moyasar.secret_key' => 'sk_live_example',
            'services.moyasar.webhook_secret' => 'webhook-secret',
        ]);

        $this->expectException(RuntimeException::class);
        app(MoyasarGateway::class)->assertReady();
    }
}
