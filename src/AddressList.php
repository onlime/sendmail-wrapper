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
     * The length of quoted strings is limited, as Sendmail ignores the quotes of strings over about 1,250 characters.
     */
    private const string TOKEN = <<<'REGEX'
        ~
          (?<word>   (?: (?&quoted) (?=@) )?+ [^][\s(),;:<>"\\]++ (?: (?<=@) \[ [^][\s(),;<>"\\]*+ ] )?+ )
        | (?<quoted> " (?: [^"\\] | \\. ){0,500}+ " )
        | (?<brackets> \[ [^][(),;<>"\\]*+ ] )
        | (?<space>  (?: \s++ | (?<comment> \( (?: [^()\\]++ | \\. | (?&comment) )*+ \) ) )++ )
        ~xs
        REGEX;

    /**
     * Structure of a well-formed address list, with its tokens replaced by "w" (word), "q" (quoted) and a space:
     * addresses with optional display name, separated by commas (or semicolons), optionally in a group (name: ...;)
     */
    private const string WELL_FORMED = '~^(?>(?:[wq ]+:(?=.*;))? ?(?:w|[wq ]*< ?w? ?>)? ?(?:[,;]|$))++$~';

    /**
     * Count the addresses in an address list.
     *
     * As this is used for throttling, it must never count fewer addresses than the MTA delivers to. MTAs read
     * malformed lists differently (e.g. missing commas, or quotes that are not closed), so every word is counted then.
     */
    public static function count(string $list): int
    {
        $structure = preg_replace_callback(self::TOKEN, fn (array $token) => match (true) {
            isset($token['space']) => ' ',
            isset($token['quoted']) => 'q',
            default => 'w',
        }, $list);

        return $structure !== null && preg_match(self::WELL_FORMED, $structure)
            ? preg_match_all('/[w>] ?(?=[,;]|$)/', $structure)
            : preg_match_all('/[^][\s(),;:<>"\\\\]+/', $list);
    }
}
