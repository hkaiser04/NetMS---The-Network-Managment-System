<?php require __DIR__.'/lib/core.php'; if(empty($_SESSION['ok'])){ header('Location: login.php'); exit; } ?>
<!doctype html><html lang="de"><head><meta charset="utf-8"><title>NetMon</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
:root{--bg:#f4f4f2;--bar:#e6e6e1;--bd:#9a9a94;--ok:#2e9e3f;--bad:#d32f2f;--unk:#999;color-scheme:light}
@media (prefers-color-scheme:dark){:root{--bg:#25272b;--bar:#34373c;--bd:#5b5f66;color-scheme:dark}body{color:#e6e6e6}.win,#menu,#tip,.panel,.kpi{background:#33363b!important;color:#e6e6e6}.win h3,.panel h4,#menu .hd{color:#e6e6e6!important}.n .lbl{background:#25272bcc!important;color:#ddd}}
*{box-sizing:border-box}body{margin:0;font:13px "Segoe UI",Tahoma,sans-serif;height:100vh;display:flex;flex-direction:column;overflow:hidden}
#bar{background:var(--bar);border-bottom:1px solid var(--bd);padding:4px 6px;display:flex;gap:4px;align-items:center}
#dash{display:none;flex:1;overflow:auto;padding:12px;background:var(--bg)}
.kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-bottom:12px}
.kpi{background:#fff;border:1px solid var(--bd);padding:8px 12px;border-left:5px solid var(--unk);font-size:12px}.kpi b{display:block;font-size:26px}
.kpi.ok{border-left-color:var(--ok)}.kpi.bad{border-left-color:var(--bad)}.kpi.warn{border-left-color:#e08a00}
.panel{background:#fff;border:1px solid var(--bd);margin-bottom:12px}.panel h4{margin:0;padding:6px 10px;background:var(--bar);font-size:13px;color:#000}
.panel table{width:100%;border-collapse:collapse}.panel td,.panel th{padding:4px 10px;text-align:left;border-top:1px solid #0001;vertical-align:top}
.panel tr.acked td:not(:last-child){opacity:.55}.panel tr.pr{cursor:pointer}.panel tr.pr:hover{background:#2f6fd622}.cols{display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:12px}
#bgimg{position:absolute;left:0;top:0;background-repeat:no-repeat;background-size:100% 100%;pointer-events:none;display:none}.n.m .ic{border-style:dashed;border-radius:10px}.n.flash .ic{animation:fl .5s 3}@keyframes fl{50%{transform:scale(1.3)}}
button.adm{display:none}button,input,select,textarea{font:inherit}button{padding:3px 10px;border:1px solid var(--bd);background:linear-gradient(#fff,#e2e2dd);border-radius:2px;cursor:pointer;color:#000}
#map{flex:1;position:relative;overflow:auto;background:var(--bg);background-image:linear-gradient(#0001 1px,transparent 1px),linear-gradient(90deg,#0001 1px,transparent 1px);background-size:20px 20px}
#canvas{position:relative;width:3000px;height:2000px}svg#lines{position:absolute;inset:0;width:100%;height:100%;pointer-events:none}
.n{position:absolute;width:84px;text-align:center;cursor:default;user-select:none}
.n .ic{width:44px;height:44px;margin:0 auto;border:2px solid var(--unk);border-radius:6px;background:#fff;color:#333;display:grid;place-items:center;font-size:24px}
.n.up .ic{border-color:var(--ok);box-shadow:0 0 0 2px #2e9e3f44}.n.warn .ic{border-color:#e08a00;box-shadow:0 0 0 3px #e08a0077}.n.down .ic{border-color:var(--bad);background:#ffd9d9;box-shadow:0 0 0 2px #d32f2f55}
.n .lbl{font-size:11px;background:#fffc;display:inline-block;padding:0 3px;margin-top:2px;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.n.sel .lbl{background:#2f6fd6;color:#fff}
#tip,#menu,.win{position:fixed;background:#fffffa;border:1px solid var(--bd);box-shadow:2px 3px 10px #0005;z-index:50}
#tip{display:none;padding:8px 10px;min-width:260px;pointer-events:none;font-size:12px}#tip h4{margin:0 0 4px;font-size:13px}
#tip table{width:100%;border-collapse:collapse;margin-top:4px}#tip td,#tip th{padding:1px 4px;text-align:right}#tip td:first-child,#tip th:first-child{text-align:left}
#menu{display:none;min-width:190px;padding:2px 0}#menu div{padding:4px 18px 4px 12px;position:relative;white-space:nowrap}#menu div:hover{background:#2f6fd6;color:#fff}
#menu hr{border:0;border-top:1px solid var(--bd);margin:2px 0}#menu .sub:after{content:"▸";position:absolute;right:6px}
#menu .sm{display:none;position:absolute;left:100%;top:-3px;background:inherit;border:1px solid var(--bd);min-width:170px;color:inherit}#menu .sub:hover>.sm{display:block}
#menu .hd{font-weight:600;background:var(--bar);color:#000;pointer-events:none}
.win{left:50%;top:80px;transform:translateX(-50%);min-width:380px;max-width:92vw;max-height:80vh;overflow:auto;padding:0}
.win h3{margin:0;padding:6px 10px;background:var(--bar);font-size:13px;color:#000;display:flex;justify-content:space-between}
.win .b{padding:10px;display:grid;gap:6px}.win label{display:grid;grid-template-columns:120px 1fr;gap:6px;align-items:center}
.win pre{margin:0;max-height:50vh;overflow:auto;background:#111;color:#cfc;padding:8px;white-space:pre-wrap}
.win .row{display:flex;gap:4px}.win .row input{flex:1}.win .ft{display:flex;justify-content:flex-end;gap:6px;padding:8px 10px}
</style></head><body>
<div id="bar"><button id="vmap" onclick="view('map')">🗺 Karte</button><button id="vdash" onclick="view('dash')">📊 Dashboard</button><span style="width:10px"></span><button onclick="mapMenu(event)">🗂 Karten ▾</button><span id="crumb" style="margin:0 8px"></span><button class="adm" onclick="editDev()">+ Gerät</button><button onclick="events()">🔔 Ereignisse</button><button class="adm" onclick="discover()">🔍 Netzwerksuche</button><button class="adm" onclick="settingsMenu(event)">⚙ Einstellungen ▾</button><span id="stat" style="margin-left:auto"></span><span id="me" style="margin:0 8px"></span><a href="logout.php">Abmelden</a></div>
<div id="map"><div id="canvas"><div id="bgimg"></div><svg id="lines"></svg></div></div>
<div id="dash"></div><div id="tip"></div><div id="menu"></div><div id="wins"></div>
<script>
const ICONS={router:'◎',switch:'▤',server:'▣',ap:'◉',pc:'▭',generic:'●'};
let S={devices:[],links:[],scripts:[],settings:{features:{},custom:[]}},drag=null,linkFrom=null,tipT=null,tipI=null,sel=null;
const $=s=>document.querySelector(s),esc=s=>String(s??'').replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
async function api(a,d){const r=await fetch('api.php?a='+a,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(d||{})});if(r.status==401)location='login.php';if(r.status==403)alert('Keine Berechtigung');return r.json()}
const bps=v=>v>=1e9?(v/1e9).toFixed(2)+' Gbps':v>=1e6?(v/1e6).toFixed(2)+' Mbps':v>=1e3?(v/1e3).toFixed(1)+' kbps':Math.round(v)+' bps';
async function load(){if(drag)return;const r=await api('list');Object.assign(S,r);L=S.me.level;if(!(S.maps||[]).some(m=>m.id==M))M=((S.maps||[]).find(m=>m.parent_id==0)||{id:0}).id;userbar();badge();render();if(V=='dash')dashboard();
 const up=S.devices.filter(d=>d.status==1).length;$('#stat').textContent=up+' / '+S.devices.length+' online'}
function render(){const c=$('#canvas');c.querySelectorAll('.n').forEach(e=>e.remove());
 S.devices.filter(d=>d.map_id==M).forEach(d=>{const e=document.createElement('div');e.className='n '+(d.status==1?'up':'down')+(d.trap>0||d.breach>0?' warn':'')+(sel==d.id?' sel':'');e.dataset.id=d.id;e.style.left=d.x+'px';e.style.top=d.y+'px';
  e.innerHTML=`<div class="ic">${ICONS[d.type]||'●'}</div><div class="lbl">${esc(d.name)}${d.alert_off==1?' 🔕':''}${(S.ackdev||[]).includes(d.id)?' ✔':''}</div>`;
  e.onmousedown=ev=>{if(ev.button)return;hideTip();if(linkFrom){api('link',{a:linkFrom,b:d.id}).then(()=>{linkFrom=null;load()});return}
   sel=d.id;if(L<1)return;drag={d,e,dx:ev.clientX-d.x,dy:ev.clientY-d.y,moved:0}};
  e.onmouseenter=ev=>{if(drag)return;clearTimeout(tipT);tipT=setTimeout(()=>showTip(d,e),350)};e.onmouseleave=hideTip;
  e.oncontextmenu=ev=>{ev.preventDefault();hideTip();sel=d.id;ctx(d,ev.clientX,ev.clientY)};e.ondblclick=()=>L>=2&&editDev(d);c.appendChild(e)});(S.maps||[]).filter(m=>m.parent_id==M).forEach(mapNode);drawLines();crumb();applyBg()}
function drawLines(){$('#lines').innerHTML=S.links.map(l=>{const a=S.devices.find(d=>d.id==l.a),b=S.devices.find(d=>d.id==l.b);
 return a&&b&&a.map_id==M&&b.map_id==M?`<line x1="${a.x+42}" y1="${a.y+22}" x2="${b.x+42}" y2="${b.y+22}" stroke="${a.status==1&&b.status==1?'#2e9e3f':'#d32f2f'}" stroke-width="2"/>`:''}).join('')}
addEventListener('mousemove',ev=>{if(!drag)return;const m=$('#map'),x=Math.max(0,Math.round((ev.clientX-drag.dx)/10)*10),y=Math.max(0,Math.round((ev.clientY-drag.dy)/10)*10);
 if(x!=drag.d.x||y!=drag.d.y)drag.moved=1;drag.d.x=x;drag.d.y=y;drag.e.style.left=x+'px';drag.e.style.top=y+'px';drawLines()});
addEventListener('mouseup',()=>{if(drag){if(drag.moved)api(drag.map?'map_move':'move',{id:drag.d.id,x:drag.d.x,y:drag.d.y});drag=null}});
// ---- Hover-Fenster ----
async function fillTip(d){const i=await api('info',{id:d.id});if(!tipI)return;
 $('#tip').innerHTML=`<h4>${esc(i.name)} <span style="color:${i.status?'#2e9e3f':'#d32f2f'}">● ${i.status?'online':'offline'}</span></h4>
 <div>IP: ${esc(i.ip)}</div><div>Ping: <b>${i.ping!=null?i.ping.toFixed(1)+' ms':'keine Antwort'}</b></div><div>Software: ${esc(i.version||'–')}</div>${i.sensors.length?'<div>'+i.sensors.map(s=>esc(s.name)+': <b'+(s.bad?' style="color:#d32f2f"':'')+'>'+s.v+' '+esc(s.unit)+(s.bad?' ⚠':'')+'</b>').join(' · ')+'</div>':''}
 ${i.ifaces.length?`<table><tr><th>Interface</th><th>↓ RX</th><th>↑ TX</th><th>Last</th></tr>${i.ifaces.map(f=>`<tr${f.bad||f.down?' style="color:#d32f2f;font-weight:600"':''}><td>${esc(f.name)}${f.down?' ⛔':f.bad?' ⚠':''}</td><td>${bps(f.in_bps)}</td><td>${bps(f.out_bps)}</td><td>${f.down?'DOWN':f.util!=null?f.util+' %':'–'}</td></tr>`).join('')}</table>`:'<div style="color:#888;margin-top:4px">Keine SNMP-Interfacedaten</div>'}`;placeTip()}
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
 add('Ping',async()=>{const i=await api('info',{id:d.id});msg('Ping '+d.name,`<pre>${i.ping!=null?i.ping.toFixed(1)+' ms':'Zeitüberschreitung'}</pre>`)});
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
 w.innerHTML=`<h3>${esc(title)}<a href="#" style="text-decoration:none;color:inherit">✕</a></h3><div class="b">${body}</div><div class="ft"></div>`;
 w.querySelector('h3 a').onclick=e=>{e.preventDefault();w.remove()};const ft=w.querySelector('.ft');
 btns.forEach(([t,fn])=>{const b=document.createElement('button');b.textContent=t;b.onclick=()=>fn(w);ft.appendChild(b)});$('#wins').appendChild(w);return w}
const msg=(t,b)=>win(t,b,[['Schließen',w=>w.remove()]]);
async function runScript(d,s){const w=msg(s.name+' @ '+d.name,'<pre>Läuft …</pre>');const r=await api('run',{id:d.id,script:s.id});w.querySelector('pre').textContent=r.output||'(keine Ausgabe)'}
function editDev(d,px,py){const x=d||{name:'',ip:'',type:'router',snmp_ver:'2c',community:'public',ssh_user:'',ssh_port:22};
 const f=(k,l,t='text')=>`<label>${l}<input data-k="${k}" type="${t}" value="${esc(x[k])}"></label>`;
 win(d?'Gerät bearbeiten':'Neues Gerät',f('name','Name')+f('ip','IP / Host')+
 `<label>Typ<select data-k="type">${Object.keys(ICONS).map(t=>`<option ${t==x.type?'selected':''}>${t}</option>`).join('')}</select></label>
  <label>SNMP-Version<select data-k="snmp_ver">${['1','2c'].map(t=>`<option ${t==x.snmp_ver?'selected':''}>${t}</option>`).join('')}</select></label>`+
 f('community','SNMP-Community')+f('ssh_user','SSH-Benutzer')+f('ssh_pass','SSH-Passwort'+(d?' (leer = unverändert)':''),'password')+f('ssh_port','SSH-Port','number')+`<label>Karte<select data-k="map_id">${mapOpts(d?d.map_id:M)}</select></label>`,
 [['Abbrechen',w=>w.remove()],['Speichern',async w=>{const o={id:d?.id,x:px??(60+Math.random()*300|0),y:py??(60+Math.random()*200|0)};
  w.querySelectorAll('[data-k]').forEach(i=>o[i.dataset.k]=i.value);await api('save',o);w.remove();load()}]])}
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
  return `<div>${l} <small>Max: ${fmt(mx)}</small></div><svg viewBox="0 0 ${W} ${H}" width="100%" style="background:#0001;border:1px solid var(--bd)"><polyline fill="none" stroke="${col}" stroke-width="1.5" points="${pts}"/></svg>`};
 const b=R.length?ch('ping_ms','#2f6fd6','Ping (ms)',v=>v.toFixed(1)+' ms')+ch('in_bps','#2e9e3f','Eingehend (Summe aller Interfaces)',bps)+ch('out_bps','#e08a00','Ausgehend (Summe aller Interfaces)',bps):'Noch keine Messwerte.';
 const w=win('Verlauf – '+d.name,`<div style="width:560px;max-width:100%">${b}</div>`,[['1 h',w=>{w.remove();history(d,1)}],['24 h',w=>{w.remove();history(d,24)}],['7 Tage',w=>{w.remove();history(d,168)}],['Schließen',w=>w.remove()]])}
async function sensors(d){const r=await api('sensors',{id:d.id});
 const spark=h=>{if(!h||h.length<2)return '';const mn=Math.min(...h.map(x=>x.v)),sp=Math.max(Math.max(...h.map(x=>x.v))-mn,1e-9),t0=h[0].ts,t1=h[h.length-1].ts;
  return `<svg viewBox="0 0 120 24" width="120" height="24"><polyline fill="none" stroke="#2f6fd6" stroke-width="1.5" points="${h.map(x=>((x.ts-t0)/Math.max(t1-t0,1)*120).toFixed(1)+','+(22-(x.v-mn)/sp*20).toFixed(1)).join(' ')}"/></svg>`};
 const fld=(id,l,v='')=>`<label>${l}<input id="${id}" value="${v}"></label>`;
 const w=win('Sensoren – '+d.name,(r.sensors.length?`<table style="border-collapse:collapse">${r.sensors.map(s=>`<tr><td style="padding:2px 12px 2px 0">${esc(s.name)}</td><td style="padding-right:12px"><b${s.bad?' style="color:#d32f2f"':''}>${s.v} ${esc(s.unit)}${s.bad?' ⚠':''}</b></td><td>${spark(r.hist[s.k])}</td><td>${/^x\d+$/.test(s.k)?`<a href="#" data-x="${s.k.slice(1)}">✕</a>`:''}</td></tr>`).join('')}</table>`:'Noch keine Sensordaten (SNMP aktiv? Nach der nächsten Abfrage erneut öffnen).')+
  r.custom.filter(c=>!r.sensors.some(s=>s.k=='x'+c.id)).map(c=>`<div>${esc(c.name)} (wartet auf Wert) <a href="#" data-x="${c.id}">✕</a></div>`).join('')+
  '<b>Eigenen Sensor (OID) hinzufügen</b>'+fld('sn','Name')+fld('so','OID (mit .0 am Ende)')+fld('su','Einheit')+fld('sf','Faktor','1'),
  [...(L>=2?[['Schwellwerte …',w=>{w.remove();thresholds(d.id)}]]:[]),['Schließen',w=>w.remove()],['Hinzufügen',async w=>{const g=i=>w.querySelector('#'+i).value;if(!g('sn')||!g('so'))return;
   await api('csensor_save',{id:d.id,name:g('sn'),oid:g('so'),unit:g('su'),factor:g('sf')});w.remove();msg('Sensor angelegt','Der erste Wert erscheint nach der nächsten Abfrage (max. '+S.settings.poll_interval+' s).')}]]);
 w.querySelectorAll('[data-x]').forEach(a=>a.onclick=async e=>{e.preventDefault();await api('csensor_delete',{id:a.dataset.x});w.remove();sensors(d)})}
function settingsMenu(ev){ev.stopPropagation();const m=$('#menu'),it=[['Allgemein (Menü, Skripte, Intervall) …',()=>settings()],['Karten verwalten …',()=>mapsMgr()],['Schwellwerte (Sensoren, Interfaces, Ausfall) …',()=>thresholds()],['Alarme (E-Mail, Telegram, WhatsApp) …',()=>alarms()],['Alarm-Empfänger (pro Karte) …',()=>recipients()],['Leitungsgeschwindigkeit …',()=>ifspeeds()],['Benutzer …',()=>users()],['Audit-Log …',()=>audit()]];
 m.innerHTML=it.map((x,i)=>`<div data-i="${i}">${x[0]}</div>`).join('');const b=ev.currentTarget.getBoundingClientRect();
 m.style.display='block';m.style.left=Math.max(4,Math.min(b.left,innerWidth-m.offsetWidth-8))+'px';m.style.top=b.bottom+'px';
 m.querySelectorAll('[data-i]').forEach(e=>e.onclick=()=>{m.style.display='none';it[e.dataset.i][1]()})}
async function thresholds(dev=0){const r=await api('th_list');
 const PRE=[['sensor','cpu','',90,5],['sensor','mem','',90,5],['sensor','temp','',80,0],['sensor','ctemp','',80,0],['sensor','ent*','',80,0],['sensor','lm*','',80,0],['if','*','util',80,10],['ifdown','*','watch',0,1]];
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
 const w=win('Schwellwerte',`<datalist id="tk">${['cpu','mem','temp','ctemp','ent*','lm*','*'].map(k=>`<option value="${k}">`).join('')}</datalist>
  <small>Alarm erst, wenn der Wert die Grenze <b>durchgehend</b> für die <b>Dauer (min)</b> verletzt (0 = sofort). Entwarnung, sobald er die Grenze um die <b>Hysterese</b> unterschreitet. Regeln für ein bestimmtes Gerät ersetzen globale Regeln mit gleichem Sensor/Interface.</small>
  <b>Sensor-Regeln</b><small>Gerät · Sensor (cpu, mem, temp, ctemp, ent*, lm*, x&lt;ID&gt;, *) · Bedingung · Grenzwert · Dauer · Hysterese · aktiv</small>`+rs.map(rowS).join('')+rowS(null)+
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
function badge(){const b=$('#vdash');b.textContent='📊 Dashboard'+(S.pcount?' ('+S.pcount+')':'');b.style.color=S.pcount?'#d32f2f':''}
function view(v){V=v;$('#map').style.display=v=='map'?'':'none';$('#dash').style.display=v=='dash'?'block':'none';
 $('#vmap').style.fontWeight=v=='map'?'700':'';$('#vdash').style.fontWeight=v=='dash'?'700':'';if(v=='dash')dashboard()}
const ago=(t,n)=>{if(!t)return '–';const s=Math.max(0,n-t);return s<90?s+' s':s<5400?Math.round(s/60)+' min':s<172800?(s/3600).toFixed(1)+' h':(s/86400).toFixed(1)+' Tage'};
function focusDev(id){const d=S.devices.find(x=>x.id==id);if(!d)return;M=d.map_id;localStorage.setItem('netmon_map',M);view('map');sel=id;render();const m=$('#map');
 m.scrollTo({left:Math.max(0,d.x-m.clientWidth/2+42),top:Math.max(0,d.y-m.clientHeight/2+22),behavior:'smooth'});
 const n=document.querySelector(`.n[data-id="${id}"]`);if(n)n.classList.add('flash')}
async function dashboard(){if(V!='dash')return;const r=await api('problems');if(V!='dash'||!r.stats)return;const st=r.stats,now=r.now;
 const un=r.items.filter(x=>!x.ack),crit=un.filter(x=>x.sev==2).length,warn=un.length-crit,ackd=r.items.length-un.length,kp=(l,v,c)=>`<div class="kpi ${c}"><b>${v}</b>${l}</div>`;
 const bar=u=>u==null?'–':`<div style="display:flex;align-items:center;gap:6px"><div style="flex:1;background:#0002;height:8px;min-width:60px"><div style="width:${Math.min(100,u)}%;height:8px;background:${u>=80?'#d32f2f':u>=50?'#e08a00':'#2e9e3f'}"></div></div>${u} %</div>`;
 $('#dash').innerHTML=`<div class="kpis">${kp('Geräte online',st.up+' / '+st.total,st.down?'bad':'ok')+kp('Kritisch',crit,crit?'bad':'ok')+kp('Warnungen',warn,warn?'warn':'ok')+kp('Quittiert (✔)',ackd,'')+kp('Alarme stumm (🔕)',st.muted,'')+kp('Letzte Abfrage',st.last_poll?'vor '+ago(st.last_poll,now):'–','')}</div>
 <div class="panel"><h4>Aktuelle Probleme (${un.length} offen, ${ackd} quittiert)${L>=1&&un.length?`<button id="ackall" style="float:right;padding:0 8px">Alle offenen quittieren</button>`:''}</h4>${r.items.length?`<table><tr><th></th><th>Gerät</th><th>Problem</th><th>Seit</th><th>Quittierung</th></tr>${r.items.map(x=>`<tr class="pr${x.ack?' acked':''}" data-d="${x.dev}" title="Auf der Karte anzeigen"><td>${x.sev==2?'🔴':'🟠'}</td><td><b>${esc(x.name)}</b>${x.mute?' 🔕':''}${(S.maps||[]).length>1&&x.map?'<br><small>🗂 '+esc(mapPath(x.map))+'</small>':''}</td><td>${esc(x.text)}</td><td style="white-space:nowrap">${x.since?ago(x.since,now):'–'}</td><td>${x.ack?`✔ <b>${esc(x.ack.user)}</b> · vor ${ago(x.ack.ts,now)}${x.ack.note?'<br><small>'+esc(x.ack.note)+'</small>':''}${L>=1?` <a href="#" data-un="${esc(x.key)}" title="Quittierung zurücknehmen">✕</a>`:''}`:L>=1?`<button data-ack="${esc(x.key)}">Quittieren</button>`:'–'}</td></tr>`).join('')}</table>`:'<div style="padding:14px">✅ Keine aktuellen Probleme.</div>'}</div>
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
 $('#crumb').innerHTML=ch.map((m,i)=>`<a href="#" data-m="${m.id}" style="${i==ch.length-1?'font-weight:700;text-decoration:none;color:inherit':''}">${esc(m.name)}</a>`).join(' › ');
 $('#crumb').querySelectorAll('a').forEach(a=>a.onclick=e=>{e.preventDefault();openMap(+a.dataset.m)})}
function mapNode(m){const e=document.createElement('div');e.className='n m '+({ok:'up',warn:'up warn',crit:'down',ack:'up'}[m.state]||'up');e.dataset.map=m.id;e.style.left=m.x+'px';e.style.top=m.y+'px';
 e.innerHTML=`<div class="ic">🗂</div><div class="lbl">${esc(m.name)}${m.state=='ack'?' ✔':''}</div>`;
 e.title=`${m.up}/${m.total} Geräte online`+(m.crit?`, ${m.crit} kritisch`:'')+(m.warn?`, ${m.warn} Warnungen`:'')+' – Doppelklick öffnet die Karte';
 e.onmousedown=ev=>{if(ev.button)return;hideTip();sel=null;linkFrom=null;if(L<1)return;drag={d:m,e,dx:ev.clientX-m.x,dy:ev.clientY-m.y,moved:0,map:1}};
 e.ondblclick=()=>openMap(m.id);e.oncontextmenu=ev=>{ev.preventDefault();ev.stopPropagation();popup([['Öffnen',()=>openMap(m.id)],...(L>=2?['-',['Umbenennen/verschieben …',()=>mapDlg(m)],['Hintergrundbild …',()=>bgDlg(m)],['Löschen …',()=>delMap(m)]]:[])],ev.clientX,ev.clientY)};
 $('#canvas').appendChild(e)}
function popup(it,x,y){const m=$('#menu');m.innerHTML=it.map((a,i)=>a==='-'?'<hr>':`<div data-i="${i}">${a[0]}</div>`).join('');m.style.display='block';
 m.style.left=Math.max(4,Math.min(x,innerWidth-m.offsetWidth-8))+'px';m.style.top=Math.min(y,innerHeight-m.offsetHeight-8)+'px';
 m.querySelectorAll('[data-i]').forEach(e=>e.onclick=()=>{m.style.display='none';it[e.dataset.i][1]()})}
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
 $('#me').innerHTML=`👤 ${esc(m.name)} (${R[m.role]}) · <a href="#" onclick="passwd();return false">Passwort ändern</a>`+(m.defpw?' <b style="color:#d32f2f">⚠ Standardpasswort!</b>':'');
 document.querySelectorAll('.adm').forEach(e=>e.style.display=L>=2?'inline-block':'none')}
function passwd(){win('Passwort ändern',`<label>Altes Passwort<input id="po" type="password"></label><label>Neues Passwort<input id="pn" type="password"></label>`,
 [['Abbrechen',w=>w.remove()],['Ändern',async w=>{const x=await api('passwd',{old:w.querySelector('#po').value,new:w.querySelector('#pn').value});
  if(x.err)return alert(x.err);w.remove();load();msg('Passwort','Passwort wurde geändert.')}]])}
async function users(){const r=await api('users');
 const row=u=>`<div class="row" data-id="${u?u.id:''}"><input placeholder="Benutzername" value="${esc(u?u.username:'')}"><select>${[['viewer','Betrachter'],['operator','Operator'],['admin','Administrator']].map(([v,l])=>`<option value="${v}" ${u&&u.role==v?'selected':''}>${l}</option>`).join('')}</select><input type="password" placeholder="${u?'neues Passwort (leer = unverändert)':'Passwort (min. 6 Zeichen)'}">${u?`<button data-maps title="Kartenrechte">🗂 ${u.role=='admin'||u.all_maps?'alle':u.maps.length}</button><button data-del>✕</button>`:''}</div>`;
 const w=win('Benutzer','<small>Betrachter: nur ansehen · Operator: zusätzlich abfragen, Skripte ausführen, verschieben, verbinden · Administrator: alles</small>'+r.users.map(row).join('')+'<b>Neuer Benutzer</b>'+row(null),
  [['Schließen',w=>w.remove()],['Speichern',async w=>{for(const rw of w.querySelectorAll('.row')){const[i,s,p]=rw.children;if(!rw.dataset.id&&!i.value)continue;
    const x=await api('user_save',{id:rw.dataset.id,username:i.value,role:s.value,password:p.value});if(x.err){alert(x.err);return}}w.remove();users()}]]);
 w.querySelectorAll('[data-maps]').forEach(b=>b.onclick=()=>{const u=r.users.find(x=>x.id==b.parentNode.dataset.id);userMapsDlg(u,r.maps)});
 w.querySelectorAll('[data-del]').forEach(b=>b.onclick=async()=>{if(!confirm('Benutzer löschen?'))return;const x=await api('user_delete',{id:b.parentNode.dataset.id});if(x.err)return alert(x.err);w.remove();users()})}
function userMapsDlg(u,maps){const adm=u.role=='admin';
 const tree=(p,d)=>maps.filter(m=>m.parent_id==p).map(m=>`<label style="grid-template-columns:20px 1fr;padding-left:${d*18}px"><input type="checkbox" data-mid="${m.id}" ${u.maps.includes(m.id)?'checked':''}>🗂 ${esc(m.name)}</label>`+tree(m.id,d+1)).join('');
 win('Kartenrechte – '+u.username,adm?'Administratoren sehen immer alle Karten.':
  `<label style="grid-template-columns:20px 1fr"><input type="radio" name="sc" value="1" ${u.all_maps?'checked':''}>Alle Karten (auch künftige)</label>
   <label style="grid-template-columns:20px 1fr"><input type="radio" name="sc" value="0" ${u.all_maps?'':'checked'}>Nur ausgewählte Karten (inklusive aller Untermaps):</label>
   <div style="max-height:40vh;overflow:auto;border:1px solid var(--bd);padding:6px">${tree(0,0)}</div>
   <small>Eingeschränkte Benutzer sehen nur Geräte, Probleme, Ereignisse und Verläufe dieser Karten; die gewählten Karten erscheinen für sie als oberste Ebene.</small>`,
  [['Abbrechen',w=>w.remove()],...(adm?[]:[['Speichern',async w=>{const all=w.querySelector('[name=sc]:checked').value=='1'?1:0,ms=[...w.querySelectorAll('[data-mid]:checked')].map(i=>+i.dataset.mid);
   if(!all&&!ms.length&&!confirm('Keine Karte ausgewählt – der Benutzer sieht dann nichts. Fortfahren?'))return;
   await api('user_maps_save',{id:u.id,all_maps:all,maps:ms});w.remove();users()}]])])}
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
load();setInterval(load,5000);
</script></body></html>
