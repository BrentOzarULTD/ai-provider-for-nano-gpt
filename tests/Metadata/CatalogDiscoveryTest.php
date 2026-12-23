<?php

declare(strict_types=1);

namespace WordPress\NanoGptAiProvider\Tests\Metadata;

use PHPUnit\Framework\TestCase;
use Psr\SimpleCache\CacheInterface;
use WordPress\AiClient\AiClient;
use WordPress\AiClient\Providers\Http\Contracts\HttpTransporterInterface;
use WordPress\AiClient\Providers\Http\DTO\ApiKeyRequestAuthentication;
use WordPress\AiClient\Providers\Http\DTO\Response;
use WordPress\AiClient\Providers\Http\Exception\ClientException;
use WordPress\NanoGptAiProvider\Metadata\NanoGptModelMetadata;

class CatalogDiscoveryTest extends TestCase
{
    public function testAuthenticatedMembershipWinsEvenWhenEmpty(): void
    {
        $cases = [
            ['{"data":[]}', 200, true, false],
            ['{"data":[{"id":"other"}]}', 200, true, false],
            ['{"data":[{"id":"txt"}]}', 200, false, true],
            ['{}', 200, true, true],
            ['{}', 503, true, true],
            ['{"data":{}}', 200, true, true],
            ['{"data":["bad"]}', 200, true, true],
        ];
        foreach ($cases as [$body, $status, $general, $expected]) {
            $text = $this->catalog('txt', $general);
            $directory = $this->directory($text, new Response($status, [], $body), $this->catalog());
            $model = $directory->listModelMetadata()[0];
            self::assertInstanceOf(NanoGptModelMetadata::class, $model);
            self::assertSame($expected, $model->isSubscriptionIncluded());
            self::assertStringContainsString($expected ? 'Subscription-included' : 'Paid', $model->getName());
        }
    }

    public function testAccountSwitchIsolatesLocalAndSharedCaches(): void
    {
        foreach ([false, true] as $shared) {
            /** @var array<string, mixed> $entries */
            $entries = [];
            $cache = $this->createMock(CacheInterface::class);
            $cache->method('has')->willReturnCallback(static function (string $key) use (&$entries): bool {
                return isset($entries[$key]);
            });
            $cache->method('get')->willReturnCallback(static function (string $key) use (&$entries) {
                return $entries[$key] ?? null;
            });
            $cache->method('set')->willReturnCallback(static function (string $key, $value) use (&$entries): bool {
                self::assertStringNotContainsString('fixture-account', $key);
                self::assertLessThanOrEqual(64, strlen($key));
                $entries[$key] = $value;
                return true;
            });
            $original = AiClient::getCache();
            // WordPress scopes PSR interfaces in its bundled copy of the client.
            $setter = new \ReflectionMethod(AiClient::class, 'setCache');
            $setter->invoke(null, $shared ? $cache : null);
            try {
                $empty = $this->catalog();
                $failure = new Response(401, [], '{}');
                $directory = $shared
                    ? $this->directory($this->catalog('a'), $empty, $empty)
                    : $this->directory($this->catalog('a'), $empty, $empty, $this->catalog('b'), $empty, $empty, $failure);
                self::assertTrue($directory->hasModelMetadata('a'));
                if ($shared) {
                    $directory = $this->directory($this->catalog('b'), $empty, $empty, $failure);
                }
                self::assertTrue($directory->hasModelMetadata('a'));
                $directory->setRequestAuthentication(new ApiKeyRequestAuthentication('fixture-account-B'));
                self::assertSame('b', $directory->listModelMetadata()[0]->getId());
                $directory->setRequestAuthentication(new ApiKeyRequestAuthentication('fixture-account-rejected'));
                try {
                    $directory->listModelMetadata();
                    self::fail('Rejected account reused cached models.');
                } catch (ClientException $error) {
                    self::assertNotSame('', $error->getMessage());
                }
            } finally {
                AiClient::setCache($original);
            }
        }
    }

    public function testRetriesIncompleteImageCatalogAfterBackoff(): void
    {
        $failures = [new Response(503, [], '{}'), new Response(200, [], '{}'), new Response(200, [], '{"data":{"error":"bad"}}')];
        $failures[] = new Response(200, [], '{"data":{}}');
        foreach ($failures as $failed) {
            $text = $this->catalog('txt');
            $empty = $this->catalog();
            $directory = $this->directory($text, $empty, $failed, $text, $empty, $this->catalog('img'));
            self::assertTrue($directory->hasModelMetadata('txt'));
            self::assertFalse($directory->hasModelMetadata('img'));
            $directory->now += 61;
            self::assertTrue($directory->hasModelMetadata('img'));
            $directory->now += 61;
            self::assertTrue($directory->hasModelMetadata('img'));
        }

        $directory = $this->directory($this->catalog('txt'), $this->catalog(), $this->catalog());
        self::assertFalse($directory->hasModelMetadata('img'));
        $directory->now += 61;
        self::assertFalse($directory->hasModelMetadata('img'));
    }

    public function testCustomAuthenticationAssignmentsAreIsolated(): void
    {
        $empty = $this->catalog();
        $directory = $this->directory($this->catalog('a'), $empty, $empty, $this->catalog('b'), $empty, $empty);
        $custom = new class ('placeholder') extends ApiKeyRequestAuthentication {
        };
        $directory->setRequestAuthentication($custom);
        self::assertTrue($directory->hasModelMetadata('a'));
        $directory->setRequestAuthentication(clone $custom);
        self::assertTrue($directory->hasModelMetadata('b'));
    }

    private function directory(Response ...$responses): TestableNanoGptModelMetadataDirectory
    {
        $transport = $this->createMock(HttpTransporterInterface::class);
        $transport->expects(self::exactly(count($responses)))->method('send')->willReturnOnConsecutiveCalls(
            ...$responses
        );
        $directory = new TestableNanoGptModelMetadataDirectory();
        $directory->setHttpTransporter($transport);
        $directory->setRequestAuthentication(new ApiKeyRequestAuthentication('fixture-account-A'));
        return $directory;
    }

    private function catalog(string $id = '', bool $included = false): Response
    {
        $data = $id === '' ? [] : [['id' => $id, 'subscription' => ['included' => $included]]];
        return new Response(200, [], json_encode(['data' => $data], JSON_THROW_ON_ERROR));
    }
}
