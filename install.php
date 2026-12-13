<?php
/**
 * Install Script
 * Installiert das Spiel und erstellt eine neue Runde.
 *
 * Schritt 1: Sprache wählen
 * Schritt 2: Voraussetzungen prüfen
 * Schritt 3: Datenbank-Zugangsdaten eingeben
 * Schritt 4: Datenbank anlegen, Tabellen erstellen, config.local.php schreiben
 * Schritt 5: Administrator-Account anlegen
 *
 * @author Seberoth
 */

define('DEFAULT_LANG', 'de');
define('HTN_MIN_PHP', '8.2.0');

require_once __DIR__ . '/config.php';

/** Ist das Spiel schon vollständig installiert (Tabellen + Admin vorhanden)? */
function htn_install_complete(): bool
{
    if (!db_table_exists('users')) {
        return false;
    }
    return db_num_rows(db_try_query('SELECT id FROM users LIMIT 1')) > 0;
}

function h($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

$step = (int) ($_GET['step'] ?? 1);
if ($step < 1 || $step > 5) {
    $step = 1;
}

$writable_paths = ['data', 'data/regtmp', 'data/login', 'data/_server1', 'data/_server1/verifyimgs',
    'data/_server1/usrimgs', 'data/_server1/tmp'];
foreach ($writable_paths as $p) {
    if (!is_dir(__DIR__ . '/' . $p)) {
        @mkdir(__DIR__ . '/' . $p, 0775, true);
    }
}

$steps = [
    1 => ['Schritt 1', 'Sprache w&auml;hlen', 'In diesem Schritt wird die Standardsprache festgelegt.'],
    2 => ['Schritt 2', 'Pr&uuml;fen der Einstellungen', 'In diesem Schritt werden verschiedene Einstellungen gepr&uuml;ft.'],
    3 => ['Schritt 3', 'Datenbank', 'In diesem Schritt <i>m&uuml;ssen</i> die Daten angegeben werden, mit denen HTN sp&auml;ter laufen wird.'],
    4 => ['Schritt 4', 'Konfigurieren von HTN', 'In diesem Schritt wird HTN konfiguriert.'],
    5 => ['Schritt 5', 'Administrator', 'In diesem Schritt wird der Administrator-Account angelegt.'],
];
?><!DOCTYPE html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <title>HackTheNet Install</title>
  <meta name="author" content="Seberoth">
  <link rel="stylesheet" href="styles/crystal/style.css" type="text/css">
  <link rel="shortcut icon" href="favicon.ico">
</head>
<body>
  <div class="header">
  <h1>HackTheNet</h1>
   <ul class="navigation">
<?php foreach ($steps as $nr => [$title, $sub, $help]): ?>
    <li>
     <a href="#" title="">
      <?php if ($step === $nr) { echo '<span style="color:red">'; } ?><strong><?php echo $title; ?></strong><?php if ($step === $nr) { echo '</span>'; } ?>
      <br>
      <em><?php echo $sub; ?></em>
     </a>
     <div class="help"><?php echo $help; ?></div>
    </li>
<?php endforeach; ?>
   </ul>
  </div>
  <div id="abook-selpage" class="content">
<?php

if (htn_install_complete()) {
    echo '<h3 id="install-done">HackTheNet ist bereits installiert.</h3>';
    echo '<p>Um neu zu installieren, l&ouml;sche die Datenbank-Tabellen bzw. die Datei <i>config.local.php</i>.</p>';
    echo '<p><a href="pub.php">Weiter</a> zu HackTheNet</p>';
    echo '</div></body></html>';
    exit;
}

$lang_code = preg_match('/^[a-z]{2}$/', (string) ($_POST['lang'] ?? '')) ? $_POST['lang'] : DEFAULT_LANG;

switch ($step) {
    default:
    case 1:
        echo '<h3>Bitte w&auml;hlen Sie die Standardsprache aus</h3>
    <form method="post" action="?step=2">
     <table>
      <tr><th>Sprache</th><td><select name="lang"><option value="de">Deutsch</option></select></td></tr>
      <tr><td><input type="submit" value="   Weiter   "></td></tr>
     </table>
    </form>';
        break;

    case 2:
        $failure = 0;
        echo '<h3>Einstellungen pr&uuml;fen</h3><p>';
        $ok = version_compare(PHP_VERSION, HTN_MIN_PHP, '>=');
        echo 'PHP Version: <span class="' . ($ok ? 'check-ok' : 'check-fail') . '" style="color:' . ($ok ? 'green' : 'red') . '">' . h(PHP_VERSION) . '</span>';
        if (!$ok) {
            echo ' (mindestens ' . HTN_MIN_PHP . ' ben&ouml;tigt)';
            $failure++;
        }
        foreach (['pdo_mysql', 'gd', 'mbstring'] as $ext) {
            $ok = extension_loaded($ext);
            echo '<br>PHP-Erweiterung "' . $ext . '": <span class="' . ($ok ? 'check-ok' : 'check-fail') . '" style="color:' . ($ok ? 'green' : 'red') . '">' . ($ok ? 'vorhanden' : 'fehlt') . '</span>';
            if (!$ok) {
                $failure++;
            }
        }
        foreach ($writable_paths as $p) {
            $ok = is_writable(__DIR__ . '/' . $p);
            echo '<br>Ordner "' . h($p) . '" beschreibbar: <span class="' . ($ok ? 'check-ok' : 'check-fail') . '" style="color:' . ($ok ? 'green' : 'red') . '">' . ($ok ? 'ja' : 'nein') . '</span>';
            if (!$ok) {
                $failure++;
            }
        }
        $ok = is_writable(__DIR__) || is_writable(__DIR__ . '/config.local.php');
        echo '<br>Datei "config.local.php" beschreibbar: <span style="color:' . ($ok ? 'green' : 'orange') . '">' . ($ok ? 'ja' : 'nein') . '</span>';
        if (!$ok) {
            echo ' (die Zugangsdaten m&uuml;ssen dann per Umgebungsvariablen gesetzt werden)';
        }
        echo '</p>';
        if ($failure == 0) {
            echo '<form method="post" action="?step=3">
    <input type="hidden" name="lang" value="' . h($lang_code) . '">
    <p><input type="submit" value="Weiter"> mit Eingabe der Daten</p>
    </form>';
        } else {
            echo '<p>Bitte beheben Sie die rot markierten Punkte.</p>';
        }
        break;

    case 3:
        echo '<h3>Bitte geben Sie die Datenbank-Zugangsdaten ein</h3>
    <form method="post" action="?step=4">
     <table>
      <tr><th>MySQL Benutzername</th><td><input type="text" size="20" name="name" value="' . h($db_username) . '"></td></tr>
      <tr><th>MySQL Passwort</th><td><input type="password" size="20" name="pass" value=""></td></tr>
      <tr><th>MySQL Datenbank</th><td><input type="text" size="20" name="db" value="' . h($database_name) . '"></td></tr>
      <tr><th>MySQL Server</th><td><input type="text" size="20" name="host" value="' . h($db_host) . '"></td></tr>
      <tr><th>MySQL Port</th><td><input type="text" size="6" name="port" value="' . h($db_port) . '"></td></tr>
      <tr><td><input type="submit" value="   Weiter   "></td><td><input type="reset" value="   L&ouml;schen   "></td></tr>
     </table>
    <input type="hidden" name="lang" value="' . h($lang_code) . '">
    </form>';
        break;

    case 4:
        $host = trim((string) ($_POST['host'] ?? ''));
        $port = (int) ($_POST['port'] ?? 3306) ?: 3306;
        $user = trim((string) ($_POST['name'] ?? ''));
        $pass = (string) ($_POST['pass'] ?? '');
        $database = trim((string) ($_POST['db'] ?? ''));
        if ($pass === '' && $user === $db_username && $host === $db_host) {
            // Passwort nicht erneut eingegeben: vorhandene Konfiguration verwenden
            $pass = $db_password;
        }
        $back = '<p><a href="javascript:history.back()"><b>Hier</b></a> klicken, um die Daten nochmals einzugeben.</p>';

        if (!preg_match('/^[A-Za-z0-9_]+$/', $database)) {
            echo '<h3>Ung&uuml;ltiger Datenbankname.</h3>' . $back;
            break;
        }
        try {
            $pdo = new PDO('mysql:host=' . $host . ';port=' . $port . ';charset=utf8mb4', $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
        } catch (PDOException $e) {
            echo '<h3>Es konnte keine Verbindung zur Datenbank hergestellt werden.</h3><p>' . h($e->getMessage()) . '</p>' . $back;
            break;
        }

        try {
            $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $database . '` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            $pdo->exec('USE `' . $database . '`');
            $pdo->exec("SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'");

            $schema = file_get_contents(__DIR__ . '/sql/schema.sql');
            preg_match_all('/CREATE TABLE `([a-z_]+)`/', $schema, $m);
            foreach ($m[1] as $table) {
                $pdo->exec('DROP TABLE IF EXISTS `' . $table . '`');
            }
            foreach (array_filter(array_map('trim', explode(";\n", $schema))) as $sql) {
                $pdo->exec($sql);
            }

            $settings = [
                'max_pc' => '25', 'update_int' => '10800', 'min_attack_def' => '9',
                'min_incative' => '259200', 'remote_hijack' => '172800', 'max_members' => '32',
                'server_limit' => '1000', 'online_time' => '600', 'default_style' => 'anti-ie',
                're_install' => 'false', 'lang' => $lang_code,
            ];
            $stmt = $pdo->prepare('INSERT INTO `setting` (`name`, `value`) VALUES (?, ?)');
            foreach ($settings as $k => $v) {
                $stmt->execute([$k, $v]);
            }
        } catch (PDOException $e) {
            echo '<h3>Die Datenbank konnte nicht erstellt werden!</h3><p>' . h($e->getMessage()) . '</p>' . $back;
            break;
        }

        // Zugangsdaten speichern, falls sie von der aktuellen Konfiguration abweichen
        $config_written = true;
        $content = '';
        if ($host !== $db_host || $port !== (int) $db_port || $user !== $db_username || $pass !== $db_password || $database !== $database_name) {
            $content = "<?php\n// Von install.php erzeugt. Überschreibt die Werte aus config.php.\n"
                . '$db_host = ' . var_export($host, true) . ";\n"
                . '$db_port = ' . var_export($port, true) . ";\n"
                . '$db_username = ' . var_export($user, true) . ";\n"
                . '$db_password = ' . var_export($pass, true) . ";\n"
                . '$database_name = ' . var_export($database, true) . ";\n";
            $config_written = @file_put_contents(__DIR__ . '/config.local.php', $content) !== false;
        }

        echo '<h3 id="db-created">Datenbank wurde erstellt und gef&uuml;llt</h3>';
        if (!$config_written) {
            echo '<p style="color:red">Die Datei config.local.php konnte nicht geschrieben werden. Bitte legen Sie sie mit folgendem Inhalt an:</p><pre>' . h($content) . '</pre>';
        }
        echo '<h3>Administrator-Account anlegen</h3>
    <form method="post" action="?step=5">
     <table>
      <tr><th>Admin Benutzername</th><td><input type="text" size="20" name="admin_name"></td></tr>
      <tr><th>Admin Passwort</th><td><input type="password" size="20" name="admin_pass"></td></tr>
      <tr><th>Admin E-Mail</th><td><input type="text" size="20" name="admin_mail"></td></tr>
      <tr><td><input type="submit" value="   Weiter   "></td><td><input type="reset" value="   L&ouml;schen   "></td></tr>
     </table>
    </form>';
        break;

    case 5:
        if (!db_table_exists('users')) {
            echo '<h3>Die Datenbank ist noch nicht eingerichtet.</h3><p><a href="?step=3">Zur&uuml;ck</a></p>';
            break;
        }
        $admin_name = trim((string) ($_POST['admin_name'] ?? ''));
        $admin_pass = (string) ($_POST['admin_pass'] ?? '');
        $admin_mail = trim((string) ($_POST['admin_mail'] ?? ''));
        if ($admin_name === '' || $admin_pass === '' || filter_var($admin_mail, FILTER_VALIDATE_EMAIL) === false) {
            echo '<h3>Bitte Benutzername, Passwort und eine g&uuml;ltige E-Mail-Adresse angeben.</h3><p><a href="javascript:history.back()">Zur&uuml;ck</a></p>';
            break;
        }
        $now = (string) time();
        db_prepared('INSERT INTO `clusters` (`id`, `name`, `code`, `events`, `tax`, `money`, `points`, `box1`, `box2`, `box3`, `acceptnew`, `rank`)
            VALUES (1, ?, ?, ?, 1, 8, 33, ?, ?, ?, ?, 0)', [
            'Administration', '=ADM!N=', date('H:i') . ' Der Cluster wird durch ' . h($admin_name) . ' gegr&uuml;ndet!',
            'Wichtig', 'Allgemein', 'Alte Beitr&auml;ge', 'yes',
        ]);
        db_prepared("INSERT INTO `pcs` (`id`, `name`, `ip`, `owner`, `owner_name`, `owner_points`, `owner_cluster`, `owner_cluster_code`,
            `cpu`, `ram`, `lan`, `mm`, `bb`, `ads`, `dialer`, `auctions`, `bankhack`, `fw`, `mk`, `av`, `ids`, `ips`, `rh`, `sdk`, `trojan`,
            `credits`, `lmupd`, `country`, `points`, `la`, `di`, `dt`, `lrh`, `upgrcode`)
            VALUES (1, 'NoName', '92.1', 1, ?, 0, 1, '=ADM!N=', '2', 1, '1', '2.5', '1', '1', '0', '0', '0', '0', '0', '0', '0', '0', '0', '0', '0',
            13130, ?, 'afghanistan', 33, '', '', '', '', '')", [$admin_name, $now]);
        $ok = db_prepared("INSERT INTO `users` (`id`, `name`, `email`, `password`, `pcs`, `gender`, `birthday`, `stat`, `liu`, `lic`,
            `clusterstat`, `homepage`, `infotext`, `wohnort`, `la`, `ads`, `bigacc`, `usessl`, `enable_usrimg`, `usrimg_fmt`,
            `noipcheck`, `newmail`, `lastmail`, `points`, `sig_mails`, `sig_board`, `cluster`, `cm`, `login_time`, `sid`, `sid_ip`,
            `sid_pc`, `sid_lastcall`, `locked`, `locked_till`, `locked_by`, `locked_reason`, `stylesheet`, `inbox_full`, `avatar`,
            `rank`, `da_avail`, `acode`, `tcode`, `pcview_ext`, `pcview_sorttype`, `calcrank`, `last_verified`, `verifyimg`,
            `extacc_id`, `level`)
            VALUES (1, ?, ?, ?, '1', 'x', '0.0.0', 1000, ?, ?, 1000, '', '', '', '', 'no', 'yes', 'no', 'no', 'cluster points ranking',
            'no', 0, ?, 33, '', '', 1, '', 0, '', '', 1, 0, 'no', 0, '', '', 'anti-ie', '', '', 0, 'no', '', '', 'yes', '', 'yes',
            0, 0, '', 5)", [$admin_name, $admin_mail, md5($admin_pass), $now, $now, $now]);
        if ($ok === false) {
            echo '<h3>Der Administrator konnte nicht angelegt werden.</h3><p>' . h(db_error()) . '</p>';
            break;
        }
        echo '<h3 id="install-success">HackTheNet wurde erfolgreich installiert.</h3>';
        echo '<p>Bitte l&ouml;schen Sie die Datei <i>install.php</i> oder sch&uuml;tzen Sie sie vor Zugriff.</p>';
        echo '<p><a href="pub.php">Weiter</a> zu HackTheNet</p>';
        break;
}
?>
  </div>
</body>
</html>
