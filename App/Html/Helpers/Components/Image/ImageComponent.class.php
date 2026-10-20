<?php

declare(strict_types=1);

class ImageComponent implements StandAloneComponentInterface
{
    #[Override]
    public function build(?mixed $params = null): null|array|AbstractHtmlComponent
    {
        throw new Exception('Not implemented');
    }
}