<?php require __DIR__.'/../lib/core.php'; if(empty($_SESSION['ok'])){ header('Location: login.php'); exit; } $B=brand(); $h=fn($x)=>htmlspecialchars((string)$x,ENT_QUOTES,'UTF-8'); ?>
<!doctype html><html lang="de"><head><meta charset="utf-8"><title><?=$h($B['name'])?></title><?php if($B['logo']){ ?><link rel="icon" href="<?=$h($B['logo'])?>"><?php } ?>
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0e7490"><link rel="manifest" href="manifest.php"><link rel="apple-touch-icon" href="icons/icon-192.png">
<?php if(!$B['logo']){ ?><link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%230e7490' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='12' cy='5' r='2.4'/%3E%3Ccircle cx='5' cy='18' r='2.4'/%3E%3Ccircle cx='19' cy='18' r='2.4'/%3E%3Cpath d='M12 7.4 6.2 16M12 7.4 17.8 16M7.4 18h9.2'/%3E%3C/svg%3E"><?php } ?>
<script>(function(){var t=null;try{t=localStorage.getItem('netmon_theme')}catch(e){}if(!t&&window.matchMedia&&matchMedia('(prefers-color-scheme: dark)').matches)t='dark';document.documentElement.dataset.theme=t||'light'})()</script>
<style>
:root{--font:"Segoe UI Variable Text","Segoe UI",system-ui,-apple-system,"Helvetica Neue",Arial,sans-serif;
--bg:#eef1f5;--surface:#ffffff;--surface2:#f5f7fa;--ink:#14202e;--muted:#566678;--line:#d3dbe5;--line2:#e5eaf0;
--accent:#0e7490;--accent-ink:#ffffff;--accent-soft:#dff1f6;
--ok:#147a3a;--ok-soft:#e2f4e8;--warn:#a85407;--warn-soft:#fcefd9;--bad:#c21f1f;--bad-soft:#fde7e7;--unk:#7c8b9c;
--dot:#c5cfdb;--lblbg:rgba(255,255,255,.86);--ring:rgba(194,31,31,.42);
--shadow:0 12px 32px rgba(15,32,52,.20),0 2px 8px rgba(15,32,52,.10);
--bd:var(--line);--bar:var(--surface2);color-scheme:light}
:root[data-theme=dark]{--bg:#0e1722;--surface:#152231;--surface2:#1b2a3c;--ink:#e6edf5;--muted:#9db0c3;--line:#2a3b4f;--line2:#223244;
--accent:#38bdf8;--accent-ink:#04212d;--accent-soft:#12384a;
--ok:#4ade80;--ok-soft:#12331f;--warn:#fbbf24;--warn-soft:#3a2c0d;--bad:#f87171;--bad-soft:#3d1717;--unk:#6b7d92;
--dot:#22344a;--lblbg:rgba(14,23,34,.84);--ring:rgba(248,113,113,.5);
--shadow:0 14px 36px rgba(0,0,0,.55),0 2px 8px rgba(0,0,0,.35);color-scheme:dark}
*{box-sizing:border-box;scrollbar-width:thin;scrollbar-color:var(--line) transparent}
html,body{height:100%}
body{margin:0;display:flex;flex-direction:column;overflow:hidden;font:14px/1.45 var(--font);color:var(--ink);background:var(--bg);font-variant-numeric:tabular-nums;-webkit-font-smoothing:antialiased}
a{color:var(--accent)}
:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
small{color:var(--muted);font-size:12px;line-height:1.4}
.muted{color:var(--muted);margin-top:4px}
button,input,select,textarea{font:inherit;color:inherit}
button{padding:6px 12px;border:1px solid var(--line);background:var(--surface);border-radius:8px;cursor:pointer;line-height:1.2;vertical-align:middle;transition:background .12s,border-color .12s}
button:hover{background:var(--surface2);border-color:var(--unk)}
button:disabled{opacity:.5;cursor:default}
button.primary{background:var(--accent);border-color:var(--accent);color:var(--accent-ink);font-weight:600}
button.primary:hover{background:var(--accent);filter:brightness(1.1)}
button.danger{color:var(--bad)}button.danger:hover{background:var(--bad-soft);border-color:var(--bad)}
button.ghost{border-color:transparent;background:transparent}button.ghost:hover{background:var(--surface2);border-color:var(--line)}
button.adm{display:none}
input,select,textarea{padding:6px 9px;border:1px solid var(--line);background:var(--surface);border-radius:8px;min-width:0}
input[type=checkbox],input[type=radio],input[type=range]{padding:0;accent-color:var(--accent)}
input:focus-visible,select:focus-visible,textarea:focus-visible{outline-offset:0;border-color:var(--accent)}
.i{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round;vertical-align:-3px;margin-right:6px}.i.only{margin:0}
/* Kopfleiste */
#bar{display:flex;align-items:center;gap:6px;flex-wrap:wrap;padding:8px 16px;background:var(--surface);border-bottom:1px solid var(--line)}
.brand{display:flex;align-items:center;gap:9px;margin-right:12px;font-size:16px;font-weight:700;letter-spacing:.01em}
.brand svg{width:26px;height:26px;fill:none;stroke:var(--accent);stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
.seg{display:inline-flex;gap:2px;padding:2px;background:var(--surface2);border:1px solid var(--line);border-radius:10px}
.seg button{border:0;background:transparent;border-radius:8px;padding:5px 13px;color:var(--muted)}
.seg button:hover{background:transparent;color:var(--ink)}
.seg button.on,.seg button.on:hover{background:var(--surface);color:var(--ink);font-weight:600;box-shadow:0 1px 2px rgba(15,32,52,.18)}
.seg .cnt{display:inline-block;min-width:19px;margin-left:7px;padding:0 6px;border-radius:999px;background:var(--bad);color:var(--surface);font-size:12px;font-weight:700;text-align:center}
#crumb{margin:0 6px;color:var(--muted);white-space:nowrap}
#crumb a{color:var(--muted);text-decoration:none}#crumb a:hover{color:var(--ink);text-decoration:underline}#crumb a.cur{color:var(--ink);font-weight:600}
.sp{flex:1}
#stat{display:inline-flex;align-items:center;gap:7px;padding:4px 11px;border:1px solid var(--line);border-radius:999px;background:var(--surface2);font-size:13px;white-space:nowrap}
#stat::before{content:"";width:8px;height:8px;border-radius:50%;background:var(--unk)}
#stat[data-s=ok]::before{background:var(--ok)}#stat[data-s=bad]::before{background:var(--bad)}
#me{display:inline-flex;align-items:center;gap:9px;margin-left:4px;font-size:13px}
#me .av{display:grid;place-items:center;width:28px;height:28px;border-radius:50%;background:var(--accent-soft);color:var(--accent);font-weight:700;font-size:12px}
#me a.chip{text-decoration:none;cursor:pointer}#me .un{display:grid;line-height:1.2}#me .un small{font-size:11px}
#bar a.out{display:inline-grid;place-items:center;padding:6px 8px;border-radius:8px;color:var(--muted);text-decoration:none}#bar a.out:hover{background:var(--surface2);color:var(--ink)}
.ic-sun{display:none}:root[data-theme=dark] .ic-sun{display:inline}:root[data-theme=dark] .ic-moon{display:none}
/* Karte */
#map{flex:1;position:relative;overflow:auto;background-color:var(--bg);background-image:radial-gradient(var(--dot) 1.1px,transparent 1.3px);background-size:24px 24px}
#canvas{position:relative;width:3000px;height:2000px}
svg#lines{position:absolute;inset:0;width:100%;height:100%;pointer-events:none}
.lk{fill:none;stroke-width:2.5;stroke-linecap:round}.lk.ok{stroke:var(--ok);opacity:.7}.lk.bad{stroke:var(--bad);stroke-dasharray:7 6}
#bgimg{position:absolute;left:0;top:0;background-repeat:no-repeat;background-size:100% 100%;pointer-events:none;display:none}
.n{position:absolute;width:84px;text-align:center;cursor:default;user-select:none}
.n .ic{position:relative;display:grid;place-items:center;width:44px;height:44px;margin:0 auto;border-radius:12px;background:var(--surface);color:var(--ink);border:1.5px solid var(--line);box-shadow:0 1px 2px rgba(15,32,52,.14)}
.n .ic svg{width:24px;height:24px}
.n .ic::after{content:"";position:absolute;right:-5px;top:-5px;width:12px;height:12px;border-radius:50%;background:var(--unk);border:2px solid var(--bg)}
.n.up .ic::after{background:var(--ok)}
.n.warn .ic{border-color:var(--warn)}.n.warn .ic::after{background:var(--warn)}
.n.down .ic{background:var(--bad-soft);border-color:var(--bad);color:var(--bad);animation:ring 2.6s ease-out infinite}.n.down .ic::after{background:var(--bad)}
@keyframes ring{0%{box-shadow:0 0 0 0 var(--ring)}70%,100%{box-shadow:0 0 0 13px transparent}}
.n:hover .ic{border-color:var(--unk)}
.n .lbl{display:inline-block;max-width:100%;margin-top:7px;padding:1px 8px;border-radius:6px;background:var(--lblbg);font-size:12px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.n.sel .ic{outline:2px solid var(--accent);outline-offset:2px}.n.sel .lbl{background:var(--accent);color:var(--accent-ink)}
.n.m .ic{box-shadow:4px 4px 0 -1px var(--surface),4px 4px 0 0 var(--line)}
.n.m .cn{position:absolute;left:50%;bottom:-10px;transform:translateX(-50%);padding:0 7px;border-radius:999px;background:var(--surface2);border:1px solid var(--line);color:var(--ink);font-size:11px;font-weight:600;white-space:nowrap}
.n.m .lbl{margin-top:15px}
.n.flash .ic{animation:fl .5s 3}@keyframes fl{50%{transform:scale(1.3)}}
#hint{position:absolute;left:48px;top:48px;max-width:340px;padding:14px 16px;border:1px dashed var(--unk);border-radius:12px;color:var(--muted)}#hint b{display:block;margin-bottom:2px;color:var(--ink)}
/* Tooltip, Menü, Fenster */
#tip,#menu,.win{position:fixed;z-index:50;background:var(--surface);border:1px solid var(--line);border-radius:12px;box-shadow:var(--shadow)}
#tip{display:none;min-width:290px;max-width:380px;padding:12px 14px;pointer-events:none;font-size:13px}
#tip .th{display:flex;align-items:center;justify-content:space-between;gap:14px;font-size:15px}
#tip .kv{display:grid;grid-template-columns:auto 1fr;gap:2px 14px;margin:8px 0}#tip .kv span{color:var(--muted)}
#tip .sn{display:flex;flex-wrap:wrap;gap:5px;margin:6px 0}
#tip table{width:100%;margin-top:6px;border-collapse:collapse;font-size:12px}#tip th{color:var(--muted);font-weight:600}
#tip td,#tip th{padding:2px 4px;text-align:right}#tip td:first-child,#tip th:first-child{text-align:left}#tip tr.bad{color:var(--bad);font-weight:600}
.chip{display:inline-block;padding:1px 9px;border-radius:999px;background:var(--surface2);border:1px solid var(--line);font-size:12px;font-weight:600;white-space:nowrap}
.chip.ok{background:var(--ok-soft);color:var(--ok);border-color:transparent}.chip.bad{background:var(--bad-soft);color:var(--bad);border-color:transparent}
#menu{display:none;min-width:210px;padding:6px;border-radius:10px}
#menu div{position:relative;padding:6px 26px 6px 10px;border-radius:6px;white-space:nowrap}
#menu div:hover{background:var(--accent);color:var(--accent-ink)}
#menu hr{margin:5px 2px;border:0;border-top:1px solid var(--line2)}
#menu .sub:after{content:"›";position:absolute;right:10px}
#menu .sm{display:none;position:absolute;left:100%;top:-7px;min-width:190px;padding:6px;border:1px solid var(--line);border-radius:10px;background:var(--surface);box-shadow:var(--shadow);color:var(--ink)}
#menu .sub:hover>.sm{display:block}
#menu .hd,#menu .hd:hover{background:none;color:var(--muted);font-size:12px;font-weight:600;pointer-events:none}
.win{left:50%;top:72px;transform:translateX(-50%);min-width:400px;max-width:min(94vw,980px);max-height:calc(100vh - 100px);overflow:auto;padding:0;animation:pop .14s ease-out}
@keyframes pop{from{opacity:0;transform:translate(-50%,8px)}to{opacity:1;transform:translateX(-50%)}}
.win h3{position:sticky;top:0;z-index:1;display:flex;align-items:center;justify-content:space-between;margin:0;padding:12px 14px 12px 18px;background:var(--surface);border-bottom:1px solid var(--line2);font-size:15px;font-weight:600}
.win h3 a{display:grid;place-items:center;width:28px;height:28px;border-radius:8px;color:var(--muted);text-decoration:none}.win h3 a:hover{background:var(--surface2);color:var(--ink)}
.win .b{display:grid;gap:9px;padding:16px 18px}
.win .b>b{margin-top:8px;padding-bottom:3px;border-bottom:1px solid var(--line2);font-size:13px}
.win label{display:grid;grid-template-columns:140px 1fr;gap:10px;align-items:center}
.qg{display:flex;flex-wrap:wrap;gap:6px 18px}.win .qg label{display:flex;grid-template-columns:none;gap:6px;align-items:center;cursor:pointer}
.win .row{display:flex;align-items:center;gap:6px}.win .row>input:not([type=checkbox]),.win .row>select{flex:1}
.win .ft{position:sticky;bottom:0;display:flex;justify-content:flex-end;gap:8px;padding:12px 18px;background:var(--surface);border-top:1px solid var(--line2)}
.win pre{margin:0;max-height:50vh;overflow:auto;padding:10px 12px;border-radius:8px;background:#0b1520;color:#c8f0d0;white-space:pre-wrap;font:12.5px/1.5 ui-monospace,Consolas,"Cascadia Mono",monospace}
.win summary{cursor:pointer;padding:6px 0}
.win table,.panel table{width:100%;border-collapse:collapse}
.win th,.win td,.panel th,.panel td{padding:6px 10px;border-top:1px solid var(--line2);text-align:left;vertical-align:top}
.win tr:first-child>th,.win tr:first-child>td,.panel tr:first-child>th{border-top:0}
.win th,.panel th{color:var(--muted);font-weight:600;font-size:12px}
/* Dashboard */
#dash{display:none;flex:1;overflow:auto;padding:22px 26px;background:var(--bg)}
.health{position:relative;display:grid;grid-template-columns:minmax(220px,1fr) minmax(260px,1.5fr);gap:12px 32px;align-items:center;margin-bottom:18px;padding:20px 26px;overflow:hidden;border:1px solid var(--line);border-radius:14px;background:var(--surface)}
.health::before{content:"";position:absolute;left:0;top:0;bottom:0;width:6px;background:var(--unk)}
.health.ok{background:var(--ok-soft)}.health.ok::before{background:var(--ok)}
.health.warn{background:var(--warn-soft)}.health.warn::before{background:var(--warn)}
.health.bad{background:var(--bad-soft)}.health.bad::before{background:var(--bad)}
.health h2{margin:0;font-size:27px;line-height:1.15;font-weight:650;letter-spacing:-.01em}
.health p{margin:5px 0 0}
.hbar{display:flex;gap:2px;height:12px;overflow:hidden;border-radius:6px;background:var(--line)}.hbar i{display:block;height:100%}
.hbar .a{background:var(--ok)}.hbar .b{background:var(--bad)}.hbar .c{background:var(--unk)}
.hleg{display:flex;flex-wrap:wrap;gap:6px 20px;margin-top:11px;font-size:13px}
.hleg span::before{content:"";display:inline-block;width:9px;height:9px;margin-right:7px;border-radius:50%;background:var(--unk)}
.hleg .a::before{background:var(--ok)}.hleg .b::before{background:var(--bad)}.hleg .m::before{display:none}
.panel{margin-bottom:16px;overflow:hidden;border:1px solid var(--line);border-radius:10px;background:var(--surface)}
.panel h4{margin:0;padding:10px 14px;border-bottom:1px solid var(--line2);font-size:14px;font-weight:600}
.panel h4 button{padding:3px 10px;font-weight:400}
.panel tr.pr{cursor:pointer}.panel tr.pr:hover{background:var(--surface2)}.panel tr.acked td:not(:last-child){opacity:.55}
.panel td button{padding:3px 10px}
.sev{display:inline-block;padding:1px 9px;border-radius:999px;font-size:12px;font-weight:600;white-space:nowrap}
.sev.crit{background:var(--bad-soft);color:var(--bad)}.sev.warn{background:var(--warn-soft);color:var(--warn)}
.cols{display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:16px}.cols .panel{margin-bottom:0}
.rule{display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin:3px 0;padding:6px 8px;border:1px solid var(--line);border-radius:8px}
@media (max-width:760px){#bar{padding:8px 10px}.win{min-width:0;width:calc(100vw - 16px)}.win label{grid-template-columns:1fr;gap:4px}#dash{padding:12px}.health{grid-template-columns:1fr;padding:16px 18px}}
@media (prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}}

/* Werte im Kartensymbol */
.n .vals{width:150px;margin:3px 0 0 -33px;display:flex;flex-wrap:wrap;justify-content:center;gap:2px 3px;pointer-events:none}
.vc{padding:0 5px;border-radius:5px;border:1px solid var(--line);background:var(--lblbg);color:var(--ink);font-size:10.5px;line-height:15px;white-space:nowrap}
.vc.w{color:var(--warn);border-color:var(--warn)}.vc.b{color:var(--bad);border-color:var(--bad);font-weight:600}
.vm{display:flex;gap:8px;align-items:center;padding:6px 14px;cursor:pointer;white-space:nowrap}.vm:hover{background:var(--surface2)}.vm-h{padding:4px 14px 8px;max-width:250px;font-size:12px;color:var(--muted);white-space:normal}
/* Gruppen / Auswahllisten */
.pick{max-height:26vh;overflow:auto;border:1px solid var(--line);border-radius:8px;padding:4px 8px}
.win label.chk{display:flex;grid-template-columns:none;gap:8px;align-items:center;padding:2px 0;cursor:pointer}
.tb{width:100%;border-collapse:collapse}.tb th,.tb td{padding:6px 8px;border-bottom:1px solid var(--line2);text-align:left;vertical-align:top}.tb th{font-size:12px;color:var(--muted);font-weight:600}
/* IP-Verwaltung */
#ipam{display:none;flex:1;overflow:auto;padding:22px 26px;background:var(--bg)}
.ip-head{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:16px}.ip-head h2{margin:0 8px 0 0;font-size:22px;font-weight:650}
.ip-cols{display:grid;grid-template-columns:minmax(230px,310px) minmax(0,1fr);gap:16px;align-items:start}
@media (max-width:900px){.ip-cols{grid-template-columns:1fr}#ipam{padding:12px}}
.ip-list{display:grid;gap:8px}
.sn{padding:10px 12px;border:1px solid var(--line);border-radius:10px;background:var(--surface);cursor:pointer}.sn:hover{border-color:var(--unk)}.sn.on{border-color:var(--accent);box-shadow:0 0 0 1px var(--accent)}
.sn b{display:block}.sn .m{font-size:12px;color:var(--muted)}
.ubar{height:6px;border-radius:3px;background:var(--surface2);overflow:hidden;margin:6px 0 3px}.ubar i{display:block;height:100%;background:var(--accent)}.ubar.w i{background:var(--warn)}.ubar.b i{background:var(--bad)}
.ip-main{border:1px solid var(--line);border-radius:12px;background:var(--surface);padding:16px 18px;min-width:0}
.ip-t{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}.ip-t h3{margin:0;font-size:18px}.ip-act{display:flex;gap:6px;flex-wrap:wrap;align-items:flex-start}
.mono{font-family:ui-monospace,Consolas,monospace;font-size:.92em;color:var(--muted)}
.ip-stats{display:flex;gap:6px 14px;flex-wrap:wrap;margin:12px 0 4px;font-size:12.5px}.ip-stats span{display:inline-flex;align-items:center;gap:6px}
.ip-stats i,.ic2.sw{display:inline-block;width:12px;height:12px;border-radius:4px;border:1px solid var(--line)}
.ip-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(40px,1fr));gap:4px;margin-top:10px}
.ic2{height:28px;display:grid;place-items:center;border-radius:6px;font-size:11px;border:1px solid var(--line);background:var(--surface2);color:var(--muted);cursor:pointer;position:relative;user-select:none}
.ic2:hover{border-color:var(--accent);color:var(--ink)}
.ic2.used{background:var(--accent-soft);border-color:var(--accent);color:var(--ink)}
.ic2.reserved{background:var(--warn-soft);border-color:var(--warn);color:var(--ink)}
.ic2.dhcp{background:var(--line2);border-color:var(--unk);color:var(--ink)}
.ic2.dev{background:var(--ok-soft);border-color:var(--ok);color:var(--ink);font-weight:600}
.ic2.gw,.ic2.net{background:var(--surface);border-style:dashed;color:var(--ink);cursor:default}
.ic2.unk{background:var(--bad-soft);border-color:var(--bad);color:var(--bad)}
.ic2.al::after{content:"";position:absolute;right:2px;top:2px;width:6px;height:6px;border-radius:50%;background:var(--ok)}
.ip-filter{display:flex;gap:8px;align-items:center;margin-top:12px;flex-wrap:wrap}.ip-filter input{flex:1;min-width:160px}
.ip-tbl{overflow:auto;margin-top:10px}.ip-tbl tr.r{cursor:pointer}.ip-tbl tr.r:hover td{background:var(--surface2)}

/* Verbindungen: Beschriftung mit Bandbreite / WLAN-Signal */
.lk.wifi.ok{stroke-dasharray:1 8}
.lk-hit{stroke:transparent;stroke-width:16;fill:none;pointer-events:stroke;cursor:pointer}
.ll{cursor:pointer;pointer-events:all}.ll rect{fill:var(--lblbg);stroke:var(--line);stroke-width:1}.ll:hover rect{stroke:var(--accent)}
.ll text{font-size:10.5px;fill:var(--ink)}.ll text.w{fill:var(--warn)}.ll text.b{fill:var(--bad);font-weight:600}.ll text.m{fill:var(--muted)}

/* Benutzermenü (Einstellungen), Marke, Bilder */
.brand img.blogo{height:28px;max-width:150px;object-fit:contain}
#me{display:inline-flex;align-items:center;gap:6px}
#me .meb{display:inline-flex;align-items:center;gap:9px;padding:3px 8px 3px 4px;border-radius:10px;border:1px solid transparent;background:none;color:inherit;cursor:pointer;font:inherit}
#me .meb:hover,#me .meb[aria-expanded=true]{background:var(--surface2);border-color:var(--line)}
#me .meb svg.cv{width:14px;height:14px;fill:none;stroke:var(--muted);stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.n .ic img.dimg{width:36px;height:36px;object-fit:contain;border-radius:6px}.n.down .ic img.dimg{opacity:.65}
.imgpick{display:flex;flex-wrap:wrap;gap:6px;max-height:150px;overflow:auto;padding:2px}
.imgpick .it{width:52px;height:52px;display:grid;place-items:center;border:1.5px solid var(--line);border-radius:10px;background:var(--surface);cursor:pointer;position:relative}
.imgpick .it:hover{border-color:var(--unk)}.imgpick .it.on{border-color:var(--accent);box-shadow:0 0 0 2px var(--accent-soft)}
.imgpick .it img{width:38px;height:38px;object-fit:contain}.imgpick .it svg{width:26px;height:26px;fill:none;stroke:currentColor;stroke-width:1.6}
.imgpick .it small{position:absolute;bottom:-1px;left:0;right:0;text-align:center;font-size:9px;color:var(--muted);background:var(--surface);border-radius:0 0 9px 9px}
.igrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px;max-height:46vh;overflow:auto}
.ig{border:1px solid var(--line);border-radius:10px;padding:8px;display:grid;gap:6px;background:var(--surface)}
.ig .th{height:70px;display:grid;place-items:center;background:var(--surface2);border-radius:8px}.ig .th img{max-width:90%;max-height:62px;object-fit:contain}
.ig input{width:100%}
.blogo-prev{display:grid;place-items:center;min-height:70px;border:1px dashed var(--line);border-radius:10px;background:var(--surface2);padding:8px}.blogo-prev img{max-height:56px;max-width:100%;object-fit:contain}
.sn.add{border-style:dashed;text-align:center;color:var(--muted)}.sn.add:hover{color:var(--ink);border-color:var(--accent)}

/* Touch (Android-App, Tablet, Handy) */
#map .n{touch-action:none;-webkit-user-select:none;user-select:none;-webkit-touch-callout:none}
@media (pointer:coarse){#bar button,#bar a.out,.win button,.win .row button{min-height:38px}.win input,.win select{min-height:38px}.imgpick .it{width:58px;height:58px}#menu div{padding:11px 16px}.ic2{height:34px}}
@media (max-width:560px){#bar{gap:4px;padding:6px 8px}#bar button{padding:6px 9px}#me .un small{display:none}#me .meb{gap:6px}.brand span{max-width:34vw;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}#crumb{order:20;flex:1 0 100%;margin:2px 0 0;overflow-x:auto;padding-bottom:2px}.ip-t{display:grid}.ip-act{width:100%}}
</style>
</head><body>
<header id="bar"><div class="brand" id="brand"><?php if($B['logo']){ ?><img class="blogo" src="<?=$h($B['logo'])?>" alt=""><?php } else { ?><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="5" r="2.4"/><circle cx="5" cy="18" r="2.4"/><circle cx="19" cy="18" r="2.4"/><path d="M12 7.4 6.2 16M12 7.4 17.8 16M7.4 18h9.2"/></svg><?php } ?><span id="bname"><?=$h($B['name'])?></span></div><div class="seg"><button id="vmap" class="on" onclick="view('map')"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 4 3 6.5v13L9 17l6 3 6-2.5v-13L15 7z"/><path d="M9 4v13M15 7v13"/></svg>Karte</button><button id="vdash" onclick="view('dash')"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>Dashboard</button><button id="vipam" onclick="view('ipam')"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><path d="M14 17.5h7M17.5 14v7"/></svg>IP-Verwaltung</button></div><button onclick="mapMenu(event)" title="Karte wechseln"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 9 5-9 5-9-5z"/><path d="m3 13 9 5 9-5"/></svg>Karten<svg class="i only" style="margin-left:4px;width:14px;height:14px" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></button><span id="crumb"></span><button id="valsb" onclick="valsMenu(event)" title="Welche Werte im Kartensymbol angezeigt werden"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19V9M10 19V5M16 19v-7M22 19H2"/></svg>Werte</button><span class="sp"></span><button class="adm" onclick="editDev()"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Gerät hinzufügen</button><button onclick="events()"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15z"/><path d="M10 21h4"/></svg>Ereignisse</button><button class="adm" onclick="discover()"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/></svg>Netzwerksuche</button><span id="stat"></span><button id="themeb" class="ghost" onclick="toggleTheme()" aria-label="Zwischen hellem und dunklem Design wechseln" title="Hell / Dunkel"><svg class="i only ic-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/></svg><svg class="i only ic-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 3v2M12 19v2M3 12h2M19 12h2M5.6 5.6 7 7M17 17l1.4 1.4M5.6 18.4 7 17M17 7l1.4-1.4"/></svg></button><span id="me"></span><a class="out" href="logout.php" title="Abmelden" aria-label="Abmelden"><svg class="i only" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg></a></header>
<div id="map"><div id="canvas"><div id="bgimg"></div><svg id="lines"></svg></div></div>
<div id="dash"></div><div id="ipam"></div><div id="tip"></div><div id="menu"></div><div id="wins"></div>
<script>
const SV=p=>`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${p}</svg>`;
const ICONS={router:SV('<rect x="3" y="13" width="18" height="7" rx="2"/><path d="M7 16.5h.01M11 16.5h.01M8 13V9.5M16 13V9.5M9 6a4.2 4.2 0 0 1 6 0"/>'),
 switch:SV('<rect x="2.5" y="8" width="19" height="8" rx="2"/><path d="M6.5 12h.01M10 12h.01M13.5 12h.01M17 12h.01"/>'),
 server:SV('<rect x="3" y="3.5" width="18" height="7" rx="2"/><rect x="3" y="13.5" width="18" height="7" rx="2"/><path d="M7 7h.01M7 17h.01"/>'),
 ap:SV('<path d="M2.5 9a13 13 0 0 1 19 0M5.5 12.5a8.6 8.6 0 0 1 13 0M8.8 16a4.2 4.2 0 0 1 6.4 0"/><circle cx="12" cy="19.5" r="1"/>'),
 pc:SV('<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>'),
 generic:SV('<circle cx="12" cy="12" r="3"/><circle cx="12" cy="12" r="8.5"/>')};
const TYPES={router:'Router',switch:'Switch',server:'Server',ap:'Access Point',pc:'PC / Client',generic:'Sonstiges'};
const FOLDER=SV('<path d="M3 7.5A2.5 2.5 0 0 1 5.5 5H9l2 2.5h7.5A2.5 2.5 0 0 1 21 10v7.5a2.5 2.5 0 0 1-2.5 2.5h-13A2.5 2.5 0 0 1 3 17.5z"/>');
let S={devices:[],links:[],scripts:[],settings:{features:{},custom:[]}},drag=null,linkFrom=null,tipT=null,tipI=null,sel=null;
const $=s=>document.querySelector(s),esc=s=>String(s??'').replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
async function api(a,d){const r=await fetch('api.php?a='+a,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(d||{})});if(r.status==401)location='login.php';if(r.status==403)alert('Keine Berechtigung');return r.json()}
const bps=v=>v>=1e9?(v/1e9).toFixed(2)+' Gbps':v>=1e6?(v/1e6).toFixed(2)+' Mbps':v>=1e3?(v/1e3).toFixed(1)+' kbps':Math.round(v)+' bps';
async function load(){if(drag)return;const r=await api('list');Object.assign(S,r);L=S.me.level;if(!(S.maps||[]).some(m=>m.id==M))M=((S.maps||[]).find(m=>m.parent_id==0)||{id:0}).id;userbar();badge();render();if(V=='dash')dashboard();
 const up=S.devices.filter(d=>d.status==1).length;$('#stat').textContent=up+' von '+S.devices.length+' online';$('#stat').dataset.s=up<S.devices.length?'bad':'ok'}
function render(){const c=$('#canvas');c.querySelectorAll('.n').forEach(e=>e.remove());
 S.devices.filter(d=>d.map_id==M).forEach(d=>{const e=document.createElement('div');e.className='n '+(d.status==1?'up':'down')+(d.trap>0||d.breach>0?' warn':'')+(sel==d.id?' sel':'');e.dataset.id=d.id;e.style.left=d.x+'px';e.style.top=d.y+'px';
  e.innerHTML=`<div class="ic">${devIcon(d)}</div><div class="lbl">${esc(d.name)}${d.alert_off==1?' 🔕':''}${(S.ackdev||[]).includes(d.id)?' ✔':''}</div>${valsHtml(d)}`;
  e.onmousedown=ev=>{if(ev.button)return;hideTip();if(linkFrom){const a=linkFrom;linkFrom=null;if(a!=d.id)linkDlg(null,a,d.id);return}
   sel=d.id;if(L<1)return;drag={d,e,dx:ev.clientX-d.x,dy:ev.clientY-d.y,moved:0}};
  e.onmouseenter=ev=>{if(drag)return;clearTimeout(tipT);tipT=setTimeout(()=>showTip(d,e),350)};e.onmouseleave=hideTip;
  e.oncontextmenu=ev=>{ev.preventDefault();hideTip();sel=d.id;ctx(d,ev.clientX,ev.clientY)};e.ondblclick=()=>L>=2&&editDev(d);c.appendChild(e)});(S.maps||[]).filter(m=>m.parent_id==M).forEach(mapNode);drawLines();crumb();applyBg();hint()}
const SIGC=v=>v>=-67?'':v>=-75?'w':'b';
function linkLabel(l,a,b){ // Beschriftung der Linie: Bandbreite des gewählten Interfaces, bei WLAN zusätzlich die Signalstärke
  const rows=[],tip=[],sd=[['a',a],['b',b]].map(([k,d])=>({d,i:l['if'+k]})).filter(x=>x.i);
  const util=i=>i.speed>0?Math.max(i.in,i.out)/i.speed:0;
  sd.forEach(x=>tip.push(`${x.d.name} · ${x.i.name}: ↓ ${bps(x.i.in)}  ↑ ${bps(x.i.out)}`+(x.i.speed>0?` (Auslastung ${Math.round(util(x.i)*100)} % von ${bps(x.i.speed)})`:'')+(x.i.age>900?' – veraltet':'')));
  const f=sd.find(x=>x.i.age<=900);
  if(f){const u=util(f.i);rows.push({t:`${f.i.name}  ↓ ${bps(f.i.in)}  ↑ ${bps(f.i.out)}`,c:u>=.9?'b':u>=.75?'w':''})}
  if(l.kind=='wifi'){
    if(l.sig){const g=l.sig;rows.push({t:`📶 ${Math.round(g.v)} dBm`+(g.clients>1?` · Ø ${g.clients} Clients`:''),c:SIGC(g.v)});
      tip.push(`WLAN: Signal ${Math.round(g.v)} dBm`+(g.noise!=null?`, Rauschen ${Math.round(g.noise)} dBm (SNR ${Math.round(g.v-g.noise)} dB)`:'')+(g.ccq!=null?`, CCQ ${Math.round(g.ccq)} %`:'')+(g.clients>1?`, ${g.clients} Clients (Mittelwert)`:'')+` – Quelle: ${g.src}`)}
    else if(l.a_if||l.b_if||l.sig_oid){rows.push({t:'📶 –',c:'m'});tip.push('WLAN: kein Signalwert vom Gerät (Interface bzw. OID prüfen)')}}
  return{rows,tip}}
function drawLines(){$('#lines').innerHTML=S.links.map(l=>{const a=S.devices.find(d=>d.id==l.a),b=S.devices.find(d=>d.id==l.b);
 if(!(a&&b&&a.map_id==M&&b.map_id==M))return '';
 const x1=a.x+42,y1=a.y+22,x2=b.x+42,y2=b.y+22,up=a.status==1&&b.status==1,P=`x1="${x1}" y1="${y1}" x2="${x2}" y2="${y2}"`;
 let h=`<line class="lk ${l.kind=='wifi'?'wifi ':''}${up?'ok':'bad'}" ${P}/><line class="lk-hit" data-l="${l.id}" ${P}/>`;
 if(up){const{rows,tip}=linkLabel(l,a,b);if(rows.length){const w=Math.max(...rows.map(r=>[...r.t].length))*6.1+14,hh=rows.length*14+6;
  h+=`<g class="ll" data-l="${l.id}" transform="translate(${(x1+x2)/2},${(y1+y2)/2})"><title>${esc(tip.join('\n'))}</title><rect x="${-w/2}" y="${-hh/2}" width="${w}" height="${hh}" rx="6"/>${rows.map((r,i)=>`<text class="${r.c}" x="0" y="${-hh/2+14*i+13}" text-anchor="middle">${esc(r.t)}</text>`).join('')}</g>`}}
 return h}).join('');
 $('#lines').querySelectorAll('[data-l]').forEach(e=>e.onclick=ev=>{ev.stopPropagation();const l=S.links.find(x=>x.id==e.dataset.l);if(l)(L>=1?linkDlg(l):linkInfo(l))})}
function linkInfo(l){const a=S.devices.find(d=>d.id==l.a),b=S.devices.find(d=>d.id==l.b);if(!a||!b)return;msg(a.name+' ↔ '+b.name,'<pre>'+esc((linkLabel(l,a,b).tip.join('\n'))||'Keine Messwerte (kein Interface gewählt).')+'</pre>')}
async function linkDlg(l,aId,bId){
 const A=S.devices.find(d=>d.id==(l?l.a:aId)),Bd=S.devices.find(d=>d.id==(l?l.b:bId));if(!A||!Bd)return;
 const x=Object.assign({kind:'cable',a_if:'',b_if:'',sig_oid:'',sig_side:'auto'},l||{}),both=A.snmp&&Bd.snmp;
 const side=(s,d)=>d.snmp?`<label>Interface an ${esc(d.name)}<select data-if="${s}"><option value="">Lade …</option></select></label><div class="muted" data-ifm="${s}"></div>`:`<div class="muted">${esc(d.name)}: SNMP nicht aktiviert – keine Interface-Auswahl möglich.</div>`;
 const w=win(l?'Verbindung bearbeiten':'Neue Verbindung',`<div style="font-size:15px"><b>${esc(A.name)}</b> ↔ <b>${esc(Bd.name)}</b></div>
  <label>Art<select data-k="kind"><option value="cable">Kabel (Ethernet / Glasfaser)</option><option value="wifi">WLAN (Funkstrecke)</option></select></label>
  ${(A.snmp||Bd.snmp)?'<div class="muted">Mit gewähltem Interface zeigt NetMon die Bandbreite auf der Linie.</div>':'<div class="muted">Keines der beiden Geräte hat SNMP aktiviert. Ohne SNMP kann keine Bandbreite angezeigt werden.</div>'}
  ${side('a',A)}${side('b',Bd)}
  <div id="wl"><b>WLAN-Signalstärke</b><div class="muted" style="margin:0">Wird bei MikroTik- und Ubiquiti-Geräten automatisch gelesen (Interface muss gewählt sein). Für andere Hersteller kann eine OID angegeben werden.</div>
   ${both?`<label>Signal lesen von<select data-k="sig_side"><option value="auto">Automatisch</option><option value="a">${esc(A.name)}</option><option value="b">${esc(Bd.name)}</option></select></label>`:''}
   <label>Eigene Signal-OID<input data-k="sig_oid" placeholder="optional, z. B. 1.3.6.1.4.1.14988.1.1.1.1.1.4.2"></label></div>`,
  [['Abbrechen',w=>w.remove()],...(l?[['Löschen',async w=>{if(!confirm('Verbindung '+A.name+' ↔ '+Bd.name+' löschen?'))return;await api('link_del',{id:l.id});w.remove();load()}]]:[]),
   ['Speichern',async w=>{const o={id:l?l.id:undefined,a:A.id,b:Bd.id};w.querySelectorAll('[data-k]').forEach(i=>o[i.dataset.k]=i.value);w.querySelectorAll('[data-if]').forEach(i=>o[i.dataset.if+'_if']=i.value);
    const r=await api('link',o);if(r.err)return alert(r.err);w.remove();load()}]]);
 const kind=w.querySelector('[data-k="kind"]');kind.value=x.kind;w.querySelector('[data-k="sig_oid"]').value=x.sig_oid||'';const ss=w.querySelector('[data-k="sig_side"]');if(ss)ss.value=x.sig_side||'auto';
 const fill=async(s,d)=>{const sel=w.querySelector(`[data-if="${s}"]`);if(!sel)return;const m=w.querySelector(`[data-ifm="${s}"]`),cur=sel.options.length>1?sel.value:x[s+'_if'];
  const r=await api('ifaces',{id:d.id}),rows=r.ifaces||[],wifi=kind.value=='wifi';
  const lab=i=>(i.itype==71?'📶 ':'')+i.name+(i.speed>0?' · '+bps(i.speed):'');
  const srt=[...rows].sort((p,q)=>wifi?((q.itype==71)-(p.itype==71))||p.idx-q.idx:p.idx-q.idx);
  sel.innerHTML='<option value="">— kein Interface —</option>'+srt.map(i=>`<option value="${esc(i.name)}">${esc(lab(i))}</option>`).join('')+(cur&&!rows.some(i=>i.name==cur)?`<option value="${esc(cur)}">${esc(cur)} (nicht gefunden)</option>`:'');
  sel.value=cur||'';if(!sel.value&&!cur&&wifi){const wl=rows.filter(i=>i.itype==71);if(wl.length==1)sel.value=wl[0].name}
  m.innerHTML=rows.length?'':'Noch keine Interface-Daten vom Gerät. <button type="button" data-poll="'+s+'">Jetzt abfragen</button>';
  const pb=m.querySelector('[data-poll]');if(pb)pb.onclick=async()=>{pb.disabled=true;pb.textContent='Frage ab …';await api('poll',{id:d.id});fill(s,d)}};
 const upd=()=>{w.querySelector('#wl').style.display=kind.value=='wifi'?'':'none'};
 kind.onchange=()=>{upd();fill('a',A);fill('b',Bd)};upd();fill('a',A);fill('b',Bd)}
addEventListener('mousemove',ev=>{if(!drag)return;const m=$('#map'),x=Math.max(0,Math.round((ev.clientX-drag.dx)/10)*10),y=Math.max(0,Math.round((ev.clientY-drag.dy)/10)*10);
 if(x!=drag.d.x||y!=drag.d.y)drag.moved=1;drag.d.x=x;drag.d.y=y;drag.e.style.left=x+'px';drag.e.style.top=y+'px';drawLines()});
addEventListener('mouseup',()=>{if(drag){if(drag.moved)api(drag.map?'map_move':'move',{id:drag.d.id,x:drag.d.x,y:drag.d.y});drag=null}});
// ---- Hover-Fenster ----
async function fillTip(d){const i=await api('info',{id:d.id});if(!tipI)return;
 $('#tip').innerHTML=`<div class="th"><b>${esc(i.name)}</b><span class="chip ${i.status?'ok':'bad'}">${i.status?'online':'offline'}</span></div>
 <div class="kv"><span>IP</span><b>${esc(i.ip)}</b><span>${CHKL[i.check]||'Ping'}</span><b>${i.ping!=null?i.ping.toFixed(1)+' ms':'keine Antwort'}</b>${i.detail?`<span></span><b class="muted">${esc(i.detail)}</b>`:''}<span>Software</span><b>${esc(i.version||'–')}</b></div>
 ${i.sensors.length?'<div class="sn">'+i.sensors.map(s=>`<span class="chip${s.bad?' bad':''}">${esc(s.name)} ${s.v} ${esc(s.unit)}${s.bad?' ⚠':''}</span>`).join('')+'</div>':''}
 ${i.ifaces.length?`<table><tr><th>Interface</th><th>↓ RX</th><th>↑ TX</th><th>Last</th></tr>${i.ifaces.map(f=>`<tr class="${f.bad||f.down?'bad':''}"><td>${esc(f.name)}${f.down?' ⛔':f.bad?' ⚠':''}</td><td>${bps(f.in_bps)}</td><td>${bps(f.out_bps)}</td><td>${f.down?'DOWN':f.util!=null?f.util+' %':'–'}</td></tr>`).join('')}</table>`:'<div class="muted">Keine SNMP-Interfacedaten</div>'}`;placeTip()}
let tipPos=[0,0];addEventListener('mousemove',e=>tipPos=[e.clientX,e.clientY]);
function placeTip(){const t=$('#tip');t.style.display='block';const w=t.offsetWidth,h=t.offsetHeight;
 t.style.left=Math.min(tipPos[0]+16,innerWidth-w-8)+'px';t.style.top=Math.min(tipPos[1]+16,innerHeight-h-8)+'px'}
function showTip(d){tipI=d.id;$('#tip').innerHTML='Lade…';placeTip();fillTip(d);clearInterval(tipI2);tipI2=setInterval(()=>tipI&&fillTip(d),2500)}
let tipI2;function hideTip(){clearTimeout(tipT);clearInterval(tipI2);tipI=null;$('#tip').style.display='none'}
// ---- Kontextmenü ----
const FEAT={http:['Im Browser öffnen (HTTP)',d=>window.open('http://'+d.ip)],https:['Im Browser öffnen (HTTPS)',d=>window.open('https://'+d.ip)],
 ssh:['SSH-Link (ssh://)',d=>location='ssh://'+(d.ssh_user?d.ssh_user+'@':'')+d.ip],copy:['IP kopieren',d=>navigator.clipboard.writeText(d.ip)],
 winbox:['Winbox (winbox://)',d=>location='winbox://'+d.ip]};
function ctx(d,x,y){const m=$('#menu'),f=S.settings.features||{};let h=`<div class="hd">${esc(d.name)}</div>`,acts=[];
 const add=(l,fn,cls='')=>{acts.push(fn);h+=`<div class="${cls}" data-i="${acts.length-1}">${l}</div>`};
 if(L>=1)add('Jetzt abfragen',()=>api('poll',{id:d.id}).then(load));
 add('Ping / Prüfung',async()=>{const i=await api('info',{id:d.id});msg((CHKL[i.check]||'Ping')+' '+d.name,`<pre>${i.ping!=null?i.ping.toFixed(1)+' ms':'Zeitüberschreitung'}${i.detail?'\n'+esc(i.detail):''}</pre>`)});
 add('Verlauf …',()=>history(d));add('Sensoren …',()=>sensors(d));
 if(S.scripts.length){h+=`<div class="sub">Skript ausführen<div class="sm">`;S.scripts.forEach(s=>add(esc(s.name),()=>runScript(d,s)));h+='</div></div>'}
 if(L>=1){h+='<hr>';add('Verbinden mit …',()=>{linkFrom=d.id});add('Verbindungen lösen',()=>api('unlink',{id:d.id}).then(load))}
 const ex=Object.keys(FEAT).filter(k=>f[k]),cu=S.settings.custom||[];
 if(ex.length||cu.length){h+='<hr>';ex.forEach(k=>add(FEAT[k][0],()=>FEAT[k][1](d)));cu.forEach(c=>add(esc(c.label),()=>window.open(c.url.replace(/\{ip\}/g,d.ip).replace(/\{name\}/g,encodeURIComponent(d.name)))))}
 if(L>=2){h+='<hr>';add(d.alert_off==1?'Alarme aktivieren':'Alarme stummschalten',()=>api('alert_toggle',{id:d.id}).then(load));add('Bearbeiten …',()=>editDev(d));add('Auf Karte verschieben …',()=>moveDevDlg(d));add('Löschen',()=>confirm('Gerät löschen?')&&api('delete',{id:d.id}).then(load))}
 m.innerHTML=h;m.style.display='block';m.style.left=Math.min(x,innerWidth-m.offsetWidth-8)+'px';m.style.top=Math.min(y,innerHeight-m.offsetHeight-8)+'px';
 m.querySelectorAll('[data-i]').forEach(e=>e.onclick=()=>{m.style.display='none';acts[e.dataset.i]()})}
addEventListener('click',e=>{if(!e.target.closest('#menu'))$('#menu').style.display='none'});
$('#map').oncontextmenu=e=>{if(e.target.closest('.n'))return;e.preventDefault();$('#menu').style.display='none';if(L<2)return;
 const r=$('#canvas').getBoundingClientRect(),x=Math.round((e.clientX-r.left)/10)*10,y=Math.round((e.clientY-r.top)/10)*10,cur=S.maps.find(m=>m.id==M);
 popup([['Gerät hier hinzufügen …',()=>editDev(null,x,y)],['Neue Untermap hier …',()=>mapDlg(null,x,y)],'-',['Diese Karte umbenennen/verschieben …',()=>mapDlg(cur)],['Hintergrundbild der Karte …',()=>bgDlg(cur)],...(M!=1?[['Diese Karte löschen …',()=>delMap(cur)]]:[])],e.clientX,e.clientY)};
$('#map').onmousedown=e=>{if(!e.target.closest('.n')){sel=null;linkFrom=null}};
// ---- Fenster ----
function win(title,body,btns=[]){const w=document.createElement('div');w.className='win';
 w.setAttribute('role','dialog');w.setAttribute('aria-label',title);
 w.innerHTML=`<h3><span>${esc(title)}</span><a href="#" aria-label="Schließen">✕</a></h3><div class="b">${body}</div><div class="ft"></div>`;
 w.querySelector('h3 a').onclick=e=>{e.preventDefault();w.remove()};const ft=w.querySelector('.ft');
 btns.forEach(([t,fn])=>{const b=document.createElement('button');b.textContent=t;b.className=/^(Abbrechen|Schließen)/.test(t)?'ghost':/(entfernen|Löschen)/.test(t)?'danger':'';b.onclick=()=>fn(w);ft.appendChild(b)});
 let pb=[...ft.children].filter(b=>!b.className).pop();if(!pb&&ft.children.length==1)pb=ft.firstChild;if(pb){pb.classList.remove('ghost');pb.classList.add('primary')}$('#wins').appendChild(w);return w}
const msg=(t,b)=>win(t,b,[['Schließen',w=>w.remove()]]);
async function runScript(d,s){const w=msg(s.name+' @ '+d.name,'<pre>Läuft …</pre>');const r=await api('run',{id:d.id,script:s.id});w.querySelector('pre').textContent=r.output||'(keine Ausgabe)'}
const CHK={auto:'Automatisch (Ping, SNMP als Ergänzung)',ping:'Ping (ICMP, 3 Pakete)',tcp:'TCP-Port',http:'HTTP-Webseite',https:'HTTPS-Webseite',dns:'DNS-Server',snmp:'Nur SNMP'};
const CHKL={auto:'Ping',ping:'Ping',tcp:'TCP-Port',http:'HTTP',https:'HTTPS',dns:'DNS',snmp:'SNMP'};
const CHKH={auto:'Ping; antwortet nur SNMP, gilt das Gerät trotzdem als online.',ping:'Online, wenn mindestens 1 von 3 ICMP-Paketen beantwortet wird. SNMP-Daten werden zusätzlich gelesen, wenn eine Community eingetragen ist (sie ändert den Status nicht).',
 tcp:'Online, wenn der TCP-Port eine Verbindung annimmt (z. B. 22 SSH, 443, 3389, 8291 Winbox). Gut für Server, die kein Ping beantworten.',http:'Online bei Antwort 200–399. Optional: Seite muss einen Suchtext enthalten.',https:'Wie HTTP, Zertifikat wird nicht geprüft (selbstsignierte Zertifikate sind erlaubt); Ablaufdatum wird angezeigt.',
 dns:'Schickt eine DNS-Anfrage direkt an das Gerät (Router/DNS-Server). Online, wenn es den Namen auflöst.',snmp:'Online, wenn das Gerät auf SNMP (sysDescr) antwortet. Community muss eingetragen sein.'};
const SQ={cpu:['CPU-Last','Durchschnitt aller Kerne in %'],mem:['RAM','Auslastung in % (Linux: ohne Cache)'],swap:['Swap / virtueller Speicher','Auslastung in %'],disk:['Festplatten / Partitionen','Belegung je Laufwerk in % (max. 8, ohne tmpfs/Pseudo-Laufwerke)'],load:['Load Average','1 / 5 / 15 Minuten (Linux, net-snmp)'],procs:['Prozesse','Anzahl laufender Prozesse'],uptime:['Betriebszeit','Laufzeit seit Neustart in Tagen'],temp:['Temperaturen','MikroTik, ENTITY-MIB, lm-sensors']};
function editDev(d,px,py){const x=Object.assign({name:'',ip:'',type:'router',image_id:0,snmp_ver:'2c',community:'public',ssh_user:'',ssh_port:22,chk:'auto',chk_port:'',chk_path:'',chk_expect:''},d||{});if(!x.chk_port)x.chk_port='';
 const f=(k,l,t='text')=>`<label>${l}<input data-k="${k}" type="${t}" value="${esc(x[k])}"></label>`;
 const sel0=(d?String(d.snmp_checks??'cpu,mem,temp'):'cpu,mem,disk,temp').split(',').filter(Boolean);
 const qb=`<b>SNMP-Standardabfragen</b><div class="muted" style="margin:0">Welche Werte soll NetMon per SNMP lesen? Sie erscheinen als Sensoren (Hover-Fenster, Rechtsklick → Sensoren) und können mit Schwellwerten überwacht werden. Nicht gewählte Abfragen werden nicht ausgeführt.</div>
  <div class="qg">${Object.entries(SQ).map(([k,[n,h]])=>`<label title="${esc(h)}"><input type="checkbox" data-q="${k}" ${sel0.includes(k)?'checked':''}>${n}</label>`).join('')}</div>
  <div class="row"><button type="button" id="qall">Alle</button><button type="button" id="qnone">Keine</button><button type="button" id="qdef">Standard</button><button type="button" id="qtest">Abfragen testen</button></div><div id="snmpres"></div>`;
 const w=win(d?'Gerät bearbeiten':'Neues Gerät',f('name','Name')+f('ip','IP / Host')+
 `<label>Typ<select data-k="type">${Object.keys(ICONS).map(t=>`<option value="${t}" ${t==x.type?'selected':''}>${TYPES[t]}</option>`).join('')}</select></label>
  <b>Symbol / Bild</b><div class="imgpick" id="ipick"></div><input type="hidden" data-k="image_id" value="${esc(x.image_id||0)}"><div class="muted" style="margin:-2px 0 6px">Eigene Bilder fügst du unter <a href="#" id="ipm">Einstellungen → Geräte-Bilder</a> hinzu.</div>
  <label>Prüfart (Ist das Gerät aktiv?)<select data-k="chk">${Object.keys(CHK).map(t=>`<option value="${t}" ${t==x.chk?'selected':''}>${CHK[t]}</option>`).join('')}</select></label>
  <div class="muted" id="chkh" style="margin:-2px 0 6px"></div>
  <div id="chkx"><label id="lpo">Port<input data-k="chk_port" type="number" min="1" max="65535" value="${esc(x.chk_port)}"></label><label id="lpa">Pfad<input data-k="chk_path" type="text" value="${esc(x.chk_path)}"></label><label id="lex">Muss enthalten (optional)<input data-k="chk_expect" type="text" value="${esc(x.chk_expect)}"></label></div>
  <div id="chkres" style="margin:0 0 8px;min-height:1.2em"></div>
  <label>SNMP-Version<select data-k="snmp_ver">${['1','2c'].map(t=>`<option ${t==x.snmp_ver?'selected':''}>${t}</option>`).join('')}</select></label>`+
 f('community','SNMP-Community (leer = kein SNMP)')+qb+f('ssh_user','SSH-Benutzer')+f('ssh_pass','SSH-Passwort'+(d?' (leer = unverändert)':''),'password')+f('ssh_port','SSH-Port','number')+`<label>Karte<select data-k="map_id">${mapOpts(d?d.map_id:M)}</select></label>`,
 [['Abbrechen',w=>w.remove()],['Prüfung testen',async w=>{const o={};w.querySelectorAll('[data-k]').forEach(i=>o[i.dataset.k]=i.value);const r=w.querySelector('#chkres');r.textContent='Prüfe …';
   const a=await api('check',o);r.innerHTML=a.err?`<span class="chip bad">${esc(a.err)}</span>`:`<span class="chip ${a.up?'ok':'bad'}">${a.up?'✔ aktiv':'✖ nicht erreichbar'}</span> ${a.ms!=null?esc(a.ms)+' ms · ':''}${esc(a.detail||'')}`}],
  ['Speichern',async w=>{const o={id:d?.id,x:px??(60+Math.random()*300|0),y:py??(60+Math.random()*200|0)};
  w.querySelectorAll('[data-k]').forEach(i=>o[i.dataset.k]=i.value);o.snmp_checks=[...w.querySelectorAll('[data-q]')].filter(i=>i.checked).map(i=>i.dataset.q);await api('save',o);w.remove();load()}]]);
 const sel=w.querySelector('[data-k="chk"]'),lab=(id,t,ph)=>{const l=w.querySelector('#'+id);l.firstChild.textContent=t;l.querySelector('input').placeholder=ph||''};
 const upd=()=>{const m=sel.value;w.querySelector('#chkh').textContent=CHKH[m]||'';
  w.querySelector('#chkx').style.display=['tcp','http','https','dns'].includes(m)?'':'none';
  const show=(id,on)=>w.querySelector('#'+id).style.display=on?'':'none';
  show('lpa',['http','https','dns'].includes(m));show('lex',['http','https'].includes(m));
  lab('lpo',m=='tcp'?'Port (Pflicht)':'Port (leer = Standard)',m=='http'?'80':m=='https'?'443':m=='dns'?'53':'22');
  lab('lpa',m=='dns'?'Abzufragender Name':'Pfad',m=='dns'?'example.com':'/');
  w.querySelector('#chkres').textContent=''};
 sel.onchange=upd;upd();
 const pk=w.querySelector('#ipick'),hid=w.querySelector('[data-k="image_id"]'),tsel=w.querySelector('[data-k="type"]');
 const drawPick=async()=>{const r=await api('images'),I=r.images||[];
  pk.innerHTML=`<div class="it ${+hid.value?'':'on'}" data-id="0" title="Standard-Symbol des Gerätetyps"><span class="ti">${ICONS[tsel.value]||ICONS.generic}</span><small>Standard</small></div>`+I.map(i=>`<div class="it ${+hid.value==i.id?'on':''}" data-id="${i.id}" title="${esc(i.name)}"><img src="asset.php?i=${i.id}&v=${i.ver}" alt="${esc(i.name)}"></div>`).join('')+(I.length?'':'<span class="muted" style="align-self:center;margin-left:8px">Noch keine eigenen Bilder.</span>');
  pk.querySelectorAll('.it').forEach(t=>t.onclick=()=>{hid.value=t.dataset.id;pk.querySelectorAll('.it').forEach(o=>o.classList.toggle('on',o===t))})};
 pk._refresh=drawPick;tsel.addEventListener('change',()=>{const t=pk.querySelector('.it[data-id="0"] .ti');if(t)t.innerHTML=ICONS[tsel.value]||ICONS.generic});
 w.querySelector('#ipm').onclick=e=>{e.preventDefault();imagesMgr()};drawPick();
 const qs=()=>[...w.querySelectorAll('[data-q]')];
 w.querySelector('#qall').onclick=()=>qs().forEach(i=>i.checked=true);
 w.querySelector('#qnone').onclick=()=>qs().forEach(i=>i.checked=false);
 w.querySelector('#qdef').onclick=()=>qs().forEach(i=>i.checked=['cpu','mem','disk','temp'].includes(i.dataset.q));
 w.querySelector('#qtest').onclick=async()=>{const o={};w.querySelectorAll('[data-k]').forEach(i=>o[i.dataset.k]=i.value);o.snmp_checks=qs().filter(i=>i.checked).map(i=>i.dataset.q);
  const r=w.querySelector('#snmpres');r.textContent='Frage Gerät ab …';const a=await api('snmpprobe',o);
  r.innerHTML=a.err?`<span class="chip bad">${esc(a.err)}</span>`:`<div class="muted">${esc(a.descr)}</div>`+(a.rows.length?`<table>${a.rows.map(x=>`<tr><td>${esc(x.name)}</td><td><b>${esc(x.v)} ${esc(x.unit)}</b></td></tr>`).join('')}</table>`:'<span class="chip bad">Das Gerät antwortet, liefert aber keine Werte für die gewählten Abfragen</span>')}}
function settings(){const f=S.settings.features||{};let cu=[...(S.settings.custom||[])],sc=S.scripts;
 const w=win('Einstellungen – Allgemein',`<b>Zusätzliche Features im Kontextmenü</b>${Object.keys(FEAT).map(k=>`<label style="grid-template-columns:20px 1fr"><input type="checkbox" data-f="${k}" ${f[k]?'checked':''}>${FEAT[k][0]}</label>`).join('')}
 <b>Eigene Menüeinträge</b> <small>URL-Platzhalter: {ip} {name}</small><div id="cu"></div><button id="cua">+ Eintrag</button>
 <b>Skripte (per SSH auf dem Gerät)</b><div id="sc"></div><button id="sca">+ Skript</button>
 <b>System</b><label>Abfrageintervall (s)<input id="pi" type="number" value="${S.settings.poll_interval}"></label>`,
 [['Abbrechen',w=>w.remove()],['Speichern',async w=>{const ft={};w.querySelectorAll('[data-f]').forEach(i=>ft[i.dataset.f]=i.checked);
  cu=[...w.querySelectorAll('#cu .row')].map(r=>({label:r.children[0].value,url:r.children[1].value})).filter(c=>c.label&&c.url);
  for(const r of w.querySelectorAll('#sc .row')){const[n,c,id]=[r.children[0].value,r.children[1].value,r.dataset.id];
   if(r.dataset.del&&id)await api('script_delete',{id});else if(n&&c)await api('script_save',{id,name:n,command:c})}
  await api('settings',{features:ft,custom:cu,poll_interval:+w.querySelector('#pi').value});w.remove();load()}]]);
 const row=(a,b,ph1,ph2,id)=>{const r=document.createElement('div');r.className='row';if(id)r.dataset.id=id;
  r.innerHTML=`<input placeholder="${ph1}" value="${esc(a)}"><input placeholder="${ph2}" value="${esc(b)}"><button>✕</button>`;
  r.querySelector('button').onclick=()=>{r.dataset.del=1;r.style.display='none'};return r};
 cu.forEach(c=>w.querySelector('#cu').appendChild(row(c.label,c.url,'Bezeichnung','http://{ip}/pfad')));
 sc.forEach(s=>w.querySelector('#sc').appendChild(row(s.name,s.command,'Name','Befehl, z.B. /system reboot',s.id)));
 w.querySelector('#cua').onclick=()=>w.querySelector('#cu').appendChild(row('','','Bezeichnung','http://{ip}/pfad'));
 w.querySelector('#sca').onclick=()=>w.querySelector('#sc').appendChild(row('','','Name','Befehl'))}
async function history(d,h=1){
 const R=(await api('history',{id:d.id,hours:h})).rows,W=560,H=100;
 const ch=(k,col,l,fmt)=>{const v=R.map(x=>+x[k]||0),mx=Math.max(...v,1),t0=R.length?R[0].ts:0,t1=R.length?R[R.length-1].ts:1;
  const pts=R.map(x=>((x.ts-t0)/Math.max(t1-t0,1)*W).toFixed(1)+','+(H-4-(+x[k]||0)/mx*(H-10)).toFixed(1)).join(' ');
  return `<div>${l} <small>Max: ${fmt(mx)}</small></div><svg viewBox="0 0 ${W} ${H}" width="100%" style="background:#0001;border:1px solid var(--bd)"><polyline fill="none" style="stroke:${col}" stroke-width="1.5" points="${pts}"/></svg>`};
 const b=R.length?ch('ping_ms','var(--accent)','Ping (ms)',v=>v.toFixed(1)+' ms')+ch('in_bps','var(--ok)','Eingehend (Summe aller Interfaces)',bps)+ch('out_bps','var(--warn)','Ausgehend (Summe aller Interfaces)',bps):'Noch keine Messwerte.';
 const w=win('Verlauf – '+d.name,`<div style="width:560px;max-width:100%">${b}</div>`,[['1 h',w=>{w.remove();history(d,1)}],['24 h',w=>{w.remove();history(d,24)}],['7 Tage',w=>{w.remove();history(d,168)}],['Schließen',w=>w.remove()]])}
async function sensors(d){const r=await api('sensors',{id:d.id});
 const spark=h=>{if(!h||h.length<2)return '';const mn=Math.min(...h.map(x=>x.v)),sp=Math.max(Math.max(...h.map(x=>x.v))-mn,1e-9),t0=h[0].ts,t1=h[h.length-1].ts;
  return `<svg viewBox="0 0 120 24" width="120" height="24"><polyline fill="none" style="stroke:var(--accent)" stroke-width="1.5" points="${h.map(x=>((x.ts-t0)/Math.max(t1-t0,1)*120).toFixed(1)+','+(22-(x.v-mn)/sp*20).toFixed(1)).join(' ')}"/></svg>`};
 const fld=(id,l,v='')=>`<label>${l}<input id="${id}" value="${v}"></label>`;
 const w=win('Sensoren – '+d.name,(r.sensors.length?`<table style="border-collapse:collapse">${r.sensors.map(s=>`<tr><td style="padding:2px 12px 2px 0">${esc(s.name)}</td><td style="padding-right:12px"><b${s.bad?' style="color:var(--bad)"':''}>${s.v} ${esc(s.unit)}${s.bad?' ⚠':''}</b></td><td>${spark(r.hist[s.k])}</td><td>${/^x\d+$/.test(s.k)?`<a href="#" data-x="${s.k.slice(1)}">✕</a>`:''}</td></tr>`).join('')}</table>`:'Noch keine Sensordaten (SNMP aktiv? Nach der nächsten Abfrage erneut öffnen).')+
  r.custom.filter(c=>!r.sensors.some(s=>s.k=='x'+c.id)).map(c=>`<div>${esc(c.name)} (wartet auf Wert) <a href="#" data-x="${c.id}">✕</a></div>`).join('')+
  '<b>Eigenen Sensor (OID) hinzufügen</b>'+fld('sn','Name')+fld('so','OID (mit .0 am Ende)')+fld('su','Einheit')+fld('sf','Faktor','1'),
  [...(L>=2?[['Schwellwerte …',w=>{w.remove();thresholds(d.id)}]]:[]),['Schließen',w=>w.remove()],['Hinzufügen',async w=>{const g=i=>w.querySelector('#'+i).value;if(!g('sn')||!g('so'))return;
   await api('csensor_save',{id:d.id,name:g('sn'),oid:g('so'),unit:g('su'),factor:g('sf')});w.remove();msg('Sensor angelegt','Der erste Wert erscheint nach der nächsten Abfrage (max. '+S.settings.poll_interval+' s).')}]]);
 w.querySelectorAll('[data-x]').forEach(a=>a.onclick=async e=>{e.preventDefault();await api('csensor_delete',{id:a.dataset.x});w.remove();sensors(d)})}
function settingsMenu(ev){ev.stopPropagation();const m=$('#menu'),R={viewer:'Betrachter',operator:'Operator',admin:'Administrator'},
 it=[['Anwendung (Name, Logo) …',()=>brandDlg()],['Geräte-Bilder …',()=>imagesMgr()],['Allgemein (Menü, Skripte, Intervall) …',()=>settings()],['Karten verwalten …',()=>mapsMgr()],['Schwellwerte (Sensoren, Interfaces, Ausfall) …',()=>thresholds()],['Alarme (E-Mail, Telegram, WhatsApp) …',()=>alarms()],['Alarm-Empfänger (pro Karte) …',()=>recipients()],['Leitungsgeschwindigkeit …',()=>ifspeeds()],['Gruppen (Karten, Mitglieder) …',()=>groupsMgr()],['Benutzer …',()=>users()],['Audit-Log …',()=>audit()],['Systemprüfung (Ping, SNMP, SSH, Poller) …',()=>syscheck()]],
 pw=['Passwort ändern …',()=>passwd()],app=window.NetMonApp?['-',['App: Server wechseln …',()=>NetMonApp.changeServer()],['App: Seite neu laden',()=>NetMonApp.reload()],['App: Zertifikat-Vertrauen zurücksetzen …',()=>NetMonApp.clearTrust()]]:[],items=[...(L>=2?[...it,'-']:[]),pw,...app];
 m.innerHTML=`<div class="hd">${esc(S.me.name)} · ${R[S.me.role]||''}</div>`+items.map((x,i)=>x==='-'?'<hr>':`<div data-i="${i}">${x[0]}</div>`).join('');const b=ev.currentTarget.getBoundingClientRect();
 m.style.display='block';m.style.left=Math.max(4,Math.min(b.right-m.offsetWidth,innerWidth-m.offsetWidth-8))+'px';m.style.top=(b.bottom+4)+'px';
 m.querySelectorAll('[data-i]').forEach(e=>e.onclick=()=>{m.style.display='none';items[e.dataset.i][1]()})}
async function thresholds(dev=0){const r=await api('th_list');
 const PRE=[['sensor','cpu','',90,5],['sensor','mem','',90,5],['sensor','swap','',80,10],['sensor','disk*','',90,10],['sensor','temp','',80,0],['sensor','ctemp','',80,0],['sensor','ent*','',80,0],['sensor','lm*','',80,0],['if','*','util',80,10],['ifdown','*','watch',0,1]];
 const MET=[['util','Auslastung % (max RX/TX)'],['util_in','Auslastung % RX'],['util_out','Auslastung % TX'],['in_mbit','RX Mbit/s'],['out_mbit','TX Mbit/s']];
 const devSel=id=>`<select title="Gerät"><option value="0">Alle Geräte</option>${S.devices.map(d=>`<option value="${d.id}" ${d.id==id?'selected':''}>${esc(d.name)}</option>`).join('')}</select>`;
 const opSel=o=>`<select title="Bedingung"><option ${o=='>'?'selected':''}>&gt;</option><option ${o=='<'?'selected':''}>&lt;</option></select>`;
 const tail=t=>`<input type="number" min="0" title="Dauer in Minuten" value="${Math.round(t.duration/60)}" style="max-width:55px"><input type="number" min="0" step="any" title="Hysterese" value="${t.hyst}" style="max-width:55px"><input type="checkbox" title="aktiv" style="flex:0" ${+t.enabled?'checked':''}>${t.id?'<button data-del>✕</button>':''}`;
 const rowS=t=>{t=t||{id:'',device_id:dev,sensor_key:'',op:'>',value:'',duration:0,hyst:2,enabled:1};
  return `<div class="row" data-kind="s" data-id="${t.id}">${devSel(t.device_id)}<input list="tk" placeholder="Sensor" value="${esc(t.sensor_key)}" style="max-width:90px">${opSel(t.op)}<input type="number" step="any" placeholder="Wert" value="${t.value}" style="max-width:70px">${tail(t)}</div>`};
 const rowI=t=>{t=t||{id:'',device_id:dev,sensor_key:'*',metric:'util',op:'>',value:'',duration:0,hyst:5,enabled:1};
  return `<div class="row" data-kind="i" data-id="${t.id}">${devSel(t.device_id)}<input placeholder="Interface" value="${esc(t.sensor_key)}" style="max-width:90px"><select title="Messgröße" style="max-width:150px">${MET.map(([v,l])=>`<option value="${v}" ${t.metric==v?'selected':''}>${l}</option>`).join('')}</select>${opSel(t.op)}<input type="number" step="any" placeholder="Wert" value="${t.value}" style="max-width:70px">${tail(t)}</div>`};
 const rowD=t=>{t=t||{id:'',device_id:dev,sensor_key:'',metric:'watch',duration:60,enabled:1};
  return `<div class="row" data-kind="d" data-id="${t.id}">${devSel(t.device_id)}<input placeholder="ether*, *" value="${esc(t.sensor_key)}" style="max-width:110px"><select title="Modus" style="max-width:120px"><option value="watch" ${t.metric=='watch'?'selected':''}>überwachen</option><option value="skip" ${t.metric=='skip'?'selected':''}>ausnehmen</option></select><input type="number" min="0" title="Ausfall erst melden nach (Minuten)" value="${Math.round(t.duration/60)}" style="max-width:55px"><input type="checkbox" title="aktiv" style="flex:0" ${+t.enabled?'checked':''}>${t.id?'<button data-del>✕</button>':''}</div>`};
 const rs=r.rules.filter(x=>(x.kind||'sensor')=='sensor'),ri=r.rules.filter(x=>x.kind=='if'),rd=r.rules.filter(x=>x.kind=='ifdown');
 const w=win('Schwellwerte',`<datalist id="tk">${['cpu','mem','swap','disk*','load1','load5','load15','procs','uptime','temp','ctemp','ent*','lm*','*'].map(k=>`<option value="${k}">`).join('')}</datalist>
  <small>Alarm erst, wenn der Wert die Grenze <b>durchgehend</b> für die <b>Dauer (min)</b> verletzt (0 = sofort). Entwarnung, sobald er die Grenze um die <b>Hysterese</b> unterschreitet. Regeln für ein bestimmtes Gerät ersetzen globale Regeln mit gleichem Sensor/Interface.</small>
  <b>Sensor-Regeln</b><small>Gerät · Sensor (cpu, mem, swap, disk*, load1/5/15, procs, uptime, temp, ctemp, ent*, lm*, x&lt;ID&gt;, *) · Bedingung · Grenzwert · Dauer · Hysterese · aktiv</small>`+rs.map(rowS).join('')+rowS(null)+
  `<b>Interface-Regeln</b><small>Gerät · Interface (Name oder Muster, z.B. ether1, ether*, *) · Messgröße · Bedingung · Grenzwert · Dauer · Hysterese · aktiv.<br>Auslastung = Durchsatz im Verhältnis zur Leitungsgeschwindigkeit (SNMP, überschreibbar über „Leitungsgeschwindigkeit …“).</small>`+ri.map(rowI).join('')+rowI(null)+`<b>Interface-Ausfall (Status up → down)</b><small>Gerät · Interface (Name/Muster, z.B. ether*, *) · Modus · Ausfall erst melden nach (min) · aktiv.<br>Gemeldet wird nur ein echter Wechsel von <b>up</b> auf <b>down</b> (Ports, die nie aktiv waren, und administrativ deaktivierte Ports bleiben still). „ausnehmen“ schließt Interfaces aus, z.B. Notebook-Ports. Regeln für ein bestimmtes Gerät gelten vor globalen.</small>`+rd.map(rowD).join('')+rowD(null),
  [['Standardregeln',async w=>{for(const [k,n,m,v,min] of PRE)if(!r.rules.some(x=>x.device_id==0&&x.sensor_key==n&&(x.kind||'sensor')==k&&(x.metric||'')==m))
     await api('th_save',{kind:k,metric:m,device_id:0,sensor_key:n,op:'>',value:v,minutes:min,hyst:k=='if'?5:2,enabled:1});w.remove();thresholds(dev)}],
   ['Leitungsgeschwindigkeit …',w=>{w.remove();ifspeeds(dev)}],['Schließen',w=>w.remove()],
   ['Speichern',async w=>{for(const rw of w.querySelectorAll('.row')){if(rw.dataset.kind=='d'){const c=rw.children;if(!rw.dataset.id&&!c[1].value)continue;
     const x=await api('th_save',{id:rw.dataset.id,kind:'ifdown',metric:c[2].value,device_id:c[0].value,sensor_key:c[1].value,op:'>',value:0,minutes:c[3].value,hyst:0,enabled:c[4].checked?1:0});if(x.err){alert(x.err);return}continue}
     const c=rw.children,i=rw.dataset.kind=='i',o=i?1:0,key=c[1].value,val=c[3+o].value;
     if(!rw.dataset.id&&(!key||val===''))continue;
     const x=await api('th_save',{id:rw.dataset.id,kind:i?'if':'sensor',metric:i?c[2].value:'',device_id:c[0].value,sensor_key:key,op:c[2+o].value,value:val,minutes:c[4+o].value,hyst:c[5+o].value,enabled:c[6+o].checked?1:0});
     if(x.err){alert(x.err);return}}w.remove();msg('Schwellwerte','Gespeichert.')}]]);
 w.style.minWidth='720px';
 w.querySelectorAll('[data-del]').forEach(b=>b.onclick=async()=>{await api('th_delete',{id:b.parentNode.dataset.id});w.remove();thresholds(dev)})}
async function ifspeeds(id){id=id||(S.devices[0]||{}).id;if(!id)return;const r=await api('if_list',{id});
 const w=win('Leitungsgeschwindigkeit',`<label>Gerät<select id="isd">${S.devices.map(d=>`<option value="${d.id}" ${d.id==id?'selected':''}>${esc(d.name)}</option>`).join('')}</select></label>
  <small>Für die Auslastung wird die per SNMP erkannte Geschwindigkeit verwendet. Trage hier die tatsächliche Bandbreite ein, z.B. 50 Mbit/s für eine Internetleitung an einem 1-Gbit-Port. Leer = erkannte Geschwindigkeit.</small>`+
  (r.rows.length?`<table style="border-collapse:collapse"><tr><th align="left">Interface</th><th>erkannt</th><th>Überschreiben (Mbit/s)</th></tr>${r.rows.map(x=>`<tr><td style="padding:2px 10px 2px 0">${esc(x.name)}</td><td align="right" style="padding-right:10px">${x.speed>0?bps(x.speed):'unbekannt'}</td><td><input type="number" min="0" step="any" data-n="${esc(x.name)}" value="${x.mbit??''}" style="width:110px"></td></tr>`).join('')}</table>`:'Noch keine Interfacedaten (SNMP aktiv und mindestens eine Abfrage erfolgt?).'),
  [['Schließen',w=>w.remove()],['Speichern',async w=>{for(const i of w.querySelectorAll('[data-n]'))if(i.value!==i.defaultValue)await api('if_speed_save',{id,name:i.dataset.n,mbit:i.value});w.remove();msg('Leitungsgeschwindigkeit','Gespeichert.')}]]);
 w.querySelector('#isd').onchange=e=>{w.remove();ifspeeds(+e.target.value)}}
async function alarms(){const c=(await api('alert_get')).cfg;
 const t=(p,k,l,type='text',ph='')=>`<label>${l}<input data-p="${p}" data-k="${k}" type="${type}" placeholder="${ph}" value="${esc(c[p][k])}"></label>`;
 const ck=(p,k,l)=>`<label style="grid-template-columns:20px 1fr"><input type="checkbox" data-p="${p}" data-k="${k}" ${+c[p][k]?'checked':''}>${l}</label>`;
 const sel=(p,k,l,o)=>`<label>${l}<select data-p="${p}" data-k="${k}">${o.map(([v,n])=>`<option value="${v}" ${c[p][k]==v?'selected':''}>${n}</option>`).join('')}</select></label>`;
 const get=w=>{const cfg={events:{},email:{},telegram:{},whatsapp:{}};
  w.querySelectorAll('[data-p]').forEach(i=>cfg[i.dataset.p][i.dataset.k]=i.type=='checkbox'?(i.checked?1:0):i.value);
  w.querySelectorAll('[data-top]').forEach(i=>cfg[i.dataset.top]=i.type=='checkbox'?(i.checked?1:0):i.type=='number'?+i.value:i.value);return cfg};
 const w=win('Alarme',`<b>Auslöser</b>`+ck('events','down','Gerät fällt aus')+ck('events','up','Gerät wieder erreichbar')+ck('events','trap','SNMP-Trap empfangen')+ck('events','sensor','Sensor-/Interface-Schwellwert überschritten')+ck('events','ifdown','Interface fällt aus (Status up → down)')+ck('events','ack','Quittierung melden („ich kümmere mich“)')+
  `<label>Ausfall melden nach<input data-top="after" type="number" min="1" value="${c.after}"></label><small>… fehlgeschlagenen Abfragen (vermeidet Fehlalarme)</small><label>Zeitzone<input data-top="tz" value="${esc(c.tz)}" placeholder="Europe/Vienna"></label><small>Gilt für Bereitschaftszeiten und alle Zeitangaben in Alarmen (z.B. Europe/Vienna, Europe/Berlin).</small><label>Erinnerung alle<input data-top="remind" type="number" min="0" value="${c.remind}"></label><small>… Minuten, solange ein Problem unquittiert ist (0 = aus). Quittierte Probleme und stummgeschaltete Geräte erinnern nicht.</small>`+
  `<label>Trap-Filter<input data-top="trap_filter" value="${esc(c.trap_filter)}" placeholder="linkDown, authenticationFailure"></label><small>Nur Traps, die einen dieser Begriffe enthalten (leer = alle).</small>`+
  `<label style="grid-template-columns:20px 1fr"><input data-top="default_all" type="checkbox" ${+c.default_all?'checked':''}>Standard-Empfänger (Adressen unten) erhalten <b>alle</b> Alarme</label><small>Empfänger pro Karte und Ereignis: Einstellungen → Alarm-Empfänger …</small><b>E-Mail</b> <small>(allgemeine Zugangsdaten; pro Empfänger überschreibbar)</small>`+ck('email','on','aktiv')+t('email','host','SMTP-Server','text','leer = PHP mail()')+t('email','port','Port','number')+sel('email','sec','Verschlüsselung',[['tls','STARTTLS (587)'],['ssl','SSL/TLS (465)'],['none','keine (25)']])+
  t('email','user','Benutzer')+t('email','pass','Passwort','password')+t('email','from','Absender')+t('email','to','Standard-Empfänger','text','a@x.at, b@y.at')+
  `<b>Telegram</b>`+ck('telegram','on','aktiv')+t('telegram','token','Bot-Token','text','von @BotFather')+t('telegram','chat','Standard-Chat-ID(s)','text','Komma-getrennt')+
  `<b>WhatsApp</b>`+ck('whatsapp','on','aktiv')+sel('whatsapp','provider','Anbieter',[['callmebot','CallMeBot (einfach, privat)'],['twilio','Twilio (kommerziell)']])+t('whatsapp','phone','Standard-Rufnummer','text','+436601234567')+
  t('whatsapp','apikey','CallMeBot API-Key')+t('whatsapp','sid','Twilio Account SID')+t('whatsapp','token','Twilio Auth-Token','password')+t('whatsapp','from','Twilio Absender','text','+14155238886'),
  [['Abbrechen',w=>w.remove()],['Speichern',async w=>{await api('alert_save',{cfg:get(w)});w.remove();msg('Alarme','Einstellungen gespeichert.')}],
   ['Speichern + Test',async w=>{await api('alert_save',{cfg:get(w)});const r=await api('alert_test');
    msg('Testergebnis',r.err?esc(r.err):Object.entries(r.res).map(([k,e])=>`<div>${e?'❌':'✅'} <b>${k}</b>${e?': '+esc(e):' gesendet'}</div>`).join(''))}]]);
 w.style.minWidth='480px'}
function badge(){const b=$('#vdash');b.querySelector('.cnt')&&b.querySelector('.cnt').remove();if(S.pcount){const c=document.createElement('span');c.className='cnt';c.textContent=S.pcount;c.title=S.pcount+' offene Probleme';b.appendChild(c)}}
function view(v){V=v;$('#map').style.display=v=='map'?'':'none';$('#dash').style.display=v=='dash'?'block':'none';$('#ipam').style.display=v=='ipam'?'block':'none';
 $('#vmap').classList.toggle('on',v=='map');$('#vdash').classList.toggle('on',v=='dash');$('#vipam').classList.toggle('on',v=='ipam');$('#valsb').style.display=v=='map'?'':'none';
 if(v=='dash')dashboard();if(v=='ipam')ipam()}
const ago=(t,n)=>{if(!t)return '–';const s=Math.max(0,n-t);return s<90?s+' s':s<5400?Math.round(s/60)+' min':s<172800?(s/3600).toFixed(1)+' h':(s/86400).toFixed(1)+' Tage'};
function focusDev(id){const d=S.devices.find(x=>x.id==id);if(!d)return;M=d.map_id;localStorage.setItem('netmon_map',M);view('map');sel=id;render();const m=$('#map');
 m.scrollTo({left:Math.max(0,d.x-m.clientWidth/2+42),top:Math.max(0,d.y-m.clientHeight/2+22),behavior:'smooth'});
 const n=document.querySelector(`.n[data-id="${id}"]`);if(n)n.classList.add('flash')}
function healthHtml(st,crit,warn,ackd,now){const un=crit+warn,rest=Math.max(0,st.total-st.up-st.down),cls=crit?'bad':warn?'warn':'ok';
 const head=un?`${un} offene${un==1?'s Problem':' Probleme'}`:'Alles in Ordnung';
 const sub=un?[crit?`${crit} kritisch`:'',warn?`${warn} ${warn==1?'Warnung':'Warnungen'}`:''].filter(Boolean).join(' und ')+(ackd?`, ${ackd} bereits quittiert`:''):`${st.up} von ${st.total} Geräten erreichbar`+(ackd?`, ${ackd} Problem${ackd==1?'':'e'} quittiert`:'');
 return `<section class="health ${cls}"><div><h2>${head}</h2><p>${sub}</p></div><div><div class="hbar" role="img" aria-label="${st.up} online, ${st.down} offline"><i class="a" style="flex:${st.up}"></i><i class="b" style="flex:${st.down}"></i><i class="c" style="flex:${rest||(st.total?0:1)}"></i></div>
  <div class="hleg"><span class="a">Online ${st.up}</span><span class="b">Offline ${st.down}</span><span class="m">Alarme stumm ${st.muted}</span><span class="m">Letzte Abfrage ${st.last_poll?'vor '+ago(st.last_poll,now):'–'}</span></div></div></section>`}
async function dashboard(){if(V!='dash')return;const r=await api('problems');if(V!='dash'||!r.stats)return;const st=r.stats,now=r.now;
 const un=r.items.filter(x=>!x.ack),crit=un.filter(x=>x.sev==2).length,warn=un.length-crit,ackd=r.items.length-un.length,kp=(l,v,c)=>`<div class="kpi ${c}"><b>${v}</b>${l}</div>`;
 const bar=u=>u==null?'–':`<div style="display:flex;align-items:center;gap:6px"><div style="flex:1;background:#0002;height:8px;min-width:60px"><div style="width:${Math.min(100,u)}%;height:8px;background:${u>=80?'var(--bad)':u>=50?'var(--warn)':'var(--ok)'}"></div></div>${u} %</div>`;
 $('#dash').innerHTML=`${healthHtml(st,crit,warn,ackd,now)}
 <div class="panel"><h4>Aktuelle Probleme (${un.length} offen, ${ackd} quittiert)${L>=1&&un.length?`<button id="ackall" style="float:right;padding:0 8px">Alle offenen quittieren</button>`:''}</h4>${r.items.length?`<table><tr><th></th><th>Gerät</th><th>Problem</th><th>Seit</th><th>Quittierung</th></tr>${r.items.map(x=>`<tr class="pr${x.ack?' acked':''}" data-d="${x.dev}" title="Auf der Karte anzeigen"><td><span class="sev ${x.sev==2?'crit':'warn'}">${x.sev==2?'Kritisch':'Warnung'}</span></td><td><b>${esc(x.name)}</b>${x.mute?' 🔕':''}${(S.maps||[]).length>1&&x.map?'<br><small>🗂 '+esc(mapPath(x.map))+'</small>':''}</td><td>${esc(x.text)}</td><td style="white-space:nowrap">${x.since?ago(x.since,now):'–'}</td><td>${x.ack?`✔ <b>${esc(x.ack.user)}</b> · vor ${ago(x.ack.ts,now)}${x.ack.note?'<br><small>'+esc(x.ack.note)+'</small>':''}${L>=1?` <a href="#" data-un="${esc(x.key)}" title="Quittierung zurücknehmen">✕</a>`:''}`:L>=1?`<button data-ack="${esc(x.key)}">Quittieren</button>`:'–'}</td></tr>`).join('')}</table>`:'<div style="padding:14px">✅ Keine aktuellen Probleme.</div>'}</div>
 <div class="cols"><div class="panel"><h4>Höchste Interface-Auslastung</h4>${r.top.length?`<table><tr><th>Gerät / Interface</th><th>↓ RX</th><th>↑ TX</th><th>Last</th></tr>${r.top.map(x=>`<tr class="pr" data-d="${x.dev}"><td>${esc(x.dn)} / ${esc(x.name)}</td><td>${bps(x.in)}</td><td>${bps(x.out)}</td><td>${bar(x.util)}</td></tr>`).join('')}</table>`:'<div style="padding:14px">Noch keine Interfacedaten.</div>'}</div>
 <div class="panel"><h4>Letzte Ereignisse</h4>${r.events.length?`<table>${r.events.map(e=>`<tr><td style="white-space:nowrap">${new Date(e.ts*1000).toLocaleString('de-AT',{dateStyle:'short',timeStyle:'short'})}</td><td>${esc(e.msg)}</td></tr>`).join('')}</table>`:'<div style="padding:14px">Keine Ereignisse.</div>'}</div></div>`;
 $('#dash').querySelectorAll('tr.pr').forEach(tr=>tr.onclick=()=>focusDev(+tr.dataset.d));
 $('#dash').querySelectorAll('[data-ack]').forEach(b=>b.onclick=e=>{e.stopPropagation();ackDlg([b.dataset.ack])});
 $('#dash').querySelectorAll('[data-un]').forEach(a=>a.onclick=async e=>{e.preventDefault();e.stopPropagation();await api('unack',{key:a.dataset.un});dashboard();load()});
 const aa=$('#ackall');if(aa)aa.onclick=()=>ackDlg(un.map(x=>x.key))}
function ackDlg(keys){win(keys.length>1?keys.length+' Probleme quittieren':'Problem quittieren',
 `<div>Du übernimmst ${keys.length>1?'diese Probleme':'dieses Problem'} („gesehen, ich kümmere mich“). Dein Name und die Uhrzeit sind danach für alle sichtbar.</div><label>Notiz<input id="an" placeholder="optional, z.B. Techniker unterwegs" maxlength="200"></label>`,
 [['Abbrechen',w=>w.remove()],['Quittieren',async w=>{await api('ack',{keys,note:w.querySelector('#an').value});w.remove();dashboard();load()}]]);
 setTimeout(()=>{const i=$('#an');if(i)i.focus()},50)}
const mapById=id=>(S.maps||[]).find(m=>m.id==id);
function mapPath(id){const p=[];let c=mapById(id),n=0;while(c&&n++<20){p.unshift(c.name);c=mapById(c.parent_id)}return p.join(' › ')}
function mapOpts(sel,skip){const o=[],walk=(p,dep)=>(S.maps||[]).filter(m=>m.parent_id==p&&m.id!=skip).forEach(m=>{o.push(`<option value="${m.id}" ${m.id==sel?'selected':''}>${'\u00a0\u00a0'.repeat(dep)}${dep?'↳ ':''}${esc(m.name)}</option>`);walk(m.id,dep+1)});walk(0,0);return o.join('')}
function openMap(id){M=id;localStorage.setItem('netmon_map',id);sel=null;if(V!='map')view('map');render();$('#map').scrollTo(0,0)}
function crumb(){const ch=[];let c=mapById(M),n=0;while(c&&n++<20){ch.unshift(c);c=mapById(c.parent_id)}
 if(!ch.length){$('#crumb').textContent='⚠ Keine Karte zugewiesen';return}
 $('#crumb').innerHTML=ch.map((m,i)=>`<a href="#" data-m="${m.id}" class="${i==ch.length-1?'cur':''}">${esc(m.name)}</a>`).join(' › ');
 $('#crumb').querySelectorAll('a').forEach(a=>a.onclick=e=>{e.preventDefault();openMap(+a.dataset.m)})}
function mapNode(m){const e=document.createElement('div');e.className='n m '+({ok:'up',warn:'up warn',crit:'down',ack:'up'}[m.state]||'up');e.dataset.map=m.id;e.style.left=m.x+'px';e.style.top=m.y+'px';
 e.innerHTML=`<div class="ic">${FOLDER}<span class="cn">${m.up}/${m.total}</span></div><div class="lbl">${esc(m.name)}${m.state=='ack'?' ✔':''}</div>`;
 e.title=`${m.up}/${m.total} Geräte online`+(m.crit?`, ${m.crit} kritisch`:'')+(m.warn?`, ${m.warn} Warnungen`:'')+' – Doppelklick öffnet die Karte';
 e.onmousedown=ev=>{if(ev.button)return;hideTip();sel=null;linkFrom=null;if(L<1)return;drag={d:m,e,dx:ev.clientX-m.x,dy:ev.clientY-m.y,moved:0,map:1}};
 e.ondblclick=()=>openMap(m.id);e.oncontextmenu=ev=>{ev.preventDefault();ev.stopPropagation();popup([['Öffnen',()=>openMap(m.id)],...(L>=2?['-',['Umbenennen/verschieben …',()=>mapDlg(m)],['Hintergrundbild …',()=>bgDlg(m)],['Löschen …',()=>delMap(m)]]:[])],ev.clientX,ev.clientY)};
 $('#canvas').appendChild(e)}
function popup(it,x,y){const m=$('#menu');m.innerHTML=it.map((a,i)=>a==='-'?'<hr>':`<div data-i="${i}">${a[0]}</div>`).join('');m.style.display='block';
 m.style.left=Math.max(4,Math.min(x,innerWidth-m.offsetWidth-8))+'px';m.style.top=Math.min(y,innerHeight-m.offsetHeight-8)+'px';
 m.querySelectorAll('[data-i]').forEach(e=>e.onclick=()=>{m.style.display='none';it[e.dataset.i][1]()})}
function hint(){const o=$('#hint');if(o)o.remove();const c=$('#canvas');if(c.querySelector('.n'))return;const h=document.createElement('div');h.id='hint';
 h.innerHTML=L>=2?'<b>Diese Karte ist noch leer</b>Rechtsklick auf die Fläche: Gerät oder Untermap hinzufügen.':'<b>Hier ist noch nichts</b>Auf dieser Karte gibt es keine Geräte.';c.appendChild(h)}
function toggleTheme(){const t=document.documentElement.dataset.theme=='dark'?'light':'dark';document.documentElement.dataset.theme=t;try{localStorage.setItem('netmon_theme',t)}catch(e){}}
function applyBg(prev){const m=mapById(M),b=prev||(m&&m.bg),bi=$('#bgimg'),c=$('#canvas');
 if(!b){bi.style.display='none';c.style.width='3000px';c.style.height='2000px';$('#map').style.backgroundImage='';return}
 const sw=Math.round(b.w*b.scale/100),sh=Math.round(b.h*b.scale/100);
 bi.style.display='block';bi.style.width=sw+'px';bi.style.height=sh+'px';bi.style.opacity=b.opacity/100;bi.style.backgroundImage=`url(mapbg.php?id=${M}&v=${b.v})`;
 c.style.width=Math.max(3000,sw+300)+'px';c.style.height=Math.max(2000,sh+300)+'px';$('#map').style.backgroundImage=b.grid?'':'none'}
function bgDlg(m){const b=m.bg;
 const w=win('Hintergrundbild – '+m.name,(b?`<div><img src="mapbg.php?id=${m.id}&v=${b.v}" alt="" style="max-width:100%;max-height:160px;border:1px solid var(--bd)"><br><small>${b.w} × ${b.h} Pixel</small></div>`
  :'<small>Noch kein Bild. Lade einen Lageplan oder Gebäudegrundriss hoch (PNG, JPEG, GIF oder WebP, bis 8 MB bzw. dem PHP-Upload-Limit und 8000 × 8000 Pixel). Die Geräte platzierst du danach per Drag &amp; Drop auf dem Bild. Bei „Größe 100 %“ entspricht 1 Bildpixel 1 Kartenpixel.</small>')+
  `<label>${b?'Neue Datei':'Datei'}<input type="file" id="bgf" accept="image/png,image/jpeg,image/gif,image/webp"></label>`+
  (b?`<label>Deckkraft (<span id="bgov">${b.opacity}</span> %)<input type="range" id="bgo" min="10" max="100" value="${b.opacity}"></label><label>Größe (<span id="bgsv">${b.scale}</span> %)<input type="range" id="bgs" min="10" max="400" value="${b.scale}"></label>
   <label style="grid-template-columns:20px 1fr"><input type="checkbox" id="bgg" ${b.grid?'':'checked'}>Raster ausblenden</label><small>Änderungen sind sofort sichtbar (wenn diese Karte geöffnet ist); erst „Einstellungen speichern“ übernimmt sie für alle.</small>`:'')+'<div id="bgm"></div>',
  [['Schließen',w=>{w.remove();applyBg()}],...(b?[['Bild entfernen',async w=>{if(!confirm('Hintergrundbild entfernen?'))return;await api('map_bg_delete',{id:m.id});w.remove();await load()}],
   ['Einstellungen speichern',async w=>{await api('map_bg_save',{id:m.id,opacity:+w.querySelector('#bgo').value,scale:+w.querySelector('#bgs').value,grid:w.querySelector('#bgg').checked?0:1});w.remove();await load()}]]:[]),
   ['Hochladen',async w=>{const f=w.querySelector('#bgf').files[0];if(!f)return alert('Bitte eine Bilddatei wählen');const fd=new FormData();fd.append('id',m.id);fd.append('bg',f);w.querySelector('#bgm').textContent='Lade hoch …';
    let r;try{r=await (await fetch('mapbg.php',{method:'POST',body:fd,headers:{'X-Requested-With':'netmon'}})).json()}catch(e){r={err:'Upload fehlgeschlagen (Anmeldung abgelaufen oder Serverfehler)'}}
    if(r.err){w.querySelector('#bgm').textContent='';return alert(r.err)}w.remove();await load();bgDlg(mapById(m.id))}]]);
 if(b){const o=w.querySelector('#bgo'),sc=w.querySelector('#bgs'),g=w.querySelector('#bgg'),prev=()=>{w.querySelector('#bgov').textContent=o.value;w.querySelector('#bgsv').textContent=sc.value;if(m.id==M)applyBg({...b,opacity:+o.value,scale:+sc.value,grid:g.checked?0:1})};[o,sc,g].forEach(i=>i.oninput=i.onchange=prev)}}
function mapMenu(ev){ev.stopPropagation();const it=[],walk=(p,d)=>(S.maps||[]).filter(m=>m.parent_id==p).forEach(m=>{
  it.push(['&nbsp;&nbsp;'.repeat(d)+({ok:'🟢',warn:'🟠',crit:'🔴',ack:'🟢'}[m.state]||'🟢')+' '+esc(m.name)+' <small>('+m.up+'/'+m.total+')</small>',()=>openMap(m.id)]);walk(m.id,d+1)});
 walk(0,0);const b=ev.currentTarget.getBoundingClientRect();popup(it,b.left,b.bottom)}
function mapDlg(m,x,y){win(m?'Karte bearbeiten':'Neue Untermap',`<label>Name<input id="mn" value="${esc(m?m.name:'')}" maxlength="60"></label>`+
 (m&&m.id==1?'':`<label>Übergeordnet<select id="mp">${mapOpts(m?m.parent_id:M,m?m.id:0)}</select></label>`),
 [['Abbrechen',w=>w.remove()],['Speichern',async w=>{const o={id:m?m.id:'',name:w.querySelector('#mn').value,x:x??80,y:y??80},p=w.querySelector('#mp');if(p)o.parent_id=p.value;
  const r=await api('map_save',o);if(r.err)return alert(r.err);w.remove();load()}]])}
function delMap(m){if(!m||!confirm(`Karte „${m.name}“ löschen? Geräte und Untermaps wandern in die übergeordnete Karte.`))return;
 if(M==m.id)M=m.parent_id||1;api('map_delete',{id:m.id}).then(r=>{if(r.err)alert(r.err);load()})}
function moveDevDlg(d){win('Gerät verschieben – '+d.name,`<label>Zielkarte<select id="mt">${mapOpts(d.map_id)}</select></label>`,
 [['Abbrechen',w=>w.remove()],['Verschieben',async w=>{await api('dev_map',{id:d.id,map_id:w.querySelector('#mt').value});w.remove();load()}]])}
function mapsMgr(){const row=(m,dep)=>`<div class="row" style="padding-left:${dep*18}px"><span style="flex:1">🗂 <b>${esc(m.name)}</b> <small>${m.up}/${m.total} online${m.crit?', '+m.crit+' kritisch':''}${m.warn?', '+m.warn+' Warnungen':''}</small></span><button data-o="${m.id}">Öffnen</button><button data-e="${m.id}">✎</button><button data-b="${m.id}" title="Hintergrundbild">🖼${m.bg?' ✔':''}</button>${m.id!=1?`<button data-x="${m.id}">✕</button>`:''}</div>`;
 const tree=(p,dep)=>(S.maps||[]).filter(m=>m.parent_id==p).map(m=>row(m,dep)+tree(m.id,dep+1)).join('');
 const w=win('Karten verwalten',tree(0,0)+'<small>Tipp: Rechtsklick auf eine freie Stelle der Karte legt Untermaps und Geräte direkt dort an. Geräte verschieben: Rechtsklick auf das Gerät → „Auf Karte verschieben …“.</small>',
  [['Schließen',w=>w.remove()],['+ Neue Karte',w=>{w.remove();mapDlg(null)}]]);
 w.querySelectorAll('[data-o]').forEach(b=>b.onclick=()=>{w.remove();openMap(+b.dataset.o)});
 w.querySelectorAll('[data-e]').forEach(b=>b.onclick=()=>{w.remove();mapDlg(mapById(b.dataset.e))});
 w.querySelectorAll('[data-b]').forEach(b=>b.onclick=()=>{w.remove();bgDlg(mapById(b.dataset.b))});
 w.querySelectorAll('[data-x]').forEach(b=>b.onclick=()=>{w.remove();delMap(mapById(b.dataset.x))})}
let L=0,V='map',M=+(localStorage.getItem('netmon_map')||1);
function userbar(){const m=S.me,R={viewer:'Betrachter',operator:'Operator',admin:'Administrator'};
 $('#me').innerHTML=`<button class="meb" id="meb" onclick="settingsMenu(event)" aria-haspopup="menu" title="Einstellungen und Konto"><span class="av">${esc(m.name.slice(0,2).toUpperCase())}</span><span class="un">${esc(m.name)}<small>${R[m.role]}</small></span><svg class="cv" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></button>`+(m.defpw?'<a class="chip bad" href="#" onclick="passwd();return false" title="Jetzt Passwort ändern">Standardpasswort ändern</a>':'');applyBrand();
 document.querySelectorAll('.adm').forEach(e=>e.style.display=L>=2?'inline-block':'none')}
function passwd(){win('Passwort ändern',`<label>Altes Passwort<input id="po" type="password"></label><label>Neues Passwort<input id="pn" type="password"></label>`,
 [['Abbrechen',w=>w.remove()],['Ändern',async w=>{const x=await api('passwd',{old:w.querySelector('#po').value,new:w.querySelector('#pn').value});
  if(x.err)return alert(x.err);w.remove();load();msg('Passwort','Passwort wurde geändert.')}]])}
async function users(){const r=await api('users');
 const row=u=>`<div class="row" data-id="${u?u.id:''}"><input placeholder="Benutzername" value="${esc(u?u.username:'')}"><select>${[['viewer','Betrachter'],['operator','Operator'],['admin','Administrator']].map(([v,l])=>`<option value="${v}" ${u&&u.role==v?'selected':''}>${l}</option>`).join('')}</select><input type="password" placeholder="${u?'neues Passwort (leer = unverändert)':'Passwort (min. 6 Zeichen)'}">${u?`<button data-maps title="Kartenrechte">🗂 ${u.role=='admin'||u.all_maps?'alle':u.maps.length}${(u.groups||[]).length?' · 👥 '+u.groups.length:''}</button><button data-del>✕</button>`:''}</div>`;
 const w=win('Benutzer','<small>Betrachter: nur ansehen · Operator: zusätzlich abfragen, Skripte ausführen, verschieben, verbinden · Administrator: alles</small>'+r.users.map(row).join('')+'<b>Neuer Benutzer</b>'+row(null),
  [['Schließen',w=>w.remove()],['Speichern',async w=>{for(const rw of w.querySelectorAll('.row')){const[i,s,p]=rw.children;if(!rw.dataset.id&&!i.value)continue;
    const x=await api('user_save',{id:rw.dataset.id,username:i.value,role:s.value,password:p.value});if(x.err){alert(x.err);return}}w.remove();users()}]]);
 w.querySelectorAll('[data-maps]').forEach(b=>b.onclick=()=>{const u=r.users.find(x=>x.id==b.parentNode.dataset.id);userMapsDlg(u,r.maps,r.groups)});
 w.querySelectorAll('[data-del]').forEach(b=>b.onclick=async()=>{if(!confirm('Benutzer löschen?'))return;const x=await api('user_delete',{id:b.parentNode.dataset.id});if(x.err)return alert(x.err);w.remove();users()})}
function userMapsDlg(u,maps,groups){groups=groups||[];const adm=u.role=='admin';
 const tree=(p,d)=>maps.filter(m=>m.parent_id==p).map(m=>`<label style="grid-template-columns:20px 1fr;padding-left:${d*18}px"><input type="checkbox" data-mid="${m.id}" ${u.maps.includes(m.id)?'checked':''}>🗂 ${esc(m.name)}</label>`+tree(m.id,d+1)).join('');
 const gl=groups.length?`<b>Gruppen</b><div class="pick">${groups.map(g=>`<label class="chk"><input type="checkbox" data-g="${g.id}" ${(u.groups||[]).includes(g.id)?'checked':''}>👥 ${esc(g.name)} <small>(${g.maps.length} Karte${g.maps.length==1?'':'n'})</small></label>`).join('')}</div><small>Die Karten der Gruppen kommen zu den eigenen Karten hinzu. Gruppenmitglieder verwalten außerdem gemeinsam die IP-Adressen ihrer Gruppe.</small>`:'<small>Tipp: Unter Einstellungen → Gruppen lassen sich Benutzer mit gemeinsamen Karten und IP-Adressen zusammenfassen.</small>';
 win('Kartenrechte & Gruppen – '+u.username,adm?'Administratoren sehen immer alle Karten und alle Gruppen.':
  `<label style="grid-template-columns:20px 1fr"><input type="radio" name="sc" value="1" ${u.all_maps?'checked':''}>Alle Karten (auch künftige)</label>
   <label style="grid-template-columns:20px 1fr"><input type="radio" name="sc" value="0" ${u.all_maps?'':'checked'}>Nur ausgewählte Karten (inklusive aller Untermaps) und die Karten der Gruppen:</label>
   <b>Eigene Karten</b><div class="pick">${tree(0,0)}</div>${gl}
   <small>Eingeschränkte Benutzer sehen nur Geräte, Probleme, Ereignisse und Verläufe dieser Karten; die gewählten Karten erscheinen für sie als oberste Ebene.</small>`,
  [['Abbrechen',w=>w.remove()],...(adm?[]:[['Speichern',async w=>{const all=w.querySelector('[name=sc]:checked').value=='1'?1:0,ms=[...w.querySelectorAll('[data-mid]:checked')].map(i=>+i.dataset.mid),gs=[...w.querySelectorAll('[data-g]:checked')].map(i=>+i.dataset.g);
   if(!all&&!ms.length&&!gs.length&&!confirm('Weder Karte noch Gruppe ausgewählt – der Benutzer sieht dann nichts. Fortfahren?'))return;
   await api('user_maps_save',{id:u.id,all_maps:all,maps:ms,...(groups.length?{groups:gs}:{})});w.remove();users()}]])])}
const EV={down:'Gerät fällt aus',up:'Gerät wieder erreichbar',trap:'SNMP-Traps',sensor:'Sensor-/Interface-Schwellwerte',ifdown:'Interface-Ausfall',ack:'Quittierungen',remind:'Erinnerungen'};
const DAYS=['Mo','Di','Mi','Do','Fr','Sa','So'],QM={critical:'nur kritische',none:'stumm'};
async function recipients(){const r=await api('rcpt_list'),mn=id=>(r.maps.find(m=>m.id==id)||{}).name||'?';
 const ev=x=>!x.events||Object.keys(EV).every(k=>+x.events[k])?'alle Ereignisse':Object.keys(EV).filter(k=>+x.events[k]).map(k=>EV[k]).join(', ')||'–';
 const ct=x=>[x.email&&'✉ '+esc(x.email),x.telegram&&'✈ '+esc(x.telegram),x.whatsapp&&'💬 '+esc(x.whatsapp)].filter(Boolean).join('<br>')||'–';
 const extra=x=>{const o=[];const n=(x.schedule&&x.schedule.rules||[]).length;if(n)o.push(`🌙 ${n} Zeitfenster`+(x.quiet?` – <b>jetzt: ${QM[x.quiet]}</b>`:'')+(+x.digest?', mit Zusammenfassung'+(x.held?` (${x.held} wartend)`:''):''));
  if(Object.keys(x.channels||{}).length)o.push('🔑 eigene Zugangsdaten');return o.join('<br>')};
 const rows=r.rcpts.map(x=>`<tr><td><b>${esc(x.name)}</b>${+x.enabled?'':' <small>(aus)</small>'}</td><td>${ct(x)}</td><td>${+x.all_maps?'alle Karten':esc(x.maps.map(mn).join(', '))}</td><td><small>${esc(ev(x))}</small><br><small>${extra(x)}</small></td><td style="white-space:nowrap"><button data-t="${x.id}">Test</button> <button data-e="${x.id}">✎</button> <button data-x="${x.id}">✕</button></td></tr>`).join('');
 const w=win('Alarm-Empfänger (pro Karte, mit Bereitschaftszeiten)',`<small>Jede Alarmnachricht geht an alle Empfänger, deren <b>Karten</b> das betroffene Gerät enthalten und die das <b>Ereignis</b> abonniert haben. Mit <b>Zeitfenstern</b> (z.B. nachts nur kritische Meldungen) und optionaler Zusammenfassung danach; für einzelne Empfänger können <b>eigene Zugangsdaten</b> (SMTP, Telegram-Bot, WhatsApp) hinterlegt werden. Gebündelte Erinnerungen/Quittierungen werden je Empfänger gekürzt; Nachrichten ohne Gerät erhalten nur Empfänger mit „Alle Karten“. Allgemeine Zugangsdaten und Zeitzone (<b>${esc(r.tz)}</b>): Einstellungen → Alarme.</small>
  <table style="border-collapse:collapse"><tr><th align="left">Name</th><th align="left">Kontakt</th><th align="left">Karten</th><th align="left">Ereignisse / Bereitschaft</th><th></th></tr>
  <tr><td><b>Standard</b> ${+r.default.on?'':'<small>(aus)</small>'}</td><td>${ct(r.default)}</td><td>alle Karten</td><td><small>alle Ereignisse, ohne Zeitfenster</small></td><td><button data-t="default">Test</button></td></tr>${rows}</table>
  <small>„Standard“ = die Zieladressen unter Alarme. Für Zeitfenster oder eigene Zugangsdaten stattdessen einen eigenen Empfänger anlegen und den Standard abschalten.</small>`,
  [['Schließen',w=>w.remove()],['+ Empfänger',w=>{w.remove();rcptDlg(null,r.maps)}]]);
 w.style.minWidth='780px';
 w.querySelectorAll('[data-e]').forEach(b=>b.onclick=()=>{w.remove();rcptDlg(r.rcpts.find(x=>x.id==b.dataset.e),r.maps)});
 w.querySelectorAll('[data-x]').forEach(b=>b.onclick=async()=>{if(confirm('Empfänger löschen?')){await api('rcpt_delete',{id:b.dataset.x});w.remove();recipients()}});
 w.querySelectorAll('[data-t]').forEach(b=>b.onclick=async()=>{b.disabled=true;const t=await api('rcpt_test',{id:b.dataset.t});b.disabled=false;
  msg('Testergebnis',t.err?esc(t.err):Object.entries(t.res).map(([k,e])=>`<div>${e?'❌':'✅'} <b>${k}</b>${e?': '+esc(e):' gesendet'}</div>`).join(''))})}
function rcptDlg(x,maps){x=x||{id:'',name:'',email:'',telegram:'',whatsapp:'',all_maps:1,maps:[],events:null,enabled:1,digest:0,schedule:{rules:[]},channels:{}};
 const ev=x.events||Object.fromEntries(Object.keys(EV).map(k=>[k,1])),ch=x.channels||{},cb=(a,l)=>`<label style="grid-template-columns:20px 1fr">${a}${l}</label>`;
 const rec=(p,d)=>maps.filter(m=>m.parent_id==p).map(m=>`<label style="grid-template-columns:20px 1fr;padding-left:${d*18}px"><input type="checkbox" data-mid="${m.id}" ${x.maps.includes(m.id)?'checked':''}>🗂 ${esc(m.name)}</label>`+rec(m.id,d+1)).join('');
 const f=(k,l,ph)=>`<label>${l}<input data-f="${k}" value="${esc(x[k])}" placeholder="${ph||''}"></label>`;
 const cf=(g,k,l,ph,t)=>`<label>${l}<input data-c="${g}.${k}" type="${t||'text'}" value="${esc((ch[g]||{})[k]??'')}" placeholder="${ph||'leer = allgemeine Einstellung'}"></label>`;
 const ruleRow=r=>`<div class="rule" style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;border:1px solid var(--bd);padding:4px;margin:3px 0">${DAYS.map((n,i)=>`<label style="display:inline-flex;gap:2px;grid-template-columns:none"><input type="checkbox" data-d="${i+1}" ${r.days.includes(i+1)?'checked':''}>${n}</label>`).join('')}<input type="time" data-from value="${r.from}" style="width:95px;flex:0"> – <input type="time" data-to value="${r.to}" style="width:95px;flex:0"><select data-mode style="flex:0"><option value="critical" ${r.mode!='none'?'selected':''}>nur kritische Meldungen</option><option value="none" ${r.mode=='none'?'selected':''}>keine Meldungen</option></select><button data-rx>✕</button></div>`;
 const w=win(x.id?'Empfänger bearbeiten':'Neuer Empfänger',f('name','Name','z.B. Techniker Wien')+f('email','E-Mail','a@x.at, b@y.at')+f('telegram','Telegram Chat-ID','123456789, -100123…')+f('whatsapp','WhatsApp','+436601234567')+
  '<b>Karten</b>'+cb(`<input type="radio" name="sc" value="1" ${x.all_maps?'checked':''}>`,'Alle Karten')+cb(`<input type="radio" name="sc" value="0" ${x.all_maps?'':'checked'}>`,'Nur ausgewählte Karten (inklusive Untermaps):')+
  `<div style="max-height:25vh;overflow:auto;border:1px solid var(--bd);padding:6px">${rec(0,0)}</div><b>Ereignisse</b>`+Object.entries(EV).map(([k,l])=>cb(`<input type="checkbox" data-ev="${k}" ${+ev[k]?'checked':''}>`,l)).join('')+
  `<b>Bereitschaft / Ruhezeiten</b><small>In einem Zeitfenster erhält der Empfänger nur kritische Meldungen (Gerät fällt aus, Interface-Ausfall) oder gar keine. „Von“ = „Bis“ gilt ganztägig; Zeiten über Mitternacht sind möglich; überlappen sich Fenster, gilt das strengere. Zeitzone: Einstellungen → Alarme.</small><div id="rules">${(x.schedule.rules||[]).map(ruleRow).join('')}</div>
   <div><button id="radd">+ Zeitfenster</button> <button id="rnight">🌙 Nachts 22–06 Uhr nur kritisch</button> <button id="rweek">Wochenende nur kritisch</button></div>`+
  cb(`<input type="checkbox" id="rdig" ${+x.digest?'checked':''}>`,'Zurückgehaltene Meldungen nach der Ruhezeit als <b>eine Zusammenfassung</b> senden')+
  `<details ${Object.keys(ch).length?'open':''}><summary><b>Eigene Zugangsdaten für diesen Empfänger</b> (optional)</summary><small>Überschreiben die allgemeinen Zugangsdaten unter Alarme, nur für diesen Empfänger – z.B. eigener Telegram-Bot oder der persönliche CallMeBot-API-Key. Leere Felder verwenden die allgemeine Einstellung. Mit eigenen Zugangsdaten ist der Kanal für diesen Empfänger auch dann nutzbar, wenn er allgemein ausgeschaltet ist.</small>
   <b>E-Mail (SMTP)</b>${cf('email','host','SMTP-Server')}${cf('email','port','Port','z.B. 587','number')}<label>Verschlüsselung<select data-c="email.sec"><option value="">(allgemein)</option>${[['tls','STARTTLS'],['ssl','SSL/TLS'],['none','keine']].map(([v,l])=>`<option value="${v}" ${(ch.email||{}).sec==v?'selected':''}>${l}</option>`).join('')}</select></label>${cf('email','user','Benutzer')}${cf('email','pass','Passwort','','password')}${cf('email','from','Absender')}
   <b>Telegram</b>${cf('telegram','token','Bot-Token')}
   <b>WhatsApp</b><label>Anbieter<select data-c="whatsapp.provider"><option value="">(allgemein)</option>${[['callmebot','CallMeBot'],['twilio','Twilio']].map(([v,l])=>`<option value="${v}" ${(ch.whatsapp||{}).provider==v?'selected':''}>${l}</option>`).join('')}</select></label>${cf('whatsapp','apikey','CallMeBot API-Key')}${cf('whatsapp','sid','Twilio Account SID')}${cf('whatsapp','token','Twilio Auth-Token','','password')}${cf('whatsapp','from','Twilio Absender')}</details>`+
  cb(`<input type="checkbox" id="ren" ${+x.enabled?'checked':''}>`,'Empfänger aktiv'),
  [['Abbrechen',w=>w.remove()],['Speichern',async w=>{const o={id:x.id,enabled:w.querySelector('#ren').checked?1:0,digest:w.querySelector('#rdig').checked?1:0,all_maps:w.querySelector('[name=sc]:checked').value=='1'?1:0,
     maps:[...w.querySelectorAll('[data-mid]:checked')].map(i=>+i.dataset.mid),events:{},channels:{email:{},telegram:{},whatsapp:{}},
     schedule:{rules:[...w.querySelectorAll('.rule')].map(e=>({days:[...e.querySelectorAll('[data-d]:checked')].map(i=>+i.dataset.d),from:e.querySelector('[data-from]').value,to:e.querySelector('[data-to]').value,mode:e.querySelector('[data-mode]').value}))}};
    w.querySelectorAll('[data-f]').forEach(i=>o[i.dataset.f]=i.value);w.querySelectorAll('[data-ev]').forEach(i=>o.events[i.dataset.ev]=i.checked?1:0);
    w.querySelectorAll('[data-c]').forEach(i=>{const[g,k]=i.dataset.c.split('.');o.channels[g][k]=i.value});
    const r=await api('rcpt_save',o);if(r.err)return alert(r.err);w.remove();recipients()}]]);
 w.style.minWidth='640px';
 const add=r=>{const d=document.createElement('div');d.innerHTML=ruleRow(r);const e=d.firstChild;e.querySelector('[data-rx]').onclick=()=>e.remove();w.querySelector('#rules').appendChild(e)};
 w.querySelectorAll('.rule [data-rx]').forEach(b=>b.onclick=()=>b.closest('.rule').remove());
 w.querySelector('#radd').onclick=()=>add({days:[1,2,3,4,5],from:'22:00',to:'06:00',mode:'critical'});
 w.querySelector('#rnight').onclick=()=>add({days:[1,2,3,4,5,6,7],from:'22:00',to:'06:00',mode:'critical'});
 w.querySelector('#rweek').onclick=()=>add({days:[6,7],from:'00:00',to:'00:00',mode:'critical'})}
async function audit(){const r=await api('audit');
 msg('Audit-Log (letzte 200)',`<table style="border-collapse:collapse">${r.rows.map(e=>`<tr><td style="padding:2px 10px 2px 0;white-space:nowrap">${new Date(e.ts*1000).toLocaleString('de-AT')}</td><td style="padding-right:10px"><b>${esc(e.user)}</b></td><td>${esc(e.msg)}</td></tr>`).join('')}</table>`)}
async function events(){const r=await api('events');
 msg('Ereignisse',r.events.length?`<table style="border-collapse:collapse">${r.events.map(e=>`<tr><td style="padding:2px 10px 2px 0;white-space:nowrap">${new Date(e.ts*1000).toLocaleString('de-AT')}</td><td>${esc(e.msg)}</td></tr>`).join('')}</table>`:'Keine Ereignisse.')}
function discover(){win('Netzwerksuche',`<label>Netz (x.x.x.0/24)<input id="dc" value="192.168.88.0/24"></label><label>SNMP-Community<input id="dm" value="public"></label><div id="dr"></div>`,
 [['Schließen',w=>w.remove()],['Suchen',async w=>{const r=w.querySelector('#dr');r.textContent='Suche läuft … (ca. 5–15 s)';
  const x=await api('discover',{cidr:w.querySelector('#dc').value,community:w.querySelector('#dm').value});w._f=x.found;
  r.innerHTML=x.found.length?x.found.map((f,i)=>`<label style="grid-template-columns:20px 1fr"><input type="checkbox" data-i="${i}" ${f.known?'disabled':'checked'}>${esc(f.ip)} – ${esc(f.name||'(kein SNMP)')}${f.known?' (vorhanden)':''}</label>`).join(''):'Keine Geräte gefunden (nur /24-Netze).'}],
  ['Hinzufügen',async w=>{const items=[...w.querySelectorAll('#dr input:checked')].map(i=>w._f[i.dataset.i]);if(!items.length)return;
   await api('add_found',{items,map_id:M,community:w.querySelector('#dm').value});w.remove();load()}]])}
// ================= Werte im Kartensymbol =================
const VALSK='netmon_vals';let VALS=Object.assign({ping:1,cpu:1,mem:1,disk:1},(()=>{try{return JSON.parse(localStorage.getItem(VALSK)||'{}')}catch(e){return {}}})());
const valCls=(v,w,b)=>v>=b?' b':v>=w?' w':'';
function valsHtml(d){if(d.status!=1)return '';const c=[];
 if(VALS.ping&&d.ping_ms!=null){const p=Number(d.ping_ms);c.push(`<span class="vc${valCls(p,100,200)}">Ping ${p<1?'&lt;1':Math.round(p)} ms</span>`)}
 [['cpu','CPU'],['mem','RAM'],['disk','Disk']].forEach(([k,l])=>{if(VALS[k]&&d[k]!=null){const p=Number(d[k]);c.push(`<span class="vc${valCls(p,75,90)}">${l} ${Math.round(p)} %</span>`)}});
 return c.length?`<div class="vals">${c.join('')}</div>`:''}
function valsMenu(ev){ev.stopPropagation();const m=$('#menu');
 m.innerHTML=[['ping','Ping (Antwortzeit)'],['cpu','CPU-Last'],['mem','RAM-Auslastung'],['disk','Festplatte (höchste Belegung)']].map(([k,l])=>`<label class="vm"><input type="checkbox" data-v="${k}" ${VALS[k]?'checked':''}>${l}</label>`).join('')+'<div class="vm-h">Nur bei erreichbaren Geräten. CPU, RAM und Disk erscheinen, wenn die SNMP-Standardabfragen des Geräts sie liefern (Gerät bearbeiten).</div>';
 const b=ev.currentTarget.getBoundingClientRect();m.style.display='block';m.style.left=Math.max(4,Math.min(b.left,innerWidth-m.offsetWidth-8))+'px';m.style.top=b.bottom+'px';
 m.querySelectorAll('[data-v]').forEach(i=>i.onchange=()=>{VALS[i.dataset.v]=i.checked?1:0;try{localStorage.setItem(VALSK,JSON.stringify(VALS))}catch(e){}render()})}

// ================= Gruppen =================
const ROLEL={viewer:'Betrachter',operator:'Operator',admin:'Administrator'};
function reopen(title,fn){document.querySelectorAll('.win').forEach(e=>{if(e.getAttribute('aria-label')==title)e.remove()});fn()}
async function groupsMgr(){const r=await api('groups');
 const w=win('Benutzergruppen','<small>Eine Gruppe bündelt Karten und Benutzer. Mitglieder sehen die Karten der Gruppe (zusätzlich zu ihren eigenen) und verwalten gemeinsam die IP-Adressen der Gruppe.</small>'+
  (r.groups.length?`<table class="tb"><tr><th>Gruppe</th><th>Karten</th><th>Mitglieder</th><th>Subnetze</th><th></th></tr>${r.groups.map(g=>`<tr><td><b>${esc(g.name)}</b>${g.descr?`<br><small>${esc(g.descr)}</small>`:''}</td><td>${g.maps.length}</td><td>${g.users.length}</td><td>${g.subnets}</td><td style="white-space:nowrap"><button data-e="${g.id}">Bearbeiten</button> <button data-d="${g.id}" class="danger">Löschen</button></td></tr>`).join('')}</table>`:'<p class="muted">Noch keine Gruppen angelegt.</p>'),
  [['Schließen',w=>w.remove()],['Neue Gruppe …',()=>groupDlg(null,r)]]);
 w.querySelectorAll('[data-e]').forEach(b=>b.onclick=()=>groupDlg(r.groups.find(g=>g.id==b.dataset.e),r));
 w.querySelectorAll('[data-d]').forEach(b=>b.onclick=async()=>{const g=r.groups.find(x=>x.id==b.dataset.d);if(!confirm('Gruppe „'+g.name+'“ löschen? Die Mitglieder verlieren die Karten dieser Gruppe.'))return;const x=await api('group_delete',{id:g.id});if(x.err)return alert(x.err);reopen('Benutzergruppen',groupsMgr);load()})}
function groupDlg(g,r,cb){const x=g||{name:'',descr:'',maps:[],users:[]};
 const tree=(p,d)=>r.maps.filter(m=>m.parent_id==p).map(m=>`<label class="chk" style="padding-left:${d*18}px"><input type="checkbox" data-m="${m.id}" ${x.maps.includes(m.id)?'checked':''}>🗂 ${esc(m.name)}</label>`+tree(m.id,d+1)).join('');
 win(g?'Gruppe bearbeiten':'Neue Gruppe',`<label>Name<input id="gn" value="${esc(x.name)}"></label><label>Beschreibung<input id="gd" value="${esc(x.descr)}"></label>
  <b>Karten der Gruppe</b><div class="pick">${tree(0,0)||'<i>keine Karten vorhanden</i>'}</div>
  <b>Mitglieder</b><div class="pick">${r.users.map(u=>`<label class="chk"><input type="checkbox" data-u="${u.id}" ${x.users.includes(u.id)?'checked':''}>👤 ${esc(u.username)} <small>${ROLEL[u.role]||''}</small></label>`).join('')}</div>
  <small>Untermaps gewählter Karten sind automatisch enthalten. Administratoren sehen immer alle Karten und alle Gruppen. Benutzer mit der Einstellung „Alle Karten“ sind nicht eingeschränkt.</small>`,
  [['Abbrechen',w=>w.remove()],['Speichern',async w=>{const o=await api('group_save',{id:g?g.id:undefined,name:w.querySelector('#gn').value,descr:w.querySelector('#gd').value,
   maps:[...w.querySelectorAll('[data-m]:checked')].map(i=>+i.dataset.m),users:[...w.querySelectorAll('[data-u]:checked')].map(i=>+i.dataset.u)});
   if(o.err)return alert(o.err);w.remove();if(cb){cb();return}reopen('Benutzergruppen',groupsMgr);load()}]])}

// ================= IP-Verwaltung =================
const IP={gid:+(localStorage.getItem('netmon_ipgrp')||0),sid:null,mode:'grid',filter:'',groups:[],sub:null,canEdit:false,isAdmin:false,busy:false};
const ip2n=s=>String(s).split('.').reduce((a,o)=>a*256+(+o),0),n2ip=n=>[n>>>24,(n>>>16)&255,(n>>>8)&255,n&255].join('.');
const fmtT=t=>t?new Date(t*1000).toLocaleString('de-DE',{dateStyle:'short',timeStyle:'short'}):'–';
const STL={used:'Belegt',reserved:'Reserviert',dhcp:'DHCP-Pool',dev:'Gerät (Karte)',gw:'Gateway',net:'Netz/Broadcast',unk:'Aktiv, nicht eingetragen',free:'Frei'};
async function ipam(){if(V!='ipam')return;const r=await api('ipam_groups');if(V!='ipam'||!r.groups)return;
 IP.groups=r.groups;IP.canEdit=r.canEdit;IP.isAdmin=r.isAdmin;
 if(!IP.groups.some(g=>g.id==IP.gid))IP.gid=IP.groups[0]?IP.groups[0].id:0;
 const g=IP.groups.find(x=>x.id==IP.gid);if(g&&!g.subnets.some(s=>s.id==IP.sid))IP.sid=g.subnets[0]?g.subnets[0].id:null;
 IP.sub=null;if(IP.sid){const d=await api('ipam_subnet',{id:IP.sid});if(d.subnet)IP.sub=d;else IP.sid=null}
 ipamRender()}
function ipamRender(){const el=$('#ipam'),g=IP.groups.find(x=>x.id==IP.gid);
 if(!IP.groups.length){el.innerHTML=`<div class="ip-head"><h2>IP-Verwaltung</h2></div><div class="panel" style="padding:18px">${IP.isAdmin?'Es gibt noch keine Gruppe. Die IP-Adressen werden pro Gruppe gemeinsam verwaltet. Lege zuerst eine Gruppe an, danach kannst du Subnetze mit Name und Verwendung erfassen.<div style="margin-top:12px"><button id="ipnewgrp" class="primary">Gruppe anlegen …</button></div>':'Dir ist keine Gruppe zugeordnet. Bitte einen Administrator, dich in eine Gruppe aufzunehmen.'}</div>`;
  const ng=$('#ipnewgrp');if(ng)ng.onclick=async()=>{const r=await api('groups');groupDlg(null,r,()=>{load();ipam()})};return}
 el.innerHTML=`<div class="ip-head"><h2>IP-Verwaltung</h2><label style="display:flex;gap:8px;align-items:center">Gruppe<select id="ipg">${IP.groups.map(x=>`<option value="${x.id}" ${x.id==IP.gid?'selected':''}>${esc(x.name)}</option>`).join('')}</select></label><span class="sp"></span>${IP.canEdit?'<button id="ipnewsub" class="primary">+ Subnetz</button>':''}</div>
  <div class="ip-cols"><aside class="ip-list">${g.subnets.length?g.subnets.map(s=>{const st=s.stats,c=st.pct>=90?' b':st.pct>=75?' w':'';return `<div class="sn ${s.id==IP.sid?'on':''}" data-s="${s.id}"><b>${esc(s.name)}</b>${s.purpose?`<div class="m" style="color:var(--ink)">${esc(s.purpose)}</div>`:''}<div class="m"><span class="mono">${esc(s.cidr)}</span>${s.vlan?' · VLAN '+esc(s.vlan):''}</div><div class="ubar${c}"><i style="width:${Math.min(100,st.pct)}%"></i></div><div class="m">${st.taken} von ${st.total} belegt (${st.pct} %)</div></div>`}).join(''):`<div class="muted">In dieser Gruppe gibt es noch kein Subnetz.${IP.canEdit?' Lege mit „+ Subnetz“ das erste an (Name, Verwendung, Netz).':''}</div>`}${IP.canEdit?'<div class="sn add" id="ipaddsub">＋ Neues Subnetz</div>':''}</aside>
  <section class="ip-main" id="ipmain"></section></div>`;
 $('#ipg').onchange=e=>{IP.gid=+e.target.value;try{localStorage.setItem('netmon_ipgrp',IP.gid)}catch(x){}IP.sid=null;ipam()};
 if($('#ipnewsub'))$('#ipnewsub').onclick=()=>subnetDlg(null);if($('#ipaddsub'))$('#ipaddsub').onclick=()=>subnetDlg(null);
 el.querySelectorAll('[data-s]').forEach(e=>e.onclick=()=>{IP.sid=+e.dataset.s;IP.filter='';ipam()});
 ipamMain()}
function ipamMain(){const m=$('#ipmain');if(!m)return;if(!IP.sub){m.innerHTML='<div class="muted">Subnetz links auswählen.</div>';return}
 const d=IP.sub,s=d.subnet,st=d.stats,free=st.total-st.taken,big=s.total>1024;if(big)IP.mode='list';
 const E=IP.canEdit;
 m.innerHTML=`<div class="ip-t"><div><h3>${esc(s.name)} <span class="mono">${esc(s.cidr)}</span>${s.purpose?` <span class="chip ok">${esc(s.purpose)}</span>`:''}${s.vlan?` <span class="chip">VLAN ${esc(s.vlan)}</span>`:''}</h3><div class="muted">${s.gateway?'Gateway '+esc(s.gateway)+' · ':''}${st.total} nutzbare Adressen${s.descr?' · '+esc(s.descr):''}${s.scan_ts?' · letzter Scan '+fmtT(s.scan_ts):''}</div></div>
  <div class="ip-act">${E?'<button data-a="next">Nächste freie Adresse</button><button data-a="new">Neue Adresse</button><button data-a="range">Bereich …</button><button data-a="scan" '+(s.total>254?'disabled title="Scan nur bis /24"':'')+'>Scannen</button><button data-a="imp">Import</button>':''}<button data-a="exp">Export CSV</button>${E?'<button data-a="edit">Subnetz bearbeiten</button>':''}</div></div>
  <div class="ip-stats"><span><i style="background:var(--accent-soft);border-color:var(--accent)"></i>Belegt ${st.used}</span><span><i style="background:var(--warn-soft);border-color:var(--warn)"></i>Reserviert ${st.reserved}</span><span><i style="background:var(--line2);border-color:var(--unk)"></i>DHCP ${st.dhcp}</span><span><i style="background:var(--ok-soft);border-color:var(--ok)"></i>Geräte (Karte) ${st.device}</span>${st.gateway?'<span><i style="border-style:dashed"></i>Gateway</span>':''}<span><i style="background:var(--surface2)"></i>Frei ${free}</span>${(s.scan_ts&&d.alive.length)?'<span><i style="background:var(--bad-soft);border-color:var(--bad)"></i>Aktiv, nicht eingetragen</span><span><i style="background:var(--ok);border-radius:50%;width:8px;height:8px"></i>antwortet auf Ping</span>':''}</div>
  <div class="ip-filter"><div class="seg"><button data-m="grid" class="${IP.mode=='grid'?'on':''}" ${big?'disabled':''}>Raster</button><button data-m="list" class="${IP.mode=='list'?'on':''}">Liste</button></div><input id="ipf" placeholder="Filter: IP, Hostname, MAC, Beschreibung …" value="${esc(IP.filter)}"></div><div id="ipbody"></div>`;
 m.querySelectorAll('[data-a]').forEach(b=>b.onclick=()=>ipAction(b.dataset.a,b));
 m.querySelectorAll('[data-m]').forEach(b=>b.onclick=()=>{IP.mode=b.dataset.m;ipamMain()});
 $('#ipf').oninput=e=>{IP.filter=e.target.value;ipBody()};ipBody()}
function ipRows(){const d=IP.sub,s=d.subnet,ipm={},dvm={};d.ips.forEach(e=>ipm[e.ipn]=e);d.devices.forEach(v=>{if(!dvm[v.ipn])dvm[v.ipn]=v});const al=new Set(d.alive),gw=s.gateway?ip2n(s.gateway):-1;
 const state=n=>{if(s.bits<=30&&(n==s.first||n==s.last))return{c:'net',t:n==s.first?'Netzadresse':'Broadcast-Adresse'};
  const e=ipm[n];if(e)return{c:e.status,e,dv:dvm[n]};if(dvm[n])return{c:'dev',dv:dvm[n]};if(n==gw)return{c:'gw'};if(al.has(n))return{c:'unk'};return{c:'free'}};
 return{ipm,dvm,al,gw,state}}
function ipBody(){const b=$('#ipbody');if(!b)return;const d=IP.sub,s=d.subnet,R=ipRows(),f=IP.filter.trim().toLowerCase();
 const txt=(n,x)=>[n2ip(n),x.e?x.e.hostname:'',x.e?x.e.mac:'',x.e?x.e.descr:'',x.dv&&x.dv.name?x.dv.name:'',STL[x.c]||''].join(' ').toLowerCase();
 const tip=(n,x)=>[n2ip(n),STL[x.c]+(x.t?' ('+x.t+')':''),x.e&&x.e.hostname,x.dv&&(x.dv.name||'Gerät (kein Zugriff)'),x.e&&x.e.mac,x.e&&x.e.descr].filter(Boolean).join(' · ');
 const nums=[];for(let n=s.ufirst;n<=s.ulast;n++)nums.push(n);
 if(IP.mode=='grid'){const all=s.bits<=30?[s.first,...nums,s.last]:nums;
  b.innerHTML=`<div class="ip-grid">${all.map(n=>{const x=R.state(n),hit=!f||txt(n,x).includes(f),lab=s.bits>=24?n&255:((n>>>8)&255)+'.'+(n&255);
   return `<div class="ic2 ${x.c} ${R.al.has(n)?'al':''}" data-n="${n}" title="${esc(tip(n,x))}" style="${hit?'':'opacity:.18'}">${lab}</div>`}).join('')}</div>`;
  b.querySelectorAll('[data-n]').forEach(e=>e.onclick=()=>ipCell(+e.dataset.n,R))}
 else{const rows=nums.map(n=>({n,x:R.state(n)})).filter(r=>r.x.c!='free'&&r.x.c!='net').filter(r=>!f||txt(r.n,r.x).includes(f));
  b.innerHTML=rows.length?`<div class="ip-tbl"><table class="tb"><tr><th>IP-Adresse</th><th>Name</th><th>MAC</th><th>Status</th><th>Beschreibung</th><th>Zuletzt gesehen</th><th>Geändert</th></tr>${rows.map(({n,x})=>`<tr class="r" data-n="${n}"><td class="mono">${n2ip(n)}</td><td>${esc(x.e&&x.e.hostname||'')}${x.dv?`${x.e&&x.e.hostname?'<br>':''}<small>📍 ${esc(x.dv.name||'Gerät (kein Zugriff)')}</small>`:''}</td><td class="mono">${esc(x.e?x.e.mac:'')}</td><td>${STL[x.c]}</td><td>${esc(x.e?x.e.descr:'')}</td><td>${x.e&&x.e.seen?fmtT(x.e.seen):R.al.has(n)?'beim letzten Scan':'–'}</td><td><small>${x.e?esc(x.e.upd_by)+'<br>'+fmtT(x.e.upd):''}</small></td></tr>`).join('')}</table></div>`:'<div class="muted" style="margin-top:12px">Keine Einträge'+(f?' für diesen Filter':'')+'.</div>';
  b.querySelectorAll('[data-n]').forEach(e=>e.onclick=()=>ipCell(+e.dataset.n,R))}}
function ipCell(n,R){const x=R.state(n);if(x.c=='net'||x.c=='gw')return;
 if(x.c=='dev'||(x.dv&&!x.e)){const v=x.dv;const w=win(n2ip(n),`<p>Diese Adresse gehört zu einem Gerät auf der Karte: <b>${esc(v.name||'Gerät (kein Zugriff)')}</b>.</p>${IP.canEdit?'<p class="muted">Du kannst sie zusätzlich mit Hostname, MAC und Beschreibung eintragen.</p>':''}`,
  [['Schließen',w=>w.remove()],...(v.id?[['Auf Karte zeigen',w=>{w.remove();focusDev(v.id)}]]:[]),...(IP.canEdit?[['Eintragen …',w=>{w.remove();ipDlg(null,n2ip(n))}]]:[])]);return}
 if(!IP.canEdit){if(x.e)ipInfo(x.e);return}
 ipDlg(x.e||null,n2ip(n))}
function ipInfo(e){msg(e.ip,'<pre>'+esc(`Name: ${e.hostname||'–'}\nMAC: ${e.mac||'–'}\nStatus: ${STL[e.status]}\nBeschreibung: ${e.descr||'–'}\nGeändert: ${e.upd_by} ${fmtT(e.upd)}`)+'</pre>')}
function ipDlg(e,ip){const s=IP.sub.subnet,x=e||{ip:ip||'',hostname:'',mac:'',status:'used',descr:''};
 const dv=IP.sub.devices.find(d=>x.ip&&d.ipn==ip2n(x.ip));
 win(e?'Adresse '+e.ip:'Neue Adresse',`<label>IP-Adresse<input id="pip" value="${esc(x.ip)}" ${e?'readonly':''}></label><label>Hostname<input id="phn" value="${esc(x.hostname)}"></label><label>MAC-Adresse<input id="pmac" value="${esc(x.mac)}" placeholder="aa:bb:cc:dd:ee:ff"></label>
  <label>Status<select id="pst">${[['used','Belegt'],['reserved','Reserviert'],['dhcp','DHCP-Pool']].map(([v,l])=>`<option value="${v}" ${x.status==v?'selected':''}>${l}</option>`).join('')}</select></label><label>Beschreibung<input id="pds" value="${esc(x.descr)}"></label>
  ${dv?`<div class="muted">Auf der Karte: <b>${esc(dv.name||'Gerät (kein Zugriff)')}</b></div>`:''}${e&&e.upd?`<div class="muted">Zuletzt geändert von ${esc(e.upd_by)} am ${fmtT(e.upd)}${e.seen?' · zuletzt gesehen '+fmtT(e.seen):''}</div>`:''}<div id="ipres" style="min-height:1.3em"></div>`,
  [['Abbrechen',w=>w.remove()],['Ping',async w=>{const r=w.querySelector('#ipres');r.textContent='Ping …';const a=await api('ip_ping',{subnet_id:s.id,ip:w.querySelector('#pip').value});r.innerHTML=a.err?`<span class="chip bad">${esc(a.err)}</span>`:a.ms!=null?`<span class="chip ok">antwortet · ${Number(a.ms).toFixed(1)} ms</span>`:'<span class="chip bad">keine Antwort</span>'}],
   ...(e?[['Löschen',async w=>{if(!confirm('Adresse '+e.ip+' freigeben (Eintrag löschen)?'))return;const a=await api('ip_delete',{id:e.id});if(a.err)return alert(a.err);w.remove();ipam()}]]:[]),
   ['Speichern',async w=>{const a=await api('ip_save',{subnet_id:s.id,id:e?e.id:undefined,ip:w.querySelector('#pip').value,hostname:w.querySelector('#phn').value,mac:w.querySelector('#pmac').value,status:w.querySelector('#pst').value,descr:w.querySelector('#pds').value});
    if(a.err)return alert(a.err);w.remove();if(a.warn)alert(a.warn);ipam()}]])}
function subnetDlg(s){const gid=s?s.group_id:IP.gid,g=IP.groups.find(x=>x.id==gid),x=s||{name:'',purpose:'',cidr:'',vlan:'',gateway:'',descr:''};
 win(s?'Subnetz bearbeiten':'Neues Subnetz',`<div class="muted">Gruppe: <b>${esc(g?g.name:'')}</b></div><label>Name<input id="sn" value="${esc(x.name)}" placeholder="z. B. Büro LAN"></label><label>Verwendung<input id="su" list="purl" value="${esc(x.purpose||'')}" placeholder="z. B. Server, Gäste-WLAN, VoIP"></label><datalist id="purl">${['Server','Arbeitsplätze (Clients)','WLAN','Gäste-WLAN','VoIP / Telefonie','Management','DMZ','Drucker','Kameras / Überwachung','IoT / Gebäudetechnik','Transfernetz / WAN','VPN'].map(v=>`<option value="${v}">`).join('')}</datalist><label>Netz (CIDR)<input id="sc" value="${esc(x.cidr)}" placeholder="192.168.10.0/24"></label><label>VLAN<input id="sv" value="${esc(x.vlan)}"></label><label>Gateway<input id="sg" value="${esc(x.gateway)}" placeholder="192.168.10.1"></label><label>Beschreibung<input id="sd" value="${esc(x.descr)}"></label>
  <small>IPv4, Netzgrößen von /16 bis /32. Subnetze einer Gruppe dürfen sich nicht überschneiden.</small>`,
  [['Abbrechen',w=>w.remove()],...(s?[['Löschen',async w=>{const n=IP.sub?IP.sub.ips.length:0;if(!confirm('Subnetz „'+s.name+'“ mit allen '+n+' Adress-Einträgen löschen?'))return;const a=await api('subnet_delete',{id:s.id});if(a.err)return alert(a.err);w.remove();IP.sid=null;ipam()}]]:[]),
   ['Speichern',async w=>{const a=await api('subnet_save',{id:s?s.id:undefined,group_id:gid,name:w.querySelector('#sn').value,purpose:w.querySelector('#su').value,cidr:w.querySelector('#sc').value,vlan:w.querySelector('#sv').value,gateway:w.querySelector('#sg').value,descr:w.querySelector('#sd').value});
    if(a.err)return alert(a.err);w.remove();IP.sid=a.id;ipam()}]])}
function rangeDlg(){const s=IP.sub.subnet;
 win('Bereich eintragen',`<label>Von<input id="rf" value="${n2ip(s.ufirst)}"></label><label>Bis<input id="rt" value="${n2ip(Math.min(s.ulast,s.ufirst+9))}"></label><label>Status<select id="rs"><option value="reserved">Reserviert</option><option value="dhcp">DHCP-Pool</option><option value="used">Belegt</option></select></label><label>Beschreibung<input id="rd" placeholder="z. B. DHCP-Bereich"></label><small>Bereits eingetragene Adressen bleiben unverändert. Maximal 1024 Adressen auf einmal.</small>`,
  [['Abbrechen',w=>w.remove()],['Eintragen',async w=>{const a=await api('ip_range',{subnet_id:s.id,from:w.querySelector('#rf').value,to:w.querySelector('#rt').value,status:w.querySelector('#rs').value,descr:w.querySelector('#rd').value});
   if(a.err)return alert(a.err);w.remove();ipam();msg('Bereich',`${a.added} Adresse(n) eingetragen`+(a.skipped?`, ${a.skipped} waren schon vorhanden.`:'.'))}]])}
function importDlg(){const s=IP.sub.subnet;
 win('CSV-Import',`<small>Eine Adresse pro Zeile: <b>ip;hostname;mac;status;beschreibung</b> (Trennzeichen Semikolon, Komma oder Tab). Status: belegt, reserviert oder dhcp. Eine Kopfzeile ist erlaubt. Vorhandene Adressen werden aktualisiert.</small><textarea id="csv" rows="10" style="width:100%;font-family:ui-monospace,monospace" placeholder="${esc(n2ip(s.ufirst+1))};server01;aa:bb:cc:dd:ee:ff;belegt;Dateiserver"></textarea><input type="file" id="csvf" accept=".csv,.txt">`,
  [['Abbrechen',w=>w.remove()],['Importieren',async w=>{const a=await api('ip_import',{subnet_id:s.id,csv:w.querySelector('#csv').value});if(a.err)return alert(a.err);w.remove();ipam();
   msg('Import',`${a.added} neu, ${a.updated} aktualisiert, ${a.skipped} übersprungen.`+((a.errors||[]).length?'\n'+a.errors.map(x=>esc(x)).join('<br>'):''))}]]).querySelector('#csvf').onchange=e=>{const f=e.target.files[0];if(f)f.text().then(t=>$('#csv').value=t)}}
function ipExport(){const s=IP.sub.subnet,q=v=>String(v??'').replace(/[;\r\n]+/g,' ');
 const rows=[['ip','hostname','mac','status','beschreibung'],...IP.sub.ips.map(e=>[e.ip,e.hostname,e.mac,e.status,e.descr])];
 saveFile(new Blob(['\ufeff'+rows.map(r=>r.map(q).join(';')).join('\r\n')],{type:'text/csv;charset=utf-8'}),(s.name.replace(/[^\w.-]+/g,'_')||'subnetz')+'_'+s.cidr.replace('/','-')+'.csv')}
async function ipAction(a,btn){const d=IP.sub,s=d.subnet;
 if(a=='new')ipDlg(null,'');
 else if(a=='next'){const r=await api('ip_next',{id:s.id});if(r.err)return alert(r.err);ipDlg(null,r.ip)}
 else if(a=='range')rangeDlg();else if(a=='imp')importDlg();else if(a=='exp')ipExport();
 else if(a=='edit')subnetDlg(s);
 else if(a=='scan'){if(!confirm('Alle '+s.total+' Adressen von '+s.cidr+' per Ping prüfen? Das kann bis zu einer Minute dauern.'))return;IP.busy=true;btn.disabled=true;btn.textContent='Scanne …';
  const r=await api('ip_scan',{id:s.id});IP.busy=false;if(r.err){alert(r.err);return ipam()}await ipam();msg('Scan abgeschlossen',`${r.total} Adressen geprüft: ${r.alive} antworten, davon ${r.unknown} ohne Eintrag (im Raster rot markiert).`)}}
setInterval(()=>{if(V=='ipam'&&!IP.busy&&!document.querySelector('.win'))ipam()},15000);

async function syscheck(){const r=await api('syscheck');const ST={ok:['ok','✔ in Ordnung'],warn:['','! Hinweis'],bad:['bad','✖ Problem']};
 win('Systemprüfung',`<small>Prüft, ob der Webserver-Benutzer alles darf, was NetMon braucht. Probleme werden hier mit der Ursache und einer Lösung angezeigt.</small><table class="tb">${(r.rows||[]).map(x=>`<tr><td style="white-space:nowrap"><span class="chip ${ST[x.st][0]}">${ST[x.st][1]}</span></td><td><b>${esc(x.name)}</b><br>${esc(x.detail)}${x.hint&&x.st!='ok'?`<br><small class="muted">Lösung: ${esc(x.hint)}</small>`:''}</td></tr>`).join('')}</table>`,
  [['Schließen',w=>w.remove()],['Erneut prüfen',w=>{w.remove();syscheck()}]])}
// ================= Anwendung: Name & Logo, Geräte-Bilder =================
const BLOGO='<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="5" r="2.4"/><circle cx="5" cy="18" r="2.4"/><circle cx="19" cy="18" r="2.4"/><path d="M12 7.4 6.2 16M12 7.4 17.8 16M7.4 18h9.2"/></svg>';
function applyBrand(){const st=S.settings||{},n=st.app_name||'NetMon',lg=st.logo||null,br=$('#brand');if(!br)return;const key=n+'|'+(lg||'');if(br.dataset.k===key)return;br.dataset.k=key;
 br.innerHTML=(lg?`<img class="blogo" src="${esc(lg)}" alt="">`:BLOGO)+`<span id="bname">${esc(n)}</span>`;document.title=n;
 let ic=document.querySelector('link[rel=icon]');if(lg){if(!ic){ic=document.createElement('link');ic.rel='icon';document.head.appendChild(ic)}ic.href=lg}else if(ic)ic.remove()}
const IMGACC='.png,.jpg,.jpeg,.gif,.webp,.svg,image/*';
async function upload(fd){try{return await (await fetch('asset.php',{method:'POST',body:fd,headers:{'X-Requested-With':'netmon'}})).json()}catch(e){return{err:'Upload fehlgeschlagen (Anmeldung abgelaufen oder Serverfehler)'}}}
function brandDlg(){const st=S.settings||{};
 const w=win('Anwendung: Name und Logo',`<label>Name der Anwendung<input id="bn" maxlength="40" value="${esc(st.app_name||'NetMon')}"></label><small>Erscheint oben links, im Browser-Tab, auf der Anmeldeseite und in Alarm-Nachrichten.</small>
  <b>Logo</b><div class="blogo-prev" id="blp">${st.logo?`<img src="${esc(st.logo)}" alt="">`:'<span class="muted">Kein eigenes Logo – es wird das Standard-Symbol verwendet.</span>'}</div>
  <label>Neues Logo<input id="blf" type="file" accept="${IMGACC}"></label>
  <small>PNG, JPEG, GIF, WebP oder SVG, höchstens 1 MB. Am besten quer oder quadratisch mit transparentem Hintergrund (Anzeige etwa 28 px hoch).</small>
  ${st.logo?'<div><button type="button" id="bld" class="danger">Logo entfernen</button></div>':''}<div id="bmsg" style="min-height:1.3em"></div>`,
  [['Abbrechen',w=>w.remove()],['Speichern',async w=>{const name=w.querySelector('#bn').value.trim(),f=w.querySelector('#blf').files[0],me=w.querySelector('#bmsg');
   if(!name){me.innerHTML='<span class="chip bad">Bitte einen Namen eintragen</span>';return}
   let r;if(f){const fd=new FormData();fd.append('a','logo');fd.append('name',name);fd.append('file',f);r=await upload(fd)}else r=await api('brand_save',{name});
   if(r.err){me.innerHTML=`<span class="chip bad">${esc(r.err)}</span>`;return}await load();w.remove()}]]);
 w.querySelector('#blf').onchange=e=>{const f=e.target.files[0];if(f)w.querySelector('#blp').innerHTML=`<img src="${URL.createObjectURL(f)}" alt="">`};
 const bd=w.querySelector('#bld');if(bd)bd.onclick=async()=>{await api('logo_del');await load();w.remove();brandDlg()}}
const devIcon=d=>{const v=S.imgs&&S.imgs[d.image_id];return d.image_id&&v?`<img class="dimg" src="asset.php?i=${d.image_id}&v=${v}" alt="">`:(ICONS[d.type]||ICONS.generic)};
function imgChanged(){document.querySelectorAll('.imgpick').forEach(p=>p._refresh&&p._refresh());load()}
async function imagesMgr(){const r=await api('images'),I=r.images||[];
 const w=win('Geräte-Bilder',`<small>Eigene Bilder für Geräte auf der Karte (z. B. Foto oder Herstellersymbol). Beim Anlegen und Bearbeiten eines Geräts wählst du sie unter „Symbol / Bild“ aus. PNG, JPEG, GIF, WebP oder SVG, je höchstens 1 MB, am besten quadratisch mit transparentem Hintergrund (Anzeige 36 × 36 Pixel).</small>
  ${I.length?`<div class="igrid">${I.map(i=>`<div class="ig"><div class="th"><img src="asset.php?i=${i.id}&v=${i.ver}" alt=""></div><input data-n="${i.id}" maxlength="60" value="${esc(i.name)}" aria-label="Name"><small>${i.used?i.used+' Gerät'+(i.used==1?'':'e'):'nicht verwendet'} · ${esc(i.ext.toUpperCase())}${i.w?` · ${i.w}×${i.h}`:''}</small><button type="button" class="danger" data-d="${i.id}">Löschen</button></div>`).join('')}</div>`:'<p class="muted">Noch keine Bilder hochgeladen.</p>'}
  <b>Bilder hinzufügen</b><input id="imf" type="file" multiple accept="${IMGACC}"><small>Mehrere Dateien gleichzeitig möglich. Der Dateiname wird zum Namen des Bildes und lässt sich danach ändern.</small><div id="imm" style="min-height:1.3em"></div>`,
  [['Schließen',w=>w.remove()],['Hochladen',async w=>{const fs=[...w.querySelector('#imf').files],me=w.querySelector('#imm');if(!fs.length){me.innerHTML='<span class="chip bad">Bitte Dateien wählen</span>';return}
   me.textContent='Lade hoch …';const fd=new FormData();fd.append('a','img');fs.forEach(f=>fd.append('files[]',f));const r=await upload(fd);
   if(r.err){me.innerHTML=`<span class="chip bad">${esc(r.err)}</span>`;return}
   if((r.errors||[]).length)alert('Nicht alle Dateien wurden übernommen:\n'+r.errors.join('\n'));reopen('Geräte-Bilder',imagesMgr);imgChanged()}]]);
 w.querySelectorAll('[data-n]').forEach(i=>i.onchange=async()=>{const a=await api('img_save',{id:+i.dataset.n,name:i.value});if(a.err){alert(a.err);reopen('Geräte-Bilder',imagesMgr)}else imgChanged()});
 w.querySelectorAll('[data-d]').forEach(b=>b.onclick=async()=>{const im=I.find(x=>x.id==b.dataset.d);if(!confirm('Bild „'+im.name+'“ löschen?'+(im.used?'\n'+im.used+' Gerät(e) erhalten wieder das Standard-Symbol.':'')))return;await api('img_del',{id:im.id});reopen('Geräte-Bilder',imagesMgr);imgChanged()})}

// ================= App/Touch: Dateien speichern, Finger-Bedienung, Web-App =================
function saveFile(blob,name){ // in der Android-App über die Brücke speichern, sonst normaler Download
  if(window.NetMonApp&&NetMonApp.saveFile){const r=new FileReader();r.onload=()=>NetMonApp.saveFile(name,blob.type||'application/octet-stream',String(r.result).split(',')[1]||'');r.readAsDataURL(blob);return}
  const a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download=name;a.click();setTimeout(()=>URL.revokeObjectURL(a.href),2000)}
(function(){ // Geräte und Karten mit dem Finger verschieben: Touch-Ereignisse in Maus-Ereignisse übersetzen (Tippen und langes Drücken funktionieren ohnehin)
 let st=null;const me=(type,x,y)=>new MouseEvent(type,{bubbles:true,cancelable:true,view:window,clientX:x,clientY:y,screenX:x,screenY:y,button:0,buttons:type=='mouseup'?0:1});
 addEventListener('touchstart',e=>{if(e.touches.length!==1||e.target.closest('.win,#menu')){st=null;return}const n=e.target.closest('#map .n');if(!n||L<1){st=null;return}const t=e.touches[0];st={n,x:t.clientX,y:t.clientY,id:t.identifier,on:false}},{passive:true});
 addEventListener('touchmove',e=>{if(!st)return;const t=[...e.touches].find(q=>q.identifier==st.id);if(!t)return;
  if(!st.on){if(Math.hypot(t.clientX-st.x,t.clientY-st.y)<8)return;st.on=true;st.n.dispatchEvent(me('mousedown',st.x,st.y))}
  e.preventDefault();document.dispatchEvent(me('mousemove',t.clientX,t.clientY))},{passive:false});
 const end=e=>{if(!st)return;if(st.on){if(e.cancelable)e.preventDefault();document.dispatchEvent(me('mouseup',0,0))}st=null};
 addEventListener('touchend',end,{passive:false});addEventListener('touchcancel',end)})();
if('serviceWorker' in navigator&&(location.protocol==='https:'||location.hostname==='localhost'))navigator.serviceWorker.register('sw.js').catch(()=>{});
load();setInterval(load,5000);
</script></body></html>
