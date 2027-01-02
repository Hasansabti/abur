<?php

namespace Tests\Feature;

use Tests\TestCase;

class MoyasarWebhookTest extends TestCase
{
    public function test_webhook_rejects_missing_or_wrong_secret(): void
    {
        config(['services.moyasar.webhook_secret' => 'expected-secret']);

        $this->postJson('/webhooks/moyasar/subscriptions', [
            'type' => 'payment_paid',
            'secret_token' => 'wrong-secret',
            'data' => ['id' => 'pay_1'],
        ])->assertForbidden();
    }

    public function test_webhook_accepts_matching_secret_for_unrelated_event(): void
    {
        config(['services.moyasar.webhook_secret' => 'expected-secret']);

        $this->postJson('/webhooks/moyasar/subscriptions', [
            'type' => 'payment_failed',
            'secret_token' => 'expected-secret',
            'data' => ['id' => 'pay_1'],
        ])->assertOk()->assertJson(['ok' => true]);
    }
}
