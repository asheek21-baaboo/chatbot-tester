<?php

use App\Storefront\ParsedProductRef;
use App\Storefront\StorefrontUrlParser;
use Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature');

function parseStorefrontUrl(string $url): ParsedProductRef
{
    return app(StorefrontUrlParser::class)->parse($url);
}
