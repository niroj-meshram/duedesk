<?php

use App\Domain\Workspaces\Support\TimeZoneName;

it('maps older time zone names that browsers report to their current names', function (string $reported, string $current) {
    expect(TimeZoneName::current($reported))->toBe($current);
})->with([
    ['Asia/Calcutta', 'Asia/Kolkata'],
    ['Europe/Kiev', 'Europe/Kyiv'],
    ['America/Buenos_Aires', 'America/Argentina/Buenos_Aires'],
    ['Asia/Saigon', 'Asia/Ho_Chi_Minh'],
    ['Etc/UTC', 'UTC'],
]);

it('leaves current and unknown names unchanged', function (string $name) {
    expect(TimeZoneName::current($name))->toBe($name);
})->with(['Europe/Berlin', 'Asia/Kolkata', 'UTC', 'Mars/Olympus_Mons']);

it('only maps to names that PHP accepts on every platform', function () {
    $missing = array_diff(TimeZoneName::currentNames(), DateTimeZone::listIdentifiers());

    expect($missing)->toBeEmpty();
});
