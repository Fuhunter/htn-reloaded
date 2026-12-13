<div class="content" id="public"><h2>Willkommen bei HackTheNet</h2>  
                                                        
<?php

$langl = new lang();

$langl->includeLang('de', 'data/pubtxt/startseite');

$usrname = '';
$sv = '';
// "Login speichern" remembers server and nickname only.
if(substr_count(($_COOKIE['htnLoginData5'] ?? ''),'|')==1)
{
  list($server,$usrname) = explode('|',($_COOKIE['htnLoginData5'] ?? ''));
  $server = (int)$server;
  $usrname = 'value="'.htmlspecialchars($usrname).'" ';
  $sv='checked="checked" ';
}
echo $notif;

?>

<div id="public-login"><h3><?=$lang['login']?></h3>
<form action="login.php?a=login" method="post">
<input type="hidden" name="server" value="1" />
<table>
<tr><th><?=$lang['name']?></th><td><input name="nick" maxlength="20" autocomplete="username" <?=$usrname?>/></td></tr>
<tr><th><?=$lang['pass']?></th><td><input type="password" name="pwd" autocomplete="current-password" /></td></tr>
<th>Erweitert:</th><td><input type="checkbox" name="save" value="yes" <?=$sv?>/> Nickname merken<br />
<input type="checkbox" name="noipcheck" value="yes" /> <?=$lang['kip']?><br /><?=$lang['ne']?></td></tr>
<tr><th colspan="2" style="text-align:right;"><input type="submit" value="  <?=$lang['enter']?>  " /></th></tr>
</table>
</form>
</div>

<div id="public-statistic"><h3><?=$lang['stat']?></h3><p>
<?php

$get = new get();

$cnt1=$get->Get_OnlineUserCnt(1);
echo $lang['stati1'].$cnt1.'<br />'.LF;
?></p><p><a href="pub.php?d=stats"><?=$lang['astat']?></a></p></div>

<div class="info"><h3><?=$lang['anews']?></h3><p>
<?php

$get = new get();
$game = new game();

$c = $get->get_news();
if ($c !== false) {
    echo $game->infobox(nl2br($c['titel']), 'info', nl2br($c['news']), 'id');
}
?>
</p>
</div>

<div id="team-kings">
<h3><?=$lang['imp']?></h3>
<p><?=$lang['qc']?><a href="http://www.hackthenet.org/">www.hackthenet.org</a><?=$lang['qc2']?></p>
</div>