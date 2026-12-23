<?php require __DIR__.'/../lib/core.php';
header('Content-Type: application/json');
$me=!empty($_SESSION['ok'])?q("SELECT * FROM users WHERE id=?",[(int)($_SESSION['uid']??0)])->fetch(PDO::FETCH_ASSOC):null;
if(!$me){ http_response_code(401); exit('{"err":"auth"}'); }
$_SESSION['user']=$me['username']; $lvl=role_level($me['role']); $scope=allowed_maps($me); // null = alle Karten
$a=$_GET['a']??''; $in=json_decode(file_get_contents('php://input'),true)?:[];
// Rechte: 0 Betrachter, 1 Operator, 2 Administrator (unbekannte Aktionen = Admin)
$need=['list'=>0,'problems'=>0,'map_move'=>1,'ack'=>1,'unack'=>1,'info'=>0,'history'=>0,'sensors'=>0,'events'=>0,'passwd'=>0,'poll'=>1,'move'=>1,'link'=>1,'link_del'=>1,'ifaces'=>0,'unlink'=>1,'run'=>1,
  'ipam_groups'=>0,'ipam_subnet'=>0,'ip_next'=>0,'subnet_save'=>1,'subnet_delete'=>1,'ip_save'=>1,'ip_delete'=>1,'ip_range'=>1,'ip_import'=>1,'ip_ping'=>1,'ip_scan'=>1];
if(($need[$a]??2)>$lvl){ http_response_code(403); exit(json_encode(['err'=>'Keine Berechtigung'])); }
if($scope!==null){ // Kartenrechte: Aktionen nur auf Geräten/Karten im erlaubten Bereich
  $devOk=function($id) use($scope){ $m=q("SELECT map_id FROM devices WHERE id=?",[(int)$id])->fetchColumn(); return $m!==false&&in_array((int)$m,$scope,true); };
  $deny=(in_array($a,['info','history','sensors','poll','run','move','unlink','ifaces'])&&!$devOk($in['id']??0))
    ||($a==='link'&&(!$devOk($in['a']??0)||!$devOk($in['b']??0)))
    ||($a==='map_move'&&!in_array((int)($in['id']??0),$scope,true));
  if($deny){ http_response_code(403); exit(json_encode(['err'=>'Kein Zugriff auf diese Karte'])); } }
$dev=fn($id)=>q("SELECT * FROM devices WHERE id=?",[(int)$id])->fetch(PDO::FETCH_ASSOC);
$inScope=function($id) use($scope){ if($scope===null) return true; $m=q("SELECT map_id FROM devices WHERE id=?",[(int)$id])->fetchColumn(); return $m!==false&&in_array((int)$m,$scope,true); };
// ---- Gruppen / IP-Verwaltung: Zugriff nur für Mitglieder der Gruppe (Administratoren: alle Gruppen)
$myGroups=fn()=>$me['role']==='admin'
  ? q("SELECT id,name,descr FROM ugroups ORDER BY name")->fetchAll(PDO::FETCH_ASSOC)
  : q("SELECT g.id,g.name,g.descr FROM ugroups g JOIN user_groups ug ON ug.group_id=g.id WHERE ug.user_id=? ORDER BY g.name",[$me['id']])->fetchAll(PDO::FETCH_ASSOC);
$gOk=fn($gid)=>$me['role']==='admin'||(bool)q("SELECT 1 FROM user_groups WHERE user_id=? AND group_id=?",[$me['id'],(int)$gid])->fetchColumn();
$ipDeny=function($m='Kein Zugriff auf diese Gruppe',$c=403){ http_response_code($c); exit(json_encode(['err'=>$m])); };
$subnetOf=function($id) use($gOk,$ipDeny){ $s=q("SELECT * FROM subnets WHERE id=?",[(int)$id])->fetch(PDO::FETCH_ASSOC);
  if(!$s) $ipDeny('Subnetz nicht gefunden',404); if(!$gOk($s['group_id'])) $ipDeny(); return $s; };
