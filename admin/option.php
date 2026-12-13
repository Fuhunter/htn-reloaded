<?php
if ( !defined('IN_HTN') )
{
  die('Hacking attempt');
}
//Einstellungen / Optionen
$error = '';
$ok = '';
$name = $htn_settings;

/** Saves one value in the `setting` table (inserts it if missing). */
function admin_save_setting(string $key, string $value): void
{
    $r = db_prepared('SELECT setting_id FROM setting WHERE name = ?', [$key]);
    if (db_num_rows($r) > 0) {
        db_prepared('UPDATE setting SET value = ? WHERE name = ?', [$value, $key]);
    } else {
        db_prepared('INSERT INTO setting (name, value) VALUES (?, ?)', [$key, $value]);
    }
}

// Prüfen ob Formular versendet wurde
if (($_POST['submit'] ?? '') == 'Speichern')
{
    // Formularfeld => [Einstellung, Fehlermeldung]
    $fields = [
        'pc' => ['max_pc', 'Bitte das Feld Maximale Anzahl der Pc pro Spieler ausfüllen.'],
        'cluster' => ['max_members', 'Bitte Option Maximale Members pro Cluster ausfüllen.'],
        'remote' => ['remote_hijack', 'Bitte Option Remote Hijack Intervall ausfüllen.'],
        'server' => ['server_limit', 'Bitte Option Server Limit ausfüllen.'],
        'online' => ['online_time', 'Bitte Option Online Time ausfüllen.'],
        'style' => ['default_style', 'Bitte Option Standard Layout ausfüllen.'],
        'ircserver' => ['irc_server', 'Bitte den Standard IRC-Server eintragen.'],
    ];
    $values = [];
    foreach ($fields as $field => [$key, $message]) {
        $v = trim((string)($_POST[$field] ?? ''));
        if ($v === '') {
            $error .= $message . '<br>';
        }
        $values[$key] = $v;
    }
    foreach (['max_pc', 'max_members', 'remote_hijack', 'server_limit', 'online_time'] as $key) {
        if ($values[$key] !== '' && !is_numeric($values[$key])) {
            $error .= htmlspecialchars($key) . ' muss eine Zahl sein.<br>';
        }
    }
    if (!isset($stylesheets[$values['default_style']])) {
        $error .= 'Unbekanntes Layout.<br>';
    }
    if ($error == '')
    {
        // Eingabe in Stunden, gespeichert in Sekunden
        $values['remote_hijack'] = (string)(int)round((float)$values['remote_hijack'] * 60 * 60);
        $values['re_install'] = (($_POST['install'] ?? 'true') === '') ? '' : 'true';
        foreach ($values as $key => $v) {
            admin_save_setting($key, $v);
            $name[$key] = $v;
        }
        $ok = 'Einstellungen wurden gespeichert!';
    }
}
// Umrechnen in Std
$name['remote_hijack'] = ((float)($name['remote_hijack'] ?? 0)) / 60 / 60;

?>
<div class="content" id="work">
 <p><?=$error;?><?=$ok;?></p>  
 <h3>Einstellung / Option</h3>

 <FORM action="index.php?m=opt&amp;sid=<?=htmlspecialchars($sid);?>" method="post" class="lock"> 
  <label class="option">Maximale Anzahl der Pc pro Spieler</label>
  <INPUT name="pc" size="1" value="<?php if (isset($name['max_pc'])){echo htmlentities((string)$name['max_pc']);}?>"maxlength="60">
  <label class="rechts">Standard Layout</label>
  <select name="style">
   <option value="standard" <?php if (isset($name['default_style']) && $name['default_style']=="standard"){echo"selected";}?> >standard</option>
   <option value="crystal" <?php if (isset($name['default_style']) && $name['default_style']=="crystal"){echo"selected";}?>>crystal</option>
   <option value="konsole" <?php if (isset($name['default_style']) && $name['default_style']=="konsole"){echo"selected";}?>>konsole</option>
   <option value="anti-ie" <?php if (isset($name['default_style']) && $name['default_style']=="anti-ie"){echo"selected";}?>>anti-ie</option>
   <option value="modern" <?php if (isset($name['default_style']) && $name['default_style']=="modern"){echo"selected";}?>>modern</option>
  </select>
  <br>
  <label class="option">Maximale Members pro Cluster</label>
  <INPUT name="cluster" size="1" value="<?php if (isset($name['max_members'])){echo htmlentities((string)$name['max_members']);}?>" maxlength="60"><br>
  <label class="option">Remote Hijack Intervale (Std)</label>
  <INPUT name="remote" size="1" value="<?php if (isset($name['remote_hijack'])){echo htmlentities((string)$name['remote_hijack']);}?>"maxlength="60"><br>
  <label class="option">Maximale Spieler Pro Server</label>
  <INPUT name="server" size="1" value="<?php if (isset($name['server_limit'])){echo htmlentities((string)$name['server_limit']);}?>"><br>
  <label class="option">Maximale Spieler Login dauer</label>
  <INPUT name="online" size="1" value="<?php if (isset($name['online_time'])){echo htmlentities((string)$name['online_time']);}?>"><br>
  <br>
  <label class="rechts">Neu Installieren?</label>
  <select name="install">
   <option value="true" <?php if (isset($name['re_install']) && $name['re_install']=="true"){echo"selected";}?> >Nein</option>
   <option value="" <?php if (isset($name['re_install']) && $name['re_install']==""){echo"selected";}?>>Ja</option>
  </select>
  <br>
	<h3>IRC</h3>
	<label class="option">Server:</label>
	<INPUT name="ircserver" size="30" value="<?php if (isset($name['irc_server'])){echo htmlentities((string)$name['irc_server']);}?>"><br>
	<br>
  <INPUT type="submit" name="submit" value="Speichern">
 </FORM>

</div>