<?php

namespace App\Notifications\Messages;

use App\Models\Company;
use App\Models\Lead;

class SmsMessage
{
    /**
     * The characters of the standard SMS alphabet (GSM 03.38). One character
     * outside of it, such as "ê" or "ç", cuts the room per SMS from 160 to 70.
     */
    private const STANDARD = "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";

    /**
     * Standard characters that take two places.
     */
    private const EXTENDED = '^{}\\[~]|€';

    private const PLAIN_PUNCTUATION = ['« ' => '"', ' »' => '"', '«' => '"', '»' => '"', '“' => '"', '”' => '"', '’' => "'", '–' => '-', '—' => '-', '…' => '...', "\u{A0}" => ' ', "\u{202F}" => ' '];

    public readonly string $body;

    public function __construct(
        public readonly Company $company,
        public readonly string $template,
        string $body,
        public readonly ?Lead $lead = null,
        public readonly bool $isVerification = false,
    ) {
        // Typographic punctuation would triple the price of the SMS for no benefit.
        $this->body = strtr($body, self::PLAIN_PUNCTUATION);
    }

    /**
     * What is kept in the logs. A code in use must not be readable in the admin.
     */
    public function loggedBody(): string
    {
        return $this->isVerification && app()->isProduction()
            ? (preg_replace('/\d{6}/', '••••••', $this->body) ?? '')
            : $this->body;
    }

    /**
     * How many SMS the provider bills for this text.
     */
    public function parts(): int
    {
        $length = 0;

        foreach (mb_str_split($this->body) as $character) {
            if (mb_strpos(self::STANDARD, $character) !== false) {
                $length++;
            } elseif (mb_strpos(self::EXTENDED, $character) !== false) {
                $length += 2;
            } else {
                // UTF-16 units: an emoji takes two.
                $units = intdiv(strlen(mb_convert_encoding($this->body, 'UTF-16BE', 'UTF-8')), 2);

                return $units <= 70 ? 1 : (int) ceil($units / 67);
            }
        }

        return $length <= 160 ? 1 : (int) ceil($length / 153);
    }
}
