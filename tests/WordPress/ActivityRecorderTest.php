<?php

declare(strict_types=1);

namespace WordPress\NanoGptAiProvider\Tests\WordPress {
    use PHPUnit\Framework\TestCase;
    use Throwable;
    use WordPress\AiClient\Providers\Http\DTO\Request;
    use WordPress\AiClient\Providers\Http\DTO\Response;
    use WordPress\AiClient\Providers\Http\Enums\HttpMethodEnum;
    use WordPress\NanoGptAiProvider\WordPress\ActivityRepository;
    use WordPress\NanoGptAiProvider\WordPress\ActivitySettings;
    use WordPress\NanoGptAiProvider\WordPress\WordPressActivityRecorder;

    require_once __DIR__ . '/option-functions.php';

    class ActivityRecorderTest extends TestCase
    {
        public function testErrorTextIsExcludedFromMetadata(): void
        {
            $body = '{"error":{"code":"SENTINEL","message":"SENTINEL"}}';
            $cases = [
                [new Response(400, [], $body), null, 'http_error'],
                [new Response(200, [], $body), null, 'invalid_response'],
                [null, new \RuntimeException('SENTINEL'), 'transport_error'],
            ];
            foreach ($cases as [$response, $error, $code]) {
                $row = $this->record($response, $error, false);
                self::assertSame($code, $row['error_code']);
                self::assertSame('error', $row['status']);
                self::assertStringNotContainsString('SENTINEL', json_encode($row, JSON_THROW_ON_ERROR));
            }
        }

        public function testCaptureStoresSanitizedProviderDetails(): void
        {
            $body = '{"error":{"message":"Fixture explanation","api_key":"SENTINEL"}}';
            $row = $this->record(new Response(400, [], $body), null, true);
            self::assertIsString($row['response']);
            self::assertSame(
                ['error' => ['message' => 'Fixture explanation', 'api_key' => '[redacted]']],
                json_decode($row['response'], true, 512, JSON_THROW_ON_ERROR)
            );
            self::assertStringNotContainsString('SENTINEL', json_encode($row, JSON_THROW_ON_ERROR));
        }

        public function testOptInResponseFilterCanReplaceTheStoredBody(): void
        {
            $body = '{"error":{"message":"SENTINEL"}}';
            TestActivityFilters::$replaceResponse = true;
            try {
                $row = $this->record(new Response(400, [], $body), null, true);
            } finally {
                TestActivityFilters::$replaceResponse = false;
            }
            self::assertIsString($row['response']);
            self::assertStringContainsString('filtered', $row['response']);
            self::assertStringNotContainsString('SENTINEL', json_encode($row, JSON_THROW_ON_ERROR));
        }

        public function testGenerationResultShapes(): void
        {
            $text = ['message' => ['content' => 'ok'], 'finish_reason' => 'stop'];
            $tool = ['function' => ['name' => 'lookup', 'arguments' => '{}']];
            $toolChoice = ['message' => ['content' => null, 'tool_calls' => [$tool]], 'finish_reason' => 'tool_calls'];
            $cases = [
                ['choices', [[]], false],
                ['choices', [1], false],
                ['choices', [$text, []], false],
                ['choices', [$text], true],
                ['choices', [$toolChoice], true],
                ['choices', [['message' => ['content' => null], 'finish_reason' => 'content_filter']], true],
                ['data', [['b64_json' => '%%%']], false],
                ['data', [['url' => 'not a url!']], false],
                ['choices', [3 => $text], true],
                ['data', [[]], false],
                ['data', ['invalid'], false],
                ['data', [['url' => 'https://example.org/image'], []], false],
                ['data', [['url' => 'https://example.org/image']], true],
                ['data', [['b64_json' => 'aW1hZ2U=']], true],
                ['data', [['url' => 'data:image/png;name=image_1;base64,aW1hZ2U=']], false],
                ['data', [['url' => 'data:image/png;name=image-1;base64,aW1hZ2U=']], true],
                ['data', [['url' => 'data:;base64,aW1hZ2U=']], true],
            ];
            $data = ['choices' => [$text], 'usage' => ['total_tokens' => 'oops']];
            $badUsage = new Response(200, [], json_encode($data, JSON_THROW_ON_ERROR));
            self::assertSame('error', $this->record($badUsage, null, false)['status']);
            foreach ($cases as [$field, $entries, $valid]) {
                $response = new Response(200, [], json_encode([$field => $entries], JSON_THROW_ON_ERROR));
                foreach ([false, true] as $capture) {
                    $row = $this->record($response, null, $capture, $field === 'data' ? 'images/generations' : 'chat/completions');
                    self::assertSame(200, $row['http_status']);
                    self::assertSame($valid ? 'success' : 'error', $row['status']);
                    self::assertSame($valid ? '' : 'invalid_response', $row['error_code']);
                }
            }
        }

        /** @return array<array-key, mixed> */
        private function record(?Response $response, ?Throwable $error, bool $capture, string $path = 'chat/completions'): array
        {
            TestOptions::$values[ActivitySettings::CONTENT_OPTION] = $capture ? '1' : '0';
            $repository = $this->createMock(ActivityRepository::class);
            /** @var array<string, mixed> $row */
            $row = [];
            $repository->expects(self::once())->method('insert')->willReturnCallback(
                /** @param array<string, mixed> $record */
                static function (array $record) use (&$row): void {
                    $row = $record;
                }
            );
            $request = new Request(HttpMethodEnum::POST(), 'https://nano-gpt.com/api/v1/' . $path, [], ['model' => 'fixture']);
            (new WordPressActivityRecorder($repository))->record($request, $response, $error, 12);
            return $row;
        }
    }
}
