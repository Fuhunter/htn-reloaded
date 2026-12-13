<?php

define('IN_HTN',1);
require_once __DIR__ . '/gres.php';

$url=($_SERVER['PHP_SELF'] ?? '');
$url=substr($url,strlen($url)-strpos(strrev($url),'/'));
$url=trim(strrev(strstr(strrev($url),'.')),'.');
list($server, $usrid)=explode('-', $url);
$server=(int)$server;
$usrid=(int)$usrid;

if(!db_select_db($dbc->dbname($server))) exit;
$usr=$get->get_User($usrid);
if($usr===false || $usr['bigacc']!='yes') exit;
if($usr['enable_usrimg']=='no') exit;

header('Content-type: image/png', true);

$imgfile='data/_server'.$server.'/usrimgs/'.$usrid.'.png';
if(file_exists($imgfile)!=true) {
  $option=$usr['usrimg_fmt'];
  $ecnt=count(explode(' ',$option));
  
  #$hFont=imageloadfont('data/04b25.gdf');
  #$usr[name]=str_pad($usr[name].' ',40,'x');
  $w[0]=imagefontwidth(3)*strlen($usr['name']);
  if(stristr($option,'points')!=false) $w[1]=imagefontwidth(2)*strlen($usr['points'].' Punkte');
  if(stristr($option,'ranking')!=false) $w[2]=imagefontwidth(2)*strlen('Platz '.$usr['rank']);
  $ccode='';
  if(stristr($option,'cluster')!=false) {
    $c=$get->get_Cluster($usr['cluster']);
    $ccode=($c!==false ? (string)$c['code'] : 'kein Cluster');
    $w[3]=imagefontwidth(2)*strlen($ccode);
  }
  rsort($w);
  $w=$w[0]+25;
  $h=$ecnt*13+25;
  $hImg=imagecreate($w,$h);
  #$white=imagecolorallocate($hImg, 255, 255, 255);
  #imagecolortransparent($hImg, $white);
  $grey=imagecolorallocate($hImg, 240, 240, 240);
  $black=imagecolorallocate($hImg, 0, 0, 0);
  imagerectangle($hImg, 0, 0, $w-1, $h-1, $black);
  $darkred=imagecolorallocate($hImg, 128, 0, 0);
  imagestringup($hImg, 5, 1, $h-6, 'HTN', $darkred);
  imagestring($hImg, 3, 20, 2, (string)$usr['name'], $black);
  imagestring($hImg, 1, 20, 15, 'Server '.$server, $black);
  $currenty=24;
  if(stristr($option,'cluster')!=false) { imagestring($hImg, 2, 20, $currenty, $ccode, $black); $currenty+=12; }
  if(stristr($option,'points')!=false) { imagestring($hImg, 2, 20, $currenty, $usr['points'].' Punkte', $black); $currenty+=12; }
  if(stristr($option,'ranking')!=false) { imagestring($hImg, 2, 20, $currenty, 'Platz '.$usr['rank'], $black); $currenty+=12; }
  
  imagepng($hImg, $imgfile);
  chmod($imgfile, 0777);
  imagepng($hImg);
} else {
  readfile($imgfile);
}

?>
