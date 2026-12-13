<?php
//******************// BEGINN DER HAUPT-KONFIGURATION //******************//
// Diese Datei wird von install.php erzeugt. Alle Werte können auch über
// Umgebungsvariablen (HTN_DB_HOST, HTN_DB_PORT, HTN_DB_USER, HTN_DB_PASSWORD,
// HTN_DB_NAME, HTN_ADMIN_EMAIL) gesetzt werden, z.B. für Docker.

# DATENBANKEN:
$enable_multi_server_support = false; // Soll es mehrere Spielwelten geben?

// Hier DB-Name eintragen, falls es nur einen Server (=nur eine Datenbank gibt)
$database_name = getenv('HTN_DB_NAME') ?: 'htn2';
$database_prefix = '';
$database_suffix = '';

$db_host = getenv('HTN_DB_HOST') ?: 'localhost';
$db_port = (int) (getenv('HTN_DB_PORT') ?: 3306);
$db_username = getenv('HTN_DB_USER') ?: 'root';
$db_password = getenv('HTN_DB_PASSWORD') ?: '';

# VERSCHIEDENE EINSTELLUNGEN:
$admin_email = getenv('HTN_ADMIN_EMAIL') ?: 'admin@example.org'; // Email-Adresse des Administrators!
$account_activation_per_email = false; // Account-Freischaltung per Email ?
$enable_visual_confirmation = false; // Anti-Bot-Bildchen?
// Um Anti-Bot-Bildchen generieren zu lassen, /new_images.php?code=sdap432i aufrufen.

$GAME_MODE = '2.1';
// hier 2.0 oder 2.1 eintragen:
// 2.1: max. 25 PCs, undendlich weit upgradebare Items
// 2.0: unendliche viele PCs, Upgrades begrenzt -> pro PC max. 1024 Punkte

# KEINE MITSPIELER:
$no_ranking_users['server1'] = '1'; // durch Komma getrennte User-IDs von nicht in der Rangliste zu führenden Spielern
$no_ranking_cluster['server1'] = 1; // Nur eine Angabe möglich für ID des Admin-Clusters

//******************// ENDE DER HAUPT-KONFIGURATION //******************//

// Lokale Einstellungen (von install.php geschrieben, nicht im Git)
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

require_once __DIR__ . '/include/startup.php';
