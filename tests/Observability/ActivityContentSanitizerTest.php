<?php

declare(strict_types=1);

namespace WordPress\NanoGptAiProvider\Tests\Observability;

use PHPUnit\Framework\TestCase;
use WordPress\NanoGptAiProvider\Observability\ActivityContentSanitizer;

class ActivityContentSanitizerTest extends TestCase
{
    public function testPayloadBoundaryAndEscapedContent(): void
    {
        $atLimit = str_repeat('a', 199998);
        self::assertSame(json_encode($atLimit), ActivityContentSanitizer::encode($atLimit));
        foreach ([$atLimit . 'b', ['messages' => [['token' => 'SENTINEL', 'content' => str_repeat('雪"\\', 60000)]]]] as $value) {
            $encoded = ActivityContentSanitizer::encode($value);
            self::assertLessThanOrEqual(200000, strlen($encoded));
            $decoded = json_decode($encoded, true, 512, JSON_THROW_ON_ERROR);
            self::assertIsArray($decoded);
            self::assertTrue($decoded['truncated']);
            self::assertNotSame('', $decoded['preview']);
            self::assertStringNotContainsString('SENTINEL', $encoded);
            if (is_array($value)) {
                self::assertStringContainsString('雪', ActivityContentSanitizer::preview($encoded));
            }
        }
    }

    public function testRedactsSecretsAndOmitsInlineMedia(): void
    {
        $encoded = ActivityContentSanitizer::encode([
            'authorization' => 'Bearer secret',
            'nested' => [
                'api_key' => 'secret',
                'access_token' => 'another secret',
                'client_secret' => 'client secret',
                'max_tokens' => 200,
                'image' => 'data:image/png;base64,abcdef',
                'b64_json' => 'abcdef',
            ],
        ]);

        self::assertStringNotContainsString('Bearer secret', $encoded);
        self::assertStringNotContainsString('"secret"', $encoded);
        self::assertStringNotContainsString('another secret', $encoded);
        self::assertStringNotContainsString('client secret', $encoded);
        self::assertStringContainsString('[redacted]', $encoded);
        self::assertStringContainsString('inline media omitted', $encoded);
        self::assertStringContainsString('"max_tokens": 200', $encoded);
    }
}
