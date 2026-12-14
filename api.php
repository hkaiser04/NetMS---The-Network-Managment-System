<?php require __DIR__.'/lib/core.php';
header('Content-Type: application/json');
$me=!empty($_SESSION['ok'])?q("SELECT * FROM users WHERE id=?",[(int)($_SESSION['uid']??0)])->fetch(PDO::FETCH_ASSOC):null;
if(!$me){ http_response_code(401); exit('{"err":"auth"}'); }
$_SESSION['user']=$me['username']; $lvl=role_level($me['role']);
$a=$_GET['a']??''; $in=json_decode(file_get_contents('php://input'),true)?:[];
// Rechte: 0 Betrachter, 1 Operator, 2 Administrator (unbekannte Aktionen = Admin)
$need=['list'=>0,'info'=>0,'history'=>0,'sensors'=>0,'events'=>0,'passwd'=>0,'poll'=>1,'move'=>1,'link'=>1,'unlink'=>1,'run'=>1];
if(($need[$a]??2)>$lvl){ http_response_code(403); exit(json_encode(['err'=>'Keine Berechtigung'])); }
$dev=fn($id)=>q("SELECT * FROM devices WHERE id=?",[(int)$id])->fetch(PDO::FETCH_ASSOC);
$out=['ok'=>1];
switch($a){
case 'list':
  poll_stale(6);
  $out['devices']=q("SELECT id,name,ip,type,x,y,status,ping_ms,ssh_user,snmp_ver,community,ssh_port,alert_off,(SELECT COUNT(*) FROM events e WHERE e.device_id=devices.id AND e.msg LIKE 'Trap:%' AND e.ts>strftime('%s','now')-300) AS trap,(SELECT COUNT(*) FROM tstate s WHERE s.device_id=devices.id AND s.alerted=1) AS breach FROM devices")->fetchAll(PDO::FETCH_ASSOC);
  $out['links']=q("SELECT * FROM links")->fetchAll(PDO::FETCH_ASSOC);
  $out['scripts']=q("SELECT * FROM scripts")->fetchAll(PDO::FETCH_ASSOC);
  $out['settings']=['features'=>json_decode(setting('features')?:'{}',true),'custom'=>json_decode(setting('custom')?:'[]',true),'poll_interval'=>(int)(setting('poll_interval')?:30)];
  $out['me']=['name'=>$me['username'],'role'=>$me['role'],'level'=>$lvl,'defpw'=>password_verify('admin',$me['hash'])];
  if($lvl<2){ foreach($out['devices'] as &$x) unset($x['community'],$x['ssh_user'],$x['ssh_port'],$x['snmp_ver']); unset($x);
    foreach($out['scripts'] as &$x) unset($x['command']); unset($x); }
  if($lvl<1) $out['scripts']=[];
  break;
case 'info':
  $d=$dev($in['id']); $ms=ping_host($d['ip']);
  q("UPDATE devices SET ping_ms=?,status=CASE WHEN ? IS NULL THEN status ELSE 1 END WHERE id=?",[$ms,$ms,$d['id']]);
  $out+=['name'=>$d['name'],'ip'=>$d['ip'],'status'=>$ms!==null?1:$d['status'],'ping'=>$ms,'version'=>$d['sw_version'],'descr'=>$d['descr'],'sensors'=>q("SELECT s.name,s.v,s.unit,COALESCE((SELECT MAX(alerted) FROM tstate t WHERE t.device_id=s.device_id AND t.k=s.k),0) AS bad FROM sensors s WHERE s.device_id=? AND s.ts>? ORDER BY s.k",[$d['id'],time()-300])->fetchAll(PDO::FETCH_ASSOC),
    'ifaces'=>q("SELECT name,in_bps,out_bps FROM interfaces WHERE device_id=? ORDER BY (in_bps+out_bps) DESC,idx LIMIT 12",[$d['id']])->fetchAll(PDO::FETCH_ASSOC)];
  break;
case 'history':
  $h=max(1,min(168,(int)$in['hours'])); $rows=q("SELECT ts,ping_ms,in_bps,out_bps FROM history WHERE device_id=? AND ts>? ORDER BY ts",[(int)$in['id'],time()-$h*3600])->fetchAll(PDO::FETCH_ASSOC);
  if(count($rows)>400){ $st=ceil(count($rows)/400); $rows=array_values(array_filter($rows,fn($k)=>$k%$st==0,ARRAY_FILTER_USE_KEY)); }
  $out['rows']=$rows; break;
case 'events':
  $out['events']=q("SELECT e.ts,e.msg,d.name FROM events e LEFT JOIN devices d ON d.id=e.device_id ORDER BY e.id DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC); break;
case 'discover': set_time_limit(60); $out['found']=discover($in['cidr']??'',$in['community']??''); break;
case 'add_found': audit(count($in['items']).' Gerät(e) per Netzwerksuche hinzugefügt');
  foreach($in['items'] as $i=>$it) q("INSERT INTO devices(name,ip,community,x,y) VALUES(?,?,?,?,?)",[$it['name']?:$it['ip'],$it['ip'],$in['community'],60+($i%8)*110,360+intdiv($i,8)*100]); break;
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
    $v[]=(int)$in['id']; q("UPDATE devices SET $set,last_poll=0 WHERE id=?",$v);
  } else { q("INSERT INTO devices(name,ip,type,snmp_ver,community,ssh_user,ssh_port,ssh_pass,x,y) VALUES(?,?,?,?,?,?,?,?,?,?)",
    array_merge(array_map(fn($k)=>$in[$k]??null,$f),[$in['ssh_pass']??'',(int)($in['x']??80),(int)($in['y']??80)])); }
  break;
case 'move': q("UPDATE devices SET x=?,y=? WHERE id=?",[(int)$in['x'],(int)$in['y'],(int)$in['id']]); break;
case 'delete': audit('Gerät gelöscht: '.($dev($in['id'])['name']??$in['id'])); q("DELETE FROM history WHERE device_id=?",[(int)$in['id']]); foreach(['sensors','shist','csensors','tstate','thresholds'] as $t) q("DELETE FROM $t WHERE device_id=?",[(int)$in['id']]); q("DELETE FROM devices WHERE id=?",[(int)$in['id']]); q("DELETE FROM links WHERE a=? OR b=?",[(int)$in['id'],(int)$in['id']]); q("DELETE FROM interfaces WHERE device_id=?",[(int)$in['id']]); break;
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
case 'users': $out['users']=q("SELECT id,username,role FROM users ORDER BY username")->fetchAll(PDO::FETCH_ASSOC); break;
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
  q("DELETE FROM users WHERE id=?",[$id]); audit('Benutzer gelöscht: '.$u['username']); break;
case 'passwd':
  if(!password_verify((string)($in['old']??''),$me['hash'])){ usleep(500000); $out=['err'=>'Altes Passwort falsch']; break; }
  if(strlen((string)($in['new']??''))<6){ $out=['err'=>'Passwort: mindestens 6 Zeichen']; break; }
  q("UPDATE users SET hash=? WHERE id=?",[password_hash($in['new'],PASSWORD_DEFAULT),$me['id']]); audit('Eigenes Passwort geändert'); break;
case 'audit': $out['rows']=q("SELECT ts,user,msg FROM audit ORDER BY id DESC LIMIT 200")->fetchAll(PDO::FETCH_ASSOC); break;
case 'alert_get': $out['cfg']=alert_cfg(); break;
case 'alert_save': setting('alerts',json_encode($in['cfg']??[])); audit('Alarm-Einstellungen geändert'); break;
case 'alert_test':
  $r=send_all('🔔 NetMon Testalarm','Testnachricht von NetMon, ausgelöst von '.$me['username'].'.');
  if(!$r){ $out=['err'=>'Kein Kanal aktiviert']; break; } $out['res']=$r; break;
case 'alert_toggle': audit('Alarme umgeschaltet für '.($dev($in['id'])['name']??'?')); q("UPDATE devices SET alert_off=1-COALESCE(alert_off,0) WHERE id=?",[(int)$in['id']]); break;
case 'th_list': $out['rules']=q("SELECT * FROM thresholds ORDER BY device_id,sensor_key")->fetchAll(PDO::FETCH_ASSOC); break;
case 'th_save':
  $key=trim($in['sensor_key']??''); $op=($in['op']??'>')==='<'?'<':'>';
  if(!preg_match('/^[A-Za-z0-9_*?]{1,40}$/',$key)){ $out=['err'=>'Ungültiger Sensorname (z.B. cpu, mem, temp, ent*, x3, * für alle)']; break; }
  if(!is_numeric($in['value']??null)){ $out=['err'=>'Grenzwert muss eine Zahl sein']; break; }
  $v=[(int)$in['device_id'],$key,$op,(float)$in['value'],max(0,(int)$in['minutes'])*60,max(0,(float)($in['hyst']??0)),empty($in['enabled'])?0:1];
  if(!empty($in['id'])){ q("UPDATE thresholds SET device_id=?,sensor_key=?,op=?,value=?,duration=?,hyst=?,enabled=? WHERE id=?",array_merge($v,[(int)$in['id']])); q("DELETE FROM tstate WHERE rule_id=?",[(int)$in['id']]); }
  else q("INSERT INTO thresholds(device_id,sensor_key,op,value,duration,hyst,enabled) VALUES(?,?,?,?,?,?,?)",$v);
  audit("Schwellwert gespeichert: $key $op ".$in['value']); break;
case 'th_delete': q("DELETE FROM tstate WHERE rule_id=?",[(int)$in['id']]); q("DELETE FROM thresholds WHERE id=?",[(int)$in['id']]); audit('Schwellwert gelöscht'); break;
default: $out=['err'=>'unknown'];
}
echo json_encode($out);
if(function_exists('fastcgi_finish_request')) fastcgi_finish_request();
flush_alerts(); // Alarme erst nach der Antwort senden
