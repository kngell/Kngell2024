<?php

declare(strict_types=1);
/**
 * @property string $value
 */
trait EntityLinksTrait
{
    public function withId(int|string $id): string
    {
        return str_replace('{id}', (string) $id, $this->value);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function build(array $params = []): string
    {
        $url = $this->value;

        foreach ($params as $key => $value) {
            $placeholder = '{' . $key . '}';
            if (str_contains($url, $placeholder)) {
                $url = str_replace($placeholder, urlencode((string) $value), $url);
            }
        }

        return $url;
    }

    public static function getBasePath(): string
    {
        // Override in each enum if needed
        return '/admin';
    }

    public static function entityKey(): EntityKey
    {
        $raw = static::resolveRawEntityKey();
        $key = EntityKey::tryFrom($raw);
        if ($key !== null) {
            return $key;
        }
        throw new RuntimeException(sprintf(
            'EntityKey not found for "%s" (derived "%s"). '
            . 'Add `public static function entityKey(): EntityKey { return EntityKey::XXX; }` to %s',
            static::class,
            $raw,
            static::class,
        ));
    }

    public static function getEntityKey(): string
    {
        try {
            return static::entityKey()->value;
        } catch (RuntimeException) {
            // Legacy fallback for enums not yet migrated (FooterLinks etc.)
            $className = basename(str_replace('\\', '/', static::class));
            $base = str_replace('Links', '', $className);
            // Proper Studly -> snake_case (StockEvent -> stock_event)
            $snake = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $base));
            return $snake;
        }
    }

    public static function getListUrl(): string
    {
        $key = self::getEntityKey();
        return "/admin/{$key}-list/index";
    }

    public static function getAddUrl(): string
    {
        $key = self::getEntityKey();
        return "/admin/{$key}-page/add";
    }

    public static function getEditUrl(int|string $id): string
    {
        $key = self::getEntityKey();
        return "/admin/{$key}-page/{$id}/edit";
    }

    public static function getDeleteUrl(): string
    {
        $key = self::getEntityKey();
        return "/admin/{$key}-delete/delete";
    }

    public static function getConfirmDeletionUrl(): string
    {
        $key = self::getEntityKey();
        return "/admin/{$key}-confirm-deletion/confirm";
    }

    public static function getCancelDeletionUrl(): string
    {
        $key = self::getEntityKey();
        return "/admin/{$key}-confirm-deletion/cancel";
    }

    public static function getSaveUrl(): string
    {
        $key = self::getEntityKey();
        return "/admin/{$key}-save/index";
    }

    public static function getShowUrl(int|string $id): string
    {
        $key = self::getEntityKey();
        return "/admin/{$key}-page/{$id}/show";
    }

    private static function resolveRawEntityKey(): string
    {
        $className = basename(str_replace('\\', '/', static::class));
        $base = str_replace('Links', '', $className);
        // Handle typo: PeoductLinks -> product
        if (strtolower($base) === 'peoduct') {
            return 'product';
        }
        $snake = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $base));
        return $snake;
    }
}