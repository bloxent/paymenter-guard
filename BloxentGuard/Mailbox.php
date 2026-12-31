<?php

namespace Paymenter\Extensions\Others\BloxentGuard;

/** E-mail addresses: which are the same mailbox, and which are thrown away after an hour. */
final class Mailbox
{
    /** Lower case, without spaces. */
    public static function plain(string $mail): string
    {
        return mb_strtolower(trim($mail));
    }

    /** One mailbox has one name here: "A.Name+shop@gmail.com" and "aname@googlemail.com" are the same. */
    public static function one(string $mail): string
    {
        [$name, $domain] = array_pad(explode('@', self::plain($mail), 2), 2, '');
        $name = explode('+', $name, 2)[0];
        if (in_array($domain, ['gmail.com', 'googlemail.com'], true)) {
            return str_replace('.', '', $name).'@gmail.com';
        }

        return "$name@$domain";
    }

    /** Is the address this one, or of this domain or one below it? */
    public static function matches(string $mail, string $value): bool
    {
        $value = self::plain($value);
        if (str_contains($value, '@')) {
            return self::one($mail) === self::one($value);
        }
        $domain = substr((string) strrchr($mail, '@'), 1);

        return $domain === $value || str_ends_with($domain, ".$value");
    }

    public static function thrownAway(string $mail): bool
    {
        static $known;
        $known ??= array_flip(require __DIR__.'/data/throwaway.php');
        $parts = explode('.', substr((string) strrchr(self::plain($mail), '@'), 1));
        for (; count($parts) > 1; array_shift($parts)) {
            if (isset($known[implode('.', $parts)])) {
                return true;
            }
        }

        return false;
    }
}
