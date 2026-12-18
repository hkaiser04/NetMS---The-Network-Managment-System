<?php require __DIR__.'/../lib/core.php';
header('Content-Type: application/json');
$me=!empty($_SESSION['ok'])?q("SELECT * FROM users WHERE id=?",[(int)($_SESSION['uid']??0)])->fetch(PDO::FETCH_ASSOC):null;
if(!$me){ http_response_code(401); exit('{"err":"auth"}'); }
$_SESSION['user']=$me['username']; $lvl=role_level($me['role']); $scope=allowed_maps($me); // null = alle Karten
$a=$_GET['a']??''; $in=json_decode(file_get_contents('php://input'),true)?:[];
// Rechte: 0 Betrachter, 1 Operator, 2 Administrator (unbekannte Aktionen = Admin)
$need=['list'=>0,'problems'=>0,'map_move'=>1,'ack'=>1,'unack'=>1,'info'=>0,'history'=>0,'sensors'=>0,'events'=>0,'passwd'=>0,'poll'=>1,'move'=>1,'link'=>1,'unlink'=>1,'run'=>1];
if(($need[$a]??2)>$lvl){ http_response_code(403); exit(json_encode(['err'=>'Keine Berechtigung'])); }
if($scope!==null){ // Kartenrechte: Aktionen nur auf Geräten/Karten im erlaubten Bereich
  $devOk=function($id) use($scope){ $m=q("SELECT map_id FROM devices WHERE id=?",[(int)$id])->fetchColumn(); return $m!==false&&in_array((int)$m,$scope,true); };
  $deny=(in_array($a,['info','history','sensors','poll','run','move','unlink'])&&!$devOk($in['id']??0))
    ||($a==='link'&&(!$devOk($in['a']??0)||!$devOk($in['b']??0)))
    ||($a==='map_move'&&!in_array((int)($in['id']??0),$scope,true));
  if($deny){ http_response_code(403); exit(json_encode(['err'=>'Kein Zugriff auf diese Karte'])); } }
