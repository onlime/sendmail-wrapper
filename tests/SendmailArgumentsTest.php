<?php

declare(strict_types=1);

use Onlime\SendmailWrapper\SendmailArguments;

it('splits arguments into options and recipients', function (array $args, array $recipients) {
    expect((new SendmailArguments($args))->recipients)->toBe($recipients);
})->with([
    'no arguments' => [[], []],
    'options only' => [['-t', '-i', '-oi', '-odb', '-oem', '-bm', '-v'], []],
    'combined flags' => [['-ti', '-toi', 'a@x.ch'], ['a@x.ch']],
    'joined values' => [['-fs@x.ch', '-FJohn Doe', '-Nnever', 'a@x.ch'], ['a@x.ch']],
    'separate values' => [['-f', 's@x.ch', '-r', 's@x.ch', '-F', 'John', '-if', 's@x.ch', 'a@x.ch'], ['a@x.ch']],
    'missing value' => [['-t', '-f'], []],
    'end of options' => [['-i', '--', 'a@x.ch', '-f', 'b@x.ch'], ['a@x.ch', '-f', 'b@x.ch']],

    // the MTA delivers to all recipients that these arguments try to hide
    'option as value of -f' => [['-f', '-f', 'a@x.ch', 'b@x.ch'], ['a@x.ch', 'b@x.ch']],
    'end of options as value of -f' => [['-f', '--', 'a@x.ch'], ['a@x.ch']],
    'options after a recipient' => [['a@x.ch', '-f', 'b@x.ch'], ['a@x.ch', '-f', 'b@x.ch']],
    'options after a dash' => [['-', '-f', 'b@x.ch'], ['-', '-f', 'b@x.ch']],
    'options after an empty argument' => [['', '-f', 'b@x.ch'], ['', '-f', 'b@x.ch']],
    'options after an unknown option' => [['-V', 'ab', '-f', 'a@x.ch'], ['-V', 'ab', '-f', 'a@x.ch']],
]);

it('detects whether recipients are extracted from the headers', function (array $args, bool $extracts) {
    expect((new SendmailArguments($args))->extractsRecipients)->toBe($extracts);
})->with([
    [['-t', '-i'], true],
    [['-it'], true],
    [['-i', '-ftest@example.com', 'a@example.com'], false],
    [['-f', '-t', 'a@example.com'], false],
    [['-i', '--', '-t'], false],
    // any option could follow an unknown one
    [['-V', 'ab', '-t'], true],
]);
