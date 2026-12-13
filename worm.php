<?php

if ( !defined('IN_HTN') )
{
  die('Hacking attempt');
}

$action=mt_rand(1,3);

switch($action) {

case 1: // Geld aus Clusterkasse eines Clusters mit mehr als einer Million Credits klauen
  $victim=db_query('SELECT * FROM clusters WHERE money>1000000 ORDER BY RAND() LIMIT 1;');
  if(!$victim) break;
  $victim=db_fetch_assoc($victim);
  if($victim===false || $victim['code']=='') break;
  $creds=(int)$victim['money'];
  $creds=floor($creds/1.5);
  $stolen=($victim['money']-$creds);
  $ev=$gres->NiceTime4().' Ein gef&auml;hrlicher Internet-Wurm hat '.$stolen.' Credits aus der Clusterkasse geklaut!'."\n";
  $victim['events']=$ev.$victim['events'];
  db_query('UPDATE `clusters` SET `money`='.db_escape($creds).', `events`=\''.db_escape($victim['events']).'\' WHERE `id`=\''.db_escape($victim['id']).'\';');
  db_query('INSERT INTO logs SET type=\'worm_clmoney\', usr_id=\''.db_escape($victim['id']).'\', payload=\'stole '.db_escape($stolen).' credits from cluster '.db_escape($victim['id']).'\';');
  break;

case 2: // PC von User aus dem oberen Teil der Rangliste blockieren
  $victim=db_query('SELECT * FROM users WHERE `rank`<=50 ORDER BY RAND() LIMIT 1;');
  if(!$victim) break;
  $victim=db_fetch_assoc($victim);
  if($victim===false || (int)$victim['id']==0) break;
  #echo '<br>id='.$victim['id'];
  $vpc=@db_fetch_assoc(db_query('SELECT id,ip,name FROM pcs WHERE owner='.$victim['id'].' ORDER BY RAND() LIMIT 1;'));
  if(!$vpc) break;
  $blocked=time() + 6 * 60 * 60;
  db_query('UPDATE pcs SET blocked=\''.db_escape($blocked).'\' WHERE id='.$vpc['id'].';');
  $ingame->AddSysMsg($victim['id'], 'Dein PC 10.47.'.$vpc['ip'].' ('.$vpc['name'].') wurde durch einen b&ouml;sartigen Wurm, der im Moment im Netz kursiert,
  bis '.$gres->NiceTime($blocked).' blockiert!');
  db_query('INSERT INTO logs SET type=\'worm_blockpc\', usr_id=\''.db_escape($victim['id']).'\', payload=\'blocked pc '.$vpc['id'].'\';');
  break;

case 3: // PC von aktivem User aus dem Mittelfeld der Rangliste Credits schenken
  $ts=time()-24*60*60;
  $victim=db_query('SELECT * FROM users WHERE (`rank`>50 AND login_time>'.db_escape($ts).') ORDER BY RAND() LIMIT 1;');
  if(!$victim) break;
  $victim=db_fetch_assoc($victim);
  if($victim===false || (int)$victim['id']==0) break;
  #echo '<br>id='.$victim['id'];
  $vpc=@db_fetch_assoc(db_query('SELECT id,ip,name,credits FROM pcs WHERE owner='.$victim['id'].' ORDER BY RAND() LIMIT 1;'));
  if(!$vpc) break;
  $plus=mt_rand(2000, 10000);
  $creds=$vpc['credits']+$plus;
  db_query('UPDATE pcs SET credits=\''.db_escape($creds).'\' WHERE id='.db_escape($vpc['id']).';');
  $ingame->AddSysMsg($victim['id'], 'Auf deinen PC 10.47.'.$vpc['ip'].' ('.$vpc['name'].') wurde durch einen Wurm, der im Moment im Netz kursiert,
  die Summe von '.$plus.' Credits &uuml;berwiesen!');
  db_query('INSERT INTO logs SET type=\'worm_pcsendmoney\', usr_id=\''.db_escape($victim['id']).'\', payload=\'gave '.db_escape($plus).' credits to pc '.db_escape($vpc['id']).'\';');
  break;

}


?>
