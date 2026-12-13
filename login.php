<?php
//error_reporting(E_ALL);
session_start();
define('IN_HTN', 1);
require_once __DIR__ . '/gres.php';

$ref = ($_SERVER['HTTP_REFERER'] ?? '');
$refd = parse_url($ref);
$refhost = ($refd['host'] ?? '') . (isset($refd['port']) ? ':' . $refd['port'] : '');
if ($ref != '' && $refhost != ($_SERVER['HTTP_HOST'] ?? '') && count($_GET) < 2)
    die('Rejected! Please don\'t use your own log in pages.');

$gres = new gres();
$dbc = new dbc();
$get = new get();

$action = ($_REQUEST['page'] ?? '');
if ($action == '')
    $action = ($_REQUEST['mode'] ?? '');
if ($action == '')
    $action = ($_REQUEST['action'] ?? '');
if ($action == '')
    $action = ($_REQUEST['a'] ?? '');
if ($action == '')
    $action = ($_REQUEST['m'] ?? '');

//var_dump("post:".$_POST['bypass']);
if ($action == 'login')
{
    // Ranking recalculation due or running: show a waiting page, unless the player chose to skip it.
    if (((int)@$get->get_file('data/calc-time.dat') <= time() || @$get->get_file('data/calc-running.dat') ==
        'yes') && ($_POST['bypass'] ?? '') != 1)
    {
        $pwd = htmlspecialchars(($_REQUEST['pwd'] ?? ''));
        $nick = htmlspecialchars(($_REQUEST['nick'] ?? ''));
        $server = (int)($_REQUEST['server'] ?? '');
        $save = ($_POST['save'] ?? '');
        $key = ($_POST['key'] ?? '');
        $chars = ($_POST['chars'] ?? '');
        $ipcheck = ($_REQUEST['noipcheck'] ?? '');
        $stat = @$get->get_file('data/calc-stat.dat');
        echo '<html>
  <head>
  <title>Sorry</title></head><body style="font-family:arial;text-align:center;vertical-align:middle;">
  <h1>Sorry</h1>
  <b>Der Server ist im Moment mit der Kalkulation der Punktest&auml;nde besch&auml;ftigt!</b>
  <br /><br />Aktueller Status: <tt>' . $stat . '</tt>
  <br /><br />
  <form action="login.php?a=login" method="post">
  <input type="hidden" value="1" name="bypass" />
  <input type="hidden" value="' . $nick . '" name="nick" />
  <input type="hidden" value="' . $pwd . '" name="pwd" />
  <input type="hidden" value="' . $server . '" name="server" />
  <input type="hidden" value="' . $save . '" name="save" />
  <input type="hidden" value="' . $key . '" name="key" />
  <input type="hidden" value="' . $chars . '" name="chars" />
  <input type="hidden" value="' . $ipcheck . '" name="noipcheck" />
  <input type="submit" value="Ignorieren" />
  </form>
  </body></html>';
        if (@$get->get_file('data/calc-running.dat') == '')
            include ('calc_points.php');
        exit;
    }

    $pwd = trim(($_POST['pwd'] ?? ''));
    $usrname = trim(($_POST['nick'] ?? ''));
    $server = (int)($_REQUEST['server'] ?? '');
    if ($server != 1 && $server != 2)
    {
        $gres->simple_message('Falsche Server-Angabe!');
        exit;
    }

    // "Login speichern" only remembers server and nickname, never the password
    // (the old cookie htnLoginData4 contained the MD5 of the password).
    $cookieOptions = ['expires' => time() + 365 * 24 * 60 * 60, 'path' => '/', 'httponly' => true,
        'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'];
    if (($_POST['save'] ?? '') == 'yes')
    {
        setcookie('htnLoginData5', $server . '|' . $usrname, $cookieOptions);
    } else
    {
        setcookie('htnLoginData5', '', ['expires' => 1] + $cookieOptions);
    }
    if (isset($_COOKIE['htnLoginData4']))
    {
        setcookie('htnLoginData4', '', ['expires' => 1, 'path' => '/']);
    }

    db_select_db($dbc->dbname($server));

    $r = db_prepared('SELECT * FROM users WHERE name = ? LIMIT 1', [$usrname]);

    if (@db_num_rows($r) == 1)
    {
        $usr = db_fetch_assoc($r);

        $uid = (int)$usr['id'];
        $valid = htn_password_verify($pwd, (string)$usr['password'], function (string $hash) use ($uid) {
            db_prepared('UPDATE users SET password = ? WHERE id = ?', [$hash, $uid]);
        });
        if (!$valid)
        {
            $gres->simple_message('Passwort für diesen Account falsch!');
            db_prepared('INSERT INTO logs SET type = ?, usr_id = ?, payload = ?',
                ['badlogin', $uid, 'ip=' . ($_SERVER['REMOTE_ADDR'] ?? '')]);
            exit;
        }
        // Session Werte Setzen
        $_SESSION['level'] = $usr['level'];

        if ($server == $t_limit_server && time() < $ts_server_start && $usr['stat'] !=
            1000)
        {
            $gres->simple_message('Server ' . $t_limit_server . ' startet erst ' . $gres->
                nicetime($ts_server_start) . '!');
            exit;
        }

        if (count($_GET) < 2 || $usr['bigacc'] == 'yes')
        {

            if ($usr['locked'] == 'yes' && ($usr['locked_till'] > time() || $usr['locked_till'] ==
                0))
            {
                if ($usr['locked_till'] == 0)
                    $time = 'auf unbegrenzte Zeit';
                else
                    $time = ' bis ' . $gres->nicetime($usr['locked_till']);
                echo '<html><head><title>Sorry</title></head><body style="font-family:arial;text-align:center;vertical-align:middle;">
    <br /><br /><br /><br />
    <h1>Account gesperrt!</h1>
    <b>Dieser Account wurde durch den Spiel-Administrator <em>' . $usr['locked_by'] .
                    '</em> ' . $time . ' gesperrt!</b>
    <br /><br />Der Grund dafür ist: <em>' . $usr['locked_reason'] .
                    '</em><br />Bei Fragen, Beschwerden und wenn
    du die genauen Gr&uuml;nde wissen willst, schick eine Email an <a href="mailto:' .
                    $admin_email . '?subject=' . urlencode('Sperrung des Accounts ' . $usr['name']) .
                    '">' . $admin_email . '</a>!
    </body></html>';
                exit;
            }
            $sid = $server . $gres->random_string(9);
            $sidfile = 'data/login/' . $usr['sid'] . '.txt';
            $notloggedout = '';
            if (file_exists($sidfile))
            {
                @unlink($sidfile);
            } elseif ($usr['sid'] != '')
            {
                $notloggedout = '&nlo=1';
            }
            $usrid = $usr['id'];

            $p = strpos($usr['pcs'], ',');
            if ($p > 0)
            {
                $pcid = (int)substr($usr['pcs'], 0, $p);
            } else
            {
                $pcid = (int)$usr['pcs'];
            }
            #$pcid=db_result(db_query('SELECT id FROM pcs WHERE owner=\''.$usrid.'\' LIMIT 1'),'id');
            #write_session_data();

            $ip = $get->Get_IP();
            $ip2 = $ip['ip'];
            $ip = ($ip['proxy'] == '' ? $ip['ip'] : $ip['ip'] . ' over ' . $ip['proxy']);
            if (($_REQUEST['noipcheck'] ?? '') != 'yes')
            {
                $noipcheck = $usr['noipcheck'];
            } else
            {
                $ip = 'noip';
                $noipcheck = 'yes';
            }
            @$dbc->db_query('INSERT INTO logins ( ip, usr_id, time, user_agent ) VALUES ( \'' .
                db_escape($ip2) . '\', \'' . $usrid . '\', \'' . db_escape(time
                ()) . '\', \'' . db_escape(($_SERVER['HTTP_USER_AGENT'] ?? '')) . '\' );');
            $dbc->db_query('UPDATE users SET sid=\'' . db_escape($sid) . '\', login_time=\'' .
                time() . '\', sid_ip=\'' . db_escape($ip) . '\', noipcheck=\'' . $noipcheck .
                '\', last_verified=0, sid_pc=' . $pcid . ', sid_lastcall=' . time() .
                ' WHERE id=\'' . $usrid . '\' LIMIT 1;');
            if ($gres->is_noranKINGuser($usrid) === false)
            {
                $s = 'data/_server' . $server . '/logins_' . htn_strftime('%x') . '.txt';
                $get->put_file($s, ((int)@$get->get_file($s)) + 1);
            }
            header('Location: game.php?m=start&sid=' . $sid . $notloggedout);

        } else
        {
            $gres->simple_message('Die Funktion des Direkt-LogIns &uuml;ber die Adresszeile steht ab sofort nur noch ExtendedAccount-Usern zur verf&uuml;gung.<br />Bitte log dich &uuml;ber die Startseite ein!',
                'info');
        }

    } else
    {
        $gres->simple_message('Benutzername unbekannt! Stelle sicher dass du deinen Account aktiviert hast!');
    }

} elseif ($action == 'logout')
{
    # ------------------------- LOG OUT ------------------------
    session_destroy();
    $sid = ($_REQUEST['sid'] ?? '');

    $ip = $get->Get_IP();
    $ip = ($ip['proxy'] == '' ? $ip['ip'] : $ip['ip'] . ' over ' . $ip['proxy']);

    $server = (int)$sid[0];
    $dbc->db_select($dbc->dbname($server));
    $usr = $get->get_user($sid, 'sid');
    if ($usr !== false)
    {
        if ($usr['sid_ip'] != $ip && $usr['sid_ip'] != 'noip')
        {
            exit;
        }
        $dbc->db_query('UPDATE users SET sid=\'\', sid_lastcall=0 WHERE id=\'' . $usr['id'] .
            '\' AND sid=\'' . $sid . '\'');
    }
    if (($_GET['redir'] ?? '') == 'forum')
    {
        header('Location: http://forum.hackthenet.org/');
    } else
    {
        header('Location: pub.php');
    }

}

?>