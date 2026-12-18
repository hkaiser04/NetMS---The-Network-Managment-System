<?php
// Hintergrundbilder der Karten: Auslieferung (GET, mit Login und Kartenrechten) und Upload (POST, nur Administratoren)
require __DIR__.'/../lib/core.php';
$me=!empty($_SESSION['ok'])?q("SELECT * FROM users WHERE id=?",[(int)($_SESSION['uid']??0)])->fetch(PDO::FETCH_ASSOC):null;
if(!$me){ http_response_code(401); header('Content-Type: application/json'); exit(json_encode(['err'=>'Nicht angemeldet'])); }
$_SESSION['user']=$me['username']; $scope=allowed_maps($me); session_write_close(); // Sitzung nicht blockieren
$types=['png'=>'image/png','jpg'=>'image/jpeg','gif'=>'image/gif','webp'=>'image/webp'];
$fail=function($msg,$code=400){ http_response_code($code); header('Content-Type: application/json'); exit(json_encode(['err'=>$msg])); };

if($_SERVER['REQUEST_METHOD']==='POST'){
  if($me['role']!=='admin') $fail('Keine Berechtigung',403);
  if(($_SERVER['HTTP_X_REQUESTED_WITH']??'')!=='netmon') $fail('Ungültige Anfrage',403); // verhindert Cross-Site-Formulare (erzwingt CORS-Preflight)
  $id=(int)($_POST['id']??0); $m=q("SELECT * FROM maps WHERE id=?",[$id])->fetch(PDO::FETCH_ASSOC); if(!$m) $fail('Karte nicht gefunden',404);
  $f=$_FILES['bg']??null;
  if(!$f||$f['error']!==UPLOAD_ERR_OK){
    $e=$f['error']??UPLOAD_ERR_NO_FILE;
    $fail($e===UPLOAD_ERR_INI_SIZE||$e===UPLOAD_ERR_FORM_SIZE?'Datei größer als das PHP-Limit (upload_max_filesize = '.ini_get('upload_max_filesize').', post_max_size = '.ini_get('post_max_size').'). Limit in der php.ini erhöhen oder das Bild verkleinern.'
      :($e===UPLOAD_ERR_NO_FILE?'Keine Datei gewählt':"Upload fehlgeschlagen (Fehlercode $e)")); }
  if($f['size']>8*1024*1024) $fail('Datei ist größer als 8 MB');
  $i=@getimagesize($f['tmp_name']); $ext=[IMAGETYPE_PNG=>'png',IMAGETYPE_JPEG=>'jpg',IMAGETYPE_GIF=>'gif',IMAGETYPE_WEBP=>'webp'][$i[2]??0]??null;
  if(!$i||!$ext) $fail('Nur PNG, JPEG, GIF oder WebP sind erlaubt (kein SVG)');
  [$w,$h]=$i; if($w<1||$h<1||$w>8000||$h>8000||$w*$h>36000000) $fail('Bild zu groß (maximal 8000 × 8000 Pixel bzw. 36 Megapixel)');
  if(!is_dir(DATA.'/maps')&&!@mkdir(DATA.'/maps',0775,true)) $fail('Ordner data/maps kann nicht angelegt werden (Schreibrechte?)',500);
  foreach($types as $e=>$_) if($e!==$ext) @unlink(DATA."/maps/$id.$e");
  if(!move_uploaded_file($f['tmp_name'],DATA."/maps/$id.$ext")) $fail('Speichern fehlgeschlagen (Schreibrechte auf data/maps?)',500);
  q("UPDATE maps SET bg_ext=?,bg_w=?,bg_h=?,bg_ver=? WHERE id=?",[$ext,$w,$h,time(),$id]);
  audit("Hintergrundbild für Karte „{$m['name']}“ hochgeladen ({$w}×{$h} Pixel, ".round($f['size']/1024).' KB)');
  header('Content-Type: application/json'); exit(json_encode(['ok'=>1,'w'=>$w,'h'=>$h]));
}
$id=(int)($_GET['id']??0);
if($scope!==null&&!in_array($id,$scope,true)) $fail('Kein Zugriff auf diese Karte',403);
$m=q("SELECT bg_ext FROM maps WHERE id=?",[$id])->fetch(PDO::FETCH_ASSOC); $file=$m&&isset($types[$m['bg_ext']])?DATA."/maps/$id.{$m['bg_ext']}":null;
if(!$file||!is_file($file)) $fail('Kein Hintergrundbild',404);
header('Content-Type: '.$types[$m['bg_ext']]); header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, max-age=86400'); header('Content-Length: '.filesize($file));
readfile($file);
