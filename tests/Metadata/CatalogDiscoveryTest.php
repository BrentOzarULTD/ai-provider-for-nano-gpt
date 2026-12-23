<?php

declare(strict_types=1);

namespace WordPress\NanoGptAiProvider\Tests\Metadata;

use PHPUnit\Framework\TestCase;
use WordPress\AiClient\Providers\Http\Contracts\HttpTransporterInterface;
use WordPress\AiClient\Providers\Http\DTO\ApiKeyRequestAuthentication;
use WordPress\AiClient\Providers\Http\DTO\Response;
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
