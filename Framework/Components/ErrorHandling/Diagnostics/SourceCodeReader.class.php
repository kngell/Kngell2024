<?php

declare(strict_types=1);

final class SourceCodeReader
{
    private const int NUM_LINES = 10;

    /**
     * @return array{0: string, 1: ?string} [formatted snippet, offending line]
     */
    public function snippet(string $file, int $line): array
    {
        $range = [$line - 5, $line + 10];
        $src = @explode(PHP_EOL, @file_get_contents($file) ?: '');
        $hit = $src[$line - 2] ?? null;
        $out = '';

        for ($i = $range[0]; $i <= $range[1]; $i++) {
            if (!isset($src[$i])) {
                continue;
            }
            if ($i === $line - 1) {
                $out .= sprintf(
                    "%d | %s <<<<< Here is the error\n",
                    $i + 1,
                    $src[$i],
                );
            } else {
                $out .= sprintf('%d | %s', $i + 1, $src[$i]);
            }
        }

        return [$out, $hit];
    }

    public function lines(string $file, int $line, string $cssClass): string
    {
        $start = max((int) ($line - floor(self::NUM_LINES / 2)), 1);
        $lines = @file($file, FILE_IGNORE_NEW_LINES) ?: [];
        $slice = array_slice($lines, $start - 1, self::NUM_LINES, true);

        $out = '<ul class="uk-list uk-list-divider uk-list-collapse '
            . 'uk-text-bolder" start="' . $start . '">';
        foreach ($slice as $n => $text) {
            $isError = ($n + 1) === $line;
            $out .= '<li' . ($isError ? ' class="' . $cssClass . '"' : '') . '>';
            $out .= ($n + 1) . ' ' . htmlspecialchars($text);
            $out .= '</li>';
        }
        return $out . '</ul>';
    }
}