$out=['ok'=>1];
switch($a){
case 'list':
  poll_stale(6);
  $out['devices']=q("SELECT id,name,ip,type,x,y,status,ping_ms,ssh_user,snmp_ver,community,ssh_port,alert_off,map_id,chk,chk_port,chk_path,chk_expect,chk_detail,snmp_checks,image_id,(SELECT COUNT(*) FROM events e WHERE e.device_id=devices.id AND e.msg LIKE 'Trap:%' AND e.ts>strftime('%s','now')-300) AS trap,((SELECT COUNT(*) FROM tstate s WHERE s.device_id=devices.id AND s.alerted=1)+(SELECT COUNT(*) FROM ifstate f WHERE f.device_id=devices.id AND f.alerted=1)) AS breach FROM devices")->fetchAll(PDO::FETCH_ASSOC);
  $sv=[]; foreach(q("SELECT device_id,k,v FROM sensors WHERE ts>? AND (k IN ('cpu','mem') OR k LIKE 'disk%')",[time()-900])->fetchAll(PDO::FETCH_ASSOC) as $r){
    if($r['k']==='disk') continue; $i=(int)$r['device_id']; if($r['k']==='cpu'||$r['k']==='mem') $sv[$i][$r['k']]=$r['v']; else $sv[$i]['disk']=max($sv[$i]['disk']??0,$r['v']); }
  foreach($out['devices'] as &$x){ $v=$sv[(int)$x['id']]??[]; $x['cpu']=$v['cpu']??null; $x['mem']=$v['mem']??null; $x['disk']=$v['disk']??null; $x['snmp']=trim((string)$x['community'])!==''?1:0; } unset($x);
  $out['links']=q("SELECT * FROM links")->fetchAll(PDO::FETCH_ASSOC);
  $out['scripts']=q("SELECT * FROM scripts")->fetchAll(PDO::FETCH_ASSOC);
  $out['settings']=['features'=>json_decode(setting('features')?:'{}',true),'custom'=>json_decode(setting('custom')?:'[]',true),'poll_interval'=>(int)(setting('poll_interval')?:30),'app_name'=>brand()['name'],'logo'=>brand()['logo']];
  $out['imgs']=q("SELECT id,ver FROM images")->fetchAll(PDO::FETCH_KEY_PAIR);
  $out['me']=['name'=>$me['username'],'role'=>$me['role'],'level'=>$lvl,'defpw'=>password_verify('admin',$me['hash'])];
  if($lvl<2){ foreach($out['devices'] as &$x) unset($x['community'],$x['ssh_user'],$x['ssh_port'],$x['snmp_ver'],$x['chk_port'],$x['chk_path'],$x['chk_expect']); unset($x);
    foreach($out['scripts'] as &$x) unset($x['command']); unset($x); }
  if($lvl<1) $out['scripts']=[];
  $pp=problems(false,$scope);
  if($scope!==null){ $out['devices']=array_values(array_filter($out['devices'],fn($d)=>in_array((int)$d['map_id'],$scope,true))); $ids=array_column($out['devices'],'id','id');
    $out['links']=array_values(array_filter($out['links'],fn($l)=>isset($ids[$l['a']])&&isset($ids[$l['b']]))); }
  $out['links']=links_enrich($out['links']);
  $out['pcount']=count(array_filter($pp['items'],fn($x)=>!$x['ack'])); $out['ackdev']=$pp['ackdev']; $out['maps']=maps_status($pp['items'],$scope);
  break;
case 'info':
  $d=$dev($in['id']); [$ms,$det]=run_check($d);
  q("UPDATE devices SET ping_ms=?,chk_detail=?,status=CASE WHEN ? IS NULL THEN status ELSE 1 END WHERE id=?",[$ms,$det,$ms,$d['id']]);
  $out+=['name'=>$d['name'],'ip'=>$d['ip'],'status'=>$ms!==null?1:$d['status'],'ping'=>$ms,'check'=>$d['chk']?:'auto','detail'=>$det,'version'=>$d['sw_version'],'descr'=>$d['descr'],'sensors'=>q("SELECT s.name,s.v,s.unit,COALESCE((SELECT MAX(alerted) FROM tstate t WHERE t.device_id=s.device_id AND t.k=s.k),0) AS bad FROM sensors s WHERE s.device_id=? AND s.ts>? ORDER BY s.k",[$d['id'],time()-300])->fetchAll(PDO::FETCH_ASSOC),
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
// ============ Benutzergruppen (Administrator) ============
case 'groups':
  $gs=q("SELECT id,name,descr FROM ugroups ORDER BY name")->fetchAll(PDO::FETCH_ASSOC); $gm=[]; $gu=[];
  foreach(q("SELECT group_id,map_id FROM group_maps")->fetchAll(PDO::FETCH_ASSOC) as $r) $gm[$r['group_id']][]=(int)$r['map_id'];
  foreach(q("SELECT group_id,user_id FROM user_groups")->fetchAll(PDO::FETCH_ASSOC) as $r) $gu[$r['group_id']][]=(int)$r['user_id'];
  $sc=q("SELECT group_id,COUNT(*) FROM subnets GROUP BY group_id")->fetchAll(PDO::FETCH_KEY_PAIR);
  foreach($gs as &$g){ $g['id']=(int)$g['id']; $g['maps']=$gm[$g['id']]??[]; $g['users']=$gu[$g['id']]??[]; $g['subnets']=(int)($sc[$g['id']]??0); } unset($g);
  $out['groups']=$gs; $out['users']=q("SELECT id,username,role FROM users ORDER BY username")->fetchAll(PDO::FETCH_ASSOC);
  $out['maps']=q("SELECT id,name,parent_id FROM maps ORDER BY parent_id,name")->fetchAll(PDO::FETCH_ASSOC); break;
case 'group_save':
  $n=trim((string)($in['name']??'')); $ds=substr(trim((string)($in['descr']??'')),0,200);
  if(!preg_match('/^[\p{L}\p{N} _.\-]{2,40}$/u',$n)){ $out=['err'=>'Ungültiger Gruppenname (2–40 Zeichen: Buchstaben, Ziffern, Leerzeichen, _ . -)']; break; }
  try{
    if(!empty($in['id'])){ $id=(int)$in['id']; if(!q("SELECT 1 FROM ugroups WHERE id=?",[$id])->fetchColumn()){ $out=['err'=>'Gruppe nicht gefunden']; break; } q("UPDATE ugroups SET name=?,descr=? WHERE id=?",[$n,$ds,$id]); }
    else { q("INSERT INTO ugroups(name,descr) VALUES(?,?)",[$n,$ds]); $id=(int)db()->lastInsertId(); }
  }catch(PDOException $e){ $out=['err'=>'Gruppenname existiert bereits']; break; }
  q("DELETE FROM group_maps WHERE group_id=?",[$id]); $nm=0;
  foreach(array_unique(array_map('intval',(array)($in['maps']??[]))) as $mid) if(q("SELECT 1 FROM maps WHERE id=?",[$mid])->fetchColumn()){ q("INSERT INTO group_maps(group_id,map_id) VALUES(?,?)",[$id,$mid]); $nm++; }
  q("DELETE FROM user_groups WHERE group_id=?",[$id]); $nu=0;
  foreach(array_unique(array_map('intval',(array)($in['users']??[]))) as $uid) if(q("SELECT 1 FROM users WHERE id=?",[$uid])->fetchColumn()){ q("INSERT INTO user_groups(user_id,group_id) VALUES(?,?)",[$uid,$id]); $nu++; }
  audit("Gruppe gespeichert: $n ($nm Karte(n), $nu Mitglied(er))"); $out['id']=$id; break;
case 'group_delete':
  $id=(int)($in['id']??0); $g=q("SELECT * FROM ugroups WHERE id=?",[$id])->fetch(PDO::FETCH_ASSOC); if(!$g) break;
  if((int)q("SELECT COUNT(*) FROM subnets WHERE group_id=?",[$id])->fetchColumn()>0){ $out=['err'=>'Die Gruppe enthält noch Subnetze der IP-Verwaltung. Bitte zuerst die Subnetze löschen.']; break; }
  q("DELETE FROM group_maps WHERE group_id=?",[$id]); q("DELETE FROM user_groups WHERE group_id=?",[$id]); q("DELETE FROM ugroups WHERE id=?",[$id]); audit('Gruppe gelöscht: '.$g['name']); break;

// ============ IP-Verwaltung (pro Gruppe gemeinsam) ============
case 'ipam_groups':
  $gs=$myGroups();
  foreach($gs as &$g){ $g['id']=(int)$g['id']; $g['subnets']=[];
    foreach(q("SELECT * FROM subnets WHERE group_id=? ORDER BY net,bits",[$g['id']])->fetchAll(PDO::FETCH_ASSOC) as $s)
      $g['subnets'][]=['id'=>(int)$s['id'],'name'=>$s['name'],'cidr'=>$s['cidr'],'vlan'=>$s['vlan'],'purpose'=>$s['purpose'],'descr'=>$s['descr'],'scan_ts'=>(int)$s['scan_ts'],'stats'=>subnet_stats($s)]; } unset($g);
  $out['groups']=$gs; $out['canEdit']=$lvl>=1; $out['isAdmin']=$me['role']==='admin'; break;
case 'ipam_subnet':
  $s=$subnetOf($in['id']??0); [$f,$l,$uf,$ul,$tot]=subnet_span($s);
  $ips=q("SELECT id,ip,ipn,hostname,mac,status,descr,seen,upd,upd_by FROM ips WHERE subnet_id=? ORDER BY ipn",[$s['id']])->fetchAll(PDO::FETCH_ASSOC);
  foreach($ips as &$r){ $r['id']=(int)$r['id']; $r['ipn']=(int)$r['ipn']; $r['seen']=(int)$r['seen']; $r['upd']=(int)$r['upd']; } unset($r);
  $devs=[]; foreach(q("SELECT id,name,ip,status,map_id FROM devices")->fetchAll(PDO::FETCH_ASSOC) as $d){ $n=ipv4n($d['ip']); if($n===null||$n<$f||$n>$l) continue;
    $vis=$scope===null||in_array((int)$d['map_id'],$scope,true); $devs[]=['ipn'=>$n,'id'=>$vis?(int)$d['id']:0,'name'=>$vis?$d['name']:null,'status'=>$vis?(int)$d['status']:null]; }
  $out+=['subnet'=>['id'=>(int)$s['id'],'group_id'=>(int)$s['group_id'],'name'=>$s['name'],'cidr'=>$s['cidr'],'net'=>(int)$s['net'],'bits'=>(int)$s['bits'],'vlan'=>$s['vlan'],'gateway'=>$s['gateway'],'descr'=>$s['descr'],'purpose'=>$s['purpose'],'scan_ts'=>(int)$s['scan_ts'],'first'=>$f,'last'=>$l,'ufirst'=>$uf,'ulast'=>$ul,'total'=>$tot],
    'ips'=>$ips,'devices'=>$devs,'alive'=>array_map('intval',json_decode($s['alive']?:'[]',true)?:[]),'stats'=>subnet_stats($s)]; break;
case 'subnet_save':
  $id=(int)($in['id']??0); $gid=(int)($in['group_id']??0);
  if($id){ $old=$subnetOf($id); $gid=(int)$old['group_id']; }
  else { if(!q("SELECT 1 FROM ugroups WHERE id=?",[$gid])->fetchColumn()){ $out=['err'=>'Bitte eine Gruppe wählen']; break; } if(!$gOk($gid)) $ipDeny(); }
  $c=parse_cidr($in['cidr']??''); if(!$c){ $out=['err'=>'Ungültiges Netz (Format z. B. 192.168.1.0/24, erlaubt sind /16 bis /32)']; break; }
  $name=trim((string)($in['name']??'')); if(!preg_match('/^.{1,60}$/su',$name)){ $out=['err'=>'Bitte einen Namen eintragen (max. 60 Zeichen)']; break; }
  $vlan=trim((string)($in['vlan']??'')); if(!preg_match('/^[A-Za-z0-9 _.\-]{0,20}$/',$vlan)){ $out=['err'=>'Ungültige VLAN-Angabe']; break; }
  $ds=substr(trim((string)($in['descr']??'')),0,200); $pu=trim((string)($in['purpose']??'')); if(!preg_match('/^[^<>\x00-\x1f]{0,60}$/u',$pu)){ $out=['err'=>'Ungültige Verwendung (max. 60 Zeichen, ohne < >)']; break; }
  $gw=trim((string)($in['gateway']??'')); $nl=$c[0]+(1<<(32-$c[1]))-1;
  if($gw!==''){ $g=ipv4n($gw); if($g===null||$g<$c[0]||$g>$nl){ $out=['err'=>'Das Gateway liegt nicht im Subnetz']; break; } }
  foreach(q("SELECT * FROM subnets WHERE group_id=? AND id<>?",[$gid,$id])->fetchAll(PDO::FETCH_ASSOC) as $o){ $ol=(int)$o['net']+(1<<(32-(int)$o['bits']))-1;
    if($c[0]<=$ol&&$nl>=(int)$o['net']){ $out=['err'=>'Überschneidet sich mit dem Subnetz „'.$o['name'].'“ ('.$o['cidr'].') dieser Gruppe']; break 2; } }
  if($id){
    if(($c[0]!==(int)$old['net']||$c[1]!==(int)$old['bits'])&&(int)q("SELECT COUNT(*) FROM ips WHERE subnet_id=?",[$id])->fetchColumn()>0){ $out=['err'=>'Das Netz kann nicht geändert werden, solange Adressen eingetragen sind']; break; }
    q("UPDATE subnets SET name=?,cidr=?,net=?,bits=?,vlan=?,gateway=?,descr=?,purpose=? WHERE id=?",[$name,$c[2],$c[0],$c[1],$vlan,$gw,$ds,$pu,$id]); audit("IPAM: Subnetz geändert: $name ({$c[2]})");
  } else { q("INSERT INTO subnets(group_id,name,cidr,net,bits,vlan,gateway,descr,purpose,created) VALUES(?,?,?,?,?,?,?,?,?,?)",[$gid,$name,$c[2],$c[0],$c[1],$vlan,$gw,$ds,$pu,time()]); $id=(int)db()->lastInsertId(); audit("IPAM: Subnetz angelegt: $name ({$c[2]})"); }
  $out['id']=$id; break;
case 'subnet_delete':
  $s=$subnetOf($in['id']??0); $n=(int)q("SELECT COUNT(*) FROM ips WHERE subnet_id=?",[$s['id']])->fetchColumn();
  q("DELETE FROM ips WHERE subnet_id=?",[$s['id']]); q("DELETE FROM subnets WHERE id=?",[$s['id']]); audit("IPAM: Subnetz gelöscht: {$s['name']} ({$s['cidr']}, $n Adressen)"); break;
case 'ip_save':
  $s=$subnetOf($in['subnet_id']??0); [,, $uf,$ul]=subnet_span($s);
  $ipn=ipv4n(trim((string)($in['ip']??''))); if($ipn===null||$ipn<$uf||$ipn>$ul){ $out=['err'=>'Die Adresse liegt nicht im nutzbaren Bereich ('.n2ip($uf).' – '.n2ip($ul).')']; break; }
  $mac=norm_mac($in['mac']??''); if($mac===null){ $out=['err'=>'Ungültige MAC-Adresse']; break; }
  $host=substr(trim((string)($in['hostname']??'')),0,100); $ds=substr(trim((string)($in['descr']??'')),0,200);
  $st=in_array($in['status']??'',['used','reserved','dhcp'],true)?$in['status']:'used';
  $ex=q("SELECT * FROM ips WHERE subnet_id=? AND ipn=?",[$s['id'],$ipn])->fetch(PDO::FETCH_ASSOC);
  if($ex&&empty($in['id'])){ $out=['err'=>'Die Adresse '.n2ip($ipn).' ist bereits eingetragen'.($ex['hostname']!==''?' ('.$ex['hostname'].')':'')]; break; }
  if(!empty($in['id'])&&(!$ex||(int)$ex['id']!==(int)$in['id'])){ $out=['err'=>'Eintrag nicht gefunden']; break; }
  if($mac!==''){ $dup=q("SELECT ip FROM ips WHERE subnet_id=? AND mac=? AND ipn<>?",[$s['id'],$mac,$ipn])->fetchColumn(); if($dup) $out['warn']="Diese MAC-Adresse ist bereits bei $dup eingetragen"; }
  if($ex) q("UPDATE ips SET hostname=?,mac=?,status=?,descr=?,upd=?,upd_by=? WHERE id=?",[$host,$mac,$st,$ds,time(),$me['username'],$ex['id']]);
  else q("INSERT INTO ips(subnet_id,ip,ipn,hostname,mac,status,descr,upd,upd_by) VALUES(?,?,?,?,?,?,?,?,?)",[$s['id'],n2ip($ipn),$ipn,$host,$mac,$st,$ds,time(),$me['username']]);
  audit('IPAM: '.n2ip($ipn).($ex?' geändert':' eingetragen').' ('.$s['name'].($host!==''?", $host":'').", $st)"); break;
case 'ip_delete':
  $r=q("SELECT * FROM ips WHERE id=?",[(int)($in['id']??0)])->fetch(PDO::FETCH_ASSOC); if(!$r){ $out=['err'=>'Eintrag nicht gefunden']; break; }
  $s=$subnetOf($r['subnet_id']); q("DELETE FROM ips WHERE id=?",[$r['id']]); audit('IPAM: '.$r['ip'].' freigegeben ('.$s['name'].($r['hostname']!==''?', '.$r['hostname']:'').')'); break;
case 'ip_range':
  $s=$subnetOf($in['subnet_id']??0); [,, $uf,$ul]=subnet_span($s); $a=ipv4n(trim((string)($in['from']??''))); $b=ipv4n(trim((string)($in['to']??'')));
  if($a===null||$b===null||$a<$uf||$b>$ul||$a>$b){ $out=['err'=>'Ungültiger Bereich (erlaubt: '.n2ip($uf).' – '.n2ip($ul).', „von“ ≤ „bis“)']; break; }
  if($b-$a>=1024){ $out=['err'=>'Maximal 1024 Adressen auf einmal']; break; }
  $st=in_array($in['status']??'',['used','reserved','dhcp'],true)?$in['status']:'reserved'; $ds=substr(trim((string)($in['descr']??'')),0,200); $n=0; $pdo=db(); $pdo->beginTransaction();
  for($i=$a;$i<=$b;$i++) $n+=q("INSERT OR IGNORE INTO ips(subnet_id,ip,ipn,status,descr,upd,upd_by) VALUES(?,?,?,?,?,?,?)",[$s['id'],n2ip($i),$i,$st,$ds,time(),$me['username']])->rowCount();
  $pdo->commit(); audit('IPAM: Bereich '.n2ip($a).' – '.n2ip($b)." als $st eingetragen ($n neu, {$s['name']})"); $out['added']=$n; $out['skipped']=($b-$a+1)-$n; break;
case 'ip_next':
  $s=$subnetOf($in['id']??0); [,, $uf,$ul]=subnet_span($s); $taken=subnet_taken($s); $al=array_flip(array_map('intval',json_decode($s['alive']?:'[]',true)?:[]));
  $from=$uf; if(!empty($in['from'])&&($fn=ipv4n($in['from']))!==null&&$fn>=$uf&&$fn<=$ul) $from=$fn;
  $found=null; for($n=$from;$n<=$ul;$n++) if(!isset($taken[$n])&&!isset($al[$n])){ $found=$n; break; }
  $out=$found===null?['err'=>'Keine freie Adresse mehr in diesem Subnetz']:$out+['ip'=>n2ip($found)]; break;
case 'ip_ping':
  $s=$subnetOf($in['subnet_id']??0); $n=ipv4n(trim((string)($in['ip']??''))); if($n===null||$n<$s['net']||$n>$s['net']+(1<<(32-(int)$s['bits']))-1){ $out=['err'=>'Adresse nicht im Subnetz']; break; }
  $ms=ping_host(n2ip($n)); if($ms!==null) q("UPDATE ips SET seen=? WHERE subnet_id=? AND ipn=?",[time(),$s['id'],$n]); $out['ms']=$ms; break;
case 'ip_scan':
  $s=$subnetOf($in['id']??0); [,, $uf,$ul,$tot]=subnet_span($s); session_write_close();
  if($tot>254){ $out=['err'=>'Der Scan ist nur für Subnetze bis /24 (max. 254 Adressen) möglich']; break; }
  $pt=ping_probe('127.0.0.1',1); if($pt['ms']===null){ $out=['err'=>'Der Scan braucht ICMP-Ping, aber der Test schlägt fehl: '.($pt['err']?:'keine Antwort von 127.0.0.1').' (Einstellungen → Systemprüfung)']; break; }
  @set_time_limit(180); $targets=[]; for($n=$uf;$n<=$ul;$n++) $targets[]=n2ip($n);
  $alive=array_map('ipv4n',ping_sweep($targets)); sort($alive);
  q("UPDATE subnets SET alive=?,scan_ts=? WHERE id=?",[json_encode($alive),time(),$s['id']]);
  foreach($alive as $n) q("UPDATE ips SET seen=? WHERE subnet_id=? AND ipn=?",[time(),$s['id'],$n]);
  $taken=subnet_taken($s); $unk=array_values(array_filter($alive,fn($n)=>!isset($taken[$n])));
  audit("IPAM: Scan {$s['name']} ({$s['cidr']}): ".count($alive).' aktiv, '.count($unk).' nicht eingetragen'); $out+=['alive'=>count($alive),'unknown'=>count($unk),'total'=>$tot]; break;
case 'ip_import':
  $s=$subnetOf($in['subnet_id']??0); [,, $uf,$ul]=subnet_span($s); $txt=preg_replace('/^\xEF\xBB\xBF/','',(string)($in['csv']??'')); if(strlen($txt)>300000){ $out=['err'=>'Eingabe zu groß']; break; }
  $lines=preg_split('/\r\n|\r|\n/',$txt); if(count($lines)>5000){ $out=['err'=>'Maximal 5000 Zeilen']; break; }
  $SM=['used'=>'used','belegt'=>'used','reserved'=>'reserved','reserviert'=>'reserved','dhcp'=>'dhcp']; $add=$upd=$bad=0; $errs=[]; $pdo=db(); $pdo->beginTransaction();
  foreach($lines as $i=>$ln){ $ln=trim($ln); if($ln===''||$ln[0]==='#') continue; $f=array_map('trim',preg_split('/[;\t,]/',$ln)); $n=ipv4n($f[0]??'');
    if($n===null){ if($i>0){ $bad++; if(count($errs)<5) $errs[]="Zeile ".($i+1).": keine gültige IP"; } continue; }
    if($n<$uf||$n>$ul){ $bad++; if(count($errs)<5) $errs[]="Zeile ".($i+1).": ".n2ip($n)." liegt nicht im Subnetz"; continue; }
    $host=substr($f[1]??'',0,100); $mac=norm_mac($f[2]??''); if($mac===null){ $bad++; if(count($errs)<5) $errs[]="Zeile ".($i+1).": ungültige MAC"; continue; }
    $st=$SM[strtolower($f[3]??'')]??'used'; $ds=substr(implode(', ',array_slice($f,4)),0,200);
    $ex=q("SELECT id FROM ips WHERE subnet_id=? AND ipn=?",[$s['id'],$n])->fetchColumn();
    if($ex){ q("UPDATE ips SET hostname=?,mac=?,status=?,descr=?,upd=?,upd_by=? WHERE id=?",[$host,$mac,$st,$ds,time(),$me['username'],$ex]); $upd++; }
    else { q("INSERT INTO ips(subnet_id,ip,ipn,hostname,mac,status,descr,upd,upd_by) VALUES(?,?,?,?,?,?,?,?,?)",[$s['id'],n2ip($n),$n,$host,$mac,$st,$ds,time(),$me['username']]); $add++; } }
  $pdo->commit(); audit("IPAM: Import in {$s['name']}: $add neu, $upd aktualisiert, $bad übersprungen"); $out+=['added'=>$add,'updated'=>$upd,'skipped'=>$bad,'errors'=>$errs]; break;

// ============ Anwendung: Name, Logo, Geräte-Bilder (Administrator) ============
case 'brand_save':
  $n=trim((string)($in['name']??'')); if(!preg_match('/^[^<>\x00-\x1f]{1,40}$/u',$n)){ $out=['err'=>'Bitte einen Namen eintragen (max. 40 Zeichen, ohne < >)']; break; }
  setting('app_name',$n); audit('Anwendungsname geändert: '.$n); break;
case 'logo_del':
  foreach(IMG_TYPES as $e=>$_) @unlink(DATA."/branding/logo.$e"); setting('logo_ext',''); setting('logo_ver',(string)time()); audit('Logo entfernt'); break;
case 'images':
  $out['images']=q("SELECT i.id,i.name,i.ext,i.w,i.h,i.size,i.ver,i.by,(SELECT COUNT(*) FROM devices d WHERE d.image_id=i.id) AS used FROM images i ORDER BY i.name COLLATE NOCASE,i.id")->fetchAll(PDO::FETCH_ASSOC);
  foreach($out['images'] as &$r){ $r['id']=(int)$r['id']; $r['used']=(int)$r['used']; $r['size']=(int)$r['size']; } unset($r); break;
case 'img_save':
  $n=trim((string)($in['name']??'')); if(!preg_match('/^[^<>\x00-\x1f]{1,60}$/u',$n)){ $out=['err'=>'Ungültiger Name (1–60 Zeichen, ohne < >)']; break; }
  q("UPDATE images SET name=? WHERE id=?",[$n,(int)($in['id']??0)]); break;
case 'img_del':
  $im=q("SELECT * FROM images WHERE id=?",[(int)($in['id']??0)])->fetch(PDO::FETCH_ASSOC); if(!$im) break;
  $u=(int)q("UPDATE devices SET image_id=0 WHERE image_id=?",[$im['id']])->rowCount(); @unlink(DATA."/images/{$im['id']}.{$im['ext']}"); q("DELETE FROM images WHERE id=?",[$im['id']]);
  audit("Geräte-Bild gelöscht: {$im['name']}".($u?" ($u Gerät(e) wieder mit Standard-Symbol)":'')); $out['reset']=$u; break;

case 'syscheck': $out['rows']=syscheck(); break;
case 'snmpprobe': // SNMP-Standardabfragen ausprobieren (Admin), nichts wird gespeichert
  $t=['ip'=>trim((string)($in['ip']??'')),'community'=>(string)($in['community']??''),'snmp_ver'=>($in['snmp_ver']??'2c')==='1'?'1':'2c','descr'=>''];
  if(!valid_host($t['ip'])){ $out=['err'=>'Bitte zuerst eine gültige IP / einen Host eintragen']; break; }
  if($t['community']===''){ $out=['err'=>'Bitte eine SNMP-Community eintragen']; break; }
  if(!function_exists('snmp2_get')){ $out=['err'=>'PHP-SNMP-Erweiterung fehlt (Paket php-snmp)']; break; }
  $t['descr']=(string)snmp_get($t,'1.3.6.1.2.1.1.1.0');
  if($t['descr']===''){ $out=['err'=>'Keine SNMP-Antwort (IP, Community, Version, Firewall prüfen)']; break; }
  [$rows,$meta]=collect_sensors($t,snmp_sel_parse($in['snmp_checks']??''));
  $out+=['descr'=>substr($t['descr'],0,120),'rows'=>array_map(fn($r)=>['k'=>$r[0],'name'=>$r[1],'v'=>$r[2],'unit'=>$r[3]],$rows)]; break;
case 'check': // Prüfung testen (Admin): nutzt die Werte aus dem Formular, ohne zu speichern
  $mode=in_array($in['chk']??'',CHECK_MODES,true)?$in['chk']:'auto';
  $t=['ip'=>trim((string)($in['ip']??'')),'chk'=>$mode,'chk_port'=>max(0,min(65535,(int)($in['chk_port']??0))),'chk_path'=>substr(trim((string)($in['chk_path']??'')),0,200),
      'chk_expect'=>substr(trim((string)($in['chk_expect']??'')),0,100),'community'=>(string)($in['community']??''),'snmp_ver'=>($in['snmp_ver']??'2c')==='1'?'1':'2c'];
  if(!valid_host($t['ip'])){ $out=['err'=>'Bitte zuerst eine gültige IP / einen Host eintragen']; break; }
  [$ms,$det]=run_check($t,$mode); $out+=['up'=>$ms!==null,'ms'=>$ms,'detail'=>$det?:($ms!==null?'Antwort erhalten':'keine Antwort')]; break;
case 'poll': poll_device($dev($in['id'])); break;
case 'save': audit('Gerät gespeichert: '.($in['name']??'')); 
  $in['chk']=in_array($in['chk']??'',CHECK_MODES,true)?$in['chk']:'auto';
  $in['chk_port']=max(0,min(65535,(int)($in['chk_port']??0)));
  $in['chk_path']=substr(trim((string)($in['chk_path']??'')),0,200); $in['chk_expect']=substr(trim((string)($in['chk_expect']??'')),0,100);
  $g=['chk','chk_port','chk_path','chk_expect'];
  $hasImg=array_key_exists('image_id',$in); $in['image_id']=(int)($in['image_id']??0); if($in['image_id']&&!q("SELECT 1 FROM images WHERE id=?",[$in['image_id']])->fetchColumn()) $in['image_id']=0;
  $hasSc=array_key_exists('snmp_checks',$in); $in['snmp_checks']=implode(',',snmp_sel_parse($in['snmp_checks']??SNMP_DEF_NEW));
  $f=['name','ip','type','snmp_ver','community','ssh_user','ssh_port'];
  if(!empty($in['id'])){
    $gg=array_merge($f,$g,$hasSc?['snmp_checks']:[],$hasImg?['image_id']:[]); $set=implode(',',array_map(fn($k)=>"$k=?",$gg)); $v=array_map(fn($k)=>$in[$k]??null,$gg);
    if(($in['ssh_pass']??'')!==''){ $set.=',ssh_pass=?'; $v[]=$in['ssh_pass']; }
    if(!empty($in['map_id'])&&q("SELECT 1 FROM maps WHERE id=?",[(int)$in['map_id']])->fetchColumn()&&(int)q("SELECT map_id FROM devices WHERE id=?",[(int)$in['id']])->fetchColumn()!==(int)$in['map_id']){
      $set.=',map_id=?,x=?,y=?'; array_push($v,(int)$in['map_id'],60+rand(0,300),60+rand(0,200)); } // Kartenwechsel: neue Position
    $v[]=(int)$in['id']; q("UPDATE devices SET $set,last_poll=0 WHERE id=?",$v);
  } else { q("INSERT INTO devices(name,ip,type,snmp_ver,community,ssh_user,ssh_port,ssh_pass,x,y,map_id,chk,chk_port,chk_path,chk_expect,snmp_checks,image_id) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
    array_merge(array_map(fn($k)=>$in[$k]??null,$f),[$in['ssh_pass']??'',(int)($in['x']??80),(int)($in['y']??80),max(1,(int)($in['map_id']??1))],array_map(fn($k)=>$in[$k],array_merge($g,['snmp_checks','image_id'])))); }
  break;
case 'move': q("UPDATE devices SET x=?,y=? WHERE id=?",[(int)$in['x'],(int)$in['y'],(int)$in['id']]); break;
case 'delete': audit('Gerät gelöscht: '.($dev($in['id'])['name']??$in['id'])); q("DELETE FROM history WHERE device_id=?",[(int)$in['id']]); foreach(['sensors','shist','csensors','tstate','thresholds','ifover','ifstate'] as $t) q("DELETE FROM $t WHERE device_id=?",[(int)$in['id']]); q("DELETE FROM devices WHERE id=?",[(int)$in['id']]); q("DELETE FROM links WHERE a=? OR b=?",[(int)$in['id'],(int)$in['id']]); q("DELETE FROM linkdata WHERE link_id NOT IN (SELECT id FROM links)"); q("DELETE FROM interfaces WHERE device_id=?",[(int)$in['id']]); break;
case 'link': // neue Verbindung oder (mit id) Verbindung ändern: Art, Interfaces, WLAN-Signal
  $id=(int)($in['id']??0);
  if($id){ $old=q("SELECT * FROM links WHERE id=?",[$id])->fetch(PDO::FETCH_ASSOC); if(!$old){ $out=['err'=>'Verbindung nicht gefunden']; break; } $A=(int)$old['a']; $Bd=(int)$old['b']; if(!$inScope($A)||!$inScope($Bd)){ http_response_code(403); $out=['err'=>'Kein Zugriff auf diese Karte']; break; } }
  else { $A=(int)($in['a']??0); $Bd=(int)($in['b']??0); }
  if($A===$Bd||!$dev($A)||!$dev($Bd)){ $out=['err'=>'Ungültige Verbindung']; break; }
  $kind=($in['kind']??'cable')==='wifi'?'wifi':'cable'; $ifs=['a'=>'','b'=>''];
  foreach(['a'=>$A,'b'=>$Bd] as $sd=>$did){ $n=trim((string)($in[$sd.'_if']??'')); if($n==='') continue;
    if(!q("SELECT 1 FROM interfaces WHERE device_id=? AND name=?",[$did,$n])->fetchColumn()){ $out=['err'=>'Das Interface „'.$n.'“ ist an diesem Gerät nicht bekannt (noch keine SNMP-Abfrage?)']; break 2; }
    $ifs[$sd]=substr($n,0,64); }
  $oid=trim((string)($in['sig_oid']??'')); if($oid!==''&&!preg_match('/^\.?\d+(\.\d+){3,}$/',$oid)){ $out=['err'=>'Ungültige OID (Format z. B. 1.3.6.1.4.1.14988.1.1.1.1.1.4.2)']; break; }
  $sside=$in['sig_side']??'auto'; if(!in_array($sside,['auto','a','b'],true)) $sside='auto';
  if($id){ q("UPDATE links SET kind=?,a_if=?,b_if=?,sig_oid=?,sig_side=? WHERE id=?",[$kind,$ifs['a'],$ifs['b'],$oid,$sside,$id]); if($kind!=='wifi') q("DELETE FROM linkdata WHERE link_id=?",[$id]); }
  else { q("INSERT INTO links(a,b,kind,a_if,b_if,sig_oid,sig_side) VALUES(?,?,?,?,?,?,?)",[$A,$Bd,$kind,$ifs['a'],$ifs['b'],$oid,$sside]); $id=(int)db()->lastInsertId(); }
  audit('Verbindung '.($dev($A)['name']??$A).' ↔ '.($dev($Bd)['name']??$Bd).' ('.($kind==='wifi'?'WLAN':'Kabel').($ifs['a']!==''?', '.$ifs['a']:'').($ifs['b']!==''?', '.$ifs['b']:'').') gespeichert'); $out['id']=$id; break;
case 'link_del':
  $l=q("SELECT * FROM links WHERE id=?",[(int)($in['id']??0)])->fetch(PDO::FETCH_ASSOC); if(!$l) break;
  if(!$inScope($l['a'])||!$inScope($l['b'])){ http_response_code(403); $out=['err'=>'Kein Zugriff auf diese Karte']; break; }
  q("DELETE FROM links WHERE id=?",[$l['id']]); q("DELETE FROM linkdata WHERE link_id=?",[$l['id']]);
  audit('Verbindung gelöscht: '.($dev($l['a'])['name']??$l['a']).' ↔ '.($dev($l['b'])['name']??$l['b'])); break;
case 'ifaces': // Interfaces eines Geräts zur Auswahl (aus der letzten SNMP-Abfrage)
  $out['ifaces']=q("SELECT idx,name,speed,itype,in_bps,out_bps FROM interfaces WHERE device_id=? ORDER BY idx",[(int)($in['id']??0)])->fetchAll(PDO::FETCH_ASSOC); break;
case 'unlink': q("DELETE FROM links WHERE a=? OR b=?",[(int)$in['id'],(int)$in['id']]); q("DELETE FROM linkdata WHERE link_id NOT IN (SELECT id FROM links)"); break;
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
  $ug=[]; foreach(q("SELECT user_id,group_id FROM user_groups")->fetchAll(PDO::FETCH_ASSOC) as $r) $ug[$r['user_id']][]=(int)$r['group_id'];
  foreach($us as &$u){ $u['all_maps']=(int)$u['all_maps']; $u['maps']=$um[$u['id']]??[]; $u['groups']=$ug[$u['id']]??[]; } unset($u);
  $out['groups']=q("SELECT g.id,g.name,(SELECT GROUP_CONCAT(map_id) FROM group_maps m WHERE m.group_id=g.id) AS maps FROM ugroups g ORDER BY g.name")->fetchAll(PDO::FETCH_ASSOC);
  foreach($out['groups'] as &$g){ $g['id']=(int)$g['id']; $g['maps']=$g['maps']===null?[]:array_map('intval',explode(',',$g['maps'])); } unset($g);
  $out['users']=$us; $out['maps']=q("SELECT id,name,parent_id FROM maps ORDER BY parent_id,name")->fetchAll(PDO::FETCH_ASSOC); break;
case 'user_maps_save':
  $id=(int)$in['id']; $u=q("SELECT * FROM users WHERE id=?",[$id])->fetch(PDO::FETCH_ASSOC); if(!$u){ $out=['err'=>'Benutzer nicht gefunden']; break; }
  $all=empty($in['all_maps'])?0:1; q("UPDATE users SET all_maps=? WHERE id=?",[$all,$id]); q("DELETE FROM user_maps WHERE user_id=?",[$id]); $n=0;
  if(!$all) foreach(array_unique(array_map('intval',(array)($in['maps']??[]))) as $mid) if(q("SELECT 1 FROM maps WHERE id=?",[$mid])->fetchColumn()){ q("INSERT INTO user_maps(user_id,map_id) VALUES(?,?)",[$id,$mid]); $n++; }
  $gn=''; if(array_key_exists('groups',$in)){ q("DELETE FROM user_groups WHERE user_id=?",[$id]); $c=0;
    foreach(array_unique(array_map('intval',(array)$in['groups'])) as $gid) if(q("SELECT 1 FROM ugroups WHERE id=?",[$gid])->fetchColumn()){ q("INSERT INTO user_groups(user_id,group_id) VALUES(?,?)",[$id,$gid]); $c++; } $gn=", $c Gruppe(n)"; }
  audit('Kartenrechte geändert: '.$u['username'].' → '.($all?'alle Karten':"$n Karte(n)").$gn); break;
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
      if($p!==''){ q("UPDATE users SET hash=? WHERE id=?",[password_hash($p,PASSWORD_DEFAULT),$id]); remember_revoke($id); }
      audit("Benutzer geändert: $n ($r)".($p!==''?', Passwort neu gesetzt':''));
    } else { q("INSERT INTO users(username,hash,role) VALUES(?,?,?)",[$n,password_hash($p,PASSWORD_DEFAULT),$r]); audit("Benutzer angelegt: $n ($r)"); }
  }catch(PDOException $e){ $out=['err'=>'Benutzername existiert bereits']; }
  break;
