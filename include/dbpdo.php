<?php

/**
 * Zugriff auf die gemeinsame PDO-Verbindung (siehe include/db.php).
 */
class Dbpdo
{
    public string $error = '';

    public function get_db(): ?PDO
    {
        $pdo = db_connection(false);
        if ($pdo === null) {
            $this->error = 'Fehler beim Öffnen der Datenbank: ' . db_error();
        }
        return $pdo;
    }
}
