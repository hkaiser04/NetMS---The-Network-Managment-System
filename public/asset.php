<?php
// Logo und Geräte-Bilder: Auslieferung (GET) und Upload (POST, nur Administratoren).
// Das Logo ist öffentlich (die Anmeldeseite zeigt es), Geräte-Bilder nur nach Anmeldung.
require __DIR__.'/../lib/core.php';
$me=!empty($_SESSION['ok'])?q("SELECT * FROM users WHERE id=?",[(int)($_SESSION['uid']??0)])->fetch(PDO::FETCH_ASSOC):null;
if($me) $_SESSION['user']=$me['username'];
session_write_close(); // Sitzung nicht blockieren
$fail=function($msg,$code=400){ http_response_code($code); header('Content-Type: application/json'); exit(json_encode(['err'=>$msg])); };
$ok=function($d=[]){ header('Content-Type: application/json'); exit(json_encode(['ok'=>1]+$d)); };

if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!$me) $fail('Nicht angemeldet',401);
  if($me['role']!=='admin') $fail('Keine Berechtigung',403);
  if(($_SERVER['HTTP_X_REQUESTED_WITH']??'')!=='netmon') $fail('Ungültige Anfrage',403); // verhindert Cross-Site-Formulare
  $a=(string)($_POST['a']??'');
  if($a==='logo'){
    $name=trim((string)($_POST['name']??'')); if($name!==''&&!preg_match('/^[^<>\x00-\x1f]{1,40}$/u',$name)) $fail('Ungültiger Name (max. 40 Zeichen, ohne < >)');
    $fs=img_files('file'); if(!$fs||$fs[0]['error']!==UPLOAD_ERR_OK) $fail(upload_err($fs[0]['error']??UPLOAD_ERR_NO_FILE));
    $r=img_check($fs[0]['tmp_name'],$fs[0]['size']); if(is_string($r)) $fail($r);
    if(!is_dir(DATA.'/branding')&&!@mkdir(DATA.'/branding',0775,true)) $fail('Ordner data/branding kann nicht angelegt werden (Schreibrechte?)',500);
    foreach(IMG_TYPES as $e=>$_) @unlink(DATA."/branding/logo.$e");
    if(!move_uploaded_file($fs[0]['tmp_name'],DATA."/branding/logo.{$r[0]}")) $fail('Speichern fehlgeschlagen (Schreibrechte auf data/branding?)',500);
    setting('logo_ext',$r[0]); setting('logo_ver',(string)time()); if($name!=='') setting('app_name',$name);
    audit('Logo hochgeladen ('.$r[0].', '.round($fs[0]['size']/1024).' KB)'); $ok();
  }
  if($a==='img'){
    $fs=img_files('files'); if(!$fs) $fail('Keine Datei gewählt'); if(count($fs)>20) $fail('Maximal 20 Dateien pro Upload');
    if((int)q("SELECT COUNT(*) FROM images")->fetchColumn()+count($fs)>300) $fail('Maximal 300 Bilder');
    if(!is_dir(DATA.'/images')&&!@mkdir(DATA.'/images',0775,true)) $fail('Ordner data/images kann nicht angelegt werden (Schreibrechte?)',500);
    $added=[]; $errs=[]; $single=count($fs)===1?trim((string)($_POST['name']??'')):'';
    foreach($fs as $f){
      $n=(string)$f['name'];
      if($f['error']!==UPLOAD_ERR_OK){ $errs[]="$n: ".upload_err($f['error']); continue; }
      $r=img_check($f['tmp_name'],$f['size']); if(is_string($r)){ $errs[]="$n: $r"; continue; }
      $nm=$single!==''?$single:trim((string)preg_replace('/[\x00-\x1f<>]/u','',pathinfo($n,PATHINFO_FILENAME))); if($nm==='') $nm='Bild'; if(preg_match('/^.{1,60}/su',$nm,$mm)) $nm=$mm[0];
      q("INSERT INTO images(name,ext,w,h,size,ver,created,by) VALUES(?,?,?,?,?,?,?,?)",[$nm,$r[0],$r[1],$r[2],$f['size'],time(),time(),$me['username']]); $id=(int)db()->lastInsertId();
      if(!move_uploaded_file($f['tmp_name'],DATA."/images/$id.{$r[0]}")){ q("DELETE FROM images WHERE id=?",[$id]); $errs[]="$n: Speichern fehlgeschlagen (Schreibrechte auf data/images?)"; continue; }
      $added[]=['id'=>$id,'name'=>$nm]; audit("Geräte-Bild hochgeladen: $nm ({$r[0]}, ".round($f['size']/1024).' KB)');
    }
    $ok(['added'=>$added,'errors'=>$errs]);
  }
  $fail('Unbekannte Aktion');
}

// ---- Auslieferung
$types=IMG_TYPES; $file=null; $ext=null; $public=false;
if(($_GET['k']??'')==='logo'){ $ext=(string)setting('logo_ext'); if(isset($types[$ext])) $file=DATA."/branding/logo.$ext"; $public=true; }
else{
  if(!$me) $fail('Nicht angemeldet',401);
  $m=q("SELECT ext FROM images WHERE id=?",[(int)($_GET['i']??0)])->fetch(PDO::FETCH_ASSOC);
  if($m&&isset($types[$m['ext']])){ $ext=$m['ext']; $file=DATA.'/images/'.(int)$_GET['i'].".$ext"; }
}
if(!$file||!is_file($file)) $fail('Nicht gefunden',404);
header('Content-Type: '.$types[$ext]);
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src data:; sandbox"); // SVG darf auch beim direkten Öffnen nichts ausführen
header('Cache-Control: '.($public?'public':'private').', max-age=86400');
header('Content-Length: '.filesize($file));
readfile($file);
