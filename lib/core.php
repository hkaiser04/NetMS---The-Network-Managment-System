<?php
session_start();
define('DATA', __DIR__.'/../data');
function db(){
  static $p; if($p) return $p;
  if(!is_dir(DATA)) mkdir(DATA,0775,true);
  $p=new PDO('sqlite:'.DATA.'/netmon.db'); $p->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
  $p->exec("CREATE TABLE IF NOT EXISTS devices(id INTEGER PRIMARY KEY,name TEXT,ip TEXT,type TEXT DEFAULT 'generic',x INT DEFAULT 80,y INT DEFAULT 80,
    snmp_ver TEXT DEFAULT '2c',community TEXT DEFAULT 'public',ssh_user TEXT,ssh_pass TEXT,ssh_port INT DEFAULT 22,
    status INT DEFAULT 0,ping_ms REAL,sw_version TEXT,descr TEXT,last_poll INT DEFAULT 0,last_seen INT DEFAULT 0);
  CREATE TABLE IF NOT EXISTS interfaces(device_id INT,idx INT,name TEXT,in_oct REAL,out_oct REAL,in_bps REAL DEFAULT 0,out_bps REAL DEFAULT 0,ts REAL,PRIMARY KEY(device_id,idx));
  CREATE TABLE IF NOT EXISTS links(id INTEGER PRIMARY KEY,a INT,b INT);
  CREATE TABLE IF NOT EXISTS scripts(id INTEGER PRIMARY KEY,name TEXT,command TEXT);
  CREATE TABLE IF NOT EXISTS settings(k TEXT PRIMARY KEY,v TEXT);
  CREATE TABLE IF NOT EXISTS history(device_id INT,ts INT,ping_ms REAL,in_bps REAL,out_bps REAL);
  CREATE TABLE IF NOT EXISTS sensors(device_id INT,k TEXT,name TEXT,v REAL,unit TEXT,ts INT,PRIMARY KEY(device_id,k));
  CREATE TABLE IF NOT EXISTS shist(device_id INT,k TEXT,ts INT,v REAL);
  CREATE INDEX IF NOT EXISTS s_idx ON shist(device_id,k,ts);
  CREATE TABLE IF NOT EXISTS csensors(id INTEGER PRIMARY KEY,device_id INT,name TEXT,oid TEXT,unit TEXT,factor REAL DEFAULT 1);
  CREATE TABLE IF NOT EXISTS users(id INTEGER PRIMARY KEY,username TEXT UNIQUE COLLATE NOCASE,hash TEXT,role TEXT DEFAULT 'viewer');
  CREATE TABLE IF NOT EXISTS audit(id INTEGER PRIMARY KEY,ts INT,user TEXT,msg TEXT);
  CREATE TABLE IF NOT EXISTS alertq(id INTEGER PRIMARY KEY,ts INT,subject TEXT,text TEXT);
  CREATE TABLE IF NOT EXISTS thresholds(id INTEGER PRIMARY KEY,device_id INT DEFAULT 0,sensor_key TEXT,op TEXT DEFAULT '>',value REAL,duration INT DEFAULT 0,hyst REAL DEFAULT 0,enabled INT DEFAULT 1);
  CREATE TABLE IF NOT EXISTS tstate(rule_id INT,device_id INT,k TEXT,since INT,alerted INT,PRIMARY KEY(rule_id,device_id,k));
  CREATE INDEX IF NOT EXISTS h_idx ON history(device_id,ts);
  CREATE TABLE IF NOT EXISTS events(id INTEGER PRIMARY KEY,ts INT,device_id INT,msg TEXT);");
  if(!$p->query("SELECT COUNT(*) FROM users")->fetchColumn()){ // Migration: bisheriges Admin-Passwort übernehmen
    $h=$p->query("SELECT v FROM settings WHERE k='admin_hash'")->fetchColumn();
    $p->prepare("INSERT INTO users(username,hash,role) VALUES('admin',?,'admin')")->execute([$h?:password_hash('admin',PASSWORD_DEFAULT)]);
  }
  foreach(['fails INT DEFAULT 0','alerted INT DEFAULT 0','alert_off INT DEFAULT 0'] as $c){ try{ $p->exec("ALTER TABLE devices ADD COLUMN $c"); }catch(PDOException $e){} }
  return $p;
}
function setting($k,$v=null){
  $d=db();
  if($v!==null){ $d->prepare("REPLACE INTO settings(k,v) VALUES(?,?)")->execute([$k,$v]); return $v; }
  $s=$d->prepare("SELECT v FROM settings WHERE k=?"); $s->execute([$k]); return $s->fetchColumn();
}
function q($sql,$a=[]){ $s=db()->prepare($sql); $s->execute($a); return $s; }