$dev=fn($id)=>q("SELECT * FROM devices WHERE id=?",[(int)$id])->fetch(PDO::FETCH_ASSOC);
$out=['ok'=>1];
switch($a){
case 'list':
  poll_stale(6);
  $out['devices']=q("SELECT id,name,ip,type,x,y,status,ping_ms,ssh_user,snmp_ver,community,ssh_port,alert_off,map_id,(SELECT COUNT(*) FROM events e WHERE e.device_id=devices.id AND e.msg LIKE 'Trap:%' AND e.ts>strftime('%s','now')-300) AS trap,((SELECT COUNT(*) FROM tstate s WHERE s.device_id=devices.id AND s.alerted=1)+(SELECT COUNT(*) FROM ifstate f WHERE f.device_id=devices.id AND f.alerted=1)) AS breach FROM devices")->fetchAll(PDO::FETCH_ASSOC);
  $out['links']=q("SELECT * FROM links")->fetchAll(PDO::FETCH_ASSOC);
  $out['scripts']=q("SELECT * FROM scripts")->fetchAll(PDO::FETCH_ASSOC);
  $out['settings']=['features'=>json_decode(setting('features')?:'{}',true),'custom'=>json_decode(setting('custom')?:'[]',true),'poll_interval'=>(int)(setting('poll_interval')?:30)];
  $out['me']=['name'=>$me['username'],'role'=>$me['role'],'level'=>$lvl,'defpw'=>password_verify('admin',$me['hash'])];
  if($lvl<2){ foreach($out['devices'] as &$x) unset($x['community'],$x['ssh_user'],$x['ssh_port'],$x['snmp_ver']); unset($x);
    foreach($out['scripts'] as &$x) unset($x['command']); unset($x); }
  if($lvl<1) $out['scripts']=[];
  $pp=problems(false,$scope);
  if($scope!==null){ $out['devices']=array_values(array_filter($out['devices'],fn($d)=>in_array((int)$d['map_id'],$scope,true))); $ids=array_column($out['devices'],'id','id');
    $out['links']=array_values(array_filter($out['links'],fn($l)=>isset($ids[$l['a']])&&isset($ids[$l['b']]))); }
  $out['pcount']=count(array_filter($pp['items'],fn($x)=>!$x['ack'])); $out['ackdev']=$pp['ackdev']; $out['maps']=maps_status($pp['items'],$scope);
  break;
case 'info':
  $d=$dev($in['id']); $ms=ping_host($d['ip']);
  q("UPDATE devices SET ping_ms=?,status=CASE WHEN ? IS NULL THEN status ELSE 1 END WHERE id=?",[$ms,$ms,$d['id']]);
  $out+=['name'=>$d['name'],'ip'=>$d['ip'],'status'=>$ms!==null?1:$d['status'],'ping'=>$ms,'version'=>$d['sw_version'],'descr'=>$d['descr'],'sensors'=>q("SELECT s.name,s.v,s.unit,COALESCE((SELECT MAX(alerted) FROM tstate t WHERE t.device_id=s.device_id AND t.k=s.k),0) AS bad FROM sensors s WHERE s.device_id=? AND s.ts>? ORDER BY s.k",[$d['id'],time()-300])->fetchAll(PDO::FETCH_ASSOC),
    'ifaces'=>if_rows($d['id'])];
  break;
case 'history':
  $h=max(1,min(168,(int)$in['hours'])); $rows=q("SELECT ts,ping_ms,in_bps,out_bps FROM history WHERE device_id=? AND ts>? ORDER BY ts",[(int)$in['id'],time()-$h*3600])->fetchAll(PDO::FETCH_ASSOC);
  if(count($rows)>400){ $st=ceil(count($rows)/400); $rows=array_values(array_filter($rows,fn($k)=>$k%$st==0,ARRAY_FILTER_USE_KEY)); }
  $out['rows']=$rows; break;
case 'events':
  $sd=$scope===null?'':'WHERE d.map_id IN ('.implode(',',array_map('intval',$scope)?:[-1]).')';
  $out['events']=q("SELECT e.ts,e.msg,d.name FROM events e LEFT JOIN devices d ON d.id=e.device_id $sd ORDER BY e.id DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC); break;
case 'discover': set_time_limit(60); $out['found']=discover($in['cidr']??'',$in['community']??''); break;
case 'add_found': audit(count($in['items']).' Gerät(e) per Netzwerksuche hinzugefügt');
  foreach($in['items'] as $i=>$it) q("INSERT INTO devices(name,ip,community,x,y,map_id) VALUES(?,?,?,?,?,?)",[$it['name']?:$it['ip'],$it['ip'],$in['community'],60+($i%8)*110,360+intdiv($i,8)*100,max(1,(int)($in['map_id']??1))]); break;
case 'sensors':
  $id=(int)$in['id']; $out['sensors']=q("SELECT s.k,s.name,s.v,s.unit,s.ts,COALESCE((SELECT MAX(alerted) FROM tstate t WHERE t.device_id=s.device_id AND t.k=s.k),0) AS bad FROM sensors s WHERE s.device_id=? ORDER BY s.k",[$id])->fetchAll(PDO::FETCH_ASSOC);
  $out['hist']=[]; foreach(q("SELECT k,ts,v FROM shist WHERE device_id=? AND ts>? ORDER BY ts",[$id,time()-3600])->fetchAll(PDO::FETCH_ASSOC) as $r) $out['hist'][$r['k']][]=['ts'=>$r['ts'],'v'=>$r['v']];
  $out['custom']=q("SELECT * FROM csensors WHERE device_id=?",[$id])->fetchAll(PDO::FETCH_ASSOC); break;
case 'csensor_save':
  q("INSERT INTO csensors(device_id,name,oid,unit,factor) VALUES(?,?,?,?,?)",[(int)$in['id'],$in['name'],preg_replace('/[^0-9.]/','',$in['oid']),$in['unit'],(float)($in['factor']?:1)]);
  q("UPDATE devices SET last_poll=0 WHERE id=?",[(int)$in['id']]); break;
case 'csensor_delete':
  $c=q("SELECT * FROM csensors WHERE id=?",[(int)$in['id']])->fetch(PDO::FETCH_ASSOC);
  if($c){ q("DELETE FROM sensors WHERE device_id=? AND k=?",[$c['device_id'],'x'.$c['id']]); q("DELETE FROM csensors WHERE id=?",[$c['id']]); } break;
case 'poll': poll_device($dev($in['id'])); break;
case 'save': audit('Gerät gespeichert: '.($in['name']??'')); 
  $f=['name','ip','type','snmp_ver','community','ssh_user','ssh_port'];
  if(!empty($in['id'])){
    $set=implode(',',array_map(fn($k)=>"$k=?",$f)); $v=array_map(fn($k)=>$in[$k]??null,$f);
    if(($in['ssh_pass']??'')!==''){ $set.=',ssh_pass=?'; $v[]=$in['ssh_pass']; }
    if(!empty($in['map_id'])&&q("SELECT 1 FROM maps WHERE id=?",[(int)$in['map_id']])->fetchColumn()&&(int)q("SELECT map_id FROM devices WHERE id=?",[(int)$in['id']])->fetchColumn()!==(int)$in['map_id']){
      $set.=',map_id=?,x=?,y=?'; array_push($v,(int)$in['map_id'],60+rand(0,300),60+rand(0,200)); } // Kartenwechsel: neue Position
    $v[]=(int)$in['id']; q("UPDATE devices SET $set,last_poll=0 WHERE id=?",$v);
  } else { q("INSERT INTO devices(name,ip,type,snmp_ver,community,ssh_user,ssh_port,ssh_pass,x,y,map_id) VALUES(?,?,?,?,?,?,?,?,?,?,?)",
    array_merge(array_map(fn($k)=>$in[$k]??null,$f),[$in['ssh_pass']??'',(int)($in['x']??80),(int)($in['y']??80),max(1,(int)($in['map_id']??1))])); }
  break;
case 'move': q("UPDATE devices SET x=?,y=? WHERE id=?",[(int)$in['x'],(int)$in['y'],(int)$in['id']]); break;
case 'delete': audit('Gerät gelöscht: '.($dev($in['id'])['name']??$in['id'])); q("DELETE FROM history WHERE device_id=?",[(int)$in['id']]); foreach(['sensors','shist','csensors','tstate','thresholds','ifover','ifstate'] as $t) q("DELETE FROM $t WHERE device_id=?",[(int)$in['id']]); q("DELETE FROM devices WHERE id=?",[(int)$in['id']]); q("DELETE FROM links WHERE a=? OR b=?",[(int)$in['id'],(int)$in['id']]); q("DELETE FROM interfaces WHERE device_id=?",[(int)$in['id']]); break;
case 'link': if($in['a']!=$in['b']) q("INSERT INTO links(a,b) VALUES(?,?)",[(int)$in['a'],(int)$in['b']]); break;
case 'unlink': q("DELETE FROM links WHERE a=? OR b=?",[(int)$in['id'],(int)$in['id']]); break;
case 'script_save': audit('Skript gespeichert: '.($in['name']??''));
  if(!empty($in['id'])) q("UPDATE scripts SET name=?,command=? WHERE id=?",[$in['name'],$in['command'],(int)$in['id']]);
  else q("INSERT INTO scripts(name,command) VALUES(?,?)",[$in['name'],$in['command']]); break;
case 'script_delete': audit('Skript gelöscht'); q("DELETE FROM scripts WHERE id=?",[(int)$in['id']]); break;
case 'run':
  $s=q("SELECT * FROM scripts WHERE id=?",[(int)$in['script']])->fetch(PDO::FETCH_ASSOC); $d=$dev($in['id']);
  if(!$s||!$d){ $out=['err'=>'Nicht gefunden']; break; }
  audit('Skript "'.$s['name'].'" auf '.$d['name'].' ausgeführt'); $out['output']=ssh_exec($d,$s['command']); break;
case 'settings':
  setting('features',json_encode($in['features']??[])); setting('custom',json_encode($in['custom']??[]));
  setting('poll_interval',max(10,(int)($in['poll_interval']??30)));
  audit('Einstellungen geändert'); break;
case 'users':
  $us=q("SELECT id,username,role,all_maps FROM users ORDER BY username")->fetchAll(PDO::FETCH_ASSOC); $um=[];
  foreach(q("SELECT user_id,map_id FROM user_maps")->fetchAll(PDO::FETCH_ASSOC) as $r) $um[$r['user_id']][]=(int)$r['map_id'];
  foreach($us as &$u){ $u['all_maps']=(int)$u['all_maps']; $u['maps']=$um[$u['id']]??[]; } unset($u);
  $out['users']=$us; $out['maps']=q("SELECT id,name,parent_id FROM maps ORDER BY parent_id,name")->fetchAll(PDO::FETCH_ASSOC); break;
case 'user_maps_save':
  $id=(int)$in['id']; $u=q("SELECT * FROM users WHERE id=?",[$id])->fetch(PDO::FETCH_ASSOC); if(!$u){ $out=['err'=>'Benutzer nicht gefunden']; break; }
  $all=empty($in['all_maps'])?0:1; q("UPDATE users SET all_maps=? WHERE id=?",[$all,$id]); q("DELETE FROM user_maps WHERE user_id=?",[$id]); $n=0;
  if(!$all) foreach(array_unique(array_map('intval',(array)($in['maps']??[]))) as $mid) if(q("SELECT 1 FROM maps WHERE id=?",[$mid])->fetchColumn()){ q("INSERT INTO user_maps(user_id,map_id) VALUES(?,?)",[$id,$mid]); $n++; }
  audit('Kartenrechte geändert: '.$u['username'].' → '.($all?'alle Karten':"$n Karte(n)")); break;
case 'user_save':
  $n=trim($in['username']??''); $r=in_array($in['role']??'',['viewer','operator','admin'])?$in['role']:'viewer'; $p=(string)($in['password']??'');
  $adm=(int)q("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
  if(!preg_match('/^[A-Za-z0-9_.-]{2,32}$/',$n)){ $out=['err'=>'Ungültiger Benutzername (2–32 Zeichen: Buchstaben, Ziffern, _ . -)']; break; }
  if(($p!==''||empty($in['id']))&&strlen($p)<6){ $out=['err'=>'Passwort: mindestens 6 Zeichen']; break; }
  try{
    if(!empty($in['id'])){
      $id=(int)$in['id']; $old=q("SELECT * FROM users WHERE id=?",[$id])->fetch(PDO::FETCH_ASSOC);
      if(!$old){ $out=['err'=>'Benutzer nicht gefunden']; break; }
      if($old['role']==='admin'&&$r!=='admin'&&$adm<2){ $out=['err'=>'Der letzte Administrator kann nicht herabgestuft werden']; break; }
      q("UPDATE users SET username=?,role=? WHERE id=?",[$n,$r,$id]);
      if($p!=='') q("UPDATE users SET hash=? WHERE id=?",[password_hash($p,PASSWORD_DEFAULT),$id]);
      audit("Benutzer geändert: $n ($r)".($p!==''?', Passwort neu gesetzt':''));
    } else { q("INSERT INTO users(username,hash,role) VALUES(?,?,?)",[$n,password_hash($p,PASSWORD_DEFAULT),$r]); audit("Benutzer angelegt: $n ($r)"); }
  }catch(PDOException $e){ $out=['err'=>'Benutzername existiert bereits']; }
  break;
case 'user_delete':
  $id=(int)$in['id']; $u=q("SELECT * FROM users WHERE id=?",[$id])->fetch(PDO::FETCH_ASSOC);
  if(!$u) break;
  if($id==$me['id']){ $out=['err'=>'Das eigene Konto kann nicht gelöscht werden']; break; }
  if($u['role']==='admin'&&q("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn()<2){ $out=['err'=>'Der letzte Administrator kann nicht gelöscht werden']; break; }
  q("DELETE FROM users WHERE id=?",[$id]); q("DELETE FROM user_maps WHERE user_id=?",[$id]); audit('Benutzer gelöscht: '.$u['username']); break;
case 'passwd':
  if(!password_verify((string)($in['old']??''),$me['hash'])){ usleep(500000); $out=['err'=>'Altes Passwort falsch']; break; }
  if(strlen((string)($in['new']??''))<6){ $out=['err'=>'Passwort: mindestens 6 Zeichen']; break; }
  q("UPDATE users SET hash=? WHERE id=?",[password_hash($in['new'],PASSWORD_DEFAULT),$me['id']]); audit('Eigenes Passwort geändert'); break;
case 'audit': $out['rows']=q("SELECT ts,user,msg FROM audit ORDER BY id DESC LIMIT 200")->fetchAll(PDO::FETCH_ASSOC); break;
case 'alert_get': $out['cfg']=alert_cfg(); break;
case 'alert_save': $cf=$in['cfg']??[]; if(!empty($cf['tz'])&&!in_array($cf['tz'],timezone_identifiers_list())) $cf['tz']='Europe/Vienna'; setting('alerts',json_encode($cf)); audit('Alarm-Einstellungen geändert'); break;
case 'alert_test':
  $r=send_all('🔔 NetMon Testalarm','Testnachricht von NetMon, ausgelöst von '.$me['username'].'.');
  if(!$r){ $out=['err'=>'Kein Kanal aktiviert']; break; } $out['res']=$r; break;
case 'alert_toggle': audit('Alarme umgeschaltet für '.($dev($in['id'])['name']??'?')); q("UPDATE devices SET alert_off=1-COALESCE(alert_off,0) WHERE id=?",[(int)$in['id']]); break;
case 'if_list':
  $id=(int)$in['id']; $ov=q("SELECT ifname,mbit FROM ifover WHERE device_id=?",[$id])->fetchAll(PDO::FETCH_KEY_PAIR);
  $out['rows']=array_map(fn($r)=>$r+['mbit'=>$ov[$r['name']]??null],q("SELECT idx,name,speed FROM interfaces WHERE device_id=? ORDER BY idx",[$id])->fetchAll(PDO::FETCH_ASSOC)); break;
case 'if_speed_save':
  $m=(float)($in['mbit']??0); $id=(int)$in['id']; $n=(string)($in['name']??'');
  if($m>0) q("REPLACE INTO ifover(device_id,ifname,mbit) VALUES(?,?,?)",[$id,$n,$m]); else q("DELETE FROM ifover WHERE device_id=? AND ifname=?",[$id,$n]);
  audit("Leitungsgeschwindigkeit $n: ".($m>0?"$m Mbit/s":'automatisch')); break;
case 'map_save':
  $name=trim((string)($in['name']??'')); if($name===''||strlen($name)>120){ $out=['err'=>'Name fehlt (max. 60 Zeichen)']; break; }
  if(!empty($in['id'])){ $id=(int)$in['id'];
    if(!q("SELECT 1 FROM maps WHERE id=?",[$id])->fetchColumn()){ $out=['err'=>'Karte nicht gefunden']; break; }
    if(isset($in['parent_id'])&&$id!==1){ $pid=(int)$in['parent_id']; $okp=(bool)q("SELECT 1 FROM maps WHERE id=?",[$pid])->fetchColumn(); $c=$pid; $n=0;
      while($c&&$n++<50){ if($c===$id){ $okp=false; break; } $c=(int)q("SELECT parent_id FROM maps WHERE id=?",[$c])->fetchColumn(); }
      if(!$okp){ $out=['err'=>'Ungültige übergeordnete Karte (Zyklus?)']; break; }
      $old=(int)q("SELECT parent_id FROM maps WHERE id=?",[$id])->fetchColumn();
      q("UPDATE maps SET name=?,parent_id=? WHERE id=?",[$name,$pid,$id]);
      if($old!==$pid) q("UPDATE maps SET x=?,y=? WHERE id=?",[60+rand(0,300),60+rand(0,200),$id]);
    } else q("UPDATE maps SET name=? WHERE id=?",[$name,$id]);
  } else { $pid=(int)($in['parent_id']??1); if(!q("SELECT 1 FROM maps WHERE id=?",[$pid])->fetchColumn()) $pid=1;
    q("INSERT INTO maps(name,parent_id,x,y) VALUES(?,?,?,?)",[$name,$pid,(int)($in['x']??80),(int)($in['y']??80)]); $out['id']=(int)db()->lastInsertId(); }
  audit('Karte gespeichert: '.$name); break;
case 'map_delete':
  $id=(int)$in['id']; if($id===1){ $out=['err'=>'Die Hauptkarte kann nicht gelöscht werden']; break; }
  $m=q("SELECT * FROM maps WHERE id=?",[$id])->fetch(PDO::FETCH_ASSOC); if(!$m) break; $pid=(int)$m['parent_id']?:1;
  q("UPDATE devices SET map_id=? WHERE map_id=?",[$pid,$id]); q("UPDATE maps SET parent_id=? WHERE parent_id=?",[$pid,$id]); if(!empty($m['bg_ext'])) @unlink(DATA.'/maps/'.$id.'.'.$m['bg_ext']);
  q("DELETE FROM maps WHERE id=?",[$id]); q("DELETE FROM user_maps WHERE map_id=?",[$id]);
  audit('Karte gelöscht: '.$m['name'].' (Inhalt in übergeordnete Karte verschoben)'); break;
case 'map_bg_save':
  $id=(int)$in['id']; if(!q("SELECT bg_ext FROM maps WHERE id=?",[$id])->fetchColumn()){ $out=['err'=>'Kein Hintergrundbild vorhanden']; break; }
  q("UPDATE maps SET bg_opacity=?,bg_scale=?,bg_grid=? WHERE id=?",[max(5,min(100,(int)($in['opacity']??100))),max(10,min(400,(int)($in['scale']??100))),empty($in['grid'])?0:1,$id]);
  audit('Hintergrundbild-Einstellungen geändert: '.q("SELECT name FROM maps WHERE id=?",[$id])->fetchColumn()); break;
case 'map_bg_delete':
  $id=(int)$in['id']; $m=q("SELECT * FROM maps WHERE id=?",[$id])->fetch(PDO::FETCH_ASSOC);
  if($m&&$m['bg_ext']){ @unlink(DATA.'/maps/'.$id.'.'.$m['bg_ext']); q("UPDATE maps SET bg_ext=NULL,bg_w=0,bg_h=0,bg_ver=0 WHERE id=?",[$id]); audit('Hintergrundbild entfernt: '.$m['name']); } break;
case 'map_move': q("UPDATE maps SET x=?,y=? WHERE id=?",[(int)$in['x'],(int)$in['y'],(int)$in['id']]); break;
case 'dev_map':
  $mid=(int)$in['map_id']; if(!q("SELECT 1 FROM maps WHERE id=?",[$mid])->fetchColumn()){ $out=['err'=>'Karte nicht gefunden']; break; }
  q("UPDATE devices SET map_id=?,x=?,y=? WHERE id=?",[$mid,60+rand(0,300),60+rand(0,200),(int)$in['id']]);
  audit('Gerät verschoben: '.($dev($in['id'])['name']??'?').' → Karte '.(q("SELECT name FROM maps WHERE id=?",[$mid])->fetchColumn())); break;
case 'rcpt_list':
  $rs=q("SELECT * FROM recipients ORDER BY name")->fetchAll(PDO::FETCH_ASSOC); $hc=q("SELECT rid,COUNT(*) FROM held GROUP BY rid")->fetchAll(PDO::FETCH_KEY_PAIR);
  foreach($rs as &$r){ $r['id']=(int)$r['id']; $r['all_maps']=(int)$r['all_maps']; $r['enabled']=(int)$r['enabled']; $r['digest']=(int)$r['digest']; $r['maps']=array_map('intval',json_decode($r['maps']?:'[]',true)?:[]);
    $r['events']=json_decode($r['events']?:'null',true); $r['schedule']=json_decode($r['schedule']?:'null',true)?:['rules'=>[]]; $r['channels']=json_decode($r['channels']?:'{}',true)?:(object)[];
    $r['quiet']=quiet_mode($r['schedule']); $r['held']=(int)($hc[$r['id']]??0); } unset($r);
  $c=alert_cfg(); $out['rcpts']=$rs; $out['maps']=q("SELECT id,name,parent_id FROM maps ORDER BY parent_id,name")->fetchAll(PDO::FETCH_ASSOC);
  $out['default']=['on'=>(int)!empty($c['default_all']),'email'=>$c['email']['to'],'telegram'=>$c['telegram']['chat'],'whatsapp'=>$c['whatsapp']['phone']]; $out['tz']=app_tz(); break;
case 'rcpt_save':
  $name=trim((string)($in['name']??'')); $em=trim((string)($in['email']??'')); $tg=trim((string)($in['telegram']??'')); $wa=preg_replace('/[^0-9+]/','',(string)($in['whatsapp']??''));
  if($name===''||strlen($name)>80){ $out=['err'=>'Name fehlt']; break; }
  foreach(array_filter(array_map('trim',explode(',',$em))) as $m) if(!filter_var($m,FILTER_VALIDATE_EMAIL)){ $out=['err'=>"Ungültige E-Mail-Adresse: $m"]; break 2; }
  foreach(array_filter(array_map('trim',explode(',',$tg))) as $m) if(!preg_match('/^-?\d+$|^@\w{3,}$/',$m)){ $out=['err'=>"Ungültige Telegram-Chat-ID: $m"]; break 2; }
  if($wa!==''&&!preg_match('/^\+?\d{6,15}$/',$wa)){ $out=['err'=>'Ungültige WhatsApp-Nummer (z.B. +436601234567)']; break; }
  if($em===''&&$tg===''&&$wa===''){ $out=['err'=>'Mindestens einen Kontaktweg angeben (E-Mail, Telegram oder WhatsApp)']; break; }
  $all=empty($in['all_maps'])?0:1; $mp=[]; foreach(array_unique(array_map('intval',(array)($in['maps']??[]))) as $mid) if(q("SELECT 1 FROM maps WHERE id=?",[$mid])->fetchColumn()) $mp[]=$mid;
  if(!$all&&!$mp){ $out=['err'=>'Mindestens eine Karte auswählen oder „Alle Karten“ wählen']; break; }
  $ev=[]; foreach(['down','up','trap','sensor','ifdown','ack','remind'] as $k) $ev[$k]=empty($in['events'][$k])?0:1;
  $rules=[]; foreach(array_slice((array)($in['schedule']['rules']??[]),0,10) as $ru){
    $days=array_values(array_unique(array_filter(array_map('intval',(array)($ru['days']??[])),fn($d)=>$d>=1&&$d<=7))); $f=(string)($ru['from']??''); $t=(string)($ru['to']??'');
    if(!$days){ $out=['err'=>'Zeitfenster: mindestens einen Wochentag wählen']; break 2; }
    if(!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$f)||!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$t)){ $out=['err'=>'Zeitfenster: Uhrzeiten im Format HH:MM angeben']; break 2; }
    $rules[]=['days'=>$days,'from'=>$f,'to'=>$t,'mode'=>($ru['mode']??'')==='none'?'none':'critical']; }
  $ch=[]; $cin=(array)($in['channels']??[]);
  foreach(['email'=>['host'=>'/^[A-Za-z0-9.\-]{0,200}$/','port'=>'/^\d{0,5}$/','sec'=>'/^(|tls|ssl|none)$/','user'=>'/^[^\x00-\x1f]{0,200}$/','pass'=>'/^[^\x00-\x1f]{0,200}$/','from'=>'/^[^\x00-\x1f]{0,200}$/'],
    'telegram'=>['token'=>'/^[A-Za-z0-9:_\-]{0,100}$/'],
    'whatsapp'=>['provider'=>'/^(|callmebot|twilio)$/','apikey'=>'/^[A-Za-z0-9_\-]{0,100}$/','sid'=>'/^[A-Za-z0-9]{0,60}$/','token'=>'/^[A-Za-z0-9]{0,100}$/','from'=>'/^\+?\d{0,15}$/']] as $g=>$fs)
    foreach($fs as $k=>$re){ $v=trim((string)($cin[$g][$k]??'')); if($v==='') continue; if(!preg_match($re,$v)){ $out=['err'=>"Eigene Zugangsdaten: ungültiger Wert bei $g/$k"]; break 3; } $ch[$g][$k]=$k==='port'?(int)$v:$v; }
  $v=[$name,$em,$tg,$wa,$all,json_encode($mp),json_encode($ev),empty($in['enabled'])?0:1,json_encode(['rules'=>$rules]),empty($in['digest'])?0:1,json_encode($ch,JSON_UNESCAPED_UNICODE)];
  if(!empty($in['id'])) q("UPDATE recipients SET name=?,email=?,telegram=?,whatsapp=?,all_maps=?,maps=?,events=?,enabled=?,schedule=?,digest=?,channels=? WHERE id=?",array_merge($v,[(int)$in['id']]));
  else q("INSERT INTO recipients(name,email,telegram,whatsapp,all_maps,maps,events,enabled,schedule,digest,channels) VALUES(?,?,?,?,?,?,?,?,?,?,?)",$v);
  audit('Alarm-Empfänger gespeichert: '.$name.' ('.($all?'alle Karten':count($mp).' Karte(n)').', '.count($rules).' Zeitfenster'.($ch?', eigene Zugangsdaten':'').')'); break;
case 'rcpt_delete': $n=q("SELECT name FROM recipients WHERE id=?",[(int)$in['id']])->fetchColumn(); q("DELETE FROM recipients WHERE id=?",[(int)$in['id']]); q("DELETE FROM held WHERE rid=?",[(int)$in['id']]); audit('Alarm-Empfänger gelöscht: '.$n); break;
case 'rcpt_test':
  $c=alert_cfg();
  if(($in['id']??'')==='default') $d=['email'=>$c['email']['to'],'telegram'=>$c['telegram']['chat'],'whatsapp'=>$c['whatsapp']['phone']];
  else { $d=q("SELECT email,telegram,whatsapp,channels FROM recipients WHERE id=?",[(int)$in['id']])->fetch(PDO::FETCH_ASSOC); if(!$d){ $out=['err'=>'Empfänger nicht gefunden']; break; }
    $d['over']=json_decode($d['channels']?:'{}',true)?:[]; }
  $r=send_dest($c,$d,'🔔 NetMon Testalarm','Testnachricht von NetMon, ausgelöst von '.$me['username'].'.',false);
  if(!$r){ $out=['err'=>'Keine Zieladresse bzw. kein aktivierter Kanal (E-Mail/Telegram/WhatsApp unter „Alarme“ aktivieren oder eigene Zugangsdaten beim Empfänger eintragen)']; break; } $out['res']=$r; break;
case 'problems': $out+=problems(true,$scope); break;
case 'ack':
  $keys=array_filter((array)($in['keys']??[$in['key']??''])); $note=substr(trim((string)($in['note']??'')),0,200); $n=0; $items=[];
  $cur=[]; foreach(problems(false,$scope)['items'] as $x) $cur[$x['key']]=$x;
  foreach($keys as $k){ $x=$cur[$k]??null; if(!$x||$x['ack']) continue; $lb=$x['name'].' – '.$x['text'];
    q("REPLACE INTO acks(pkey,since,user,ts,note,dev,label) VALUES(?,?,?,?,?,?,?)",[$k,(int)($x['since']??0),$me['username'],time(),$note,$x['dev'],$lb]);
    q("INSERT INTO events(ts,device_id,msg) VALUES(?,?,?)",[time(),$x['dev'],'Quittiert von '.$me['username'].': '.$lb.($note!==''?" ($note)":'')]);
    audit('Problem quittiert: '.$lb.($note!==''?" [$note]":'')); $n++; if(count($items)<40) $items[]=['d'=>(int)$x['dev'],'l'=>'• '.$lb]; }
  if($n){ $ac=alert_cfg(); if(!empty($ac['events']['ack'])) notify('✔ QUITTIERT von '.$me['username'],'',0,'ack',['head'=>$me['username'].' kümmert sich um {n} Problem(e)'.($note!==''?': '.$note:'.'),'foot'=>'','lines'=>$items]); }
  $out['n']=$n; break;
case 'unack':
  $a=q("SELECT * FROM acks WHERE pkey=?",[(string)($in['key']??'')])->fetch(PDO::FETCH_ASSOC);
  if($a&&($scope===null||in_array((int)(q("SELECT map_id FROM devices WHERE id=?",[(int)$a['dev']])->fetchColumn()),$scope,true))){ q("DELETE FROM acks WHERE pkey=?",[$a['pkey']]); audit('Quittierung zurückgenommen: '.$a['label']);
    q("INSERT INTO events(ts,device_id,msg) VALUES(?,?,?)",[time(),(int)$a['dev'],'Quittierung zurückgenommen von '.$me['username'].': '.$a['label']]); } break;
case 'th_list': $out['rules']=q("SELECT * FROM thresholds ORDER BY device_id,sensor_key")->fetchAll(PDO::FETCH_ASSOC); break;
case 'th_save':
  $key=trim($in['sensor_key']??''); $op=($in['op']??'>')==='<'?'<':'>';
  $kind=in_array($in['kind']??'',['if','ifdown'])?$in['kind']:'sensor'; $metric=$kind!=='sensor'?(string)($in['metric']??''):'';
  if(($kind==='if'&&!in_array($metric,['util','util_in','util_out','in_mbit','out_mbit']))||($kind==='ifdown'&&!in_array($metric,['watch','skip']))){ $out=['err'=>'Ungültige Messgröße']; break; }
  if(!preg_match($kind!=='sensor'?'/^[^\x00-\x1f]{1,60}$/u':'/^[A-Za-z0-9_*?]{1,40}$/',$key)){ $out=['err'=>'Ungültiger Sensorname (z.B. cpu, mem, temp, ent*, x3, * für alle)']; break; }
  if($kind!=='ifdown'&&!is_numeric($in['value']??null)){ $out=['err'=>'Grenzwert muss eine Zahl sein']; break; }
  $v=[(int)$in['device_id'],$key,$op,(float)($in['value']??0),max(0,(int)$in['minutes'])*60,max(0,(float)($in['hyst']??0)),empty($in['enabled'])?0:1,$kind,$metric];
  if(!empty($in['id'])){ q("UPDATE thresholds SET device_id=?,sensor_key=?,op=?,value=?,duration=?,hyst=?,enabled=?,kind=?,metric=? WHERE id=?",array_merge($v,[(int)$in['id']])); q("DELETE FROM tstate WHERE rule_id=?",[(int)$in['id']]); }
  else q("INSERT INTO thresholds(device_id,sensor_key,op,value,duration,hyst,enabled,kind,metric) VALUES(?,?,?,?,?,?,?,?,?)",$v);
  audit("Schwellwert gespeichert: $key $op ".$in['value']); break;
case 'th_delete': q("DELETE FROM tstate WHERE rule_id=?",[(int)$in['id']]); q("DELETE FROM thresholds WHERE id=?",[(int)$in['id']]); audit('Schwellwert gelöscht'); break;
default: $out=['err'=>'unknown'];
}
echo json_encode($out);
if(function_exists('fastcgi_finish_request')) fastcgi_finish_request();
flush_alerts(); // Alarme erst nach der Antwort senden
