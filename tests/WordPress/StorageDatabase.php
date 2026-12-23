<?php

declare(strict_types=1);

namespace WordPress\NanoGptAiProvider\Tests\WordPress;

final class StorageDatabase
{
    /** @var int|false */
    public $deleted = 0;
    public bool $prepareFails = false;
    public string $prefix = 'wp_';
    /** @var list<string> */
    public array $queries = [];
    /** @var list<mixed> */
    public array $arguments = [];

    /** @param mixed ...$args */
    public function prepare(string $sql, ...$args): ?string
    {
        $this->arguments = $args;
        $this->queries[] = $sql;
        return $this->prepareFails ? null : $sql;
    }

    /**
     * Map WordPress database method names to the fixture operations.
     *
     * @param list<mixed> $arguments
     * @return mixed
     */
    public function __call(string $name, array $arguments)
    {
        $sql = $arguments[0] ?? '';
        if (!is_string($sql)) {
            throw new \RuntimeException('Expected a SQL string.');
        }
        switch ($name) {
            case 'query':
                return $this->deleted;
            case 'get_results':
                return $this->summaries($sql);
            case 'get_var':
                return 50;
            case 'get_row':
                return $this->detail($sql);
            default:
                throw new \BadMethodCallException($name);
        }
    }

    /** @return list<object> */
    private function summaries(string $sql): array
    {
        if (strpos($sql, 'SELECT *') !== false || strpos($sql, 'LEFT(prompt, 256)') === false) {
            throw new \RuntimeException('Activity page selected full payloads.');
        }
        if (array_slice($this->arguments, -2) !== [50, 50] || !in_array('error', $this->arguments, true)) {
            throw new \RuntimeException('Pagination or status filter was lost.');
        }
        return [];
    }

    private function detail(string $sql): ?object
    {
        if (strpos($sql, 'WHERE id = %d') === false) {
            throw new \RuntimeException('Detail query lost its ID predicate.');
        }
        return end($this->arguments) === 7 ? (object) ['response' => 'SELECTED_ROW'] : null;
    }
}
