<?php

declare(strict_types=1);

namespace WordPress\NanoGptAiProvider\Tests\Observability;

use PHPUnit\Framework\TestCase;
use WordPress\NanoGptAiProvider\Observability\ActivityContentSanitizer;

class ActivityContentSanitizerTest extends TestCase
{
    public function testAbsoluteUrlsDropCredentialsQueryAndFragment(): void
    {
        $payload = [
            'data' => [['url' => 'HtTpS://user:SENTINEL@example.org:8443/i?sig=SENTINEL&x=2#SENTINEL']],
            'image_url' => ['url' => 'http://example.org/input#SENTINEL'],
            'leading' => 'https://example.org/?mode=example explains the result.',
            'plain' => 'https://example.org/plain',
            'prose' => 'Visit https://example.org/plain?mode=example for help.',
        ];
        $encoded = ActivityContentSanitizer::encode($payload);
        self::assertStringNotContainsString('SENTINEL', $encoded);
        $payload['data'][0]['url'] = 'https://example.org:8443/i';
        $payload['image_url']['url'] = 'http://example.org/input';
        self::assertSame($payload, json_decode($encoded, true));
    }

    public function testOmitsMimeLessInlineImageUrls(): void
    {
        self::assertStringNotContainsString('aW1hZ2U=', ActivityContentSanitizer::encode(['url' => 'data:;base64,aW1hZ2U=']));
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
