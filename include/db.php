<?php
/**
 * Datenbank-Schicht auf Basis von PDO.
 *
 * Ersetzt die in PHP 7 entfernte mysql_*-Erweiterung. Die Funktionen
 * entsprechen in ihrem Verhalten den alten mysql_*-Funktionen, damit der
 * bestehende Spielcode nur umbenannt werden musste:
 *
 *   mysql_query()          -> db_query()   (bzw. $dbc->db_query())
 *   mysql_fetch_assoc()    -> db_fetch_assoc()
 *   mysql_num_rows()       -> db_num_rows()
 *   mysql_result()         -> db_result()
 *   mysql_escape_string()  -> db_escape()
 *   ...
 *
 * Neue Abfragen sollten Prepared Statements verwenden: db_prepared().
 */

/**
 * Ergebnis einer SELECT-Abfrage. Die Zeilen werden komplett gepuffert, damit
 * db_num_rows(), db_result() und db_data_seek() wie früher funktionieren.
 */
final class DbResult
{
    /** @var list<array<string, mixed>> */
    public array $rows;
    public int $pos = 0;

    /** @param list<array<string, mixed>> $rows */
    public function __construct(array $rows)
    {
        $this->rows = $rows;
    }
}

/** Verbindungsdaten setzen (wird von config.php aufgerufen). */
function db_configure(string $host, string $user, string $password, string $dbname, int $port = 3306): void
{
    $GLOBALS['__db_config'] = [
        'host' => $host,
        'user' => $user,
        'password' => $password,
        'dbname' => $dbname,
        'port' => $port,
    ];
}

/**
 * Liefert die gemeinsame PDO-Verbindung. Verbindet beim ersten Aufruf.
 * Gibt null zurück, wenn keine Verbindung möglich ist.
 */
function db_connection(bool $die_on_error = true): ?PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $cfg = $GLOBALS['__db_config'] ?? null;
    if ($cfg === null) {
        if ($die_on_error) {
            die('Datenbank ist nicht konfiguriert.');
        }
        return null;
    }
    $dsn = 'mysql:host=' . $cfg['host'] . ';port=' . (int) $cfg['port'] . ';charset=utf8mb4';
    if ($cfg['dbname'] !== '') {
        $dsn .= ';dbname=' . $cfg['dbname'];
    }
    try {
        $pdo = new PDO($dsn, $cfg['user'], $cfg['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => true,
            PDO::ATTR_STRINGIFY_FETCHES => true,
        ]);
        // Der alte Code verlässt sich auf das tolerante Verhalten von MySQL 4/5.0
        // (z.B. '' in INT-Spalten, fehlende Default-Werte).
        $pdo->exec("SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'");
        // MySQL 8 caches table statistics (SHOW TABLE STATUS) for a day by default.
        // MariaDB does not know this variable, so failing here is fine.
        try {
            $pdo->exec('SET SESSION information_schema_stats_expiry = 0');
        } catch (PDOException) {
        }
    } catch (PDOException $e) {
        $GLOBALS['__db_error'] = $e->getMessage();
        if ($die_on_error) {
            die('Datenbankzugriff gescheitert! Bitte nochmal probieren.');
        }
        return null;
    }
    return $pdo;
}

/**
 * Führt eine SQL-Abfrage aus und bricht bei einem Fehler mit einer Meldung ab
 * (Verhalten des alten db_query()).
 *
 * @return DbResult|bool
 */
function db_query(string $sql)
{
    $r = db_try_query($sql);
    if ($r === false) {
        $msg = db_error();
        error_log('SQL-Fehler: ' . $msg . ' in Abfrage: ' . $sql);
        die('<tt>' . htmlspecialchars($sql) . '</tt><br />caused an error:<br />' . htmlspecialchars($msg));
    }
    return $r;
}

/**
 * Führt eine SQL-Abfrage aus (Verhalten von mysql_query()).
 *
 * @return DbResult|bool DbResult bei Abfragen mit Ergebnis, true bei
 *                       erfolgreichen Änderungen, false bei Fehlern.
 */
function db_try_query(string $sql)
{
    global $_query_cnt;
    $pdo = db_connection();
    $_query_cnt = ($_query_cnt ?? 0) + 1;
    $GLOBALS['__db_error'] = '';
    try {
        $stmt = $pdo->query($sql);
    } catch (PDOException $e) {
        $GLOBALS['__db_error'] = $e->getMessage();
        $GLOBALS['__db_affected'] = 0;
        return false;
    }
    if ($stmt->columnCount() > 0) {
        $rows = db_rows_without_null($stmt->fetchAll(PDO::FETCH_ASSOC), db_text_columns($stmt));
        $stmt->closeCursor();
        $GLOBALS['__db_affected'] = count($rows);
        return new DbResult($rows);
    }
    $GLOBALS['__db_affected'] = $stmt->rowCount();
    $stmt->closeCursor();
    return true;
}

/**
 * Prepared Statement ausführen.
 *
 * @param array<int|string, mixed> $params
 * @return DbResult|bool
 */
function db_prepared(string $sql, array $params = [])
{
    global $_query_cnt;
    $pdo = db_connection();
    $_query_cnt = ($_query_cnt ?? 0) + 1;
    $GLOBALS['__db_error'] = '';
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    } catch (PDOException $e) {
        $GLOBALS['__db_error'] = $e->getMessage();
        $GLOBALS['__db_affected'] = 0;
        return false;
    }
    if ($stmt->columnCount() > 0) {
        $rows = db_rows_without_null($stmt->fetchAll(PDO::FETCH_ASSOC), db_text_columns($stmt));
        $GLOBALS['__db_affected'] = count($rows);
        return new DbResult($rows);
    }
    $GLOBALS['__db_affected'] = $stmt->rowCount();
    return true;
}

