<?php

declare(strict_types=1);

namespace WordPress\NanoGptAiProvider\Tests\WordPress;

use PHPUnit\Framework\TestCase;

class ActivityStorageTest extends TestCase
{
    public function testStorageAndAdminViews(): void
    {
        $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/activity-storage-fixture.php');
        exec($command . ' 2>&1', $output, $status);
        self::assertSame(0, $status, implode("\n", $output));
        self::assertLessThan(1000000, (int) $output[0]);
    }
}
