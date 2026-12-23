<?php

declare(strict_types=1);

// Run in a separate PHP process to isolate WordPress globals from other suites.
require dirname(__DIR__, 2) . '/vendor/autoload.php';

use WordPress\NanoGptAiProvider\Tests\WordPress\StorageDatabase;
use WordPress\NanoGptAiProvider\WordPress\ActivityPage;
use WordPress\NanoGptAiProvider\WordPress\ActivityRepository;

require __DIR__ . '/storage-wordpress-functions.php';

$rows = [];
$payload = str_repeat('a', 199950);
foreach (range(1, 50) as $id) {
    $rows[] = (object) [
        'id' => $id,
        'prompt' => json_encode(['prompt' => $payload], JSON_THROW_ON_ERROR),
        'prompt_preview' => json_encode(str_repeat('a', 140), JSON_THROW_ON_ERROR),
        'response' => json_encode(['response' => 'RESPONSE_ONLY' . substr($payload, 13)], JSON_THROW_ON_ERROR),
        'request_config' => json_encode(['config' => $payload], JSON_THROW_ON_ERROR),
    ];
}

$method = new ReflectionMethod(ActivityPage::class, 'renderTable');
if (PHP_VERSION_ID < 80100) {
    $method->setAccessible(true);
}
ob_start();
$method->invoke(null, $rows, 'https://example.org/wp-admin/options-general.php?page=test&tab=activity');
$html = (string) ob_get_clean();
echo strlen($html) . PHP_EOL;
if (strlen($html) >= 1000000 || strpos($html, 'RESPONSE_ONLY') !== false) {
    throw new RuntimeException('List contains full activity payloads.');
}

class_alias(StorageDatabase::class, 'wpdb');
$db = new StorageDatabase();
$GLOBALS['wpdb'] = $db;
$GLOBALS['activity_options'] = ['nanogpt_activity_db_version' => '2'];
$GLOBALS['activity_authorized'] = true;
(new ActivityRepository())->query(['status' => 'error'], 2);
if (count($db->queries) !== 2) {
    throw new RuntimeException('Expected one summary query and one count.');
}
foreach (['7', '88', '-7', '7x'] as $id) {
    $_GET = ['activity_id' => $id, 'activity_page' => '2', 'activity_status' => 'error'];
    ob_start();
    ActivityPage::render();
    $detail = (string) ob_get_clean();
    $expected = $id === '7' ? 'SELECTED_ROW' : 'Activity record unavailable';
    if (
        strpos($detail, $expected) === false || strpos($detail, 'activity_page=2') === false
        || strpos($detail, 'activity_status=error') === false
    ) {
        throw new RuntimeException('Wrong activity detail or return link.');
    }
}
if (count($db->queries) !== 4) {
    throw new RuntimeException('Invalid IDs must not query the database.');
}
$GLOBALS['activity_authorized'] = false;
try {
    ActivityPage::render();
    throw new RuntimeException('Unauthorized detail access.');
} catch (DomainException $denied) {
    if (count($db->queries) !== 4) {
        throw new RuntimeException('Unauthorized request queried activity.');
    }
}

$GLOBALS['activity_authorized'] = true;
foreach ([[false, false], [true, 3], [false, 0], [false, 5]] as [$prepareFails, $deleted]) {
    $db->prepareFails = $prepareFails;
    $db->deleted = $deleted;
    $success = !$prepareFails && $deleted !== false;
    try {
        ActivityPage::clearActivity();
        throw new RuntimeException('Expected a redirect or a visible error.');
    } catch (UnexpectedValueException $redirect) {
        if (!$success || strpos($redirect->getMessage(), 'activity-cleared=1') === false) {
            throw new RuntimeException('Unexpected success redirect.');
        }
    } catch (DomainException $notice) {
        if ($success || strpos($notice->getMessage(), 'could not be cleared') === false) {
            throw new RuntimeException('Unexpected deletion error.');
        }
    }
}

$db->prepareFails = false;
$GLOBALS['activity_options'] = [];
$GLOBALS['activity_migrations'] = 0;
ActivityRepository::maybeInstall();
ActivityRepository::maybeInstall();
expectMigrationVersion(null);
if (migrationCount() !== 1) {
    throw new RuntimeException('Failed migration marked complete or retried in the same request.');
}
// A fresh site prefix isolates the next request's installation guard.
$db->prefix = 'wp_retry_';
$db->schemaExists = true;
$db->missingColumn = true;
ActivityRepository::maybeInstall();
expectMigrationVersion(null);
ob_start();
ActivityPage::render();
$outage = (string) ob_get_clean();
foreach (['Activity storage is unavailable', 'nanogpt_activity_content', 'nanogpt_clear_activity'] as $expected) {
    PHPUnit\Framework\Assert::assertStringContainsString($expected, $outage);
}
(new ActivityRepository())->prune(7, 500);
PHPUnit\Framework\Assert::assertContains('DELETE FROM %i WHERE created_at_gmt < %s', $db->queries);
PHPUnit\Framework\Assert::assertContains('DELETE FROM %i WHERE id < %d', $db->queries);
$db->prefix = 'wp_invalid_null_';
$db->missingColumn = false;
$db->wrongNullability = true;
ActivityRepository::maybeInstall();
expectMigrationVersion(null);
$db->prefix = 'wp_success_';
$db->wrongNullability = false;
ActivityRepository::maybeInstall();
expectMigrationVersion('2');
$queryCount = count($db->queries);
ActivityRepository::maybeInstall();
PHPUnit\Framework\Assert::assertCount($queryCount, $db->queries);
