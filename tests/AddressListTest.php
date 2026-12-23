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
    'escaped parenthesis in comment' => ['john@example.com (a \\) b, c), jane@example.com', 2],
    'escaped line break in quoted string' => ["\"Doe,\\\n John\" <john@example.com>", 1],
    'comment with comma' => ['john@example.com (Doe, John), jane@example.com', 2],
    'nested comments' => ['john@example.com (a (b, c) d), (x) jane@example.com (y)', 2],
    'encoded display name' => ['=?UTF-8?Q?M=C3=BCller=2C_Hans?= <hans@example.com>', 1],
    'group' => ['Team: a@example.com, b@example.com;, c@example.com', 3],
    'empty group' => ['undisclosed-recipients:;', 0],
    'local part only' => ['john', 1],
    'numeric local parts' => ['0, 1', 2],
    'address as display name' => ['john@example.com <john@example.com>', 1],
    'display name with brackets' => ['[My Shop] Info <info@example.com>', 1],
    'domain literal' => ['john@[192.0.2.1], jane@[IPv6:2001:db8::1]', 2],
    'separated by semicolons' => ['a@example.com; b@example.com;', 2],
    'folded lines' => ["a@example.com,\r\n\tb@example.com,\n Doe\n <john@example.com>", 3],
    'raw UTF-8 display name' => ['à la carte <a@example.com>, Noël Dupré <b@example.com>', 2],
    'display name with quotes and comment' => ['"Doe" John "Jr." (home) <john@example.com> (x), "" <b@example.com>', 2],
    'group with display names' => ['My Team: "Doe, John" <john@example.com>, b@example.com;', 2],
    'multiple groups' => ['A: a@example.com;, B: b@example.com, c@example.com;', 3],
    'null address' => ['<>', 1],
]);

it('counts every word of a malformed address list', function (string $list, int $count) {
    expect(AddressList::count($list))->toBe($count);
})->with([
    'missing comma' => ['a@example.com b@example.com c@example.com', 3],
    'missing comma after name-addr' => ['Doe <john@example.com> jane@example.com', 3],
    'unclosed angle bracket' => ['Doe <john@example.com, jane@example.com', 3],
    'unquoted colon in display name' => ['Info: Shop <a@example.com>', 3],
    'obsolete route' => ['<@route1,@route2:john@example.com>', 3],
    'domain literal with commas' => ['a@[b@example.com,c@example.com]', 3],
    'display name with commas in brackets' => ['[a@example.com, b@example.com] <c@example.com>', 3],
    'deeply nested comment' => [str_repeat('(', 200_000) . str_repeat(')', 200_000) . 'a@example.com', 1],
    'domain literal with spaces' => ['a@[b@example.com c@example.com]', 3],
    'colon after group' => ['Team: a: b@example.com;', 3],
    'only special characters' => ['"(<[;', 0],
]);

it('counts large address lists', function (string $address) {
    expect(AddressList::count(implode(",\r\n ", array_fill(0, 20_000, $address))))->toBe(20_000);
})->with(['john@example.com', '"Doe, John" <john@example.com> (home)']);

// Postfix, Exim or Sendmail deliver to that many recipients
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
    'comma list in angle brackets' => ['<a@example.com, b@example.com, c@example.com>', 3],
    'comma list in obsolete route' => ['<@a:b:c, a@example.com, b@example.com, c@example.com, >', 3],
    'addresses before a colon, unopened angle bracket' => ['a@example.com b@example.com c@example.com: d <d@example.com> ; e >', 4],
    'addresses before a colon, semicolon in comment' => ['a@example.com b@example.com: c@example.com (;)', 3],
    'addresses before a colon, semicolon in quotes' => ['a@example.com b@example.com: ";" <c@example.com>', 3],
    'overlong display name' => [str_repeat('x ', 600) . '"a@example.com, b@example.com, c@example.com" <d@example.com>', 3],
    'missing comma in angle brackets' => ['<a@example.com b@example.com>', 2],
    'missing comma after quotes' => ['"a@example.com"b@example.com', 2],
    'comma list in angle brackets with display name' => ['Doe <a@example.com, b@example.com>', 2],
    'special characters in square brackets' => ['[(] <a@example.com>, b@example.com, [)] <c@example.com>', 3],
    'square brackets as local part' => ['[a@example.com b@example.com c@example.com]@example.com', 3],
    'addresses in square brackets' => ['[a@example.com b@example.com c@example.com]', 3],
    'addresses joined by dots' => ['a@example.com . b@example.com . "c@example.com"', 3],
    'quoted list' => ['"a@example.com, b@example.com, c@example.com"', 3],
    'overlong quoted string' => ['"' . str_repeat('x', 1500) . ', a@example.com, b@example.com, c@example.com" <d@example.com>', 3],
    'unusual whitespace' => ["a@example.com \x0b b@example.com \f c@example.com", 3],
    'escaped line break' => ["a@example.com\\\n b@example.com", 2],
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
