<?php

use Edalzell\Features\RecursiveConfig;

it('merges keyed arrays key by key', function () {
    $defaults = ['connections' => ['timezones' => ['driver' => 'sqlite']]];
    $overrides = ['connections' => ['mysql' => ['driver' => 'mysql']]];

    expect(RecursiveConfig::merge($defaults, $overrides))->toBe([
        'connections' => ['timezones' => ['driver' => 'sqlite'], 'mysql' => ['driver' => 'mysql']],
    ]);
});

it('lets an override win', function () {
    expect(RecursiveConfig::merge(['timezones' => ['driver' => 'sqlite']], ['timezones' => ['driver' => 'mysql']]))
        ->toBe(['timezones' => ['driver' => 'mysql']]);
});

it('replaces a list whole', function () {
    expect(RecursiveConfig::merge(['origins' => ['a.com', 'b.com', 'c.com']], ['origins' => ['x.com']]))
        ->toBe(['origins' => ['x.com']]);
});

it('lets an empty list clear the default', function () {
    expect(RecursiveConfig::merge(['origins' => ['a.com']], ['origins' => []]))->toBe(['origins' => []]);
});

it('replaces a keyed array with a scalar override', function () {
    expect(RecursiveConfig::merge(['cache' => ['driver' => 'file']], ['cache' => false]))->toBe(['cache' => false]);
});
