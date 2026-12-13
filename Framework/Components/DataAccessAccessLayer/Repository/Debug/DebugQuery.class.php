<?php

declare(strict_types=1);

use Psr\Log\LogLevel;

final class DebugQuery
{
    private bool $isCli;
    private bool $isAjax;
    private ?CustomLogger $logger;

    public function __construct(?bool $isAjax = null, ?bool $isCli = null, ?CustomLogger $logger = null)
    {
        $this->isAjax = $isAjax ?? $this->detectAjax();
        $this->isCli = $isCli ?? (PHP_SAPI === 'cli');
        $this->logger = $logger;
    }

    /**
     * @param string|null $format      'json', 'array' or null (HTML on the web, array on CLI)
     * @param bool        $interpolate Also show a display-only copy with parameter values substituted in
     * @param bool        $halt        Stop the request after printing (previous behavior). Pass false to keep running.
     */
    public function debugSql(
        QueryBuilder $qb,
        ?string $format = null,
        bool $interpolate = false,
        bool $halt = true,
    ): ?array {
        if (!$qb->hasQuery()) {
            $this->outputError('No Query Built', $format);
            $this->logger?->warning('SQL Debug: No query built');

            return null;
        }

        // QueryBuilder::debugSql() must forward these flags to SqlComponent::debugSql().
        /** @var SqlDebugInfo $debugInfo */
        $debugInfo = $qb->debugSql(interpolate: $interpolate, pretty: true);
        $data = $this->buildDebugData($debugInfo);

        if ($this->logger) {
            $logLevel = empty($data['alerts']) ? LogLevel::DEBUG : LogLevel::WARNING;
            $this->logger->log($logLevel, 'SQL Query Debug', [
                'sql' => $debugInfo->rawSql,
                'build_time_ms' => $debugInfo->executionTimeMs,
                'parameters_count' => count($debugInfo->parameters),
                'alerts' => $data['alerts'],
                'has_precedence_logic' => $data['metrics']['precedence_logic'],
            ]);
        }

        if ($format === 'array' || ($format === null && $this->isCli && !$this->isAjax)) {
            return $data;
        }

        if ($format === 'json' || $this->isAjax) {
            $this->outputJson($data);
        } else {
            $this->outputHtml($data);
        }

        if ($halt) {
            exit;
        }

        return $data;
    }

    /**
     * Public so CustomLogger can use it.
     *
     * @param array $parameters Bound values, used to detect leading-wildcard LIKE patterns.
     */
    public function getAlerts(string $sql, array $parameters = []): array
    {
        $alerts = [];
        $sqlUpper = strtoupper($sql);

        $leadingWildcard = str_contains($sqlUpper, "LIKE '%");
        if (!$leadingWildcard && str_contains($sqlUpper, 'LIKE')) {
            foreach ($parameters as $value) {
                if (is_string($value) && str_starts_with($value, '%')) {
                    $leadingWildcard = true;
                    break;
                }
            }
        }
        if ($leadingWildcard) {
            $alerts[] = '⚠️ Leading Wildcard: This will cause a full table scan (unindexed).';
        }

        if (preg_match('/SELECT\s+(DISTINCT\s+)?(\w+\.)?\*/', $sqlUpper)) {
            $alerts[] = '⚠️ SELECT *: Consider specific column selection for memory efficiency.';
        }

        $isSelect = (bool) preg_match('/^\s*(SELECT|WITH)\b/', $sqlUpper);
        if ($isSelect && !preg_match('/\bLIMIT\b/', $sqlUpper)) {
            $alerts[] = "ℹ️ No LIMIT detected: Ensure this isn't a high-volume table.";
        }

        if (preg_match_all('/\bJOIN\b/', $sqlUpper) > 5) {
            $alerts[] = '⚠️ High Join Count: Query complexity might impact execution plan.';
        }

        return $alerts;
    }

