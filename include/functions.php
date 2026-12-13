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
