<?php
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax']); // Cookie nicht per Skript lesbar, nicht bei Cross-Site-POST gesendet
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
  CREATE TABLE IF NOT EXISTS ifover(device_id INT,ifname TEXT,mbit REAL,PRIMARY KEY(device_id,ifname));
  CREATE TABLE IF NOT EXISTS ifstate(device_id INT,idx INT,name TEXT,oper INT,seen_up INT DEFAULT 0,down_since INT DEFAULT 0,alerted INT DEFAULT 0,PRIMARY KEY(device_id,idx));
  CREATE TABLE IF NOT EXISTS acks(pkey TEXT PRIMARY KEY,since INT,user TEXT,ts INT,note TEXT,dev INT,label TEXT);
  CREATE TABLE IF NOT EXISTS reminded(pkey TEXT PRIMARY KEY,ts INT);
  CREATE TABLE IF NOT EXISTS maps(id INTEGER PRIMARY KEY,name TEXT,parent_id INT DEFAULT 0,x INT DEFAULT 80,y INT DEFAULT 80);
  CREATE TABLE IF NOT EXISTS user_maps(user_id INT,map_id INT,PRIMARY KEY(user_id,map_id));
  CREATE TABLE IF NOT EXISTS recipients(id INTEGER PRIMARY KEY,name TEXT,email TEXT DEFAULT '',telegram TEXT DEFAULT '',whatsapp TEXT DEFAULT '',all_maps INT DEFAULT 1,maps TEXT DEFAULT '[]',events TEXT,enabled INT DEFAULT 1);
  CREATE TABLE IF NOT EXISTS held(id INTEGER PRIMARY KEY,rid INT,ts INT,subject TEXT,text TEXT);
  CREATE INDEX IF NOT EXISTS h_idx ON history(device_id,ts);
  CREATE TABLE IF NOT EXISTS events(id INTEGER PRIMARY KEY,ts INT,device_id INT,msg TEXT);");
  if(!$p->query("SELECT COUNT(*) FROM users")->fetchColumn()){ // Migration: bisheriges Admin-Passwort übernehmen
    $h=$p->query("SELECT v FROM settings WHERE k='admin_hash'")->fetchColumn();
    $p->prepare("INSERT INTO users(username,hash,role) VALUES('admin',?,'admin')")->execute([$h?:password_hash('admin',PASSWORD_DEFAULT)]);
  }
  if((int)$p->query("PRAGMA user_version")->fetchColumn()<7){ // Schema-Migration (einmalig)
    foreach(['devices'=>['fails INT DEFAULT 0','alerted INT DEFAULT 0','alert_off INT DEFAULT 0','map_id INT DEFAULT 1'],'users'=>['all_maps INT DEFAULT 1'],'alertq'=>['dev INT DEFAULT 0',"etype TEXT DEFAULT ''",'items TEXT','rid INT DEFAULT 0'],'recipients'=>['schedule TEXT','digest INT DEFAULT 0','channels TEXT'],'maps'=>['bg_ext TEXT','bg_w INT DEFAULT 0','bg_h INT DEFAULT 0','bg_ver INT DEFAULT 0','bg_opacity INT DEFAULT 100','bg_scale INT DEFAULT 100','bg_grid INT DEFAULT 1'],'thresholds'=>["kind TEXT DEFAULT 'sensor'","metric TEXT DEFAULT ''"],'interfaces'=>['speed REAL DEFAULT 0']] as $tb=>$cols)
      foreach($cols as $c){ try{ $p->exec("ALTER TABLE $tb ADD COLUMN $c"); }catch(PDOException $e){} }
    $p->exec("PRAGMA user_version=7");
  }
  if((int)$p->query("PRAGMA user_version")->fetchColumn()<8){ // v8: Prüfart pro Gerät
    foreach(['chk TEXT DEFAULT \'auto\'','chk_port INT DEFAULT 0','chk_path TEXT DEFAULT \'\'','chk_expect TEXT DEFAULT \'\'','chk_detail TEXT DEFAULT \'\''] as $c){ try{ $p->exec("ALTER TABLE devices ADD COLUMN $c"); }catch(PDOException $e){} }
    $p->exec("PRAGMA user_version=8");
  }
  if((int)$p->query("PRAGMA user_version")->fetchColumn()<9){ // v9: wählbare SNMP-Standardabfragen
    try{ $p->exec("ALTER TABLE devices ADD COLUMN snmp_checks TEXT DEFAULT 'cpu,mem,disk,temp'"); $p->exec("UPDATE devices SET snmp_checks='cpu,mem,temp'"); }catch(PDOException $e){} // bestehende Geräte behalten ihr bisheriges Verhalten
    $p->exec("PRAGMA user_version=9");
  }
  if((int)$p->query("PRAGMA user_version")->fetchColumn()<10){ // v10: Benutzergruppen + IP-Verwaltung
    $p->exec("CREATE TABLE IF NOT EXISTS ugroups(id INTEGER PRIMARY KEY,name TEXT UNIQUE COLLATE NOCASE,descr TEXT DEFAULT '')");
    $p->exec("CREATE TABLE IF NOT EXISTS group_maps(group_id INT,map_id INT,PRIMARY KEY(group_id,map_id))");
    $p->exec("CREATE TABLE IF NOT EXISTS user_groups(user_id INT,group_id INT,PRIMARY KEY(user_id,group_id))");
    $p->exec("CREATE TABLE IF NOT EXISTS subnets(id INTEGER PRIMARY KEY,group_id INT,name TEXT,cidr TEXT,net INT,bits INT,vlan TEXT DEFAULT '',gateway TEXT DEFAULT '',descr TEXT DEFAULT '',scan_ts INT DEFAULT 0,alive TEXT DEFAULT '[]',created INT)");
    $p->exec("CREATE INDEX IF NOT EXISTS subnets_g ON subnets(group_id)");
    $p->exec("CREATE TABLE IF NOT EXISTS ips(id INTEGER PRIMARY KEY,subnet_id INT,ip TEXT,ipn INT,hostname TEXT DEFAULT '',mac TEXT DEFAULT '',status TEXT DEFAULT 'used',descr TEXT DEFAULT '',seen INT DEFAULT 0,upd INT,upd_by TEXT DEFAULT '',UNIQUE(subnet_id,ipn))");
    $p->exec("PRAGMA user_version=10");
  }
  if((int)$p->query("PRAGMA user_version")->fetchColumn()<11){ // v11: Verbindungen mit Interface-Zuordnung und WLAN-Signal
    foreach(["kind TEXT DEFAULT 'cable'","a_if TEXT DEFAULT ''","b_if TEXT DEFAULT ''","sig_oid TEXT DEFAULT ''","sig_side TEXT DEFAULT 'auto'"] as $c){ try{ $p->exec("ALTER TABLE links ADD COLUMN $c"); }catch(PDOException $e){} }
    try{ $p->exec("ALTER TABLE interfaces ADD COLUMN itype INT DEFAULT 0"); }catch(PDOException $e){}
    $p->exec("CREATE TABLE IF NOT EXISTS linkdata(link_id INTEGER PRIMARY KEY,sig REAL,noise REAL,ccq REAL,clients INT DEFAULT 0,src TEXT DEFAULT '',side TEXT DEFAULT '',ts INT)");
    $p->exec("PRAGMA user_version=11");
  }
  if((int)$p->query("PRAGMA user_version")->fetchColumn()<12){ // v12: Geräte-Bilder, Subnetz-Verwendung
    try{ $p->exec("ALTER TABLE devices ADD COLUMN image_id INT DEFAULT 0"); }catch(PDOException $e){}
    try{ $p->exec("ALTER TABLE subnets ADD COLUMN purpose TEXT DEFAULT ''"); }catch(PDOException $e){}
    $p->exec("CREATE TABLE IF NOT EXISTS images(id INTEGER PRIMARY KEY,name TEXT,ext TEXT,w INT DEFAULT 0,h INT DEFAULT 0,size INT DEFAULT 0,ver INT,created INT,by TEXT DEFAULT '')");
    $p->exec("PRAGMA user_version=12");
  }
  if((int)$p->query("PRAGMA user_version")->fetchColumn()<13){ // v13: "Angemeldet bleiben" (Token nur als Hash gespeichert)
    $p->exec("CREATE TABLE IF NOT EXISTS remember_tokens(id INTEGER PRIMARY KEY,user_id INT,hash TEXT UNIQUE,expires INT,created INT,ua TEXT DEFAULT '')");
    $p->exec("PRAGMA user_version=13");
  }
  if(!$p->query("SELECT COUNT(*) FROM maps")->fetchColumn()) $p->exec("INSERT INTO maps(id,name,parent_id,x,y) VALUES(1,'Hauptkarte',0,0,0)");
  return $p;
}
function setting($k,$v=null){
  $d=db();
  if($v!==null){ $d->prepare("REPLACE INTO settings(k,v) VALUES(?,?)")->execute([$k,$v]); return $v; }
  $s=$d->prepare("SELECT v FROM settings WHERE k=?"); $s->execute([$k]); return $s->fetchColumn();
}
function q($sql,$a=[]){ $s=db()->prepare($sql); $s->execute($a); return $s; }

// ---- Ping: unabhängig von der Systemsprache (Auswertung per Exit-Code, Ausgabe wird auf Englisch erzwungen) ----
function ping_bin(){ static $b=null; if($b!==null) return $b;
  foreach(['/usr/bin/ping','/bin/ping','/usr/sbin/ping','/sbin/ping'] as $p) if(@is_executable($p)) return $b=$p; return $b=''; }
