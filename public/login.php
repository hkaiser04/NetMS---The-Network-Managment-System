<?php require __DIR__.'/../lib/core.php';
$err='';
if(!empty($_SESSION['ok'])&&$_SERVER['REQUEST_METHOD']!=='POST'){ header('Location: index.php'); exit; } // schon angemeldet (auch über „Angemeldet bleiben“)
if($_SERVER['REQUEST_METHOD']==='POST'){
  $n=(string)($_POST['u']??''); $u=q("SELECT * FROM users WHERE username=?",[$n])->fetch(PDO::FETCH_ASSOC);
  if($u && password_verify((string)($_POST['p']??''),$u['hash'])){
    session_regenerate_id(true); $_SESSION=['ok'=>1,'uid'=>$u['id'],'user'=>$u['username']]; audit('Anmeldung'); if(!empty($_POST['r'])) remember_issue((int)$u['id']);
    header('Location: index.php'); exit; }
  usleep(800000); audit('Anmeldung fehlgeschlagen: '.substr($n,0,40)); $err='Benutzername oder Passwort ist falsch.';
}
$B=brand(); $hb=fn($x)=>htmlspecialchars((string)$x,ENT_QUOTES,'UTF-8'); ?><!doctype html><html lang="de"><head><meta charset="utf-8"><title><?=$hb($B['name'])?> – Anmeldung</title><?php if($B['logo']){ ?><link rel="icon" href="<?=$hb($B['logo'])?>"><?php } ?>
<meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#0e7490"><link rel="manifest" href="manifest.php"><link rel="apple-touch-icon" href="icons/icon-192.png">
<style>
:root{--bg:#eef1f5;--surface:#fff;--ink:#14202e;--muted:#566678;--line:#d3dbe5;--accent:#0e7490;--accent-ink:#fff;--bad:#c21f1f;--bad-soft:#fde7e7;--dot:#c5cfdb;--shadow:0 12px 32px rgba(15,32,52,.18),0 2px 8px rgba(15,32,52,.08);color-scheme:light}
@media (prefers-color-scheme:dark){:root{--bg:#0e1722;--surface:#152231;--ink:#e6edf5;--muted:#9db0c3;--line:#2a3b4f;--accent:#38bdf8;--accent-ink:#04212d;--bad:#f87171;--bad-soft:#3d1717;--dot:#22344a;--shadow:0 14px 36px rgba(0,0,0,.55);color-scheme:dark}}
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:grid;place-items:center;padding:20px;font:14px/1.45 "Segoe UI Variable Text","Segoe UI",system-ui,-apple-system,"Helvetica Neue",Arial,sans-serif;color:var(--ink);background-color:var(--bg);background-image:radial-gradient(var(--dot) 1.1px,transparent 1.3px);background-size:24px 24px;-webkit-font-smoothing:antialiased}
main{width:100%;max-width:360px}
.brand{display:flex;align-items:center;gap:11px;margin:0 0 18px;font-size:22px;font-weight:700}
.brand img.blogo{height:40px;max-width:220px;object-fit:contain}
.brand svg{width:34px;height:34px;fill:none;stroke:var(--accent);stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
form{display:grid;gap:14px;padding:26px;border:1px solid var(--line);border-radius:14px;background:var(--surface);box-shadow:var(--shadow)}
h1{margin:0;font-size:18px;font-weight:650}
label{display:grid;gap:5px;font-weight:600}
label.rm{display:flex;gap:8px;align-items:center;font-weight:400;font-size:13px;color:var(--muted)}label.rm input{width:auto}
input{padding:10px 12px;border:1px solid var(--line);border-radius:8px;background:var(--surface);color:inherit;font:inherit}
input:focus{outline:2px solid var(--accent);outline-offset:0;border-color:var(--accent)}
button{padding:11px 14px;border:0;border-radius:8px;background:var(--accent);color:var(--accent-ink);font:inherit;font-weight:650;cursor:pointer}
button:hover{filter:brightness(1.1)}button:focus-visible{outline:2px solid var(--ink);outline-offset:2px}
.err{padding:9px 12px;border-radius:8px;background:var(--bad-soft);color:var(--bad);font-weight:600}
small{display:block;margin-top:14px;color:var(--muted);text-align:center}
</style></head><body><main>
<div class="brand"><?php if($B['logo']){ ?><img class="blogo" src="<?=$hb($B['logo'])?>" alt=""><?php } else { ?><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="5" r="2.4"/><circle cx="5" cy="18" r="2.4"/><circle cx="19" cy="18" r="2.4"/><path d="M12 7.4 6.2 16M12 7.4 17.8 16M7.4 18h9.2"/></svg><?php } ?><?=$hb($B['name'])?></div>
<form method="post"><h1>Anmelden</h1>
<?php if($err): ?><div class="err" role="alert"><?=htmlspecialchars($err)?></div><?php endif; ?>
<label>Benutzername<input name="u" autocomplete="username" autofocus required></label>
<label>Passwort<input name="p" type="password" autocomplete="current-password" required></label>
<label class="rm"><input type="checkbox" name="r" value="1"> Angemeldet bleiben (30 Tage, nur auf eigenen Geräten)</label>
<button>Anmelden</button></form>
<small>Erstanmeldung: admin / admin. Das Passwort danach bitte sofort ändern.</small></main></body></html>
