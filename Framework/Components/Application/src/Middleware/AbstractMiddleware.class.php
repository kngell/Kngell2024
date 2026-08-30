<?php

declare(strict_types=1);

abstract class AbstractMiddleware implements MiddlewareInterface
{
    private App $app;

    public function setApp(App $app): void
    {
        $this->app = $app;
    }

    protected function getApp(): App
    {
        return $this->app;
    }

    protected function redirect(string $url, bool|HttpStatusCode $permanent = true): Response
    {
        return Rooter::redirect($url, $permanent);
    }
}