function ping_host($ip){
  if(!filter_var($ip,FILTER_VALIDATE_IP) && !preg_match('/^[a-z0-9.-]+$/i',$ip)) return null;
  $out=[]; exec('ping -c1 -W1 '.escapeshellarg($ip).' 2>&1',$out,$rc);
  if($rc===127){ // kein ping-Binary: TCP-Verbindungstest als Ersatz
    foreach([80,443,22,8291,161] as $port){ $t=microtime(true); $f=@fsockopen($ip,$port,$en,$es,0.6);
      if($f){ fclose($f); return round((microtime(true)-$t)*1000,1); } if($en===111) return round((microtime(true)-$t)*1000,1); }
    return null; }
  if($rc===0 && preg_match('/time[=<]([\d.]+)/',implode("\n",$out),$m)) return (float)$m[1];
  return null;
}
function snmp_get($d,$oid){
  if(!function_exists('snmp2_get')) return null;
  snmp_set_valueretrieval(SNMP_VALUE_PLAIN);
  $f=$d['snmp_ver']==='1'?'snmpget':'snmp2_get';
  $r=@$f($d['ip'],$d['community'],$oid,1000000,1); return $r===false?null:trim($r,"\" \n");
}
function snmp_walk($d,$oid){
  if(!function_exists('snmp2_real_walk')) return [];
  snmp_set_valueretrieval(SNMP_VALUE_PLAIN);
  $f=$d['snmp_ver']==='1'?'snmprealwalk':'snmp2_real_walk';
  $r=@$f($d['ip'],$d['community'],$oid,1500000,1); if(!$r) return [];
  $o=[]; foreach($r as $k=>$v){ $o[(int)substr(strrchr($k,'.'),1)]=trim($v,"\" "); } return $o;
}
function poll_device($d){
  $ms=ping_host($d['ip']); $now=time(); $up=$ms!==null;
  $ver=$d['sw_version']; $descr=$d['descr'];
  if($d['community'] && ($up || function_exists('snmp2_get'))){
    $sd=snmp_get($d,'1.3.6.1.2.1.1.1.0');
    if($sd!==null){
      $up=true; $descr=$sd;
      $ros=snmp_get($d,'1.3.6.1.4.1.14988.1.1.4.4.0'); // MikroTik RouterOS
      if($ros) $ver='RouterOS '.$ros;
      elseif(preg_match('/(?:Version|version|v)\s*([\w.\-()]+)/',$sd,$m)) $ver=$m[1];
      else $ver=substr($sd,0,60);
      $names=snmp_walk($d,'1.3.6.1.2.1.31.1.1.1.1') ?: snmp_walk($d,'1.3.6.1.2.1.2.2.1.2');
      $hc=true; $in=snmp_walk($d,'1.3.6.1.2.1.31.1.1.1.6'); $out=snmp_walk($d,'1.3.6.1.2.1.31.1.1.1.10');
      if(!$in){ $hc=false; $in=snmp_walk($d,'1.3.6.1.2.1.2.2.1.10'); $out=snmp_walk($d,'1.3.6.1.2.1.2.2.1.16'); }
      poll_sensors($d);
      $t=microtime(true); $n=0;
      foreach($names as $i=>$nm){
        if(!isset($in[$i])||++$n>48) continue;
        $p=q("SELECT * FROM interfaces WHERE device_id=? AND idx=?",[$d['id'],$i])->fetch(PDO::FETCH_ASSOC);
        $ib=$ob=0;
        if($p && $t>$p['ts']){
          $dt=$t-$p['ts']; $wrap=$hc?1.8446744073709552E19:4294967296;
          $di=$in[$i]-$p['in_oct']; if($di<0)$di+=$wrap; $do=($out[$i]??0)-$p['out_oct']; if($do<0)$do+=$wrap;
          $ib=$di*8/$dt; $ob=$do*8/$dt;
        }
        q("REPLACE INTO interfaces VALUES(?,?,?,?,?,?,?,?)",[$d['id'],$i,$nm,$in[$i],$out[$i]??0,$ib,$ob,$t]);
      }
    }
  }
  $s=q("SELECT COALESCE(SUM(in_bps),0),COALESCE(SUM(out_bps),0) FROM interfaces WHERE device_id=?",[$d['id']])->fetch(PDO::FETCH_NUM);
  q("INSERT INTO history VALUES(?,?,?,?,?)",[$d['id'],$now,$ms,$s[0],$s[1]]);
  if($d['last_poll'] && (int)$d['status']!==($up?1:0)) q("INSERT INTO events(ts,device_id,msg) VALUES(?,?,?)",[$now,$d['id'],$d['name'].($up?' ist wieder erreichbar':' ist ausgefallen')]);
  $fails=$up?0:(int)$d['fails']+1; $al=(int)$d['alerted']; $ac=alert_cfg(); $mute=(int)$d['alert_off'];
  if(!$up && !$al && $fails>=max(1,(int)$ac['after'])){ $al=1;
    if(!$mute&&!empty($ac['events']['down'])) notify('🔴 AUSFALL: '.$d['name'],$d['name'].' ('.$d['ip'].') antwortet nicht mehr'.($d['last_seen']?' (letzte Antwort: '.date('d.m.Y H:i',$d['last_seen']).')':'').'.'); }
  elseif($up && $al){ $al=0;
    if(!$mute&&!empty($ac['events']['up'])) notify('🟢 WIEDER ERREICHBAR: '.$d['name'],$d['name'].' ('.$d['ip'].') ist wieder erreichbar'.($d['last_seen']?'. Ausfalldauer ca. '.fmt_dur($now-$d['last_seen']).'.':'.')); }
  q("UPDATE devices SET fails=?,alerted=? WHERE id=?",[$fails,$al,$d['id']]);
  if(rand(1,100)==1){ q("DELETE FROM history WHERE ts<?",[$now-7*86400]); q("DELETE FROM events WHERE ts<?",[$now-30*86400]); q("DELETE FROM shist WHERE ts<?",[$now-7*86400]); q("DELETE FROM audit WHERE ts<?",[$now-180*86400]); }
  q("UPDATE devices SET status=?,ping_ms=?,sw_version=?,descr=?,last_poll=?,last_seen=CASE WHEN ?=1 THEN ? ELSE last_seen END WHERE id=?",
    [$up?1:0,$ms,$ver,$descr,$now,$up?1:0,$now,$d['id']]);
}
function poll_stale($max=10){
  $lock=fopen(DATA.'/poll.lock','c'); if(!flock($lock,LOCK_EX|LOCK_NB)) return;
  $iv=(int)(setting('poll_interval')?:30); $start=time();
  foreach(q("SELECT * FROM devices WHERE last_poll<? ORDER BY last_poll",[time()-$iv])->fetchAll(PDO::FETCH_ASSOC) as $d){
    poll_device($d); if(time()-$start>$max) break;
  }
  flock($lock,LOCK_UN);
}
function ssh_exec($d,$cmd){
  $port=(int)($d['ssh_port']?:22);
  if(function_exists('ssh2_connect')){
    $c=@ssh2_connect($d['ip'],$port); if(!$c) return "Verbindung fehlgeschlagen";
    if(!@ssh2_auth_password($c,$d['ssh_user'],$d['ssh_pass'])) return "Login fehlgeschlagen";
    $s=ssh2_exec($c,$cmd); $e=ssh2_fetch_stream($s,SSH2_STREAM_STDERR);
    stream_set_blocking($s,true); stream_set_blocking($e,true);
    return stream_get_contents($s).stream_get_contents($e);
  }
  $o=[]; exec('sshpass -p '.escapeshellarg($d['ssh_pass']).' ssh -o StrictHostKeyChecking=no -o ConnectTimeout=5 -p '.$port.' '
    .escapeshellarg($d['ssh_user'].'@'.$d['ip']).' '.escapeshellarg($cmd).' 2>&1',$o);
  return implode("\n",$o) ?: '(keine Ausgabe – ssh2-Extension oder sshpass installiert?)';
}

