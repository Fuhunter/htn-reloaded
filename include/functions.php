<?php
/**
 * Allgemeine Hilfsfunktionen, die keiner Klasse zugeordnet sind.
 */

/**
 * Ersatz für das seit PHP 8.1 veraltete strftime() mit deutschen Namen.
 * Unterstützt die im Spiel verwendeten Platzhalter.
 */
function htn_strftime(string $format, ?int $timestamp = null): string
{
    static $days = ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'];
    static $daysShort = ['So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa'];
    static $months = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli',
        'August', 'September', 'Oktober', 'November', 'Dezember'];
    static $monthsShort = [1 => 'Jan', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez'];

    $ts = $timestamp ?? time();
    return preg_replace_callback('/%([a-zA-Z%])/', function (array $m) use ($ts, $days, $daysShort, $months, $monthsShort): string {
        switch ($m[1]) {
            case 'a': return $daysShort[(int) date('w', $ts)];
            case 'A': return $days[(int) date('w', $ts)];
            case 'b':
            case 'h': return $monthsShort[(int) date('n', $ts)];
            case 'B': return $months[(int) date('n', $ts)];
            case 'd': return date('d', $ts);
            case 'e': return sprintf('%2d', (int) date('j', $ts));
            case 'H': return date('H', $ts);
            case 'I': return date('h', $ts);
            case 'M': return date('i', $ts);
            case 'S': return date('s', $ts);
            case 'm': return date('m', $ts);
            case 'y': return date('y', $ts);
            case 'Y': return date('Y', $ts);
            case 'p': return date('A', $ts);
            case 'j': return sprintf('%03d', (int) date('z', $ts) + 1);
            case 'x': return date('d.m.Y', $ts);
            case 'X':
            case 'T': return date('H:i:s', $ts);
            case 'R': return date('H:i', $ts);
            case 'D': return date('m/d/y', $ts);
            case '%': return '%';
            default: return $m[0];
        }
    }, $format);
}

/**
 * Passwords
 * ---------
 * Stored with password_hash(): Argon2id where PHP supports it (recommended by
 * OWASP), otherwise PHP's default (bcrypt). Old installations stored unsalted
 * MD5 hashes; those are still accepted once and replaced at the next login.
 */
function htn_password_algo(): string|int|null
{
    return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
}

function htn_password_hash(string $password): string
{
    return password_hash($password, htn_password_algo());
}

/** True for a hash in the old format (32 hex digits of unsalted MD5). */
function htn_password_is_legacy(string $stored): bool
{
    return preg_match('/^[a-f0-9]{32}$/i', $stored) === 1;
}

/**
 * Checks a password against the stored hash. If it is correct and the hash is
 * outdated (MD5 or other parameters), $rehash receives a new hash to store.
 */
function htn_password_verify(string $password, string $stored, ?callable $rehash = null): bool
{
    if ($stored === '' || $password === '') {
        return false;
    }
    if (htn_password_is_legacy($stored)) {
        $ok = hash_equals(strtolower($stored), md5($password));
        $outdated = true;
    } else {
        $ok = password_verify($password, $stored);
        $outdated = $ok && password_needs_rehash($stored, htn_password_algo());
    }
    if ($ok && $outdated && $rehash !== null) {
        $rehash(htn_password_hash($password));
    }
    return $ok;
}
