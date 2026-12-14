<?php require __DIR__.'/lib/core.php'; if(empty($_SESSION['ok'])){ header('Location: login.php'); exit; } ?>
<!doctype html><html lang="de"><head><meta charset="utf-8"><title>NetMon</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
:root{--bg:#f4f4f2;--bar:#e6e6e1;--bd:#9a9a94;--ok:#2e9e3f;--bad:#d32f2f;--unk:#999;color-scheme:light}
@media (prefers-color-scheme:dark){:root{--bg:#25272b;--bar:#34373c;--bd:#5b5f66;color-scheme:dark}body{color:#e6e6e6}.win,#menu,#tip{background:#33363b!important;color:#e6e6e6}.n .lbl{background:#25272bcc!important;color:#ddd}}
*{box-sizing:border-box}body{margin:0;font:13px "Segoe UI",Tahoma,sans-serif;height:100vh;display:flex;flex-direction:column;overflow:hidden}
#bar{background:var(--bar);border-bottom:1px solid var(--bd);padding:4px 6px;display:flex;gap:4px;align-items:center}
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
<div id="bar"><button class="adm" onclick="editDev()">+ Gerät</button><button onclick="events()">🔔 Ereignisse</button><button class="adm" onclick="discover()">🔍 Netzwerksuche</button><button class="adm" onclick="settings()">⚙ Einstellungen</button><button class="adm" onclick="users()">👤 Benutzer</button><button class="adm" onclick="alarms()">🚨 Alarme</button><button class="adm" onclick="thresholds()">🌡 Schwellwerte</button><button class="adm" onclick="audit()">📜 Audit</button><span id="stat" style="margin-left:auto"></span><span id="me" style="margin:0 8px"></span><a href="logout.php">Abmelden</a></div>
<div id="map"><div id="canvas"><svg id="lines"></svg></div></div>
<div id="tip"></div><div id="menu"></div><div id="wins"></div>
<script>
const ICONS={router:'◎',switch:'▤',server:'▣',ap:'◉',pc:'▭',generic:'●'};
let S={devices:[],links:[],scripts:[],settings:{features:{},custom:[]}},drag=null,linkFrom=null,tipT=null,tipI=null,sel=null;
const $=s=>document.querySelector(s),esc=s=>String(s??'').replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
async function api(a,d){const r=await fetch('api.php?a='+a,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(d||{})});if(r.status==401)location='login.php';if(r.status==403)alert('Keine Berechtigung');return r.json()}
const bps=v=>v>=1e9?(v/1e9).toFixed(2)+' Gbps':v>=1e6?(v/1e6).toFixed(2)+' Mbps':v>=1e3?(v/1e3).toFixed(1)+' kbps':Math.round(v)+' bps';
async function load(){if(drag)return;const r=await api('list');Object.assign(S,r);L=S.me.level;userbar();render();
 const up=S.devices.filter(d=>d.status==1).length;$('#stat').textContent=up+' / '+S.devices.length+' online'}
function render(){const c=$('#canvas');c.querySelectorAll('.n').forEach(e=>e.remove());
 S.devices.forEach(d=>{const e=document.createElement('div');e.className='n '+(d.status==1?'up':'down')+(d.trap>0||d.breach>0?' warn':'')+(sel==d.id?' sel':'');e.dataset.id=d.id;e.style.left=d.x+'px';e.style.top=d.y+'px';
  e.innerHTML=`<div class="ic">${ICONS[d.type]||'●'}</div><div class="lbl">${esc(d.name)}${d.alert_off==1?' 🔕':''}</div>`;
  e.onmousedown=ev=>{if(ev.button)return;hideTip();if(linkFrom){api('link',{a:linkFrom,b:d.id}).then(()=>{linkFrom=null;load()});return}
   sel=d.id;if(L<1)return;drag={d,e,dx:ev.clientX-d.x,dy:ev.clientY-d.y,moved:0}};
  e.onmouseenter=ev=>{if(drag)return;clearTimeout(tipT);tipT=setTimeout(()=>showTip(d,e),350)};e.onmouseleave=hideTip;
  e.oncontextmenu=ev=>{ev.preventDefault();hideTip();sel=d.id;ctx(d,ev.clientX,ev.clientY)};e.ondblclick=()=>L>=2&&editDev(d);c.appendChild(e)});drawLines()}
function drawLines(){$('#lines').innerHTML=S.links.map(l=>{const a=S.devices.find(d=>d.id==l.a),b=S.devices.find(d=>d.id==l.b);
 return a&&b?`<line x1="${a.x+42}" y1="${a.y+22}" x2="${b.x+42}" y2="${b.y+22}" stroke="${a.status==1&&b.status==1?'#2e9e3f':'#d32f2f'}" stroke-width="2"/>`:''}).join('')}
addEventListener('mousemove',ev=>{if(!drag)return;const m=$('#map'),x=Math.max(0,Math.round((ev.clientX-drag.dx)/10)*10),y=Math.max(0,Math.round((ev.clientY-drag.dy)/10)*10);
 if(x!=drag.d.x||y!=drag.d.y)drag.moved=1;drag.d.x=x;drag.d.y=y;drag.e.style.left=x+'px';drag.e.style.top=y+'px';drawLines()});
addEventListener('mouseup',()=>{if(drag){if(drag.moved)api('move',{id:drag.d.id,x:drag.d.x,y:drag.d.y});drag=null}});
// ---- Hover-Fenster ----
async function fillTip(d){const i=await api('info',{id:d.id});if(!tipI)return;
 $('#tip').innerHTML=`<h4>${esc(i.name)} <span style="color:${i.status?'#2e9e3f':'#d32f2f'}">● ${i.status?'online':'offline'}</span></h4>
 <div>IP: ${esc(i.ip)}</div><div>Ping: <b>${i.ping!=null?i.ping.toFixed(1)+' ms':'keine Antwort'}</b></div><div>Software: ${esc(i.version||'–')}</div>${i.sensors.length?'<div>'+i.sensors.map(s=>esc(s.name)+': <b'+(s.bad?' style="color:#d32f2f"':'')+'>'+s.v+' '+esc(s.unit)+(s.bad?' ⚠':'')+'</b>').join(' · ')+'</div>':''}
 ${i.ifaces.length?`<table><tr><th>Interface</th><th>↓ RX</th><th>↑ TX</th></tr>${i.ifaces.map(f=>`<tr><td>${esc(f.name)}</td><td>${bps(f.in_bps)}</td><td>${bps(f.out_bps)}</td></tr>`).join('')}</table>`:'<div style="color:#888;margin-top:4px">Keine SNMP-Interfacedaten</div>'}`;placeTip()}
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
 if(L>=2){h+='<hr>';add(d.alert_off==1?'Alarme aktivieren':'Alarme stummschalten',()=>api('alert_toggle',{id:d.id}).then(load));add('Bearbeiten …',()=>editDev(d));add('Löschen',()=>confirm('Gerät löschen?')&&api('delete',{id:d.id}).then(load))}
 m.innerHTML=h;m.style.display='block';m.style.left=Math.min(x,innerWidth-m.offsetWidth-8)+'px';m.style.top=Math.min(y,innerHeight-m.offsetHeight-8)+'px';
 m.querySelectorAll('[data-i]').forEach(e=>e.onclick=()=>{m.style.display='none';acts[e.dataset.i]()})}
addEventListener('click',e=>{if(!e.target.closest('#menu'))$('#menu').style.display='none'});
$('#map').oncontextmenu=e=>{if(!e.target.closest('.n')){e.preventDefault();$('#menu').style.display='none'}};
$('#map').onmousedown=e=>{if(!e.target.closest('.n')){sel=null;linkFrom=null}};
// ---- Fenster ----
function win(title,body,btns=[]){const w=document.createElement('div');w.className='win';
 w.innerHTML=`<h3>${esc(title)}<a href="#" style="text-decoration:none;color:inherit">✕</a></h3><div class="b">${body}</div><div class="ft"></div>`;
 w.querySelector('h3 a').onclick=e=>{e.preventDefault();w.remove()};const ft=w.querySelector('.ft');
 btns.forEach(([t,fn])=>{const b=document.createElement('button');b.textContent=t;b.onclick=()=>fn(w);ft.appendChild(b)});$('#wins').appendChild(w);return w}
const msg=(t,b)=>win(t,b,[['Schließen',w=>w.remove()]]);
async function runScript(d,s){const w=msg(s.name+' @ '+d.name,'<pre>Läuft …</pre>');const r=await api('run',{id:d.id,script:s.id});w.querySelector('pre').textContent=r.output||'(keine Ausgabe)'}
function editDev(d){const x=d||{name:'',ip:'',type:'router',snmp_ver:'2c',community:'public',ssh_user:'',ssh_port:22};
 const f=(k,l,t='text')=>`<label>${l}<input data-k="${k}" type="${t}" value="${esc(x[k])}"></label>`;
 win(d?'Gerät bearbeiten':'Neues Gerät',f('name','Name')+f('ip','IP / Host')+
 `<label>Typ<select data-k="type">${Object.keys(ICONS).map(t=>`<option ${t==x.type?'selected':''}>${t}</option>`).join('')}</select></label>
  <label>SNMP-Version<select data-k="snmp_ver">${['1','2c'].map(t=>`<option ${t==x.snmp_ver?'selected':''}>${t}</option>`).join('')}</select></label>`+
 f('community','SNMP-Community')+f('ssh_user','SSH-Benutzer')+f('ssh_pass','SSH-Passwort'+(d?' (leer = unverändert)':''),'password')+f('ssh_port','SSH-Port','number'),
 [['Abbrechen',w=>w.remove()],['Speichern',async w=>{const o={id:d?.id,x:60+Math.random()*300|0,y:60+Math.random()*200|0};
  w.querySelectorAll('[data-k]').forEach(i=>o[i.dataset.k]=i.value);await api('save',o);w.remove();load()}]])}
function settings(){const f=S.settings.features||{};let cu=[...(S.settings.custom||[])],sc=S.scripts;
 const w=win('Einstellungen',`<b>Zusätzliche Features im Kontextmenü</b>${Object.keys(FEAT).map(k=>`<label style="grid-template-columns:20px 1fr"><input type="checkbox" data-f="${k}" ${f[k]?'checked':''}>${FEAT[k][0]}</label>`).join('')}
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
async function thresholds(dev=0){const r=await api('th_list');
 const PRE=[['cpu','>',90,5,'CPU-Last'],['mem','>',90,5,'RAM'],['temp','>',80,0,'Temperatur'],['ctemp','>',80,0,'CPU-Temperatur'],['ent*','>',80,0,'Temperatursensoren'],['lm*','>',80,0,'Linux-Temperatur']];
 const row=t=>{t=t||{id:'',device_id:dev,sensor_key:'',op:'>',value:'',duration:0,hyst:2,enabled:1};
  return `<div class="row" data-id="${t.id}"><select title="Gerät"><option value="0">Alle Geräte</option>${S.devices.map(d=>`<option value="${d.id}" ${d.id==t.device_id?'selected':''}>${esc(d.name)}</option>`).join('')}</select>
  <input list="tk" placeholder="Sensor" value="${esc(t.sensor_key)}" style="max-width:90px"><select title="Bedingung"><option ${t.op=='>'?'selected':''}>&gt;</option><option ${t.op=='<'?'selected':''}>&lt;</option></select>
  <input type="number" step="any" placeholder="Wert" value="${t.value}" style="max-width:70px"><input type="number" min="0" title="Dauer in Minuten" value="${Math.round(t.duration/60)}" style="max-width:55px"><input type="number" min="0" step="any" title="Hysterese" value="${t.hyst}" style="max-width:55px"><input type="checkbox" title="aktiv" style="flex:0" ${+t.enabled?'checked':''}>${t.id?'<button data-del>✕</button>':''}</div>`};
 const w=win('Sensor-Schwellwerte',`<datalist id="tk">${['cpu','mem','temp','ctemp','ent*','lm*','*'].map(k=>`<option value="${k}">`).join('')}</datalist>
  <small>Spalten: Gerät · Sensor · Bedingung · Grenzwert · <b>Dauer (min)</b> · <b>Hysterese</b> · aktiv.<br>Alarm erst, wenn der Wert die Grenze <b>durchgehend</b> für die Dauer verletzt (0 = sofort). Entwarnung, sobald er die Grenze um die Hysterese unterschreitet. Eine Regel für ein bestimmtes Gerät ersetzt die globale Regel mit gleichem Sensor. Sensornamen: cpu, mem, temp, ctemp, ent*, lm*, x&lt;ID&gt; (eigene Sensoren), * = alle; Jokerzeichen * und ? erlaubt.</small>`+
  r.rules.map(row).join('')+'<b>Neue Regel</b>'+row(null),
  [['Standardregeln',async w=>{for(const [k,o,v,m] of PRE)if(!r.rules.some(x=>x.device_id==0&&x.sensor_key==k))await api('th_save',{device_id:0,sensor_key:k,op:o,value:v,minutes:m,hyst:2,enabled:1});w.remove();thresholds(dev)}],
   ['Schließen',w=>w.remove()],
   ['Speichern',async w=>{for(const rw of w.querySelectorAll('.row')){const c=rw.children;if(!rw.dataset.id&&(!c[1].value||c[3].value===''))continue;
     const x=await api('th_save',{id:rw.dataset.id,device_id:c[0].value,sensor_key:c[1].value,op:c[2].value,value:c[3].value,minutes:c[4].value,hyst:c[5].value,enabled:c[6].checked?1:0});
     if(x.err){alert(x.err);return}}w.remove();msg('Schwellwerte','Gespeichert.')}]]);
 w.style.minWidth='660px';
 w.querySelectorAll('[data-del]').forEach(b=>b.onclick=async()=>{await api('th_delete',{id:b.parentNode.dataset.id});w.remove();thresholds(dev)})}
async function alarms(){const c=(await api('alert_get')).cfg;
 const t=(p,k,l,type='text',ph='')=>`<label>${l}<input data-p="${p}" data-k="${k}" type="${type}" placeholder="${ph}" value="${esc(c[p][k])}"></label>`;
 const ck=(p,k,l)=>`<label style="grid-template-columns:20px 1fr"><input type="checkbox" data-p="${p}" data-k="${k}" ${+c[p][k]?'checked':''}>${l}</label>`;
 const sel=(p,k,l,o)=>`<label>${l}<select data-p="${p}" data-k="${k}">${o.map(([v,n])=>`<option value="${v}" ${c[p][k]==v?'selected':''}>${n}</option>`).join('')}</select></label>`;
 const get=w=>{const cfg={events:{},email:{},telegram:{},whatsapp:{}};
  w.querySelectorAll('[data-p]').forEach(i=>cfg[i.dataset.p][i.dataset.k]=i.type=='checkbox'?(i.checked?1:0):i.value);
  w.querySelectorAll('[data-top]').forEach(i=>cfg[i.dataset.top]=i.type=='number'?+i.value:i.value);return cfg};
 const w=win('Alarme',`<b>Auslöser</b>`+ck('events','down','Gerät fällt aus')+ck('events','up','Gerät wieder erreichbar')+ck('events','trap','SNMP-Trap empfangen')+ck('events','sensor','Sensor-Schwellwert überschritten')+
  `<label>Ausfall melden nach<input data-top="after" type="number" min="1" value="${c.after}"></label><small>… fehlgeschlagenen Abfragen (vermeidet Fehlalarme)</small>`+
  `<label>Trap-Filter<input data-top="trap_filter" value="${esc(c.trap_filter)}" placeholder="linkDown, authenticationFailure"></label><small>Nur Traps, die einen dieser Begriffe enthalten (leer = alle).</small>`+
  `<b>E-Mail</b>`+ck('email','on','aktiv')+t('email','host','SMTP-Server','text','leer = PHP mail()')+t('email','port','Port','number')+sel('email','sec','Verschlüsselung',[['tls','STARTTLS (587)'],['ssl','SSL/TLS (465)'],['none','keine (25)']])+
  t('email','user','Benutzer')+t('email','pass','Passwort','password')+t('email','from','Absender')+t('email','to','Empfänger','text','a@x.at, b@y.at')+
  `<b>Telegram</b>`+ck('telegram','on','aktiv')+t('telegram','token','Bot-Token','text','von @BotFather')+t('telegram','chat','Chat-ID(s)','text','Komma-getrennt')+
  `<b>WhatsApp</b>`+ck('whatsapp','on','aktiv')+sel('whatsapp','provider','Anbieter',[['callmebot','CallMeBot (einfach, privat)'],['twilio','Twilio (kommerziell)']])+t('whatsapp','phone','Telefonnummer','text','+436601234567')+
  t('whatsapp','apikey','CallMeBot API-Key')+t('whatsapp','sid','Twilio Account SID')+t('whatsapp','token','Twilio Auth-Token','password')+t('whatsapp','from','Twilio Absender','text','+14155238886'),
  [['Abbrechen',w=>w.remove()],['Speichern',async w=>{await api('alert_save',{cfg:get(w)});w.remove();msg('Alarme','Einstellungen gespeichert.')}],
   ['Speichern + Test',async w=>{await api('alert_save',{cfg:get(w)});const r=await api('alert_test');
    msg('Testergebnis',r.err?esc(r.err):Object.entries(r.res).map(([k,e])=>`<div>${e?'❌':'✅'} <b>${k}</b>${e?': '+esc(e):' gesendet'}</div>`).join(''))}]]);
 w.style.minWidth='480px'}
let L=0;
function userbar(){const m=S.me,R={viewer:'Betrachter',operator:'Operator',admin:'Administrator'};
 $('#me').innerHTML=`👤 ${esc(m.name)} (${R[m.role]}) · <a href="#" onclick="passwd();return false">Passwort ändern</a>`+(m.defpw?' <b style="color:#d32f2f">⚠ Standardpasswort!</b>':'');
 document.querySelectorAll('.adm').forEach(e=>e.style.display=L>=2?'inline-block':'none')}
function passwd(){win('Passwort ändern',`<label>Altes Passwort<input id="po" type="password"></label><label>Neues Passwort<input id="pn" type="password"></label>`,
 [['Abbrechen',w=>w.remove()],['Ändern',async w=>{const x=await api('passwd',{old:w.querySelector('#po').value,new:w.querySelector('#pn').value});
  if(x.err)return alert(x.err);w.remove();load();msg('Passwort','Passwort wurde geändert.')}]])}
async function users(){const r=await api('users');
 const row=u=>`<div class="row" data-id="${u?u.id:''}"><input placeholder="Benutzername" value="${esc(u?u.username:'')}"><select>${[['viewer','Betrachter'],['operator','Operator'],['admin','Administrator']].map(([v,l])=>`<option value="${v}" ${u&&u.role==v?'selected':''}>${l}</option>`).join('')}</select><input type="password" placeholder="${u?'neues Passwort (leer = unverändert)':'Passwort (min. 6 Zeichen)'}">${u?'<button data-del>✕</button>':''}</div>`;
 const w=win('Benutzer','<small>Betrachter: nur ansehen · Operator: zusätzlich abfragen, Skripte ausführen, verschieben, verbinden · Administrator: alles</small>'+r.users.map(row).join('')+'<b>Neuer Benutzer</b>'+row(null),
  [['Schließen',w=>w.remove()],['Speichern',async w=>{for(const rw of w.querySelectorAll('.row')){const[i,s,p]=rw.children;if(!rw.dataset.id&&!i.value)continue;
    const x=await api('user_save',{id:rw.dataset.id,username:i.value,role:s.value,password:p.value});if(x.err){alert(x.err);return}}w.remove();users()}]]);
 w.querySelectorAll('[data-del]').forEach(b=>b.onclick=async()=>{if(!confirm('Benutzer löschen?'))return;const x=await api('user_delete',{id:b.parentNode.dataset.id});if(x.err)return alert(x.err);w.remove();users()})}
async function audit(){const r=await api('audit');
 msg('Audit-Log (letzte 200)',`<table style="border-collapse:collapse">${r.rows.map(e=>`<tr><td style="padding:2px 10px 2px 0;white-space:nowrap">${new Date(e.ts*1000).toLocaleString('de-AT')}</td><td style="padding-right:10px"><b>${esc(e.user)}</b></td><td>${esc(e.msg)}</td></tr>`).join('')}</table>`)}
async function events(){const r=await api('events');
 msg('Ereignisse',r.events.length?`<table style="border-collapse:collapse">${r.events.map(e=>`<tr><td style="padding:2px 10px 2px 0;white-space:nowrap">${new Date(e.ts*1000).toLocaleString('de-AT')}</td><td>${esc(e.msg)}</td></tr>`).join('')}</table>`:'Keine Ereignisse.')}
function discover(){win('Netzwerksuche',`<label>Netz (x.x.x.0/24)<input id="dc" value="192.168.88.0/24"></label><label>SNMP-Community<input id="dm" value="public"></label><div id="dr"></div>`,
 [['Schließen',w=>w.remove()],['Suchen',async w=>{const r=w.querySelector('#dr');r.textContent='Suche läuft … (ca. 5–15 s)';
  const x=await api('discover',{cidr:w.querySelector('#dc').value,community:w.querySelector('#dm').value});w._f=x.found;
  r.innerHTML=x.found.length?x.found.map((f,i)=>`<label style="grid-template-columns:20px 1fr"><input type="checkbox" data-i="${i}" ${f.known?'disabled':'checked'}>${esc(f.ip)} – ${esc(f.name||'(kein SNMP)')}${f.known?' (vorhanden)':''}</label>`).join(''):'Keine Geräte gefunden (nur /24-Netze).'}],
  ['Hinzufügen',async w=>{const items=[...w.querySelectorAll('#dr input:checked')].map(i=>w._f[i.dataset.i]);if(!items.length)return;
   await api('add_found',{items,community:w.querySelector('#dm').value});w.remove();load()}]])}
load();setInterval(load,5000);
</script></body></html>