    private function buildDebugData(SqlDebugInfo $debugInfo): array
    {
        return [
            'metrics' => [
                // Time to BUILD the SQL string, not the database execution time.
                'execution_time_ms' => $debugInfo->executionTimeMs,
                'precedence_logic' => $debugInfo->metadata['precedence_logic_detected'] ?? false,
            ],
            'sql' => [
                'raw' => $debugInfo->rawSql, // exactly what is sent to the database
                'formatted' => $this->formatSql($debugInfo->rawSql), // display only
                'interpolated' => $debugInfo->interpolatedSql, // display only, null unless requested
            ],
            'parameters' => $debugInfo->parameters,
            'alerts' => $this->getAlerts($debugInfo->rawSql, $debugInfo->parameters),
            'unit_test_payload' => $this->buildUnitTestPayload($debugInfo),
        ];
    }

    private function outputJson(array $data): void
    {
        if (!headers_sent()) {
            header('Content-Type: application/json');
        }
        echo json_encode(
            $data,
            JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR,
        );
    }

    private function outputHtml(array $data): void
    {
        $h = fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $heading = fn (string $t): string => '<strong style="color: #dcdcdc; border-bottom: 1px solid #444;">' . $h($t) . '</strong>' . PHP_EOL;

        echo '<pre style="background: #1e1e1e; color: #9cdcfe; padding: 25px; border-radius: 12px; line-height: 1.6; font-family: \'Fira Code\', monospace; border: 1px solid #333; box-shadow: 0 10px 30px rgba(0,0,0,0.5); overflow-x: auto;">';

        echo '<span style="color: #4ec9b0; font-weight: bold;">[QUERY METRICS]</span>' . PHP_EOL;
        echo 'SQL Build Time     : <span style="color: #ce9178;">' . number_format((float) $data['metrics']['execution_time_ms'], 4) . ' ms</span>' . PHP_EOL;
        echo 'Precedence Logic   : ' . ($data['metrics']['precedence_logic']
            ? '<span style="color: #f44747; font-weight: bold;">ACTIVE (Parentheses injected)</span>'
            : '<span style="color: #6a9955;">INACTIVE</span>') . PHP_EOL;

        if (!empty($data['alerts'])) {
            echo PHP_EOL . '<span style="color: #ffca28; font-weight: bold;">[PERFORMANCE ALERTS]</span>' . PHP_EOL;
            foreach ($data['alerts'] as $alert) {
                echo '<span style="color: #ffca28;">' . $h($alert) . '</span>' . PHP_EOL;
            }
        }

        echo '<span style="color: #569cd6;">' . str_repeat('=', 65) . '</span>' . PHP_EOL . PHP_EOL;

        // Exactly what is sent to the database
        echo $heading('Raw SQL (as sent to the database):');
        echo '<span style="color: #d7ba7d;">' . $h($data['sql']['raw']) . '</span>' . PHP_EOL . PHP_EOL;

        // Parameters, kept separate
        echo $heading('Parameters:');
        if ($data['parameters'] === []) {
            echo '  <span style="color: #6a9955;">(none)</span>' . PHP_EOL;
        }
        foreach ($data['parameters'] as $name => $val) {
            $displayValue = match (true) {
                $val === null => '<span style="color: #569cd6;">NULL</span>',
                is_bool($val) => '<span style="color: #569cd6;">' . ($val ? 'TRUE' : 'FALSE') . '</span>',
                is_int($val), is_float($val) => '<span style="color: #b5cea8;">' . $h($val) . '</span>',
                default => '<span style="color: #ce9178;">' . $h($this->displayValue($val)) . '</span>',
            };
            echo '  <span style="color: #9cdcfe;">' . $h(sprintf('%-18s', (string) $name)) . '</span> => '
                . $displayValue
                . ' <small style="color: #6a9955; opacity: 0.7;">(' . $h(get_debug_type($val)) . ')</small>' . PHP_EOL;
        }

        // Display-only copies
        echo PHP_EOL . $heading('Formatted SQL (display only):');
        echo '<span style="color: #d7ba7d;">' . $h($data['sql']['formatted']) . '</span>' . PHP_EOL;

        if ($data['sql']['interpolated'] !== null) {
            echo PHP_EOL . $heading('Interpolated SQL (display only, never execute):');
            echo '<span style="color: #d7ba7d;">' . $h($data['sql']['interpolated']) . '</span>' . PHP_EOL;
        }

        echo PHP_EOL . $heading('Unit Test Payload:');
        echo '<span style="color: #6a9955; font-size: 0.9em;">' . $h($data['unit_test_payload']) . '</span>';

        echo '</pre>';
    }

