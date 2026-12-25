<?php

declare(strict_types=1);

namespace WordPress\NanoGptAiProvider\Tests\Metadata;

use PHPUnit\Framework\TestCase;
use Psr\SimpleCache\CacheInterface;
use WordPress\AiClient\AiClient;
use WordPress\AiClient\Providers\Http\Contracts\HttpTransporterInterface;
use WordPress\AiClient\Providers\Http\DTO\ApiKeyRequestAuthentication;
use WordPress\AiClient\Providers\Http\DTO\Request;
use WordPress\AiClient\Providers\Http\DTO\Response;
use WordPress\AiClient\Providers\Http\Exception\ClientException;
use WordPress\NanoGptAiProvider\Metadata\NanoGptModelMetadata;

class CatalogDiscoveryTest extends TestCase
{
    public function testOnlyRequiredCatalogGetsExtendedTimeout(): void
    {
        $timeouts = [];
        $transport = $this->createMock(HttpTransporterInterface::class);
        $transport->method('send')->willReturnCallback(function (Request $request) use (&$timeouts): Response {
            $options = $request->getOptions();
            $timeouts[] = $options === null ? null : $options->getTimeout();
            return count($timeouts) === 1 ? $this->catalog('txt') : $this->catalog();
        });
        $directory = new TestableNanoGptModelMetadataDirectory();
        $directory->setHttpTransporter($transport);
        $directory->setRequestAuthentication(new ApiKeyRequestAuthentication('fixture-timeout'));
        self::assertTrue($directory->hasModelMetadata('txt'));
        self::assertSame([20.0, null, null], $timeouts);
    }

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
            $now = 1000;
            $cache = $this->sharedCache($now);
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

    public function testSharedCacheRecoversImageCatalogAcrossRequests(): void
    {
        $now = 1000;
        $original = AiClient::getCache();
        (new \ReflectionMethod(AiClient::class, 'setCache'))->invoke(null, $this->sharedCache($now));
        try {
            $text = $this->catalog('txt');
            $empty = $this->catalog();
            $outage = $this->directory($text, $empty, new Response(503, [], '{}'));
            $outage->now = $now;
            self::assertTrue($outage->hasModelMetadata('txt'));

            $now += 59;
            $duringBackoff = $this->directory();
            $duringBackoff->now = $now;
            self::assertTrue($duringBackoff->hasModelMetadata('txt'));
            self::assertFalse($duringBackoff->hasModelMetadata('img'));

            ++$now;
            $recovered = $this->directory($text, $empty, $this->catalog('img'));
            $recovered->now = $now;
            self::assertTrue($recovered->hasModelMetadata('img'));

            $now += 61;
            $later = $this->directory();
            $later->now = $now;
            self::assertTrue($later->hasModelMetadata('img'));
        } finally {
            AiClient::setCache($original);
        }
    }

    private function sharedCache(int &$now): CacheInterface
    {
        /** @var array<string, array{value: mixed, expires: int}> $entries */
        $entries = [];
        $cache = $this->createMock(CacheInterface::class);
        $cache->method('get')->willReturnCallback(static function (string $key) use (&$entries, &$now) {
            return isset($entries[$key]) && $entries[$key]['expires'] > $now ? $entries[$key]['value'] : null;
        });
        $cache->method('set')->willReturnCallback(static function (string $key, $value, int $ttl) use (&$entries, &$now): bool {
            self::assertStringNotContainsString('fixture-account', $key);
            self::assertLessThanOrEqual(64, strlen($key));
            $entries[$key] = ['value' => $value, 'expires' => $now + $ttl];
            return true;
        });
        return $cache;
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
