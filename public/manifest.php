<?php
// Web-App-Manifest (Installation auf dem Startbildschirm): Name aus den Einstellungen
require __DIR__.'/../lib/core.php';
$B=brand(); $n=$B['name']; $short=preg_match('/^.{1,12}/su',$n,$m)?$m[0]:'NetMon';
header('Content-Type: application/manifest+json; charset=utf-8'); header('Cache-Control: no-cache');
echo json_encode(['name'=>$n,'short_name'=>$short,'description'=>'Netzwerküberwachung','start_url'=>'index.php','scope'=>'./','display'=>'standalone','orientation'=>'any',
  'background_color'=>'#0b1520','theme_color'=>'#0e7490','lang'=>'de',
  'icons'=>[['src'=>'icons/icon-192.png','sizes'=>'192x192','type'=>'image/png','purpose'=>'any'],['src'=>'icons/icon-512.png','sizes'=>'512x512','type'=>'image/png','purpose'=>'any'],['src'=>'icons/icon-maskable-512.png','sizes'=>'512x512','type'=>'image/png','purpose'=>'maskable']]],
  JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
