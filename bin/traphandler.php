<?php
// Aufruf durch snmptrapd (traphandle). Siehe README.
require __DIR__.'/../lib/core.php';
if(PHP_SAPI!=='cli') exit('CLI only');
$l=array_map('trim',explode("\n",stream_get_contents(STDIN)));
$ip=preg_match('/\[([\d.]+)\]/',$l[1]??'',$m)?$m[1]:null;
$d=$ip?q("SELECT * FROM devices WHERE ip=?",[$ip])->fetch(PDO::FETCH_ASSOC):null;
$trap=''; $vars=[];
foreach(array_slice($l,2) as $x){ if($x==='') continue;
  if(preg_match('/snmpTrapOID\.0|1\.3\.6\.1\.6\.3\.1\.1\.4\.1\.0/',$x)) $trap=trim(preg_replace('/^\S+\s+/','',$x));
  elseif(!preg_match('/sysUpTime|1\.3\.6\.1\.2\.1\.1\.3\.0/',$x)) $vars[]=$x; }
$msg='Trap: '.($d?$d['name']:'unbekannt ('.($ip??'?').')').' – '.($trap?:'ohne OID').($vars?' | '.substr(implode('; ',array_slice($vars,0,6)),0,300):'');
q("INSERT INTO events(ts,device_id,msg) VALUES(?,?,?)",[time(),$d['id']??0,$msg]);
$ac=alert_cfg(); $fl=array_filter(array_map('trim',explode(',',$ac['trap_filter']))); $match=!$fl; foreach($fl as $w) if(stripos($msg,$w)!==false) $match=true;
$dup=q("SELECT COUNT(*) FROM events WHERE msg=? AND ts>?",[$msg,time()-60])->fetchColumn()>1; // gleicher Trap < 60 s: nur einmal alarmieren
if(!empty($ac['events']['trap'])&&$match&&!$dup&&!($d&&$d['alert_off'])) notify('⚠ TRAP: '.($d['name']??($ip??'?')),$msg,$d['id']??0,'trap');
flush_alerts();
if($d&&preg_match('/link(Up|Down)/i',$trap)) q("UPDATE devices SET last_poll=0 WHERE id=?",[$d['id']]); // sofort neu abfragen
