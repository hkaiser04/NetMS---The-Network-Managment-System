<?php require __DIR__.'/lib/core.php';
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $n=(string)($_POST['u']??''); $u=q("SELECT * FROM users WHERE username=?",[$n])->fetch(PDO::FETCH_ASSOC);
  if($u && password_verify((string)($_POST['p']??''),$u['hash'])){
    session_regenerate_id(true); $_SESSION=['ok'=>1,'uid'=>$u['id'],'user'=>$u['username']]; audit('Anmeldung');
    header('Location: index.php'); exit; }
  usleep(800000); audit('Anmeldung fehlgeschlagen: '.substr($n,0,40)); $err='Login fehlgeschlagen';
}?><!doctype html><meta charset=utf-8><title>NetMon Login</title>
<body style="font-family:Segoe UI,sans-serif;background:#dfe3e8;display:grid;place-items:center;height:100vh;margin:0">
<form method=post style="background:#fff;padding:28px;border:1px solid #9aa;box-shadow:0 4px 14px #0003;display:grid;gap:10px;width:260px">
<b style="font-size:18px">NetMon</b><input name=u placeholder=Benutzer autofocus><input name=p type=password placeholder=Passwort>
<button>Anmelden</button><small style="color:#c00"><?=$err?></small><small>Erstanmeldung: admin / admin</small></form>
