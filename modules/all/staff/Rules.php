<?php

declare(strict_types=1);

namespace RealmForge\Modules\Staff;

/**
 * What the staff list accepts, with no database: a member's name and role, and the two ways to reach them. A contact is
 * either `player` (the account name of a player, to be written to in game) or `address` (an email address or a web link
 * the admin chooses). Anything else is refused, so a page never links to a `javascript:` or `data:` address.
 */
final class Rules
{
    public const PLAYER = 'player';
    public const ADDRESS = 'address';
    public const KINDS = [self::PLAYER, self::ADDRESS];

    /** The most people a list holds. */
    public const MAX_MEMBERS = 100;
    public const NAME_MAX = 60;
    public const ROLE_MAX = 60;
    public const CONTACT_MAX = 190;

    /** The roles the admin form suggests; any other word is as good. */
    public const SUGGESTED_ROLES = ['Administrator', 'Moderator', 'Support'];

    /** Text with its edges trimmed and every run of white space made a single space. */
    public static function clean(mixed $value): string
    {
        return trim((string)preg_replace('/\s+/u', ' ', is_string($value) ? $value : ''));
    }

    /**
     * Check what the admin typed for one member.
     * @param array<string,mixed> $input name, role, kind and contact
     * @return array{0:?array{name:string,role:string,kind:string,contact:string},1:list<string>} the clean member (null when
     *     anything is wrong) and a sentence for each thing that is wrong
     */
    public static function member(array $input): array
    {
        $errors = [];
        $name = self::clean($input['name'] ?? '');
        $role = self::clean($input['role'] ?? '');
        $kind = is_string($input['kind'] ?? null) ? $input['kind'] : '';
        $contact = self::clean($input['contact'] ?? '');
        foreach (['Name' => [$name, self::NAME_MAX], 'Role' => [$role, self::ROLE_MAX]] as $label => [$text, $max]) {
            if ($text === '' || mb_strlen($text) > $max) {
                $errors[] = "$label must be 1 to $max characters.";
            } elseif (preg_match('/[\p{C}]/u', $text) === 1) {
                $errors[] = "$label may not hold control characters.";
            }
        }
        if (!in_array($kind, self::KINDS, true)) {
            $errors[] = 'Choose how to reach this person.';
        } elseif ($kind === self::PLAYER && preg_match('/^[A-Za-z0-9][A-Za-z0-9 _.-]{0,22}[A-Za-z0-9]$/', $contact) !== 1) {
            $errors[] = 'Give the account name of the player to write to.';
        } elseif ($kind === self::ADDRESS && self::href(self::ADDRESS, $contact) === null) {
            $errors[] = 'Give an email address, or a web link that starts with http:// or https://, of at most ' . self::CONTACT_MAX . ' characters.';
        }
        return $errors === [] ? [['name' => $name, 'role' => $role, 'kind' => $kind, 'contact' => $contact], []] : [null, $errors];
    }

    /**
     * Where a visitor's click on an address goes: `mailto:` for an email address, the link itself for an http or https
     * one, and null for anything else (and for any contact that is not an address).
     */
    public static function href(string $kind, string $contact): ?string
    {
        if ($kind !== self::ADDRESS || $contact === '' || strlen($contact) > self::CONTACT_MAX) {
            return null;
        }
        if (filter_var($contact, FILTER_VALIDATE_EMAIL) !== false) {
            return 'mailto:' . $contact;
        }
        $scheme = strtolower((string)parse_url($contact, PHP_URL_SCHEME));
        if (($scheme === 'http' || $scheme === 'https') && filter_var($contact, FILTER_VALIDATE_URL) !== false
            && (string)parse_url($contact, PHP_URL_HOST) !== '') {
            return $contact;
        }
        return null;
    }
}
