<?php

declare(strict_types=1);

use Onlime\SendmailWrapper\AddressList;

it('counts the addresses in an address list', function (string $list, int $count) {
    expect(AddressList::count($list))->toBe($count);
})->with([
    'empty' => ['', 0],
    'whitespace and empty elements' => [' , ,, ', 0],
    'single address' => ['a@example.com', 1],
    'multiple addresses' => ['a@example.com, b@example.com,c@example.com', 3],
    'empty elements' => ['a@example.com,, b@example.com,', 2],
    'name-addr' => ['Doe <john@example.com>, Jane Doe <jane@example.com>', 2],
    'quoted display name with comma' => ['"Doe, John" <john@example.com>', 1],
    'quoted display name with special chars' => ['"Doe: \"John\"; <x@y>, (z)" <john@example.com>, b@example.com', 2],
    'quoted local part' => ['"john,doe"@example.com', 1],
    'comment with comma' => ['john@example.com (Doe, John), jane@example.com', 2],
    'nested comments' => ['john@example.com (a (b, c) d), (x) jane@example.com (y)', 2],
    'encoded display name' => ['=?UTF-8?Q?M=C3=BCller=2C_Hans?= <hans@example.com>', 1],
    'group' => ['Team: a@example.com, b@example.com;, c@example.com', 3],
    'empty group' => ['undisclosed-recipients:;', 0],
    'obsolete route' => ['<@route1,@route2:john@example.com>', 1],
    'local part only' => ['john', 1],
    'missing comma' => ['a@example.com b@example.com c@example.com', 3],
    'missing comma after name-addr' => ['Doe <john@example.com> jane@example.com', 2],
    'unclosed angle bracket' => ['Doe <john@example.com, jane@example.com', 2],
    'address as display name' => ['john@example.com <john@example.com>', 1],
    'display name with brackets' => ['[My Shop] Info <info@example.com>', 1],
    'domain literal' => ['john@[192.0.2.1], jane@[IPv6:2001:db8::1]', 2],
]);

// Postfix (or Exim) delivers to at least that many recipients
it('does not allow hiding addresses from being counted', function (string $list, int $count) {
    expect(AddressList::count($list))->toBeGreaterThanOrEqual($count);
})->with([
    'quotes in comments' => ['a@example.com ("), b@example.com, c@example.com (")', 3],
    'escaped quotes' => ['\\", a@example.com, b@example.com, \\\\"', 2],
    'parentheses in domain literals' => ['a@[(], b@example.com, c@example.com, d@[)]', 4],
    'commas in domain literal' => ['a@[x, b@example.com, c@example.com, x]', 2],
    'unclosed quote' => ['a@example.com, b@example.com "', 2],
    'unclosed comment' => ['a@example.com, b@example.com (', 2],
    'unopened angle bracket' => ['a@example.com> b@example.com', 2],
    'quoted addresses, missing commas' => ['"a@example.com" "b@example.com" "c@example.com"', 3],
    'local parts only, missing commas' => ['a b c', 3],
    'colon after addresses, missing commas' => ['a@example.com b@example.com c@example.com:d@example.com', 3],
    'colon after quoted addresses' => ['"a@example.com" "b@example.com": c@example.com', 2],
]);

it('counts like imap_rfc822_parse_adrlist() for valid address lists', function (string $list) {
    expect(AddressList::count($list))->toBe(count(imap_rfc822_parse_adrlist($list, 'example.com')));
})->with([
    'a@example.com',
    'a@example.com, b@example.com, c@example.com',
    'Doe <john@example.com>, "Doe, Jane" <jane@example.com>',
    'john@example.com (Doe, John), jane@example.com',
    '"john,doe"@example.com, x@example.com',
    'john',
])->skip(! function_exists('imap_rfc822_parse_adrlist'), 'ext-imap not available');
