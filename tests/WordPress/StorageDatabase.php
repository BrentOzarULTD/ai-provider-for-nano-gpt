<?php

declare(strict_types=1);

namespace WordPress\NanoGptAiProvider\Tests\WordPress;

final class StorageDatabase
{
    /** @var int|false */
    public $deleted = 0;
    public bool $schemaExists = false;
    public bool $wrongNullability = false;
    public bool $missingColumn = false;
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
            case 'get_charset_collate':
                return '';
            case 'esc_like':
                return addcslashes($sql, '_%');
            case 'query':
                return $this->deleted;
            case 'get_results':
                if (strpos($sql, 'SHOW INDEX') === 0) {
                    $indexes = [];
                    foreach (['PRIMARY' => 'id', 'created_at_gmt', 'status', 'model', 'source_name'] as $key => $column) {
                        $indexes[] = (object) [
                            'Key_name' => is_string($key) ? $key : $column,
                            'Column_name' => $column,
                            'Seq_in_index' => '1',
                        ];
                    }
                    return $indexes;
                }
                if (strpos($sql, 'SHOW COLUMNS') === 0) {
                    $fields = [];
                    $ddl = $GLOBALS['activity_schema_sql'] ?? '';
                    if (is_string($ddl)) {
                        $pattern = '/^ +([a-z_]+) ([a-z]+(?:\\([0-9]+\\))?(?: unsigned)?) (NOT NULL|NULL)/m';
                        preg_match_all($pattern, $ddl, $matches, PREG_SET_ORDER);
                        foreach ($matches as $match) {
                            if (!$this->missingColumn || $match[1] !== 'prompt_preview') {
                                $notNull = $match[3] === 'NOT NULL' || ($this->wrongNullability && $match[1] === 'input_tokens');
                                $fields[] = (object) [
                                    'Field' => $match[1],
                                    'Type' => $match[2],
                                    'Null' => $notNull ? 'NO' : 'YES',
                                    'Extra' => $match[1] === 'id' ? 'auto_increment' : '',
                                ];
                            }
                        }
                    }
                    return $fields;
                }
                return $this->summaries($sql);
            case 'get_var':
                return strpos($sql, 'SHOW TABLES') === 0 ? ($this->schemaExists ? $this->prefix . 'nanogpt_ai_activity' : null) : 50;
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
