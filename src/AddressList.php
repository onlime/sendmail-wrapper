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
     * One entry of a well-formed address list, up to and including the separator.
     *
     * Quotes have no meaning in comments and vice versa, so both must be matched in a single pass from left to right.
     * Removing one before the other would hide the addresses in between, e.g.
     * a@example.com ("), b@example.com, c@example.com (")
     *
     * @see https://regex101.com/r/CbRk02/1 demo with sample address lists
     */
    private const string ENTRY = <<<'REGEX'
        ~\G
        (?: (?&name) : (?&closed) )?+                             # start of a group ("name: a@example.com, ...;")
        (?&blank)
        (?<address> (?&name)? < (?&blank) (?&word)? (?&blank) >   # address with optional display name
                  | (?&word) )?+                                  # address only
        (?&blank)
        (?: [,;] | \z )

        (?(DEFINE)
            (?<name>    (?: (?&word) | (?&quoted) | \[ [^][(),;<>"\\]*+ ] | \s | (?&comment) )++ )
            (?<word>    (?: (?&quoted) (?=@) )?+ [^][\s(),;:<>"\\]++ (?: (?<=@) \[ [^][\s(),;<>"\\]*+ ] )?+ )
            (?<quoted>  " (?: [^"\\] | \\. )*+ " )
            (?<comment> \( (?: [^()\\] | \\. | (?&comment) )*+ \) )
            (?<blank>   (?: \s | (?&comment) )*+ )
            (?<closed>  (?= (?: [^;"(]++ | (?&quoted) | (?&comment) )*+ ; ) )   # followed by the ";" of the group
        )
        ~xs
        REGEX;

    /** Sendmail ignores quotes in addresses over about 1,250 characters (or less, if they consist of many words) */
    private const int MAX_ENTRY_LENGTH = 500;

    /**
     * Count the addresses in an address list.
     *
     * As this is used for throttling, it must never count fewer addresses than the MTA delivers to. MTAs read
     * malformed lists differently (e.g. missing commas, or quotes that are not closed), so every word is counted then.
     */
    public static function count(string $list): int
    {
        preg_match_all(self::ENTRY, $list, $entries);

        $wellFormed = implode('', $entries[0]) === $list
            && max(array_map(strlen(...), $entries[0])) <= self::MAX_ENTRY_LENGTH;

        return $wellFormed
            ? count(array_filter($entries['address'], strlen(...)))
            : preg_match_all('/[^][\s(),;:<>"\\\\]+/', $list);
    }
}
