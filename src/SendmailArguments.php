<?php

declare(strict_types=1);

namespace Onlime\SendmailWrapper;

/**
 * Sendmail Wrapper by Onlime GmbH webhosting services
 * https://github.com/onlime/sendmail-wrapper
 *
 * Command line arguments passed to sendmail, e.g. through the 5th parameter of PHP's mail() function,
 * split into options and recipients.
 *
 * @copyright Copyright (c) Onlime GmbH (https://www.onlime.ch)
 */
final class SendmailArguments
{
    /**
     * Options that Postfix, Exim and Sendmail understand in the same way: flags like -t and -i, which can be combined,
     * -bm, -oi, -odb, -oem etc., and options with a value, either joined or passed as next argument. This must not match
     * other -o options, as Exim reads the next argument as value of some of them, e.g. -oMa.
     *
     * @see https://regex101.com/r/5o7U1n/1 demo with sample options
     */
    private const string OPTION = '/^-(?=.)(?<flags>[GUimtv]*)(?:bm|o[78im]|o[de]\w*|[BFNORfr](?<value>.*))?$/Ds';

    /** @var list<string> arguments that the MTA (possibly) reads as recipients, each may contain multiple addresses */
    public readonly array $recipients;

    /** Whether the MTA (possibly) sends to the recipients in the message headers as well (-t) */
    public readonly bool $extractsRecipients;

    /**
     * @param  list<string>  $args
     */
    public function __construct(array $args)
    {
        $extract = false;

        while ($args && ($arg = array_shift($args)) !== '--') {
            if (! preg_match(self::OPTION, $arg, $option)) {
                // The first recipient ends the options, all following arguments are recipients. An unknown option is
                // treated the same way, as recipients could be hidden behind it if we wrongly guess that it has a value.
                // Any option from here on could be a -t, as some MTAs also accept options after recipients.
                array_unshift($args, $arg);
                $extract = $extract || preg_grep('/^-/', $args);
                break;
            }
            $extract = $extract || str_contains($option['flags'], 't');
            if (($option['value'] ?? null) === '') {
                array_shift($args);
            }
        }

        $this->recipients = $args;
        $this->extractsRecipients = $extract;
    }
}