function ping_probe($ip,$count=1){ // => ['ms'=>Antwortzeit|null,'loss'=>%,'err'=>Grund,'fallback'=>true wenn ICMP hier nicht möglich ist]
  $r=['ms'=>null,'loss'=>100.0,'err'=>'','fallback'=>false];
  if(!function_exists('exec')){ $r['err']='exec() ist in PHP deaktiviert (disable_functions)'; $r['fallback']=true; return $r; }
  $bin=ping_bin(); if($bin===''){ $r['err']='ping ist nicht installiert (Paket iputils-ping)'; $r['fallback']=true; return $r; }
  $base='LC_ALL=C LANG=C LANGUAGE=C '.escapeshellarg($bin).' -n -c '.(int)$count.' -W 1 ';
  $out=[]; $t0=microtime(true); exec($base.($count>1?'-i 0.2 ':'').escapeshellarg($ip).' 2>&1',$out,$rc);
  if($rc===2&&$count>1){ $out=[]; $t0=microtime(true); exec($base.escapeshellarg($ip).' 2>&1',$out,$rc); } // Systeme ohne -i 0.2 für Nicht-root
  $wall=(microtime(true)-$t0)*1000; $txt=trim(implode("\n",$out));
  if($rc===0){ // mindestens eine Antwort
    if(preg_match('#=\s*[\d.,]+/([\d.,]+)/#',$txt,$m)) $r['ms']=(float)str_replace(',','.',$m[1]);
    elseif(preg_match('/(?:time|zeit)[=<]\s*([\d.,]+)/i',$txt,$m)) $r['ms']=(float)str_replace(',','.',$m[1]);
    else $r['ms']=round($wall/max(1,(int)$count),1);
    $r['loss']=preg_match('/(\d+(?:[.,]\d+)?)\s*%/',$txt,$m)?(float)str_replace(',','.',$m[1]):0.0; return $r; }
  if($rc===1) return $r; // keine Antwort
  $first=''; foreach($out as $l){ $l=trim($l); if($l!==''){ $first=$l; break; } }
  if($rc===126||$rc===127||preg_match('/operation not permitted|permission denied|not permitted|cap_net_raw|socket:/i',$txt)){
    $r['err']='ICMP-Ping ist für den Webserver-Benutzer nicht erlaubt'.($first!==''?' ('.$first.')':''); $r['fallback']=true; }
  elseif(preg_match('/name or service not known|unknown host|temporary failure|nodename/i',$txt)) $r['err']='Name nicht auflösbar';
  elseif(preg_match('/network is unreachable|no route/i',$txt)) $r['err']='Netz nicht erreichbar ('.$first.')';
  else $r['err']='ping-Fehler '.$rc.($first!==''?': '.$first:'');
  return $r;
}
function tcp_alive($ip){ // Ersatz, wenn ICMP nicht möglich ist: irgendein Dienst antwortet (auch "Verbindung abgelehnt" zeigt, dass der Host lebt)
  foreach([443,80,22,3389,445,8291,53] as $port){ $t=microtime(true); $f=@fsockopen($ip,$port,$en,$es,0.5);
    if($f){ fclose($f); return round((microtime(true)-$t)*1000,1); } if($en===111) return round((microtime(true)-$t)*1000,1); }
  return null;
}
function ping_check($ip,$n=1){ // => [ms|null, Detailtext]
  if(!filter_var($ip,FILTER_VALIDATE_IP)&&!preg_match('/^[a-z0-9.-]+$/i',(string)$ip)) return [null,'ungültige Adresse'];
  $r=ping_probe($ip,$n);
  if($r['ms']!==null) return [$r['ms'],$n>1?round($r['loss']).' % Paketverlust':''];
  if($r['fallback']){
    $ms=tcp_alive($ip);
    return [$ms,'Ping nicht möglich: '.$r['err'].' – '.($ms!==null?'TCP-Ersatzprüfung: Host antwortet':'TCP-Ersatzprüfung: keine Antwort')];
  }
  return [null,$r['err']!==''?$r['err']:'keine Antwort'.($n>1?' (100 % Paketverlust)':'')];
}
function ping_host($ip){ return ping_check($ip,1)[0]; }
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
// ---- Prüfarten: liefern [Antwortzeit ms | null, Detailtext] ----
const CHECK_MODES=['auto','ping','tcp','http','https','dns','snmp'];
function valid_host($h){ return $h!=='' && (filter_var($h,FILTER_VALIDATE_IP) || preg_match('/^[a-z0-9.-]+$/i',$h)); }
function host_url($ip){ return filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV6)?"[$ip]":$ip; }
function tcp_check($ip,$port){
  $port=(int)$port; if(!valid_host($ip)||$port<1||$port>65535) return [null,'Port fehlt oder ungültig'];
  $t=microtime(true); $f=@fsockopen($ip,$port,$en,$es,2.0);
  if($f){ fclose($f); return [round((microtime(true)-$t)*1000,1),"TCP-Port $port offen"]; }
  return [null,"TCP-Port $port: ".($en===111?'Verbindung abgelehnt':($es?:'Zeitüberschreitung'))];
}
function http_check($d,$tls){
  $ip=$d['ip']; $port=(int)($d['chk_port']?:($tls?443:80)); $kw=(string)($d['chk_expect']??'');
  $path=preg_replace('/[^\x21-\x7e]/','',(string)($d['chk_path']??'')); if($path===''||$path[0]!=='/') $path='/'.$path;
  if(!valid_host($ip)||$port<1||$port>65535) return [null,'ungültige Adresse oder Port'];
  $lbl=$tls?'HTTPS':'HTTP';
  $ctx=stream_context_create(['ssl'=>['verify_peer'=>false,'verify_peer_name'=>false,'capture_peer_cert'=>true,'SNI_enabled'=>true,'peer_name'=>$ip]]);
  $t=microtime(true);
  $f=@stream_socket_client(($tls?'ssl':'tcp').'://'.host_url($ip).":$port",$en,$es,3,STREAM_CLIENT_CONNECT,$ctx);
  if(!$f) return [null,"$lbl-Port $port: ".($es?:'keine Verbindung')];
  stream_set_timeout($f,3);
  fwrite($f,"GET $path HTTP/1.1\r\nHost: $ip\r\nUser-Agent: NetMon\r\nAccept: */*\r\nConnection: close\r\n\r\n");
  $resp='';
  while(!feof($f)&&strlen($resp)<65536){ $c=fread($f,8192); if($c===''||$c===false) break; $resp.=$c; if($kw===''&&strpos($resp,"\r\n")!==false) break; }
  $ms=round((microtime(true)-$t)*1000,1);
  $cert=null; if($tls&&function_exists('openssl_x509_parse')){ $pc=stream_context_get_params($f)['options']['ssl']['peer_certificate']??null; $cert=$pc?@openssl_x509_parse($pc):null; }
  fclose($f);
  if(!preg_match('#^HTTP/\d(?:\.\d)? (\d{3})#',$resp,$m)) return [null,"$lbl: keine gültige Antwort"];
  $code=(int)$m[1]; $det="$lbl $code";
  if($cert&&!empty($cert['validTo_time_t'])){ $days=(int)floor(($cert['validTo_time_t']-time())/86400);
    $det.=' · Zertifikat bis '.date('d.m.Y',$cert['validTo_time_t']).($days<0?' (ABGELAUFEN)':($days<=14?" (noch $days Tage)":'')); }
  if($code<200||$code>=400) return [null,$det];
  if($kw!==''){ $body=strpos($resp,"\r\n\r\n")!==false?substr($resp,strpos($resp,"\r\n\r\n")+4):$resp;
    if(stripos($body,$kw)===false) return [null,$det.' · Suchtext "'.(preg_match('/^.{0,30}/su',$kw,$mm)?$mm[0]:'').'" nicht gefunden']; $det.=' · Suchtext gefunden'; }
  return [$ms,$det];
}
function dns_check($d){ // DNS-Anfrage (A-Record) direkt an das Gerät: online, wenn es die Anfrage beantwortet
  $ip=$d['ip']; $port=(int)($d['chk_port']?:53); $name=trim((string)($d['chk_path']??'')); if($name==='') $name='example.com';
  if(!valid_host($ip)||$port<1||$port>65535||!preg_match('/^[a-z0-9._-]+$/i',$name)) return [null,'ungültige Eingabe'];
  $id=random_int(0,65535); $q=pack('nnnnnn',$id,0x0100,1,0,0,0);
  foreach(explode('.',trim($name,'.')) as $l){ if($l===''||strlen($l)>63) return [null,'ungültiger DNS-Name']; $q.=chr(strlen($l)).$l; }
  $q.="\0".pack('nn',1,1);
  $t=microtime(true); $f=@stream_socket_client('udp://'.host_url($ip).":$port",$en,$es,2);
  if(!$f) return [null,'DNS: '.($es?:'UDP-Fehler')];
  stream_set_timeout($f,2); fwrite($f,$q); $r=fread($f,1024); fclose($f);
  if($r===false||strlen($r)<12) return [null,'DNS: keine Antwort'];
  $a=unpack('nid/nflags/nqd/nan',$r); $ms=round((microtime(true)-$t)*1000,1);
  if($a['id']!==$id) return [null,'DNS: ungültige Antwort'];
  $rc=$a['flags']&15; if($rc!==0) return [null,"DNS-Fehlercode $rc für $name"];
  if($a['an']<1) return [null,"DNS antwortet, aber ohne Eintrag für $name"];
  return [$ms,"DNS löst $name auf ({$a['an']} Eintrag/Einträge)"];
}
function snmp_check($d){
  if(empty($d['community'])) return [null,'keine SNMP-Community eingetragen'];
  if(!function_exists('snmp2_get')) return [null,'PHP-SNMP-Erweiterung fehlt'];
  $t=microtime(true); $r=snmp_get($d,'1.3.6.1.2.1.1.1.0');
  return $r===null?[null,'keine SNMP-Antwort']:[round((microtime(true)-$t)*1000,1),'SNMP antwortet'];
}
function run_check($d,$mode=null){
  $mode=$mode?:($d['chk']??'auto'); if(!in_array($mode,CHECK_MODES,true)) $mode='auto';
  switch($mode){
    case 'ping':  return ping_check($d['ip'],3);
    case 'tcp':   return tcp_check($d['ip'],$d['chk_port']??0);
    case 'http':  return http_check($d,false);
    case 'https': return http_check($d,true);
    case 'dns':   return dns_check($d);
    case 'snmp':  return snmp_check($d);
    default: return ping_check($d['ip'],1);
  }
}
// ---- Verbindungen: Interface-Bandbreite und WLAN-Signalstärke ----
function if_type_num($v){ $v=(string)$v; return preg_match('/\((\d+)\)/',$v,$m)?(int)$m[1]:(int)$v; } // "ieee80211(71)" oder "71"
function snmp_walk_multi($d,$oid){ // Tabellen mit zusammengesetztem Index: letzte OID-Stelle => Liste aller Werte
  if(!function_exists('snmp2_real_walk')) return [];
  snmp_set_valueretrieval(SNMP_VALUE_PLAIN);
  $f=$d['snmp_ver']==='1'?'snmprealwalk':'snmp2_real_walk';
  $r=@$f($d['ip'],$d['community'],$oid,1500000,1); if(!$r) return [];
  $o=[]; foreach($r as $k=>$v) $o[(int)substr(strrchr($k,'.'),1)][]=trim($v,"\" "); return $o;
}
function wifi_signal($d,$idx){ // Signalstärke der WLAN-Schnittstelle $idx (ifIndex) in dBm, sonst null
  $num=fn($x)=>is_numeric($x=trim((string)$x))?(float)$x:null; $r=null;
  // MikroTik RouterOS: Client-Modus (Signal zum Access Point)
  $st=$num(snmp_get($d,"1.3.6.1.4.1.14988.1.1.1.1.1.4.$idx"));
  if($st!==null&&$st!=0) return ['sig'=>$st,'noise'=>$num(snmp_get($d,"1.3.6.1.4.1.14988.1.1.1.1.1.9.$idx")),'ccq'=>$num(snmp_get($d,"1.3.6.1.4.1.14988.1.1.1.1.1.10.$idx")),'clients'=>1,'src'=>'MikroTik (Client)'];
  // MikroTik RouterOS: Access-Point-Modus (Registrierungstabelle: Mittelwert der verbundenen Clients)
  $rt=array_filter(array_map($num,snmp_walk_multi($d,'1.3.6.1.4.1.14988.1.1.1.2.1.3')[$idx]??[]),fn($v)=>$v!==null&&$v!=0);
  if($rt) return ['sig'=>array_sum($rt)/count($rt),'noise'=>$num(snmp_get($d,"1.3.6.1.4.1.14988.1.1.1.3.1.9.$idx")),'ccq'=>$num(snmp_get($d,"1.3.6.1.4.1.14988.1.1.1.3.1.10.$idx")),'clients'=>count($rt),'src'=>count($rt)>1?'MikroTik (AP, Ø '.count($rt).' Clients)':'MikroTik (AP)'];
  // Ubiquiti airOS: ubntWlStatTable (Station/PtP), sonst Stationstabelle (AP)
  $u=snmp_walk($d,'1.3.6.1.4.1.41112.1.4.5.1.5'); $uv=$num($u[$idx]??($u?reset($u):null));
  if($uv!==null&&$uv!=0){ $nz=snmp_walk($d,'1.3.6.1.4.1.41112.1.4.5.1.8'); $cq=snmp_walk($d,'1.3.6.1.4.1.41112.1.4.5.1.7');
    return ['sig'=>$uv,'noise'=>$num($nz[$idx]??($nz?reset($nz):null)),'ccq'=>$num($cq[$idx]??($cq?reset($cq):null)),'clients'=>1,'src'=>'Ubiquiti']; }
  $sv=[]; foreach(snmp_walk_multi($d,'1.3.6.1.4.1.41112.1.4.7.1.3') as $vals) foreach($vals as $v){ $n=$num($v); if($n!==null&&$n!=0) $sv[]=$n; }
  if($sv) return ['sig'=>array_sum($sv)/count($sv),'noise'=>null,'ccq'=>null,'clients'=>count($sv),'src'=>'Ubiquiti (AP'.(count($sv)>1?', Ø '.count($sv).' Clients':'').')'];
  return $r;
}
function poll_wifi($d){ // Signalstärke für alle WLAN-Verbindungen, die an diesem Gerät ein Interface gewählt haben
  $ls=q("SELECT * FROM links WHERE kind='wifi' AND ((a=? AND a_if<>'') OR (b=? AND b_if<>''))",[$d['id'],$d['id']])->fetchAll(PDO::FETCH_ASSOC);
  foreach($ls as $l) foreach(['a','b'] as $side){
    if((int)$l[$side]!==(int)$d['id']||$l[$side.'_if']==='') continue;
    if(($l['sig_side']??'auto')!=='auto'&&$l['sig_side']!==$side) continue;
    $ex=q("SELECT side,ts FROM linkdata WHERE link_id=?",[$l['id']])->fetch(PDO::FETCH_ASSOC);
    if($ex&&$ex['side']!==$side&&time()-(int)$ex['ts']<240) continue; // die Seite, die Daten liefert, behält sie
    $idx=q("SELECT idx FROM interfaces WHERE device_id=? AND name=?",[$d['id'],$l[$side.'_if']])->fetchColumn(); if($idx===false) continue;
    $w=null;
    if(($l['sig_oid']??'')!==''){ $v=snmp_get($d,$l['sig_oid']); if($v!==null&&is_numeric($v)) $w=['sig'=>(float)$v,'noise'=>null,'ccq'=>null,'clients'=>1,'src'=>'eigene OID']; }
    if(!$w) $w=wifi_signal($d,(int)$idx);
    if($w) q("REPLACE INTO linkdata(link_id,sig,noise,ccq,clients,src,side,ts) VALUES(?,?,?,?,?,?,?,?)",[$l['id'],$w['sig'],$w['noise'],$w['ccq'],$w['clients'],$w['src'],$side,time()]);
  }
}
function links_enrich($links){ // Verbindungen für die Karte: Interface-Auslastung und Signal anhängen
  if(!$links) return [];
  $ifm=[]; foreach(q("SELECT device_id,name,in_bps,out_bps,speed,ts FROM interfaces")->fetchAll(PDO::FETCH_ASSOC) as $r) $ifm[$r['device_id']][$r['name']]=$r;
  $ld=[]; foreach(q("SELECT * FROM linkdata")->fetchAll(PDO::FETCH_ASSOC) as $r) $ld[(int)$r['link_id']]=$r;
  $now=time(); $o=[];
  foreach($links as $l){
    $x=['id'=>(int)$l['id'],'a'=>(int)$l['a'],'b'=>(int)$l['b'],'kind'=>($l['kind']??'cable')==='wifi'?'wifi':'cable','a_if'=>(string)($l['a_if']??''),'b_if'=>(string)($l['b_if']??''),'sig_oid'=>(string)($l['sig_oid']??''),'sig_side'=>(string)($l['sig_side']??'auto')];
    foreach(['a','b'] as $s){ $n=$x[$s.'_if']; $r=$n!==''?($ifm[$x[$s]][$n]??null):null;
      $x['if'.$s]=$r?['name'=>$n,'in'=>(float)$r['in_bps'],'out'=>(float)$r['out_bps'],'speed'=>(float)$r['speed'],'age'=>(int)($now-(float)$r['ts'])]:null; }
    $w=$ld[$x['id']]??null;
    $x['sig']=($x['kind']==='wifi'&&$w&&$now-(int)$w['ts']<900)?['v'=>(float)$w['sig'],'noise'=>$w['noise']!==null?(float)$w['noise']:null,'ccq'=>$w['ccq']!==null?(float)$w['ccq']:null,'clients'=>(int)$w['clients'],'src'=>$w['src'],'age'=>$now-(int)$w['ts']]:null;
    $o[]=$x;
  }
  return $o;
}
// ---- Anwendungsname, Logo und Geräte-Bilder ----
const IMG_TYPES=['png'=>'image/png','jpg'=>'image/jpeg','gif'=>'image/gif','webp'=>'image/webp','svg'=>'image/svg+xml'];
function brand(){ $n=trim((string)setting('app_name')); $e=(string)setting('logo_ext');
  return ['name'=>$n!==''?$n:'NetMon','logo'=>($e!==''&&isset(IMG_TYPES[$e]))?'asset.php?k=logo&v='.(int)setting('logo_ver'):null]; }
