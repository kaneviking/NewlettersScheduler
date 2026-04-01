<?php
class ProviderNormalizer
{
    private const EXACT_MAP = [
        // Microsoft (Hotmail / Outlook / Live) — same sending rate limit
        'hotmail.com'       => 'hotmail',
        'hotmail.co.uk'     => 'hotmail',
        'hotmail.fr'        => 'hotmail',
        'hotmail.de'        => 'hotmail',
        'hotmail.it'        => 'hotmail',
        'hotmail.es'        => 'hotmail',
        'hotmail.com.au'    => 'hotmail',
        'hotmail.ca'        => 'hotmail',
        'hotmail.co.jp'     => 'hotmail',
        'hotmail.lv'        => 'hotmail',
        'hotmail.me'        => 'hotmail',
        'hotmail.net'       => 'hotmail',
        'outlook.com'       => 'hotmail',
        'outlook.co.uk'     => 'hotmail',
        'outlook.fr'        => 'hotmail',
        'outlook.de'        => 'hotmail',
        'outlook.it'        => 'hotmail',
        'outlook.es'        => 'hotmail',
        'outlook.com.au'    => 'hotmail',
        'live.com'          => 'hotmail',
        'live.co.uk'        => 'hotmail',
        'live.fr'           => 'hotmail',
        'live.de'           => 'hotmail',
        'msn.com'           => 'hotmail',
        'windowslive.com'   => 'hotmail',

        // Google
        'gmail.com'         => 'gmail',
        'googlemail.com'    => 'gmail',

        // Yahoo
        'yahoo.com'         => 'yahoo',
        'yahoo.co.uk'       => 'yahoo',
        'yahoo.fr'          => 'yahoo',
        'yahoo.de'          => 'yahoo',
        'yahoo.it'          => 'yahoo',
        'yahoo.es'          => 'yahoo',
        'yahoo.com.au'      => 'yahoo',
        'yahoo.ca'          => 'yahoo',
        'yahoo.co.jp'       => 'yahoo',
        'yahoo.co.in'       => 'yahoo',
        'yahoo.net'         => 'yahoo',
        'yahoo.me'          => 'yahoo',
        'yahoo.lv'          => 'yahoo',
        'ymail.com'         => 'yahoo',

        // Apple
        'icloud.com'        => 'apple',
        'me.com'            => 'apple',
        'mac.com'           => 'apple',

        // AOL
        'aol.com'           => 'aol',
        'aol.co.uk'         => 'aol',
        'aim.com'           => 'aol',

        // ProtonMail
        'protonmail.com'    => 'protonmail',
        'protonmail.ch'     => 'protonmail',
        'protonmail.co.uk'  => 'protonmail',
        'protonmail.de'     => 'protonmail',
        'protonmail.lv'     => 'protonmail',
        'protonmail.me'     => 'protonmail',
        'protonmail.net'    => 'protonmail',
        'protonmail.co.jp'  => 'protonmail',
        'proton.me'         => 'protonmail',
        'pm.me'             => 'protonmail',

        // Tuta (formerly Tutanota)
        'tutanota.com'      => 'tuta',
        'tutanota.de'       => 'tuta',
        'tutamail.com'      => 'tuta',
        'tuta.io'           => 'tuta',
        'tuta.net'          => 'tuta',
        'tuta.com'          => 'tuta',
        'tuta.co.uk'        => 'tuta',
        'tuta.co.jp'        => 'tuta',
        'tuta.lv'           => 'tuta',
        'tuta.me'           => 'tuta',
        'tuta.de'           => 'tuta',

        // GMX
        'gmx.com'           => 'gmx',
        'gmx.net'           => 'gmx',
        'gmx.de'            => 'gmx',
        'gmx.at'            => 'gmx',
        'gmx.ch'            => 'gmx',
        'gmx.co.uk'         => 'gmx',
        'gmx.fr'            => 'gmx',
        'gmx.es'            => 'gmx',
        'gmx.us'            => 'gmx',
        'gmx.lv'            => 'gmx',
        'gmx.co.jp'         => 'gmx',

        // Seznam (Czech provider)
        'seznam.cz'         => 'seznam',
        'seznam.net'        => 'seznam',
        'seznam.de'         => 'seznam',
        'seznam.lv'         => 'seznam',
        'seznam.co.uk'      => 'seznam',
        'seznam.co.jp'      => 'seznam',
    ];

    /**
     * Domain name prefix → provider key.
     * Used as a FALLBACK when exact match fails.
     * Catches non-standard TLD combos like gmail.lv, protonmail.me etc.
     */
    private const PREFIX_MAP = [
        'gmail'       => 'gmail',
        'googlemail'  => 'gmail',
        'hotmail'     => 'hotmail',
        'outlook'     => 'hotmail',
        'live'        => 'hotmail',
        'msn'         => 'hotmail',
        'yahoo'       => 'yahoo',
        'ymail'       => 'yahoo',
        'icloud'      => 'apple',
        'aol'         => 'aol',
        'aim'         => 'aol',
        'protonmail'  => 'protonmail',
        'proton'      => 'protonmail',
        'tutanota'    => 'tuta',
        'tuta'        => 'tuta',
        'tutamail'    => 'tuta',
        'gmx'         => 'gmx',
        'seznam'      => 'seznam',
    ];

    /**
     * Normalize an email address to a canonical provider key.
     */
    public function normalize(string $email): string
    {
        $email = strtolower(trim($email));

        if (!str_contains($email, '@')) {
            return 'invalid';
        }

        [, $domain] = explode('@', $email, 2);
        $domain = trim($domain);

        if (empty($domain)) {
            return 'invalid';
        }

        // 1. Exact domain match (fastest, most precise)
        if (isset(self::EXACT_MAP[$domain])) {
            return self::EXACT_MAP[$domain];
        }

        // 2. Prefix match — catches gmail.lv, protonmail.co.jp etc.
        // The prefix is everything before the FIRST dot.
        $prefix = explode('.', $domain)[0];

        if (isset(self::PREFIX_MAP[$prefix])) {
            return self::PREFIX_MAP[$prefix];
        }

        // 3. Unknown provider — give it its own bucket so it doesn't
        //    pile into a catch-all and lose rate-limit control.
        //    Use the full domain as the key.
        return 'other_' . $domain;
    }

    /**
     * Validate email format.
     */
    public function isValid(string $email): bool
    {
        return filter_var(trim($email), FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Extract just the domain from an email.
     */
    public function getDomain(string $email): string
    {
        $parts = explode('@', strtolower(trim($email)), 2);
        return $parts[1] ?? '';
    }
}
