<?php
if (!defined('IN_HTN'))
{
    die('Hacking attempt');
}
// News
$error = "";
$ok = "";

if (isset($_POST['submit']) && ($_POST['submit'] ?? '') == "Abschicken")
{ 

  $titel = trim((string)($_POST['titel'] ?? ''));
  $news = trim((string)($_POST['news'] ?? ''));
  if ($titel == '' || $news == '') {
    $error = 'Bitte Titel und News ausfüllen.';
  } else {
    db_prepared('INSERT INTO news (titel, news) VALUES (?, ?)', [mb_substr($titel, 0, 60), mb_substr($news, 0, 250)]);
    $ok = 'News wurde gespeichert!';
  }
 	
}



?>

<div class="content" id="news">
<?php

$get = new get();
$game = new game();

$c = $get->get_news();
if ($c !== false) {
  echo $game->infobox(nl2br(htmlspecialchars($c['titel'])), 'info', nl2br(htmlspecialchars($c['news'])), 'id');
}
?>
<p><?=$error;?><?=$ok;?></p> 
<h3>Aktuelle News</h3>
<form action="index.php?m=news&amp;sid=<?=htmlspecialchars($sid);?>" method="post">
<table>
<tr><th>Titel:</th><td><INPUT name="titel" size="15" maxlength="60"></td></tr>
<tr><th>News:</th><td><textarea name="news" rows="4" cols="30"></textarea></td></tr>
<tr><th>Aktionen:</th><td><INPUT type="submit" name="submit" value="Abschicken">
</td></tr>
</table>
</form>
</div>