function discover($cidr,$comm){ // nur /24, z.B. 192.168.88.0/24
  if(!preg_match('~^(\d{1,3}\.\d{1,3}\.\d{1,3})\.0/24$~',$cidr,$m)) return [];
  $p=$m[1]; $o=shell_exec("for i in $(seq 1 254); do (ping -c1 -W1 $p.\$i >/dev/null 2>&1 && echo $p.\$i) & done; wait");
  $ips=array_filter(explode("\n",trim((string)$o))); natsort($ips); $r=[];
  foreach($ips as $ip){
    $d=['ip'=>$ip,'community'=>$comm,'snmp_ver'=>'2c'];
    $known=(bool)q("SELECT 1 FROM devices WHERE ip=?",[$ip])->fetchColumn();
    $r[]=['ip'=>$ip,'name'=>$comm?snmp_get($d,'1.3.6.1.2.1.1.5.0'):null,'known'=>$known];
  } return $r;
}

function set_sensor($id,$k,$name,$v,$unit){
  $now=time(); $v=round((float)$v,2);
  q("REPLACE INTO sensors VALUES(?,?,?,?,?,?)",[$id,$k,$name,$v,$unit,$now]);
  q("INSERT INTO shist VALUES(?,?,?,?)",[$id,$k,$now,$v]);
  check_thresholds($id,$k,$name,$v,$unit,$now);
}
function poll_sensors($d){
  $id=$d['id']; $num=fn($x)=>is_numeric($x=trim((string)$x))?(float)$x:null;
  // CPU: HOST-RESOURCES (auch MikroTik), Fallback UCD ssCpuIdle
  $cpu=array_filter(array_map($num,snmp_walk($d,'1.3.6.1.2.1.25.3.3.1.2')),fn($x)=>$x!==null);
  if($cpu) set_sensor($id,'cpu','CPU-Last',array_sum($cpu)/count($cpu),'%');
  elseif(($i=$num(snmp_get($d,'1.3.6.1.4.1.2021.11.11.0')))!==null) set_sensor($id,'cpu','CPU-Last',100-$i,'%');
  // RAM: hrStorageRam
  $ty=snmp_walk($d,'1.3.6.1.2.1.25.2.3.1.2');
  foreach($ty as $i=>$t) if(preg_match('/hrStorageRam|25\.2\.1\.2$/',$t)){
    $sz=$num(snmp_get($d,"1.3.6.1.2.1.25.2.3.1.5.$i")); $us=$num(snmp_get($d,"1.3.6.1.2.1.25.2.3.1.6.$i"));
    if($sz>0&&$us!==null) set_sensor($id,'mem','RAM-Auslastung',$us/$sz*100,'%'); break; }
  // Temperatur: MikroTik, ENTITY-SENSOR-MIB, LM-SENSORS
  foreach(['1.3.6.1.4.1.14988.1.1.3.10.0'=>['temp','Temperatur'],'1.3.6.1.4.1.14988.1.1.3.11.0'=>['ctemp','CPU-Temperatur']] as $oid=>[$k,$n])
    if(($v=$num(snmp_get($d,$oid)))!==null) set_sensor($id,$k,$n,$v/10,'°C');
  $types=snmp_walk($d,'1.3.6.1.2.1.99.1.1.1.1'); $c=0;
  if($types){ $vals=snmp_walk($d,'1.3.6.1.2.1.99.1.1.1.4'); $nm=snmp_walk($d,'1.3.6.1.2.1.47.1.1.1.1.7');
    foreach($types as $i=>$t) if(($t==8||stripos($t,'celsius')!==false)&&isset($vals[$i])&&$c++<4) set_sensor($id,"ent$i",$nm[$i]??"Sensor $i",$num($vals[$i]),'°C'); }
  $lm=snmp_walk($d,'1.3.6.1.4.1.2021.13.16.2.1.3'); $ln=snmp_walk($d,'1.3.6.1.4.1.2021.13.16.2.1.2'); $c=0;
  foreach($lm as $i=>$v) if($c++<4) set_sensor($id,"lm$i",$ln[$i]??"Temp $i",$num($v)/1000,'°C');
  // eigene Sensoren
  foreach(q("SELECT * FROM csensors WHERE device_id=?",[$id])->fetchAll(PDO::FETCH_ASSOC) as $s)
    if(($v=$num(snmp_get($d,$s['oid'])))!==null) set_sensor($id,'x'.$s['id'],$s['name'],$v*$s['factor'],$s['unit']);
}

