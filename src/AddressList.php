<?php

declare(strict_types=1);

namespace Onlime\SendmailWrapper;

/**
 * Sendmail Wrapper by Onlime GmbH webhosting services
 * https://github.com/onlime/sendmail-wrapper
 *
 * RFC 5322 address list (To, Cc, Bcc header values), replacing ext-imap's imap_rfc822_parse_adrlist()
 * (ext-imap has been unbundled from PHP 8.4).
 *
 * @copyright Copyright (c) Onlime GmbH (https://www.onlime.ch)
 */
final class AddressList
{
    /**
     * Tokens of an address list. They must be matched in a single pass from left to right: Quotes have no meaning in
     * comments and vice versa, so removing one before the other would hide the addresses in between, e.g.
     * a@example.com ("), b@example.com, c@example.com (")
     *
     * @see https://regex101.com/r/j0ClEw/1 demo with sample address lists
     */
    private const string TOKEN = <<<'REGEX'
        ~
          (?<comment> \( (?: [^()\\]++ | \\. | (?&comment) )*+ \) )
        | (?<space>   \s++ )
        | (?<word>    " (?: [^"\\]++ | \\. )*+ "                    # quoted string
                    | \[ [^][(),;<>"\\]*+ ]                         # domain literal
                    | (?: [^][\s(),;:<>@.%!|"\\]++ | \\. )++ )      # atom
        | (?<joiner>  [])@.%!|] )
        ~xs
        REGEX;

    /**
     * Count the addresses in an address list.
     *
     * As this is used for throttling, it must never count fewer addresses than the MTA delivers to. So it errs on
     * the side of counting too many, e.g. both addresses in "a@example.com b@example.com" (missing comma).
     */
    public static function count(string $list): int
    {
        // reduce the list to its structure, e.g. "w<w.w.w>,w.w" for: "Doe, John" <john@example.com>, jane@localhost
        $structure = preg_replace_callback(self::TOKEN, fn (array $token) => match (true) {
            isset($token['joiner']) => '.',
            isset($token['word']) => 'w',
            default => '',
        }, $list);

        // Something is not closed, or a domain literal contains special characters: count every word, as it depends
        // on the MTA which of them are addresses
        if ($structure === null || strpbrk($structure, '("[\\')) {
            return preg_match_all('/[^][\s(),;:<>"\\\\]+/', $list);
        }

        $structure = preg_replace([
            '/<[^<>]*>/',         // single address (A), may contain commas and colons (obsolete route syntax)
            '/>/',                // not opened, but still ends an address
            '/[^,;:A]*:(?=.*;)/', // name of a group ("name: a@example.com, b@example.com;")
            '/[^,;:A]+A/',        // display name of an address
        ], ['A', ',', ',', 'A'], $structure);

        // the remaining elements are addresses without angle brackets, adjacent words miss a comma in between
        return substr_count($structure, 'A')
            + count(preg_split('/[,;A]+/', $structure, -1, PREG_SPLIT_NO_EMPTY))
            + preg_match_all('/w(?=w)/', $structure);
    }
}