    private function outputError(string $message, ?string $format = null): void
    {
        if ($format === 'json' || $this->isAjax) {
            $this->outputJson(['error' => $message]);
            return;
        }
        echo "<pre style='background: #1e1e1e; color: #f44747; padding: 25px; border-radius: 12px; font-family: monospace;'>[ERROR] "
            . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</pre>';
    }

    /**
     * Display-only pretty printer. Single pass, longest keywords first, so
     * "LEFT JOIN" is never split into "LEFT" + "JOIN".
     */
    private function formatSql(string $sql): string
    {
        $keywords = [
            'WITH RECURSIVE', 'UNION ALL', 'LEFT JOIN', 'RIGHT JOIN', 'INNER JOIN', 'CROSS JOIN',
            'GROUP BY', 'ORDER BY', 'SELECT', 'FROM', 'WHERE', 'HAVING', 'UNION', 'JOIN',
            'LIMIT', 'OFFSET', 'AND', 'OR', 'ON',
        ];
        usort($keywords, fn ($a, $b) => strlen($b) <=> strlen($a));

        $pattern = '/\b(' . implode('|', array_map(fn ($k) => preg_quote($k, '/'), $keywords)) . ')\b/';
        $sql = preg_replace($pattern, PHP_EOL . '$1', $sql) ?? $sql;

        $indentedSql = '';
        $depth = 0;
        foreach (explode(PHP_EOL, $sql) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (str_starts_with($line, ')')) {
                $depth = max(0, $depth - 1);
            }
            $indentedSql .= str_repeat('    ', $depth) . $line . PHP_EOL;
            if (substr_count($line, '(') > substr_count($line, ')')) {
                $depth++;
            }
        }

        return trim($indentedSql);
    }

    private function buildUnitTestPayload(SqlDebugInfo $debugInfo): string
    {
        // var_export gives a safe single-quoted literal ($ is not interpolated).
        return '// Assert this SQL' . PHP_EOL
            . '$expectedSql = ' . var_export($debugInfo->rawSql, true) . ';' . PHP_EOL
            . '$expectedParams = ' . $this->exportValue($debugInfo->parameters) . ';';
    }

    private function exportValue(mixed $value, int $indent = 0): string
    {
        if (is_array($value)) {
            if ($value === []) {
                return '[]';
            }
            $pad = str_repeat('    ', $indent + 1);
            $isList = array_is_list($value);
            $lines = [];
            foreach ($value as $key => $item) {
                $lines[] = $pad . ($isList ? '' : var_export($key, true) . ' => ')
                    . $this->exportValue($item, $indent + 1) . ',';
            }
            return "[\n" . implode("\n", $lines) . "\n" . str_repeat('    ', $indent) . ']';
        }

        if ($value instanceof DateTimeInterface) {
            return var_export($value->format('Y-m-d H:i:s'), true);
        }

        if (is_object($value)) {
            return var_export($value instanceof Stringable ? (string) $value : '[object ' . $value::class . ']', true);
        }

        return var_export($value, true);
    }

    private function displayValue(mixed $value): string
    {
        return match (true) {
            is_array($value) => $this->exportValue($value),
            $value instanceof DateTimeInterface => $value->format('Y-m-d H:i:s'),
            is_object($value) => $value instanceof Stringable ? (string) $value : '[object ' . $value::class . ']',
            default => var_export($value, true),
        };
    }

    private function detectAjax(): bool
    {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
}