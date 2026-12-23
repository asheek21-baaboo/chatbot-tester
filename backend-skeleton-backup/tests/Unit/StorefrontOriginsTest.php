<?php

use App\Http\Cors\StorefrontOrigins;

it('keeps only exact https host origins', function () {
    expect(StorefrontOrigins::normalize([
        '*',
        'https://*.example.com',
        'http://shop.example.com',
        'https://shop.example.com/products/hat',
        'https://user:pass@shop.example.com',
        'https://shop.example.com:443',
        'https://127.0.0.1',
        'https://localhost',
        'https://shop.example.com',
        ' https://Other.Example.com ',
    ]))->toBe([
        'https://shop.example.com',
        'https://other.example.com',
    ]);
});

it('drops a wildcard written as a comma-separated string', function () {
    expect(StorefrontOrigins::normalize('https://shop.example.com, *'))
        ->toBe(['https://shop.example.com']);
});
