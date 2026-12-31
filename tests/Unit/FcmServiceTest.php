<?php

namespace Tests\Unit;

use App\Services\FcmService;
use PHPUnit\Framework\TestCase;

class FcmServiceTest extends TestCase
{
    public function test_builds_notification_with_installed_kreait_sdk(): void
    {
        $message = (new FcmService)->buildMessage(
            'synthetic-device-token',
            'Order updated',
            'Your order is ready',
            ['order_id' => 42, 'status' => 'sent'],
        );
        $payload = $message->jsonSerialize();
        $this->assertSame('synthetic-device-token', $payload['token']);
        $this->assertSame(['title' => 'Order updated', 'body' => 'Your order is ready'], $payload['notification']);
        $this->assertSame(['order_id' => '42', 'status' => 'sent'], $payload['data']);
    }
}
