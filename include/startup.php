<?php
/**
 * Gemeinsamer Start aller Seiten: Autoloader, Datenbank, Einstellungen.
 * Wird am Ende von config.php eingebunden.
 */

define('DIRSEP', DIRECTORY_SEPARATOR);
define('site_path', dirname(__DIR__) . DIRSEP);

spl_autoload_register(function (string $class_name): void {
    $file = site_path . 'include' . DIRSEP . strtolower($class_name) . '.php';
    if (is_file($file)) {
        include_once $file;
    }
});

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

db_configure($db_host, $db_username, $db_password, $database_name, $db_port ?? 3306);

// Konstanten für ältere Skripte
if (!defined('dbname')) {
    define('dbname', $database_name);
}

date_default_timezone_set('Europe/Berlin');
mb_internal_encoding('UTF-8');
if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}

// Standardwerte der Einstellungen (Tabelle `setting`)
$htn_settings = [
    'max_pc' => '25',
    'update_int' => '10800',
    'min_attack_def' => '9',
    'min_incative' => '259200',
    'remote_hijack' => '172800',
    'max_members' => '32',
    'server_limit' => '1000',
    'online_time' => '600',
    'default_style' => 'anti-ie',
    're_install' => 'false',
    'lang' => 'de',
];

// Einstellungen aus der Datenbank lesen. Ist das Spiel noch nicht installiert,
// gibt es die Tabelle noch nicht.
$htn_installed = false;
if (db_table_exists('setting')) {
    $htn_installed = true;
    $r = db_try_query('SELECT name, value FROM setting');
    while ($row = db_fetch_assoc($r)) {
        $htn_settings[$row['name']] = $row['value'];
    }
}
// Für alten Code, der die Einstellungen noch unter $name erwartet
$name = $htn_settings;

# KONSTANTEN
define('MAX_PCS_PER_USER', (int) $htn_settings['max_pc']); # Maximale Anzahl von PCs pro Benutzer (nur im 2.1er-GAME_MODE)
define('UPDATE_INTERVAL', (int) $htn_settings['update_int']); # Interval für Punkte-Updates in Sekunden
define('MIN_ATTACK_XDEFENCE', (int) $htn_settings['min_attack_def']);
define('MIN_INACTIVE_TIME', (int) $htn_settings['min_incative']); # Inaktive Zeit vor möglichem Angriff
define('REMOTE_HIJACK_DELAY', (int) $htn_settings['remote_hijack']); # Wartezeit zwischen zwei Remote Hijacks
define('MAX_USERS_PER_SERVER', (int) $htn_settings['server_limit']); # Maximale Anzahl von Spielern pro Server
define('SID_ONLINE_TIMEOUT', (int) $htn_settings['online_time']);
define('MAX_CLUSTER_MEMBERS', (int) $htn_settings['max_members']); # Maximale Anzahl von Mitgliedern eines Clusters

$t_limit_server = 1; // Server-ID eines Servers der erst später startet
$ts_server_start = mktime(10, 0, 0, 12, 18, 2004); // Wann startet er?
$transfer_ts = mktime(10, 0, 0, 1, 1, 2005); // Ab wann kann man auf ihm überweisen?

# DIVERSES
$STYLESHEET_BASEDIR = 'styles/';

# STYLESHEETS:
$standard_stylesheet = $htn_settings['default_style'];
$stylesheets['standard'] = array('id' => 'standard', 'name' => 'HackTheNet Standard', 'author' => 'HackTheNet-Team', 'bigacc' => 'no');
$stylesheets['crystal'] = array('id' => 'crystal', 'name' => 'HackTheNet Crystal', 'author' => 'HackTheNet-Team', 'bigacc' => 'no');
$stylesheets['konsole'] = array('id' => 'konsole', 'name' => 'Konsole', 'author' => 'Volkmar', 'bigacc' => 'yes');
$stylesheets['anti-ie'] = array('id' => 'anti-ie', 'name' => 'Anti-IE', 'author' => 'Volkmar', 'bigacc' => 'yes');
$stylesheets['modern'] = array('id' => 'modern', 'name' => 'Modern', 'author' => 'Volkmar und xXxUnKnownxXx', 'bigacc' => 'no');
$stylesheets['modern-ie'] = array('id' => 'modern-ie', 'name' => 'Modern für Internet Explorer', 'author' => 'Volkmar und xXxUnKnownxXx', 'bigacc' => 'yes');
