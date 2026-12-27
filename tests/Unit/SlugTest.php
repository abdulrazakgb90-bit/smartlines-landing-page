<?php

use App\Support\Slug;

it('keeps Arabic letters and hyphenates the rest', function (string $in, string $out) {
    expect(Slug::make($in))->toBe($out);
})->with([
    ['أهلا بكم', 'أهلا-بكم'],
    ['  Smart Store: الجديد!  ', 'smart-store-الجديد'],
    ['مَرْحَبًا', 'مرحبا'],
    ['a--b__c', 'a-b-c'],
    ['!!!', ''],
]);
