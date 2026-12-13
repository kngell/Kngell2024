<?php

declare(strict_types=1);

final class ErrorModeResolver
{
    public function isDev(): bool
    {
        try {
            $mode = YamlFile::loadFile('app')['debug_error']['mode'] ?? 'prod';
            return $mode === 'dev';
        } catch (Throwable) {
            // Can't read config → assume dev so devs see the error.
            return true;
        }
    }
}