function svg_check($d){ // SVG ist nur als Bild (img) ungefährlich; trotzdem alles ablehnen, was Skripte oder externe Inhalte laden könnte
  if(!preg_match('/<svg[\s>]/i',substr($d,0,4096))) return 'Keine gültige SVG-Datei';
  if(preg_match('/<\s*(?:script|foreignObject|iframe|object|embed|link|meta)\b|<\s*(?:animate|set)\b[^>]*href|\bon[a-z]+\s*=|javascript\s*:|vbscript\s*:|data\s*:\s*text|<!ENTITY|<!DOCTYPE[^>]*\[|@import/i',$d)) return 'Die SVG-Datei enthält Skripte oder aktive Inhalte und wird aus Sicherheitsgründen abgelehnt';
  if(preg_match('/(?:xlink:)?href\s*=\s*["\']\s*(?!#|data:image\/(?:png|jpe?g|gif|webp);base64,)/i',$d)||preg_match('/url\(\s*["\']?\s*(?!#|data:image\/)/i',$d)) return 'Die SVG-Datei verweist auf externe Inhalte (href/url) und wird abgelehnt. Bilder müssen eingebettet sein';
  return ['svg',0,0];
}
function img_check($tmp,$size,$max=1048576){ // => [ext,breite,höhe] oder Fehlermeldung (String)
  if($size>$max) return 'Die Datei ist größer als '.round($max/1048576,1).' MB';
  $head=(string)@file_get_contents($tmp,false,null,0,4096);
  if(preg_match('/<svg[\s>]/i',$head)){ $d=(string)@file_get_contents($tmp,false,null,0,$max+1); return svg_check($d); }
  $i=@getimagesize($tmp); $ext=[IMAGETYPE_PNG=>'png',IMAGETYPE_JPEG=>'jpg',IMAGETYPE_GIF=>'gif',IMAGETYPE_WEBP=>'webp'][$i[2]??0]??null;
  if(!$i||!$ext) return 'Nur PNG, JPEG, GIF, WebP oder SVG sind erlaubt';
  [$w,$h]=$i; if($w<1||$h<1||$w>4000||$h>4000) return 'Bild zu groß (maximal 4000 × 4000 Pixel)';
  return [$ext,$w,$h];
}
function img_files($field){ // normalisiert $_FILES für einzelne und mehrere Dateien
  $f=$_FILES[$field]??null; if(!$f) return []; $o=[];
  if(is_array($f['name'])){ foreach($f['name'] as $i=>$n) $o[]=['name'=>$n,'tmp_name'=>$f['tmp_name'][$i],'error'=>$f['error'][$i],'size'=>$f['size'][$i]]; }
  else $o[]=$f;
  return $o;
}
function upload_err($e){ return $e===UPLOAD_ERR_INI_SIZE||$e===UPLOAD_ERR_FORM_SIZE?'Datei größer als das PHP-Limit (upload_max_filesize = '.ini_get('upload_max_filesize').', post_max_size = '.ini_get('post_max_size').')':($e===UPLOAD_ERR_NO_FILE?'Keine Datei gewählt':"Upload fehlgeschlagen (Fehlercode $e)"); }
function poll_device($d){
  $mode=$d['chk']?:'auto'; $strict=$mode!=='auto'; // auto = Ping, SNMP kann ein Gerät zusätzlich als online einstufen
  [$ms,$det]=run_check($d,$mode); $now=time(); $up=$ms!==null;
  $ver=$d['sw_version']; $descr=$d['descr'];
  if($d['community'] && ($strict ? $up : ($up || function_exists('snmp2_get')))){
    $sd=snmp_get($d,'1.3.6.1.2.1.1.1.0');
    if($sd!==null){
      if(!$strict){ $up=true; if($ms===null) $det='nur SNMP antwortet (Ping blockiert?)'; } $descr=$sd;
      $ros=snmp_get($d,'1.3.6.1.4.1.14988.1.1.4.4.0'); // MikroTik RouterOS
      if($ros) $ver='RouterOS '.$ros;
      elseif(preg_match('/(?:Version|version|v)\s*([\w.\-()]+)/',$sd,$m)) $ver=$m[1];
      else $ver=substr($sd,0,60);
      $names=snmp_walk($d,'1.3.6.1.2.1.31.1.1.1.1') ?: snmp_walk($d,'1.3.6.1.2.1.2.2.1.2');
      $hc=true; $in=snmp_walk($d,'1.3.6.1.2.1.31.1.1.1.6'); $out=snmp_walk($d,'1.3.6.1.2.1.31.1.1.1.10');
      if(!$in){ $hc=false; $in=snmp_walk($d,'1.3.6.1.2.1.2.2.1.10'); $out=snmp_walk($d,'1.3.6.1.2.1.2.2.1.16'); }
      poll_sensors($d);
      $hs=snmp_walk($d,'1.3.6.1.2.1.31.1.1.1.15'); $sp=snmp_walk($d,'1.3.6.1.2.1.2.2.1.5'); // Leitungsgeschwindigkeit
      $ty=snmp_walk($d,'1.3.6.1.2.1.2.2.1.3'); // ifType (71 = WLAN)
      $ov=q("SELECT ifname,mbit FROM ifover WHERE device_id=?",[$d['id']])->fetchAll(PDO::FETCH_KEY_PAIR);
      $mets=q("SELECT DISTINCT metric FROM thresholds WHERE enabled=1 AND kind='if' AND (device_id=? OR device_id=0)",[$d['id']])->fetchAll(PDO::FETCH_COLUMN);
      $dr=q("SELECT * FROM thresholds WHERE enabled=1 AND kind='ifdown' AND (device_id=? OR device_id=0) ORDER BY device_id DESC,(metric='skip') DESC",[$d['id']])->fetchAll(PDO::FETCH_ASSOC);
      $op=$dr?snmp_walk($d,'1.3.6.1.2.1.2.2.1.8'):[]; $ad=$dr?snmp_walk($d,'1.3.6.1.2.1.2.2.1.7'):[]; // ifOperStatus / ifAdminStatus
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
        $det=(float)($hs[$i]??0)>0?(float)$hs[$i]*1e6:(float)($sp[$i]??0); $eff=isset($ov[$nm])?$ov[$nm]*1e6:$det;
        q("REPLACE INTO interfaces(device_id,idx,name,in_oct,out_oct,in_bps,out_bps,ts,speed,itype) VALUES(?,?,?,?,?,?,?,?,?,?)",[$d['id'],$i,$nm,$in[$i],$out[$i]??0,$ib,$ob,$t,$det,if_type_num($ty[$i]??0)]);
        if($p&&$mets) foreach($mets as $mt){ $val=if_metric($mt,$ib,$ob,$eff); $lb=if_label($mt);
          if($val!==null) check_thresholds($d['id'],"if:$i:$mt",$nm.': '.$lb[0],$val,$lb[1],time(),'if',$mt); }
        if($dr&&isset($op[$i])) check_if_status($d,$i,$nm,if_int($op[$i]),isset($ad[$i])?if_int($ad[$i]):1,time(),$dr);
      }
      poll_wifi($d);
    }
  }
  $s=q("SELECT COALESCE(SUM(in_bps),0),COALESCE(SUM(out_bps),0) FROM interfaces WHERE device_id=?",[$d['id']])->fetch(PDO::FETCH_NUM);
  q("INSERT INTO history VALUES(?,?,?,?,?)",[$d['id'],$now,$ms,$s[0],$s[1]]);
  if($d['last_poll'] && (int)$d['status']!==($up?1:0)) q("INSERT INTO events(ts,device_id,msg) VALUES(?,?,?)",[$now,$d['id'],$d['name'].($up?' ist wieder erreichbar':' ist ausgefallen')]);
  $fails=$up?0:(int)$d['fails']+1; $al=(int)$d['alerted']; $ac=alert_cfg(); $mute=(int)$d['alert_off'];
  if(!$up && !$al && $fails>=max(1,(int)$ac['after'])){ $al=1;
    if(!$mute&&!empty($ac['events']['down'])) notify('🔴 AUSFALL: '.$d['name'],$d['name'].' ('.$d['ip'].') antwortet nicht mehr'.(($strict||strpos($det,'nicht möglich')!==false)&&$det?' ['.$det.']':'').($d['last_seen']?' (letzte Antwort: '.date('d.m.Y H:i',$d['last_seen']).')':'').'.',$d['id'],'down'); }
  elseif($up && $al){ $al=0;
    if(!$mute&&!empty($ac['events']['up'])) notify('🟢 WIEDER ERREICHBAR: '.$d['name'],$d['name'].' ('.$d['ip'].') ist wieder erreichbar'.($d['last_seen']?'. Ausfalldauer ca. '.fmt_dur($now-$d['last_seen']).'.':'.'),$d['id'],'up'); }
  q("UPDATE devices SET fails=?,alerted=? WHERE id=?",[$fails,$al,$d['id']]);
  if(rand(1,100)==1){ q("DELETE FROM history WHERE ts<?",[$now-7*86400]); q("DELETE FROM events WHERE ts<?",[$now-30*86400]); q("DELETE FROM shist WHERE ts<?",[$now-7*86400]); q("DELETE FROM audit WHERE ts<?",[$now-180*86400]); }
  q("UPDATE devices SET status=?,ping_ms=?,sw_version=?,descr=?,last_poll=?,last_seen=CASE WHEN ?=1 THEN ? ELSE last_seen END,chk_detail=? WHERE id=?",
    [$up?1:0,$ms,$ver,$descr,$now,$up?1:0,$now,$det,$d['id']]);
}
function poll_stale($max=10){
  $lock=fopen(DATA.'/poll.lock','c'); if(!flock($lock,LOCK_EX|LOCK_NB)) return;
  $iv=(int)(setting('poll_interval')?:30); $start=time();
  foreach(q("SELECT * FROM devices WHERE last_poll<? ORDER BY last_poll",[time()-$iv])->fetchAll(PDO::FETCH_ASSOC) as $d){
    poll_device($d); if(time()-$start>$max) break;
  }
  remind_check(); release_held();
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
  $p=$m[1]; $pb=ping_bin(); if($pb==='') return [];
  $o=shell_exec("for i in $(seq 1 254); do (".escapeshellarg($pb)." -n -c1 -W1 $p.\$i >/dev/null 2>&1 && echo $p.\$i) & done; wait");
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
// ---- SNMP-Standardabfragen (pro Gerät wählbar) ----
const SNMP_QUERIES=['cpu'=>'CPU-Last','mem'=>'RAM','swap'=>'Swap / virtueller Speicher','disk'=>'Festplatten / Partitionen','load'=>'Load Average','procs'=>'Prozesse','uptime'=>'Betriebszeit','temp'=>'Temperaturen'];
const SNMP_DEF_NEW='cpu,mem,disk,temp';
function snmp_sel_parse($s){ $a=is_array($s)?$s:explode(',',(string)$s); return array_values(array_intersect(array_keys(SNMP_QUERIES),array_map('trim',array_map('strval',$a)))); }
function snmp_ticks($v){ // Timeticks (1/100 s) aus verschiedenen Ausgabeformaten
  $v=trim((string)$v); if($v==='') return null;
  if(preg_match('/\((\d+)\)/',$v,$m)) return (float)$m[1];
  if(is_numeric($v)) return (float)$v;
  if(preg_match('/^(?:(\d+)\s*days?,\s*)?(\d+):(\d+):(\d+)(?:\.(\d+))?/i',$v,$m)) return (((int)$m[1]*86400)+(int)$m[2]*3600+(int)$m[3]*60+(int)$m[4])*100;
  return null;
}
function fmt_size($b){ $u=['B','KB','MB','GB','TB']; $i=0; while($b>=1024&&$i<4){ $b/=1024; $i++; } return round($b,$i>1?1:0).' '.$u[$i]; }
// Liefert [[k,name,wert,einheit],...] ohne zu speichern, dazu Meta-Infos
function collect_sensors($d,$sel){
  $num=fn($x)=>is_numeric($x=trim((string)$x))?(float)$x:null; $rows=[]; $meta=['storage'=>false];
  $add=function($k,$n,$v,$u) use(&$rows){ if($v!==null) $rows[]=[$k,$n,round((float)$v,2),$u]; };
  if(in_array('cpu',$sel,true)){ // HOST-RESOURCES (auch MikroTik/Windows), Fallback UCD ssCpuIdle
    $cpu=array_filter(array_map($num,snmp_walk($d,'1.3.6.1.2.1.25.3.3.1.2')),fn($x)=>$x!==null);
    if($cpu) $add('cpu','CPU-Last',array_sum($cpu)/count($cpu),'%');
    elseif(($i=$num(snmp_get($d,'1.3.6.1.4.1.2021.11.11.0')))!==null) $add('cpu','CPU-Last',100-$i,'%');
  }
  if(array_intersect(['mem','swap','disk'],$sel)){ // HOST-RESOURCES-MIB hrStorage
    $ty=snmp_walk($d,'1.3.6.1.2.1.25.2.3.1.2');
    if($ty){ $meta['storage']=true;
      $ds=snmp_walk($d,'1.3.6.1.2.1.25.2.3.1.3'); $au=snmp_walk($d,'1.3.6.1.2.1.25.2.3.1.4'); $sz=snmp_walk($d,'1.3.6.1.2.1.25.2.3.1.5'); $us=snmp_walk($d,'1.3.6.1.2.1.25.2.3.1.6');
      $kind=function($t){
        if(stripos($t,'hrStorageRam')!==false&&stripos($t,'hrStorageRamDisk')===false) return 'ram';
        if(stripos($t,'hrStorageVirtualMemory')!==false) return 'virt';
        if(stripos($t,'hrStorageFixedDisk')!==false) return 'disk';
        if(stripos($t,'hrStorageFlashMemory')!==false) return 'flash';
        if(preg_match('/25\.2\.1\.(\d+)$/',$t,$m)) return [2=>'ram',3=>'virt',4=>'disk',9=>'flash'][(int)$m[1]]??'other';
        return 'other'; };
      $bytes=fn($i,$f)=>isset($f[$i],$au[$i])?(float)$f[$i]*(float)$au[$i]:null;
      $isWin=stripos((string)($d['descr']??''),'windows')!==false;
      if(!$isWin && in_array('swap',$sel,true) && !($d['descr']??'')) $isWin=stripos((string)snmp_get($d,'1.3.6.1.2.1.1.1.0'),'windows')!==false;
      $ramDone=$swapDone=false; $nd=0;
      foreach($ty as $i=>$t){ $k=$kind($t); $tot=$bytes($i,$sz); $use=$bytes($i,$us); $name=trim($ds[$i]??'');
        if($tot===null||$use===null||$tot<=0) continue;
        if($k==='ram' && !$ramDone && in_array('mem',$sel,true)){ $ramDone=true;
          $avail=null; foreach($ds as $j=>$dj) if(preg_match('/^available memory$/i',trim($dj))&&($b=$bytes($j,$sz))>0) $avail=$b;
          if($avail!==null) $use=$tot-$avail; // Linux (net-snmp >= 5.9): belegt = gesamt - verfügbar, wie 'free'
          else foreach($ds as $j=>$dj) if(preg_match('/^(memory buffers|cached memory)$/i',trim($dj))&&($b=$bytes($j,$us))!==null) $use-=$b; // ältere Agents: Puffer/Cache abziehen
          $add('mem','RAM-Auslastung',max(0,$use)/$tot*100,'%'); }
        elseif($k==='virt' && !$swapDone && in_array('swap',$sel,true)){
          if(preg_match('/swap|auslagerung|paging|pagefile/i',$name)){ $swapDone=true; $add('swap','Swap-Auslastung',$use/$tot*100,'%'); }
          elseif($isWin&&preg_match('/virtual|virtuell/i',$name)){ $swapDone=true; $add('swap','Virtueller Speicher',$use/$tot*100,'%'); } }
        elseif(($k==='disk'||$k==='flash') && in_array('disk',$sel,true) && $nd<8){
          if($tot<8*1048576||preg_match('#^/(dev|proc|sys|run|snap|var/lib/docker)(/|$)#',$name)||preg_match('/tmpfs|overlay|squashfs/i',$name)) continue; // Pseudo-/Mini-Laufwerke ausblenden
          $short=preg_replace('/\s+Label:.*$/i','',$name)?:"Laufwerk $i"; $nd++;
          $add("disk$i",'Disk '.$short.' ('.fmt_size($tot).')',$use/$tot*100,'%'); }
      }
    }
  }
  if(in_array('load',$sel,true)){ $ld=snmp_walk($d,'1.3.6.1.4.1.2021.10.1.3'); // UCD-SNMP laLoad
    foreach([1=>'load1',2=>'load5',3=>'load15'] as $i=>$k) if(isset($ld[$i])) $add($k,'Load '.[1=>'1',2=>'5',3=>'15'][$i].' min',$num($ld[$i]),''); }
  if(in_array('procs',$sel,true)) $add('procs','Prozesse',$num(snmp_get($d,'1.3.6.1.2.1.25.1.6.0')),'');
  if(in_array('uptime',$sel,true)){ $t=snmp_ticks(snmp_get($d,'1.3.6.1.2.1.25.1.1.0')); if($t===null) $t=snmp_ticks(snmp_get($d,'1.3.6.1.2.1.1.3.0'));
    if($t!==null) $add('uptime','Betriebszeit',$t/100/86400,'Tage'); }
  if(in_array('temp',$sel,true)){ // MikroTik, ENTITY-SENSOR-MIB, LM-SENSORS
    foreach(['1.3.6.1.4.1.14988.1.1.3.10.0'=>['temp','Temperatur'],'1.3.6.1.4.1.14988.1.1.3.11.0'=>['ctemp','CPU-Temperatur']] as $oid=>[$k,$n])
      if(($v=$num(snmp_get($d,$oid)))!==null) $add($k,$n,$v/10,'°C');
    $types=snmp_walk($d,'1.3.6.1.2.1.99.1.1.1.1'); $c=0;
    if($types){ $vals=snmp_walk($d,'1.3.6.1.2.1.99.1.1.1.4'); $nm=snmp_walk($d,'1.3.6.1.2.1.47.1.1.1.1.7');
      foreach($types as $i=>$t) if(($t==8||stripos($t,'celsius')!==false)&&isset($vals[$i])&&$c++<4) $add("ent$i",$nm[$i]??"Sensor $i",$num($vals[$i]),'°C'); }
    $lm=snmp_walk($d,'1.3.6.1.4.1.2021.13.16.2.1.3'); $ln=snmp_walk($d,'1.3.6.1.4.1.2021.13.16.2.1.2'); $c=0;
    foreach($lm as $i=>$v) if($c++<4) $add("lm$i",$ln[$i]??"Temp $i",$num($v)/1000,'°C');
  }
  return [$rows,$meta];
}
function poll_sensors($d){
  $id=$d['id']; $num=fn($x)=>is_numeric($x=trim((string)$x))?(float)$x:null;
  $sel=snmp_sel_parse($d['snmp_checks']??'cpu,mem,temp');
  [$rows,$meta]=collect_sensors($d,$sel);
  foreach($rows as [$k,$n,$v,$u]) set_sensor($id,$k,$n,$v,$u);
  // abgewählte Abfragen: alte Sensoren samt Schwellwert-Zuständen entfernen
  foreach(['cpu'=>['cpu'],'mem'=>['mem'],'swap'=>['swap'],'disk'=>['disk%'],'load'=>['load%'],'procs'=>['procs'],'uptime'=>['uptime'],'temp'=>['temp','ctemp','ent%','lm%']] as $g=>$ks)
    if(!in_array($g,$sel,true)) foreach($ks as $k){ q("DELETE FROM sensors WHERE device_id=? AND k LIKE ?",[$id,$k]); q("DELETE FROM tstate WHERE device_id=? AND k LIKE ?",[$id,$k]); }
  if(in_array('disk',$sel,true)&&$meta['storage']){ // verschwundene Laufwerke entfernen
    $keep=[]; foreach($rows as $r) if(strncmp($r[0],'disk',4)===0) $keep[]=$r[0];
    $ph=$keep?' AND k NOT IN ('.implode(',',array_fill(0,count($keep),'?')).')':'';
    q("DELETE FROM sensors WHERE device_id=? AND k LIKE 'disk%'$ph",array_merge([$id],$keep)); q("DELETE FROM tstate WHERE device_id=? AND k LIKE 'disk%'$ph",array_merge([$id],$keep)); }
  // eigene Sensoren (per OID)
  foreach(q("SELECT * FROM csensors WHERE device_id=?",[$id])->fetchAll(PDO::FETCH_ASSOC) as $s)
    if(($v=$num(snmp_get($d,$s['oid'])))!==null) set_sensor($id,'x'.$s['id'],$s['name'],$v*$s['factor'],$s['unit']);
}

function role_level($r){ return ['viewer'=>0,'operator'=>1,'admin'=>2][$r]??0; }
function audit($msg,$u=null){ q("INSERT INTO audit(ts,user,msg) VALUES(?,?,?)",[time(),$u??($_SESSION['user']??'system'),$msg]); }

// ================= Alarmierung =================
function alert_cfg(){
  $d=['events'=>['down'=>1,'up'=>1,'trap'=>1,'sensor'=>1,'ifdown'=>1,'ack'=>1],'remind'=>0,'default_all'=>1,'tz'=>'Europe/Vienna','after'=>2,'trap_filter'=>'',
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
// ---- Bereitschaftszeiten (Ruhezeiten) und empfängerspezifische Zugangsdaten ----
function app_tz(){ $c=json_decode(setting('alerts')?:'{}',true)?:[]; $t=$c['tz']??''; return ($t!==''&&in_array($t,timezone_identifiers_list()))?$t:'Europe/Vienna'; }
function now_ts(){ return $GLOBALS['now_override']??time(); } // Testhaken
// Liefert null (keine Einschränkung), 'critical' (nur kritische) oder 'none' (keine Meldungen); die strengste passende Regel gilt
function quiet_mode($s,$now=null){
  if(empty($s['rules'])) return null; $now=$now??now_ts(); $mode=null;
  $dow=(int)date('N',$now); $prev=$dow==1?7:$dow-1; $min=(int)date('G',$now)*60+(int)date('i',$now);
  foreach($s['rules'] as $r){
    [$fh,$fm]=array_map('intval',explode(':',$r['from'])); [$th,$tm]=array_map('intval',explode(':',$r['to']));
    $f=$fh*60+$fm; $t=$th*60+$tm; $days=array_map('intval',$r['days']);
    if($f<$t) $hit=in_array($dow,$days,true)&&$min>=$f&&$min<$t;
    elseif($f>$t) $hit=(in_array($dow,$days,true)&&$min>=$f)||(in_array($prev,$days,true)&&$min<$t); // über Mitternacht
    else $hit=in_array($dow,$days,true); // von = bis: ganztägig
    if($hit){ if(($r['mode']??'')==='none') $mode='none'; elseif($mode===null) $mode='critical'; }
  }
  return $mode;
}
function is_critical($et){ return in_array($et,['down','ifdown'],true); }
function has_own($key,$o){
  if($key==='email') return trim((string)($o['host']??''))!=='';
  if($key==='telegram') return trim((string)($o['token']??''))!=='';
  return trim((string)($o['apikey']??''))!==''||(trim((string)($o['sid']??''))!==''&&trim((string)($o['token']??''))!=='');
}
function chan_cfg($cfg,$key,$over){ // allgemeine Zugangsdaten, überschrieben durch die des Empfängers; eigener Zugang aktiviert den Kanal für ihn
  $c=$cfg[$key]; foreach((array)$over as $k=>$v) if($v!==''&&$v!==null) $c[$k]=$v;
  $c['on']=!empty($cfg[$key]['on'])||has_own($key,(array)$over); return $c;
}
function send_dest($cfg,$d,$subject,$text,$silent=true){ // sendet an die Zieladressen $d (optional $d['over'][kanal] = eigene Zugangsdaten)
  $r=[];
  foreach([['E-Mail','email','to'],['Telegram','telegram','chat'],['WhatsApp','whatsapp','phone']] as [$label,$key,$field]){
    $dest=trim((string)($d[$key]??'')); $cc=chan_cfg($cfg,$key,$d['over'][$key]??[]);
    if($dest===''){ if(!$silent&&!empty($cc['on'])) $r[$label]='Keine Zieladresse eingetragen'; continue; }
    if(empty($cc['on'])){ if(!$silent) $r[$label]='Kanal ist unter „Alarme“ nicht aktiviert (und keine eigenen Zugangsdaten hinterlegt)'; continue; }
    $c=array_replace($cc,[$field=>$dest]);
    $r[$label]=$key==='email'?send_email($c,$subject,$text):($key==='telegram'?send_telegram($c,$subject."\n".$text):send_whatsapp($c,$subject."\n".$text));
  }
  return $r;
}
function send_all($s,$t){ $c=alert_cfg(); return send_dest($c,['email'=>$c['email']['to'],'telegram'=>$c['telegram']['chat'],'whatsapp'=>$c['whatsapp']['phone']],$s,$t,false); }
function dev_map_id($id){ static $c=[]; $id=(int)$id; if(!isset($c[$id])) $c[$id]=(int)q("SELECT map_id FROM devices WHERE id=?",[$id])->fetchColumn(); return $c[$id]; }
function recipients_all($cfg){
  $o=[]; if(!empty($cfg['default_all'])) $o[]=['id'=>0,'name'=>'Standard','email'=>$cfg['email']['to'],'telegram'=>$cfg['telegram']['chat'],'whatsapp'=>$cfg['whatsapp']['phone'],'scope'=>null,'events'=>null,'schedule'=>null,'digest'=>0,'over'=>[],'ovh'=>[]];
  foreach(q("SELECT * FROM recipients WHERE enabled=1 ORDER BY name")->fetchAll(PDO::FETCH_ASSOC) as $r){
    $ov=json_decode($r['channels']?:'{}',true)?:[]; $ovh=[]; foreach(['email','telegram','whatsapp'] as $k) $ovh[$k]=empty($ov[$k])?'':md5(json_encode($ov[$k])); // ohne eigene Zugangsdaten einheitlich ''
    $o[]=['id'=>(int)$r['id'],'name'=>$r['name'],'email'=>$r['email'],'telegram'=>$r['telegram'],'whatsapp'=>$r['whatsapp'],
      'scope'=>$r['all_maps']?null:subtree_maps(json_decode($r['maps']?:'[]',true)?:[]),'events'=>json_decode($r['events']?:'null',true),
      'schedule'=>json_decode($r['schedule']?:'null',true),'digest'=>(int)$r['digest'],'over'=>$ov,'ovh'=>$ovh];
  }
  return $o;
}
function r_in_scope($r,$dev){ if($r['scope']===null) return true; return $dev?in_array(dev_map_id($dev),$r['scope'],true):false; }
function r_wants($r,$et){ return $r['events']===null||$et===''||$et==='test'||!empty($r['events'][$et]); }
function notify($s,$t,$dev=0,$etype='',$items=null,$rid=0){
  q("INSERT INTO alertq(ts,subject,text,dev,etype,items,rid) VALUES(?,?,?,?,?,?,?)",[time(),$s,$t,(int)$dev,$etype,$items?json_encode($items,JSON_UNESCAPED_UNICODE):null,(int)$rid]);
}
function build_msg($a,$it,$idx){
  if(!$it) return [$a['subject'],$a['text']];
  $ln=array_map(fn($i)=>$it['lines'][$i],$idx); $n=count($ln);
  return [str_replace('{n}',$n,$a['subject']),
    trim((($it['head']??'')!==''?str_replace('{n}',$n,$it['head'])."\n":'').implode("\n",array_map(fn($x)=>$x['l'],array_slice($ln,0,15))).($n>15?"\n… und ".($n-15).' weitere':'').(($it['foot']??'')!==''?"\n".$it['foot']:''))];
}
function flush_alerts(){ // Routing nach Karte/Ereignis, Ruhezeiten, eigene Zugangsdaten; jede Adresse erhält je Nachricht genau eine Mail
  if(!q("SELECT 1 FROM alertq LIMIT 1")->fetchColumn()) return;
  $l=fopen(DATA.'/alert.lock','c'); if(!flock($l,LOCK_EX|LOCK_NB)) return;
  ignore_user_abort(true); @set_time_limit(120);
  $cfg=alert_cfg(); $rc=recipients_all($cfg);
  foreach(q("SELECT * FROM alertq ORDER BY id")->fetchAll(PDO::FETCH_ASSOC) as $a){
    q("DELETE FROM alertq WHERE id=?",[$a['id']]);
    $it=$a['items']?json_decode($a['items'],true):null; $et=(string)$a['etype']; $tg=[]; $held=0; $dropped=0;
    foreach($rc as $r){
      if((int)$a['rid']){ if($r['id']!==(int)$a['rid']) continue; $idx=[]; }          // Zusammenfassung: direkt an diesen Empfänger
      else {
        if(!r_wants($r,$et)) continue; $idx=[];
        if($it){ foreach($it['lines'] as $i=>$x) if(r_in_scope($r,$x['d'])) $idx[]=$i; if(!$idx) continue; }
        elseif(!r_in_scope($r,(int)$a['dev'])) continue;
        $qm=quiet_mode($r['schedule']);
        if($qm!==null&&$et!=='test'&&!($qm==='critical'&&is_critical($et))){      // Ruhezeit
          if($r['digest']){ [$hs,$ht]=build_msg($a,$it,$idx); q("INSERT INTO held(rid,ts,subject,text) VALUES(?,?,?,?)",[$r['id'],time(),$hs,$ht]); $held++; } else $dropped++;
          continue; }
      }
      foreach(['email','telegram','whatsapp'] as $k) foreach(array_filter(array_map('trim',explode(',',(string)$r[$k]))) as $addr){
        $oh=$r['ovh'][$k]??''; $key="$k|$addr|$oh"; $tg[$key]['k']=$k; $tg[$key]['addr']=$addr; $tg[$key]['over']=$r['over'][$k]??[]; $tg[$key]['oh']=$oh; $tg[$key]['names'][$r['name']]=1;
        foreach($idx as $i) $tg[$key]['ln'][$i]=1; }
    }
    $grp=[];
    foreach($tg as $t){
      $idx=array_keys($t['ln']??[]); sort($idx); [$subj,$text]=build_msg($a,$it,$idx);
      $gk=$t['k'].'|'.md5($subj.$text).'|'.$t['oh'].($t['k']!=='telegram'?'|'.$t['addr']:'');
      $grp[$gk]['k']=$t['k']; $grp[$gk]['over']=$t['over']; $grp[$gk]['subj']=$subj; $grp[$gk]['text']=$text; $grp[$gk]['addr'][]=$t['addr']; foreach($t['names'] as $nm=>$_) $grp[$gk]['names'][$nm]=1;
    }
    $ok=[]; $bad=[];
    foreach($grp as $g) foreach(send_dest($cfg,[$g['k']=>implode(', ',$g['addr']),'over'=>[$g['k']=>$g['over']]],$g['subj'],$g['text'],true) as $ch=>$e){
      $who=implode('/',array_keys($g['names'])); if($e) $bad[]="$who/$ch: $e"; else $ok[]="$who ($ch)"; }
    audit('Alarm "'.str_replace('{n}','',$a['subject']).'"'.($ok?' → '.implode(', ',array_unique($ok)):'').($bad?' – FEHLER '.implode(' | ',$bad):'')
      .($held?" – $held Empfänger in Ruhezeit (Zusammenfassung folgt)":'').($dropped?" – $dropped Empfänger in Ruhezeit (nicht zugestellt)":'')
      .(!$ok&&!$bad&&!$held&&!$dropped?' – kein Empfänger/aktiver Kanal für diese Karte':''),'system');
  }
  flock($l,LOCK_UN);
}
function release_held(){ // nach Ende der Ruhezeit: zurückgehaltene Meldungen als eine Zusammenfassung zustellen
  q("DELETE FROM held WHERE ts<?",[now_ts()-3*86400]);
  foreach(q("SELECT DISTINCT rid FROM held")->fetchAll(PDO::FETCH_COLUMN) as $rid){
    $r=q("SELECT * FROM recipients WHERE id=? AND enabled=1",[$rid])->fetch(PDO::FETCH_ASSOC);
    if(!$r||empty($r['digest'])){ q("DELETE FROM held WHERE rid=?",[$rid]); continue; }
    if(quiet_mode(json_decode($r['schedule']?:'null',true))!==null) continue; // Ruhezeit läuft noch
    $rows=q("SELECT * FROM held WHERE rid=? ORDER BY id",[$rid])->fetchAll(PDO::FETCH_ASSOC); $n=count($rows);
    $ln=array_map(fn($h)=>'• '.date('d.m. H:i',$h['ts']).' '.$h['subject'].' – '.trim(strtok($h['text'],"\n")),array_slice($rows,0,40));
    notify('🌙 ZUSAMMENFASSUNG: '.$n.' Meldung(en) während der Ruhezeit',implode("\n",$ln).($n>40?"\n… und ".($n-40).' weitere':''),0,'digest',null,$rid);
    q("DELETE FROM held WHERE rid=?",[$rid]);
  }
}

// ================= Sensor-Schwellwerte =================
function check_thresholds($id,$k,$name,$v,$unit,$now,$kind='sensor',$metric=''){
  $rules=q("SELECT * FROM thresholds WHERE enabled=1 AND COALESCE(kind,'sensor')=? AND (device_id=? OR device_id=0)",[$kind,$id])->fetchAll(PDO::FETCH_ASSOC);
  if(!$rules) return;
  $own=[]; foreach($rules as $r) if((int)$r['device_id']===(int)$id) $own[]=$r['sensor_key'].'|'.($r['metric']??'');
  $dv=null; $ac=null;
  foreach($rules as $r){
    if($kind==='if'){ if(($r['metric']??'')!==$metric||!fnmatch(strtolower($r['sensor_key']),strtolower($name))&&!fnmatch(strtolower($r['sensor_key']).': *',strtolower($name))) continue; }
    elseif(!fnmatch($r['sensor_key'],$k)) continue;
    if((int)$r['device_id']===0 && in_array($r['sensor_key'].'|'.($r['metric']??''),$own,true)) continue; // Geräte-Regel überschreibt globale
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
      if(!$dv['alert_off'] && !empty($ac['events']['sensor'])) notify($subj,$msg,$id,'sensor');
    }
  }
}

// ================= Interface-Schwellwerte =================
function if_metric($m,$ib,$ob,$sp){
  switch($m){
    case 'util': return $sp>0?round(max($ib,$ob)/$sp*100,1):null;
    case 'util_in': return $sp>0?round($ib/$sp*100,1):null;
    case 'util_out': return $sp>0?round($ob/$sp*100,1):null;
    case 'in_mbit': return round($ib/1e6,2);
    case 'out_mbit': return round($ob/1e6,2);
  } return null;
}
function if_label($m){ return ['util'=>['Auslastung','%'],'util_in'=>['Auslastung RX','%'],'util_out'=>['Auslastung TX','%'],'in_mbit'=>['RX','Mbit/s'],'out_mbit'=>['TX','Mbit/s']][$m]??[$m,'']; }
function if_rows($id){ // Interfaces für das Hover-Fenster inkl. Auslastung und Alarmstatus
  $ov=q("SELECT ifname,mbit FROM ifover WHERE device_id=?",[$id])->fetchAll(PDO::FETCH_KEY_PAIR);
  $bad=q("SELECT DISTINCT k FROM tstate WHERE device_id=? AND alerted=1 AND k LIKE 'if:%'",[$id])->fetchAll(PDO::FETCH_COLUMN);
  $o=[];
  foreach(q("SELECT i.idx,i.name,i.in_bps,i.out_bps,i.speed,COALESCE(s.alerted,0) AS dn FROM interfaces i LEFT JOIN ifstate s ON s.device_id=i.device_id AND s.idx=i.idx WHERE i.device_id=? ORDER BY dn DESC,(i.in_bps+i.out_bps) DESC,i.idx LIMIT 12",[$id])->fetchAll(PDO::FETCH_ASSOC) as $r){
    $sp=isset($ov[$r['name']])?$ov[$r['name']]*1e6:(float)$r['speed'];
    $o[]=['name'=>$r['name'],'in_bps'=>$r['in_bps'],'out_bps'=>$r['out_bps'],'speed'=>$sp,
      'util'=>$sp>0?round(max($r['in_bps'],$r['out_bps'])/$sp*100,1):null,
      'down'=>(int)$r['dn'],'bad'=>count(array_filter($bad,fn($k)=>strpos($k,'if:'.$r['idx'].':')===0))>0?1:0];
  }
  return $o;
}

// ================= Interface-Ausfall (Status up -> down) =================
function if_int($x){ return (int)preg_replace('/\D/','',(string)$x); }
function check_if_status($d,$i,$nm,$oper,$admin,$now,$rules){
  $dur=null; // erste passende Regel gewinnt (Geräteregeln vor globalen, "ausnehmen" vor "überwachen")
  foreach($rules as $r) if(fnmatch(strtolower($r['sensor_key']),strtolower($nm))){ $dur=$r['metric']==='skip'?null:(int)$r['duration']; break; }
  if($dur===null){ q("DELETE FROM ifstate WHERE device_id=? AND idx=?",[$d['id'],$i]); return; }
  $s=q("SELECT * FROM ifstate WHERE device_id=? AND idx=?",[$d['id'],$i])->fetch(PDO::FETCH_ASSOC)?:['seen_up'=>0,'down_since'=>0,'alerted'=>0];
  $seen=(int)$s['seen_up']; $ds=(int)$s['down_since']; $al=(int)$s['alerted']; $msg=$subj=null; $dn=$d['name'];
  if($admin!==1){ $seen=0; $ds=0; $al=0; }                       // administrativ deaktiviert: kein Alarm
  elseif($oper===1){ $seen=1;
    if($al){ $al=0; $subj="🟢 INTERFACE WIEDER UP: $dn – $nm"; $msg="$dn: Interface $nm ist wieder aktiv. Ausfalldauer ca. ".fmt_dur(max(0,$now-$ds)).'.'; }
    $ds=0; }
  elseif(in_array($oper,[2,7],true) && $seen){                    // nur echter Wechsel von up auf down
    if(!$ds) $ds=$now;
    if(!$al && $now-$ds>=$dur){ $al=1; $subj="🔴 INTERFACE DOWN: $dn – $nm"; $msg="$dn: Interface $nm ist ausgefallen (Status down".($dur>0?', seit '.fmt_dur($now-$ds):'').').'; } }
  q("REPLACE INTO ifstate(device_id,idx,name,oper,seen_up,down_since,alerted) VALUES(?,?,?,?,?,?,?)",[$d['id'],$i,$nm,$oper,$seen,$ds,$al]);
  if($msg){
    q("INSERT INTO events(ts,device_id,msg) VALUES(?,?,?)",[$now,$d['id'],'Interface: '.$msg]);
    $ac=alert_cfg(); if(!$d['alert_off'] && !empty($ac['events']['ifdown'])) notify($subj,$msg,$d['id'],'ifdown');
  }
}

// ================= Dashboard: aktuelle Probleme (mit Quittierung) =================
function problems($full=true,$scope=null){
  $now=time(); $it=[]; $dev=[]; $down=[]; $keep=[];
  foreach(q("SELECT id,name,ip,status,last_seen,last_poll,alert_off,map_id FROM devices")->fetchAll(PDO::FETCH_ASSOC) as $d) $dev[$d['id']]=$d;
  $add=function($sev,$type,$d,$text,$since,$ref) use(&$it,&$keep){
    $k="$type|{$d['id']}|$ref"; $keep[$k]=1;
    $it[]=['key'=>$k,'sev'=>$sev,'type'=>$type,'dev'=>(int)$d['id'],'name'=>$d['name'],'text'=>$text,'since'=>$since?:null,'mute'=>(int)$d['alert_off'],'map'=>(int)($d['map_id']??0)]; };
  foreach($dev as $d) if(!$d['status']&&$d['last_poll']>0){ $down[$d['id']]=1; $add(2,'device',$d,'Gerät antwortet nicht ('.$d['ip'].')',(int)$d['last_seen'],''); }
  // Schwellwerte (Sensoren/Interfaces); bei ausgefallenen Geräten ausgeblendet, Quittierungen bleiben erhalten
  foreach(q("SELECT t.rule_id,t.device_id,t.k,t.since,r.op,r.value,COALESCE(r.kind,'sensor') AS kind FROM tstate t JOIN thresholds r ON r.id=t.rule_id WHERE t.alerted=1")->fetchAll(PDO::FETCH_ASSOC) as $t){
    $d=$dev[$t['device_id']]??null; if(!$d) continue; $ref=$t['k'].'#'.$t['rule_id'];
    if(isset($down[$d['id']])){ $keep["threshold|{$d['id']}|$ref"]=1; continue; } $txt=null;
    if($t['kind']==='if' && preg_match('/^if:(\d+):(\w+)$/',$t['k'],$m)){
      $r=q("SELECT name,in_bps,out_bps,speed FROM interfaces WHERE device_id=? AND idx=?",[$d['id'],$m[1]])->fetch(PDO::FETCH_ASSOC);
      if($r){ $ov=q("SELECT mbit FROM ifover WHERE device_id=? AND ifname=?",[$d['id'],$r['name']])->fetchColumn(); $sp=$ov?$ov*1e6:(float)$r['speed'];
        $v=if_metric($m[2],$r['in_bps'],$r['out_bps'],$sp); $lb=if_label($m[2]);
        $txt='Interface '.$r['name'].': '.$lb[0].' '.$v.' '.$lb[1].' (Grenze '.$t['op'].' '.(float)$t['value'].' '.$lb[1].')'; }
    } else { $s=q("SELECT name,v,unit FROM sensors WHERE device_id=? AND k=?",[$d['id'],$t['k']])->fetch(PDO::FETCH_ASSOC);
      if($s) $txt=$s['name'].': '.$s['v'].' '.$s['unit'].' (Grenze '.$t['op'].' '.(float)$t['value'].' '.$s['unit'].')'; }
    if($txt) $add(1,'threshold',$d,$txt,(int)$t['since'],$ref);
  }
  foreach(q("SELECT device_id,idx,name,down_since FROM ifstate WHERE alerted=1")->fetchAll(PDO::FETCH_ASSOC) as $f){
    $d=$dev[$f['device_id']]??null; if(!$d) continue; $ref='if'.$f['idx'];
    if(isset($down[$d['id']])){ $keep["ifdown|{$d['id']}|$ref"]=1; continue; }
    $add(2,'ifdown',$d,'Interface '.$f['name'].' ist down',(int)$f['down_since'],$ref); }
  foreach(q("SELECT id,ts,device_id,msg FROM events WHERE msg LIKE 'Trap:%' AND ts>? ORDER BY id DESC LIMIT 10",[$now-900])->fetchAll(PDO::FETCH_ASSOC) as $e){
    preg_match('/^Trap: (.*?) – (.*)$/su',$e['msg'],$m); $d=$dev[$e['device_id']]??['id'=>0,'name'=>$m[1]??'unbekannt','alert_off'=>0];
    $add(1,'trap',$d,'Trap: '.($m[2]??$e['msg']),(int)$e['ts'],(string)$e['id']); }
  // Quittierungen zuordnen; erledigte Probleme räumen ihre Quittierung ab, ein neuer Vorfall (anderer Startzeitpunkt) muss neu quittiert werden
  $am=[]; foreach(q("SELECT * FROM acks")->fetchAll(PDO::FETCH_ASSOC) as $a){ if(isset($keep[$a['pkey']])) $am[$a['pkey']]=$a; else q("DELETE FROM acks WHERE pkey=?",[$a['pkey']]); }
  foreach($it as &$x){ $a=$am[$x['key']]??null;
    $x['ack']=($a&&(int)$a['since']===(int)($x['since']??0))?['user'=>$a['user'],'ts'=>(int)$a['ts'],'note'=>$a['note']]:null; } unset($x);
  if($scope!==null){ // Kartenrechte: nur Geräte der erlaubten Karten
    $dev=array_filter($dev,fn($d)=>in_array((int)$d['map_id'],$scope,true)); $down=array_intersect_key($down,$dev);
    $it=array_values(array_filter($it,fn($x)=>isset($dev[$x['dev']]))); }
  usort($it,fn($a,$b)=>(($a['ack']?1:0)<=>($b['ack']?1:0))?:([$b['sev'],$b['since']??0]<=>[$a['sev'],$a['since']??0]));
  $ad=[]; foreach($it as $x) if($x['dev']) $ad[$x['dev']][$x['ack']?'a':'u']=1;
  $o=['items'=>$it,'now'=>$now,'ackdev'=>array_map('intval',array_keys(array_filter($ad,fn($v)=>isset($v['a'])&&!isset($v['u']))))];
  if(!$full) return $o;
  $o['stats']=['total'=>count($dev),'up'=>count(array_filter($dev,fn($d)=>$d['status'])),'down'=>count($down),
    'muted'=>count(array_filter($dev,fn($d)=>$d['alert_off'])),'last_poll'=>(int)max(array_column($dev,'last_poll')?:[0])];
  $ov=[]; foreach(q("SELECT device_id,ifname,mbit FROM ifover")->fetchAll(PDO::FETCH_ASSOC) as $r) $ov[$r['device_id']][$r['ifname']]=$r['mbit'];
  $top=[]; foreach(q("SELECT i.device_id,i.name,i.in_bps,i.out_bps,i.speed,d.name AS dn FROM interfaces i JOIN devices d ON d.id=i.device_id WHERE d.status=1 AND (i.in_bps+i.out_bps)>0")->fetchAll(PDO::FETCH_ASSOC) as $r){ if($scope!==null&&!isset($dev[$r['device_id']])) continue;
    $sp=isset($ov[$r['device_id']][$r['name']])?$ov[$r['device_id']][$r['name']]*1e6:(float)$r['speed'];
    $top[]=['dev'=>(int)$r['device_id'],'dn'=>$r['dn'],'name'=>$r['name'],'in'=>(float)$r['in_bps'],'out'=>(float)$r['out_bps'],'util'=>$sp>0?round(max($r['in_bps'],$r['out_bps'])/$sp*100,1):null]; }
  usort($top,fn($a,$b)=>[$b['util']??-1,$b['in']+$b['out']]<=>[$a['util']??-1,$a['in']+$a['out']]);
  $o['top']=array_slice($top,0,6);
  $o['events']=q("SELECT ts,msg FROM events".($scope!==null?" WHERE device_id IN (".implode(',',array_map('intval',array_keys($dev))?:[-1]).")":"")." ORDER BY id DESC LIMIT 8")->fetchAll(PDO::FETCH_ASSOC);
  return $o;
}
// Erinnerung, solange kritische/Schwellwert-Probleme unquittiert sind
function remind_check(){
  $c=alert_cfg(); $n=(int)($c['remind']??0); $now=time();
  if($n<=0){ q("DELETE FROM reminded"); return; }
  if($now-(int)setting('remind_last')<30) return; setting('remind_last',(string)$now);
  $items=array_filter(problems(false)['items'],fn($x)=>!$x['ack']&&!$x['mute']&&$x['type']!=='trap');
  $have=q("SELECT pkey,ts FROM reminded")->fetchAll(PDO::FETCH_KEY_PAIR); $cur=[]; $due=[];
  foreach($items as $x){ $k=$x['key']; $cur[$k]=1;
    if(!isset($have[$k])) q("REPLACE INTO reminded(pkey,ts) VALUES(?,?)",[$k,$now]);
    elseif($now-$have[$k]>=$n*60){ $due[]=$x; q("REPLACE INTO reminded(pkey,ts) VALUES(?,?)",[$k,$now]); } }
  foreach($have as $k=>$t) if(!isset($cur[$k])) q("DELETE FROM reminded WHERE pkey=?",[$k]);
  if($due){ $ln=array_map(fn($x)=>['d'=>(int)$x['dev'],'l'=>'• '.$x['name'].' – '.$x['text'].($x['since']?' (seit '.fmt_dur($now-$x['since']).')':'')],array_slice($due,0,60));
    notify('⏰ ERINNERUNG: {n} unquittierte(s) Problem(e)','',0,'remind',['head'=>'','foot'=>'Bitte im Dashboard quittieren.','lines'=>$ln]); }
}

// ================= Karten / Untermaps =================
function maps_status($items=null,$scope=null){ // Status je Karte inkl. aller Untermaps (nur offene = unquittierte Probleme färben)
  $maps=q("SELECT id,name,parent_id,x,y,bg_ext,bg_w,bg_h,bg_ver,bg_opacity,bg_scale,bg_grid FROM maps ORDER BY parent_id,name")->fetchAll(PDO::FETCH_ASSOC);
  $devs=q("SELECT id,map_id,status FROM devices")->fetchAll(PDO::FETCH_ASSOC);
  if($scope!==null){ $maps=array_values(array_filter($maps,fn($m)=>in_array((int)$m['id'],$scope,true))); $devs=array_values(array_filter($devs,fn($d)=>in_array((int)$d['map_id'],$scope,true))); }
  $ids=array_column($maps,'id','id'); $items=$items??problems(false,$scope)['items']; $dm=[]; $by=[];
  foreach($devs as $d) $dm[$d['id']]=(int)$d['map_id'];
  foreach($maps as $m) $by[$m['id']]=['id'=>(int)$m['id'],'name'=>$m['name'],'parent_id'=>isset($ids[$m['parent_id']])?(int)$m['parent_id']:0,'x'=>(int)$m['x'],'y'=>(int)$m['y'],'bg'=>$m['bg_ext']?['v'=>(int)$m['bg_ver'],'w'=>(int)$m['bg_w'],'h'=>(int)$m['bg_h'],'opacity'=>(int)$m['bg_opacity'],'scale'=>(int)$m['bg_scale'],'grid'=>(int)$m['bg_grid']]:null,'total'=>0,'up'=>0,'crit'=>0,'warn'=>0,'ack'=>0];
  $anc=function($id) use(&$by){ $r=[]; $n=0; while(isset($by[$id])&&$n++<50){ $r[]=$id; $id=$by[$id]['parent_id']; } return $r; };
  foreach($devs as $d) foreach($anc($dm[$d['id']]) as $a){ $by[$a]['total']++; if($d['status']) $by[$a]['up']++; }
  foreach($items as $x){ if(!isset($dm[$x['dev']])) continue;
    foreach($anc($dm[$x['dev']]) as $a){ if($x['ack']) $by[$a]['ack']++; elseif($x['sev']==2) $by[$a]['crit']++; else $by[$a]['warn']++; } }
  foreach($by as &$m) $m['state']=$m['crit']?'crit':($m['warn']?'warn':($m['ack']?'ack':'ok')); unset($m);
  return array_values($by);
}

// ================= Kartenrechte pro Benutzer =================
// Liefert die erlaubten Karten-IDs (inkl. aller Untermaps der zugewiesenen Karten) oder null = alle Karten.
function subtree_maps($roots){ // zugewiesene Karten + alle ihre Untermaps
  $roots=array_map('intval',$roots); $par=q("SELECT id,parent_id FROM maps")->fetchAll(PDO::FETCH_KEY_PAIR); $ok=[];
  foreach($par as $id=>$p){ $c=(int)$id; $n=0; while($c&&$n++<50){ if(in_array($c,$roots,true)){ $ok[]=(int)$id; break; } $c=(int)($par[$c]??0); } }
  return $ok;
}
function allowed_maps($u){ // eigene Karten + Karten aller Gruppen des Benutzers
  if(($u['role']??'')==='admin'||!empty($u['all_maps'])||!isset($u['all_maps'])) return null;
  $own=q("SELECT map_id FROM user_maps WHERE user_id=?",[$u['id']])->fetchAll(PDO::FETCH_COLUMN);
  $grp=q("SELECT map_id FROM group_maps WHERE group_id IN (SELECT group_id FROM user_groups WHERE user_id=?)",[$u['id']])->fetchAll(PDO::FETCH_COLUMN);
  return subtree_maps(array_merge($own,$grp));
}

// ---- IP-Verwaltung (IPAM), IPv4 ----
function ipv4n($ip){ return filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4)?(int)sprintf('%u',ip2long($ip)):null; }
function n2ip($n){ return long2ip((int)$n); }
function parse_cidr($c){ // '10.0.0.5/24' -> [netzadresse, bits, '10.0.0.0/24'] ; erlaubt /16 bis /32
  if(!preg_match('#^(\d{1,3}(?:\.\d{1,3}){3})/(\d{1,2})$#',trim((string)$c),$m)) return null;
  $n=ipv4n($m[1]); $b=(int)$m[2]; if($n===null||$b<16||$b>32) return null;
  $net=$n&((0xFFFFFFFF<<(32-$b))&0xFFFFFFFF); return [$net,$b,n2ip($net).'/'.$b];
}
function subnet_span($s){ // [erste, letzte, erste nutzbare, letzte nutzbare, nutzbare Anzahl]
  $size=1<<(32-(int)$s['bits']); $f=(int)$s['net']; $l=$f+$size-1;
  if($s['bits']<=30) return [$f,$l,$f+1,$l-1,$size-2]; return [$f,$l,$f,$l,$size];
}
function norm_mac($m){ $m=trim((string)$m); if($m==='') return ''; $h=strtolower(preg_replace('/[:.\-\s]/','',$m)); if(!preg_match('/^[0-9a-f]{12}$/',$h)) return null; return implode(':',str_split($h,2)); } // '' = keine MAC, null = ungültig
function ping_sweep($ips,$conc=40){ // parallele Pings, liefert die antwortenden Adressen
  $alive=[]; $run=[]; $queue=array_values($ips); $dn=['file','/dev/null','w'];
  while($queue||$run){
    while($queue&&count($run)<$conc){ $ip=array_shift($queue); $pr=@proc_open([ping_bin()?:'ping','-c','1','-W','1','-n',$ip],[1=>$dn,2=>$dn],$pipes); if(is_resource($pr)) $run[$ip]=$pr; }
    foreach($run as $ip=>$pr){ $st=proc_get_status($pr); if(!$st['running']){ if($st['exitcode']===0) $alive[]=$ip; proc_close($pr); unset($run[$ip]); } }
    usleep(20000);
  }
  return $alive;
}
function subnet_taken($s){ // alle belegten Adressen als Menge: ipn => Quelle
  $t=[]; foreach(q("SELECT ipn,status FROM ips WHERE subnet_id=?",[$s['id']])->fetchAll(PDO::FETCH_ASSOC) as $r) $t[(int)$r['ipn']]=$r['status'];
  [$f,$l]=subnet_span($s);
  foreach(q("SELECT ip FROM devices")->fetchAll(PDO::FETCH_COLUMN) as $ip){ $n=ipv4n($ip); if($n!==null&&$n>=$f&&$n<=$l&&!isset($t[$n])) $t[$n]='device'; }
  if($s['gateway']!==''&&($g=ipv4n($s['gateway']))!==null&&!isset($t[$g])) $t[$g]='gateway';
  return $t;
}
function subnet_stats($s,$taken=null){
  $taken=$taken??subnet_taken($s); [, ,$uf,$ul,$tot]=subnet_span($s); $c=['used'=>0,'reserved'=>0,'dhcp'=>0,'device'=>0,'gateway'=>0];
  foreach($taken as $n=>$st) if($n>=$uf&&$n<=$ul&&isset($c[$st])) $c[$st]++;
  $used=array_sum($c); return $c+['total'=>$tot,'taken'=>$used,'pct'=>$tot?round($used/$tot*100):0];
}
@date_default_timezone_set(app_tz());

// ---- Systemprüfung (Administrator): zeigt, ob der Webserver-Benutzer alles Nötige darf ----
function syscheck(){
  $rows=[]; $add=function($n,$st,$d,$h='') use(&$rows){ $rows[]=['name'=>$n,'st'=>$st,'detail'=>$d,'hint'=>$h]; };
  $user=function_exists('posix_getpwuid')?(posix_getpwuid(posix_geteuid())['name']??'?'):get_current_user();
  $add('PHP',"ok",PHP_VERSION.' · '.PHP_SAPI.' · läuft als Benutzer „'.$user.'“');
  $lang=getenv('LC_ALL')?:(getenv('LANG')?:'C'); $add('Systemsprache','ok',$lang.' – NetMon liest ping sprachunabhängig aus');
  $hasExec=function_exists('exec');
  $add('PHP exec()',$hasExec?'ok':'bad',$hasExec?'verfügbar':'in php.ini per disable_functions gesperrt',$hasExec?'':'exec aus disable_functions entfernen (Ping, SSH-Skripte und Netzwerksuche brauchen es) und Apache neu starten.');
  $bin=ping_bin();
  if($bin===''){ $add('Ping (ICMP)','bad','ping ist nicht installiert','apt install iputils-ping'); }
  else{
    $r=ping_probe('127.0.0.1',1);
    if($r['ms']!==null) $add('Ping (ICMP)','ok',$bin.' · Test 127.0.0.1: '.round($r['ms'],2).' ms als „'.$user.'“');
    else{ $tcp=$r['fallback']?tcp_alive('127.0.0.1'):null;
      $add('Ping (ICMP)','bad',($r['err']?:'keine Antwort von 127.0.0.1').($r['fallback']?' – NetMon nutzt solange eine TCP-Ersatzprüfung'.($tcp!==null?' (funktioniert)':' (ohne Antwort)'):''),
        'Als root ausführen: setcap cap_net_raw+ep "$(readlink -f $(command -v ping))"   oder   echo "net.ipv4.ping_group_range = 0 2147483647" > /etc/sysctl.d/99-netmon-ping.conf && sysctl --system   (in Containern ggf. im Host CAP_NET_RAW erlauben). Test: sudo -u '.$user.' ping -c1 127.0.0.1'); }
  }
  $add('SQLite-Datenbank',extension_loaded('pdo_sqlite')&&is_writable(DATA)?'ok':'bad',extension_loaded('pdo_sqlite')?(is_writable(DATA)?'data/ beschreibbar':'data/ ist nicht beschreibbar'):'PHP-Erweiterung pdo_sqlite fehlt',is_writable(DATA)?'':'chown -R www-data:www-data data');
  $add('SNMP',function_exists('snmp2_get')?'ok':'warn',function_exists('snmp2_get')?'PHP-Erweiterung geladen':'PHP-Erweiterung fehlt – keine SNMP-Abfragen','apt install php-snmp && systemctl restart apache2');
  $sshpass=''; if($hasExec){ $o=[]; @exec('command -v sshpass 2>/dev/null',$o); $sshpass=trim($o[0]??''); }
  $ssh=extension_loaded('ssh2')?'PHP-Erweiterung ssh2':($sshpass!==''?'sshpass ('.$sshpass.')':'');
  $add('SSH (Skripte auf Geräten)',$ssh!==''?'ok':'warn',$ssh!==''?$ssh:'weder php-ssh2 noch sshpass gefunden','apt install sshpass');
  $mx=(int)q("SELECT MAX(last_poll) FROM devices")->fetchColumn(); $nd=(int)q("SELECT COUNT(*) FROM devices")->fetchColumn();
  if(!$nd) $add('Poller (Hintergrundabfrage)','ok','noch keine Geräte angelegt');
  else{ $age=time()-$mx; $add('Poller (Hintergrundabfrage)',$age<180?'ok':'warn','letzte Abfrage vor '.($age<120?$age.' s':round($age/60).' min'),$age<180?'':'systemctl status netmon-poller.timer  (oder Browser offen halten: die Seite fragt selbst ab)'); }
  return $rows;
}

// ---- "Angemeldet bleiben": langlebiger, nur als Hash gespeicherter Token (z. B. für die Android-App) ----
function remember_cookie($tok,$exp){ setcookie('netmon_rm',$tok,['expires'=>$exp,'path'=>'/','httponly'=>true,'samesite'=>'Lax',
  'secure'=>(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')||(($_SERVER['HTTP_X_FORWARDED_PROTO']??'')==='https')]); }
function remember_issue($uid){
  $tok=bin2hex(random_bytes(32)); $exp=time()+30*86400;
  q("DELETE FROM remember_tokens WHERE expires<?",[time()]);
  q("INSERT INTO remember_tokens(user_id,hash,expires,created,ua) VALUES(?,?,?,?,?)",[$uid,hash('sha256',$tok),$exp,time(),substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,120)]);
  remember_cookie($tok,$exp);
}
function remember_revoke($uid){ q("DELETE FROM remember_tokens WHERE user_id=?",[(int)$uid]); }
function remember_logout(){ if(!empty($_COOKIE['netmon_rm'])){ q("DELETE FROM remember_tokens WHERE hash=?",[hash('sha256',(string)$_COOKIE['netmon_rm'])]); remember_cookie('',1); } }
function auth_restore(){ // fehlt die Sitzung (z. B. nach längerer Inaktivität), meldet der Token den Benutzer wieder an
  if(PHP_SAPI==='cli'||!empty($_SESSION['ok'])||empty($_COOKIE['netmon_rm'])) return;
  $tok=(string)$_COOKIE['netmon_rm']; if(!preg_match('/^[0-9a-f]{64}$/',$tok)) return;
  $r=q("SELECT t.id,t.expires,u.id AS uid,u.username FROM remember_tokens t JOIN users u ON u.id=t.user_id WHERE t.hash=? AND t.expires>?",[hash('sha256',$tok),time()])->fetch(PDO::FETCH_ASSOC);
  if(!$r){ remember_cookie('',1); return; }
  session_regenerate_id(true); $_SESSION=['ok'=>1,'uid'=>(int)$r['uid'],'user'=>$r['username']];
  if((int)$r['expires']-time()<29*86400){ $exp=time()+30*86400; q("UPDATE remember_tokens SET expires=? WHERE id=?",[$exp,$r['id']]); remember_cookie($tok,$exp); } // gleitende Verlängerung, höchstens einmal pro Tag
  audit('Anmeldung über „Angemeldet bleiben“',$r['username']);
}
auth_restore();
