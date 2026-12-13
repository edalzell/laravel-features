<?php

use Edalzell\Features\ArrayMerge;

it('merges keyed arrays key by key', function () {
    $base = ['connections' => ['timezones' => ['driver' => 'sqlite']]];
    $overrides = ['connections' => ['mysql' => ['driver' => 'mysql']]];

    expect(ArrayMerge::deep($base, $overrides))->toBe([
        'connections' => ['timezones' => ['driver' => 'sqlite'], 'mysql' => ['driver' => 'mysql']],
    ]);
});

it('lets an override win', function () {
    expect(ArrayMerge::deep(['timezones' => ['driver' => 'sqlite']], ['timezones' => ['driver' => 'mysql']]))
        ->toBe(['timezones' => ['driver' => 'mysql']]);
});

it('replaces a list whole', function () {
    expect(ArrayMerge::deep(['origins' => ['a.com', 'b.com', 'c.com']], ['origins' => ['x.com']]))
        ->toBe(['origins' => ['x.com']]);
});

it('lets an empty list clear the base', function () {
    expect(ArrayMerge::deep(['origins' => ['a.com']], ['origins' => []]))->toBe(['origins' => []]);
});

it('replaces a keyed array with a scalar override', function () {
    expect(ArrayMerge::deep(['cache' => ['driver' => 'file']], ['cache' => false]))->toBe(['cache' => false]);
});