/**
 * Namen der Text-Spalten (VARCHAR, CHAR, TEXT, ENUM) eines Ergebnisses.
 *
 * @return array<string, true>
 */
function db_text_columns(PDOStatement $stmt): array
{
    $text = [];
    for ($i = 0, $n = $stmt->columnCount(); $i < $n; $i++) {
        $meta = $stmt->getColumnMeta($i);
        if ($meta === false) {
            continue;
        }
        $type = strtoupper((string) ($meta['native_type'] ?? ''));
        if (in_array($type, ['VAR_STRING', 'STRING', 'BLOB', 'ENUM', 'SET', ''], true)) {
            $text[$meta['name']] = true;
        }
    }
    return $text;
}

/**
 * Der Spielcode behandelt Textwerte aus der Datenbank als Strings und übergibt
 * sie z.B. an htmlspecialchars() oder nl2br(). Seit PHP 8.1 ist das mit NULL
 * veraltet, daher werden NULL-Werte in Text-Spalten als leere Strings
 * geliefert. In Zahlen-Spalten bleibt NULL erhalten, weil NULL in
 * Rechnungen erlaubt ist, '' aber einen TypeError auslöst.
 *
 * @param list<array<string, mixed>> $rows
 * @param array<string, true> $textColumns
 * @return list<array<string, mixed>>
 */
function db_rows_without_null(array $rows, array $textColumns): array
{
    if ($textColumns === []) {
        return $rows;
    }
    foreach ($rows as &$row) {
        foreach ($textColumns as $k => $_) {
            if (array_key_exists($k, $row) && $row[$k] === null) {
                $row[$k] = '';
            }
        }
    }
    unset($row);
    return $rows;
}

/** @return array<string, mixed>|false */
function db_fetch_assoc($result)
{
    if (!$result instanceof DbResult || !isset($result->rows[$result->pos])) {
        return false;
    }
    return $result->rows[$result->pos++];
}

/** @return list<mixed>|false */
function db_fetch_row($result)
{
    $row = db_fetch_assoc($result);
    return $row === false ? false : array_values($row);
}

/** @return array<int|string, mixed>|false */
function db_fetch_array($result)
{
    $row = db_fetch_assoc($result);
    if ($row === false) {
        return false;
    }
    return array_merge(array_values($row), $row);
}

/** @return object|false */
function db_fetch_object($result)
{
    $row = db_fetch_assoc($result);
    return $row === false ? false : (object) $row;
}

function db_num_rows($result): int
{
    return $result instanceof DbResult ? count($result->rows) : 0;
}

/**
 * Entspricht mysql_result(): Wert eines Feldes aus einer bestimmten Zeile.
 *
 * @param int|string $field Spaltenname oder Spaltennummer
 * @return mixed false, wenn die Zeile/Spalte nicht existiert
 */
function db_result($result, int $row = 0, $field = 0)
{
    if (!$result instanceof DbResult || !isset($result->rows[$row])) {
        return false;
    }
    $data = $result->rows[$row];
    if (is_int($field)) {
        $values = array_values($data);
        return $values[$field] ?? false;
    }
    if (array_key_exists($field, $data)) {
        return $data[$field];
    }
    // "tabelle.spalte" wie bei mysql_result()
    $pos = strrpos($field, '.');
    if ($pos !== false) {
        $short = substr($field, $pos + 1);
        if (array_key_exists($short, $data)) {
            return $data[$short];
        }
    }
    return false;
}

function db_data_seek($result, int $row): bool
{
    if (!$result instanceof DbResult || $row < 0 || $row > count($result->rows)) {
        return false;
    }
    $result->pos = $row;
    return true;
}

function db_insert_id(): int
{
    return (int) db_connection()->lastInsertId();
}

function db_affected_rows(): int
{
    return (int) ($GLOBALS['__db_affected'] ?? 0);
}

function db_error(): string
{
    return (string) ($GLOBALS['__db_error'] ?? '');
}

/** Entspricht mysql_real_escape_string() (ohne umschließende Anführungszeichen). */
function db_escape($value): string
{
    if ($value === null || $value === false) {
        return '';
    }
    if ($value === true) {
        return '1';
    }
    if (is_array($value)) {
        // mysql_escape_string() auf ein Array lieferte früher NULL
        return '';
    }
    $quoted = db_connection()->quote((string) $value);
    return substr($quoted, 1, -1);
}

function db_select_db(string $name): bool
{
    try {
        db_connection()->exec('USE `' . str_replace('`', '``', $name) . '`');
    } catch (PDOException $e) {
        $GLOBALS['__db_error'] = $e->getMessage();
        return false;
    }
    return true;
}

function db_free_result($result): bool
{
    if ($result instanceof DbResult) {
        $result->rows = [];
        $result->pos = 0;
    }
    return true;
}

/** Prüft, ob eine Tabelle existiert. */
function db_table_exists(string $table): bool
{
    $pdo = db_connection(false);
    if ($pdo === null) {
        return false;
    }
    try {
        $stmt = $pdo->prepare('SHOW TABLES LIKE ?');
        $stmt->execute([$table]);
        return $stmt->fetchColumn() !== false;
    } catch (PDOException $e) {
        return false;
    }
}

/** Entspricht mysql_db_query(): Datenbank wählen und Abfrage ausführen. */
function db_db_query(string $dbname, string $sql)
{
    db_select_db($dbname);
    return db_try_query($sql);
}