function role_level($r){ return ['viewer'=>0,'operator'=>1,'admin'=>2][$r]??0; }
function audit($msg,$u=null){ q("INSERT INTO audit(ts,user,msg) VALUES(?,?,?)",[time(),$u??($_SESSION['user']??'system'),$msg]); }

// ================= Alarmierung =================
function alert_cfg(){
  $d=['events'=>['down'=>1,'up'=>1,'trap'=>1,'sensor'=>1],'after'=>2,'trap_filter'=>'',
    'email'=>['on'=>0,'host'=>'','port'=>587,'sec'=>'tls','user'=>'','pass'=>'','from'=>'','to'=>''],
    'telegram'=>['on'=>0,'token'=>'','chat'=>''],
    'whatsapp'=>['on'=>0,'provider'=>'callmebot','phone'=>'','apikey'=>'','sid'=>'','token'=>'','from'=>'+14155238886']];
  $c=json_decode(setting('alerts')?:'{}',true)?:[];
  foreach($d as $k=>$v) $d[$k]=is_array($v)?array_replace($v,(array)($c[$k]??[])):($c[$k]??$v);
  return $d;
}
function fmt_dur($s){ return $s<90?"$s s":($s<5400?round($s/60).' min':($s<172800?round($s/3600,1).' h':round($s/86400,1).' Tage')); }
function http_req($url,$post=null,$hdr=[]){
  $o=['http'=>['method'=>$post!==null?'POST':'GET','timeout'=>8,'ignore_errors'=>true,'header'=>implode("\r\n",$hdr)]];
  if($post!==null){ $o['http']['content']=http_build_query($post); $o['http']['header'].="\r\nContent-Type: application/x-www-form-urlencoded"; }
  $b=@file_get_contents($url,false,stream_context_create($o)); $code=0;
  if(!empty($http_response_header[0])&&preg_match('/ (\d{3})/',$http_response_header[0],$m)) $code=(int)$m[1];
  return [$code,(string)$b];
}
function send_telegram($c,$text){
  $e=null; $tok=preg_replace('/[^A-Za-z0-9:_-]/','',$c['token']);
  if($tok===''||trim($c['chat'])==='') return 'Bot-Token oder Chat-ID fehlt';
  foreach(array_filter(array_map('trim',explode(',',$c['chat']))) as $id){
    [$code,$b]=http_req("https://api.telegram.org/bot$tok/sendMessage",['chat_id'=>$id,'text'=>$text]);
    $j=json_decode($b,true); if(empty($j['ok'])) $e='Telegram: '.($j['description']??($code?"HTTP $code":'keine Verbindung')); }
  return $e;
}
function send_whatsapp($c,$text){
  if(trim($c['phone'])==='') return 'Telefonnummer fehlt';
  if($c['provider']==='twilio'){
    [$code,$b]=http_req('https://api.twilio.com/2010-04-01/Accounts/'.rawurlencode($c['sid']).'/Messages.json',
      ['From'=>'whatsapp:'.$c['from'],'To'=>'whatsapp:'.$c['phone'],'Body'=>$text],['Authorization: Basic '.base64_encode($c['sid'].':'.$c['token'])]);
    return ($code>=200&&$code<300)?null:'Twilio: '.(json_decode($b,true)['message']??($code?"HTTP $code":'keine Verbindung'));
  }
  [$code,$b]=http_req('https://api.callmebot.com/whatsapp.php?'.http_build_query(['phone'=>$c['phone'],'text'=>$text,'apikey'=>$c['apikey']]));
  return ($code===200&&stripos($b,'error')===false)?null:'CallMeBot: '.($code?trim(strip_tags(substr($b,0,160))):'keine Verbindung');
}
function send_email($c,$subj,$body){
  $to=array_filter(array_map('trim',explode(',',$c['to']))); $from=$c['from']?:'netmon@localhost';
  if(!$to) return 'Kein Empfänger angegeben';
  $sj='=?UTF-8?B?'.base64_encode($subj).'?=';
  if(!$c['host']) return @mail(implode(',',$to),$sj,$body,"From: $from\r\nContent-Type: text/plain; charset=UTF-8")?null:'mail() fehlgeschlagen (kein Mailserver auf dem System?)';
  $port=(int)($c['port']?:587);
  $fp=@stream_socket_client(($c['sec']==='ssl'?'ssl://':'tcp://').$c['host'].':'.$port,$en,$es,8);
  if(!$fp) return "Verbindung zu {$c['host']}:$port fehlgeschlagen ($es)";
  stream_set_timeout($fp,8);
  $rd=function() use($fp){ $r=''; while(($l=fgets($fp,515))!==false){ $r.=$l; if(strlen($l)<4||$l[3]===' ') break; } return $r; };
  $x=function($s,$ok) use($fp,$rd){ if($s!==null) fwrite($fp,$s."\r\n"); $r=$rd(); return in_array(substr($r,0,3),(array)$ok)?null:'SMTP: '.trim($r?:'keine Antwort'); };
  $e=$x(null,'220')?:$x('EHLO netmon','250');
  if(!$e&&$c['sec']==='tls'){ $e=$x('STARTTLS','220');
    if(!$e) $e=@stream_socket_enable_crypto($fp,true,STREAM_CRYPTO_METHOD_TLS_CLIENT)?$x('EHLO netmon','250'):'TLS-Handshake fehlgeschlagen'; }
  if(!$e&&$c['user']!=='') $e=$x('AUTH LOGIN','334')?:$x(base64_encode($c['user']),'334')?:$x(base64_encode($c['pass']),'235');
  if(!$e) $e=$x("MAIL FROM:<$from>",'250');
  foreach($to as $t) if(!$e) $e=$x("RCPT TO:<$t>",['250','251']);
  if(!$e) $e=$x('DATA','354');
  if(!$e){ fwrite($fp,"From: $from\r\nTo: ".implode(', ',$to)."\r\nSubject: $sj\r\nDate: ".date('r')."\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($body))."\r\n.\r\n"); $e=$x(null,'250'); }
  @fwrite($fp,"QUIT\r\n"); fclose($fp); return $e;
}
function send_all($s,$t){
  $c=alert_cfg(); $r=[]; $full=$s."\n".$t;
  if(!empty($c['email']['on'])) $r['E-Mail']=send_email($c['email'],$s,$t);
  if(!empty($c['telegram']['on'])) $r['Telegram']=send_telegram($c['telegram'],$full);
  if(!empty($c['whatsapp']['on'])) $r['WhatsApp']=send_whatsapp($c['whatsapp'],$full);
  return $r;
}
function notify($s,$t){ q("INSERT INTO alertq(ts,subject,text) VALUES(?,?,?)",[time(),$s,$t]); }
function flush_alerts(){ // sendet wartende Alarme (nach der Antwort an den Browser, damit nichts blockiert)
  if(!q("SELECT 1 FROM alertq LIMIT 1")->fetchColumn()) return;
  $l=fopen(DATA.'/alert.lock','c'); if(!flock($l,LOCK_EX|LOCK_NB)) return;
  ignore_user_abort(true); @set_time_limit(120);
  foreach(q("SELECT * FROM alertq ORDER BY id")->fetchAll(PDO::FETCH_ASSOC) as $a){
    q("DELETE FROM alertq WHERE id=?",[$a['id']]); $ok=[]; $bad=[];
    foreach(send_all($a['subject'],$a['text']) as $ch=>$e){ if($e) $bad[]="$ch: $e"; else $ok[]=$ch; }
    audit('Alarm "'.$a['subject'].'"'.($ok?' gesendet via '.implode(', ',$ok):'').($bad?' – FEHLER '.implode(' | ',$bad):''),'system'); }
  flock($l,LOCK_UN);
}

// ================= Sensor-Schwellwerte =================
function check_thresholds($id,$k,$name,$v,$unit,$now){
  $rules=q("SELECT * FROM thresholds WHERE enabled=1 AND (device_id=? OR device_id=0)",[$id])->fetchAll(PDO::FETCH_ASSOC);
  if(!$rules) return;
  $own=[]; foreach($rules as $r) if((int)$r['device_id']===(int)$id) $own[]=$r['sensor_key'];
  $dv=null; $ac=null;
  foreach($rules as $r){
    if(!fnmatch($r['sensor_key'],$k)) continue;
    if((int)$r['device_id']===0 && in_array($r['sensor_key'],$own,true)) continue; // Geräte-Regel überschreibt globale
    $gt=$r['op']==='>'; $lim=(float)$r['value']; $h=(float)$r['hyst'];
    $breach=$gt?$v>$lim:$v<$lim; $clear=$gt?$v<=$lim-$h:$v>=$lim+$h;
    $s=q("SELECT * FROM tstate WHERE rule_id=? AND device_id=? AND k=?",[$r['id'],$id,$k])->fetch(PDO::FETCH_ASSOC)?:['since'=>0,'alerted'=>0];
    $since=(int)$s['since']; $al=(int)$s['alerted']; $msg=null; $subj=null;
    $dv=$dv??q("SELECT name,alert_off FROM devices WHERE id=?",[$id])->fetch(PDO::FETCH_ASSOC); if(!$dv) return;
    $grenze=$r['op'].' '.$lim.' '.$unit;
    if($breach){
      if(!$since) $since=$now;
      if(!$al && $now-$since>=(int)$r['duration']){ $al=1;
        $subj='🌡 SCHWELLWERT: '.$dv['name'].' – '.$name;
        $msg=$dv['name'].': '.$name.' = '.$v.' '.$unit.' (Grenze '.$grenze.($r['duration']>0?', seit '.fmt_dur($now-$since):'').')'; }
    } elseif($al){
      if($clear){ $al=0; $subj='✅ Schwellwert wieder normal: '.$dv['name'].' – '.$name;
        $msg=$dv['name'].': '.$name.' = '.$v.' '.$unit.' (Grenze '.$grenze.'). Überschreitung dauerte ca. '.fmt_dur(max(0,$now-$since)).'.'; $since=0; }
    } else $since=0;
    q("REPLACE INTO tstate VALUES(?,?,?,?,?)",[$r['id'],$id,$k,$since,$al]);
    if($msg){
      q("INSERT INTO events(ts,device_id,msg) VALUES(?,?,?)",[$now,$id,'Schwelle: '.$msg]);
      $ac=$ac??alert_cfg();
      if(!$dv['alert_off'] && !empty($ac['events']['sensor'])) notify($subj,$msg);
    }
  }
}