case 'user_delete':
  $id=(int)$in['id']; $u=q("SELECT * FROM users WHERE id=?",[$id])->fetch(PDO::FETCH_ASSOC);
  if(!$u) break;
  if($id==$me['id']){ $out=['err'=>'Das eigene Konto kann nicht gelöscht werden']; break; }
  if($u['role']==='admin'&&q("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn()<2){ $out=['err'=>'Der letzte Administrator kann nicht gelöscht werden']; break; }
  q("DELETE FROM users WHERE id=?",[$id]); q("DELETE FROM user_maps WHERE user_id=?",[$id]); q("DELETE FROM user_groups WHERE user_id=?",[$id]); remember_revoke($id); audit('Benutzer gelöscht: '.$u['username']); break;
case 'passwd':
  if(!password_verify((string)($in['old']??''),$me['hash'])){ usleep(500000); $out=['err'=>'Altes Passwort falsch']; break; }
  if(strlen((string)($in['new']??''))<6){ $out=['err'=>'Passwort: mindestens 6 Zeichen']; break; }
  q("UPDATE users SET hash=? WHERE id=?",[password_hash($in['new'],PASSWORD_DEFAULT),$me['id']]); remember_revoke($me['id']); audit('Eigenes Passwort geändert'); break;
case 'audit': $out['rows']=q("SELECT ts,user,msg FROM audit ORDER BY id DESC LIMIT 200")->fetchAll(PDO::FETCH_ASSOC); break;
case 'alert_get': $out['cfg']=alert_cfg(); break;
case 'alert_save': $cf=$in['cfg']??[]; if(!empty($cf['tz'])&&!in_array($cf['tz'],timezone_identifiers_list())) $cf['tz']='Europe/Vienna'; setting('alerts',json_encode($cf)); audit('Alarm-Einstellungen geändert'); break;
case 'alert_test':
  $r=send_all('🔔 '.brand()['name'].' Testalarm','Testnachricht von '.brand()['name'].', ausgelöst von '.$me['username'].'.');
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
  q("DELETE FROM maps WHERE id=?",[$id]); q("DELETE FROM user_maps WHERE map_id=?",[$id]); q("DELETE FROM group_maps WHERE map_id=?",[$id]);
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
  $r=send_dest($c,$d,'🔔 '.brand()['name'].' Testalarm','Testnachricht von '.brand()['name'].', ausgelöst von '.$me['username'].'.',false);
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
