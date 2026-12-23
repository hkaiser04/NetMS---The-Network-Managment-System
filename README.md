# NetMon – Netzwerküberwachung im The-Dude-Stil (PHP)

## Ordnerstruktur

```
netmon/
├─ public/     Webroot (nur das ist vom Webserver erreichbar)
│   ├─ index.php  api.php  login.php  logout.php  mapbg.php
│   └─ .htaccess
├─ lib/        core.php (Logik, Datenbank, SNMP, Alarme)
├─ bin/        poller.php (Dauerabfrage), traphandler.php (SNMP-Traps)
├─ data/       SQLite-Datenbank + Kartenbilder (für den Webserver beschreibbar, nicht öffentlich)
├─ docs/       PDF-Anleitung
└─ install.sh  automatische Installation (Debian/Ubuntu)
```

**Wichtig:** Der Webserver muss auf `public/` zeigen (DocumentRoot). `lib/`, `bin/` und `data/` liegen bewusst außerhalb des Webroots.

## Prüfarten (ist das Gerät aktiv?)

Pro Gerät einstellbar unter **Gerät bearbeiten → Prüfart**. Mit **Prüfung testen** lässt sich die Einstellung vor dem Speichern ausprobieren.

| Prüfart | Gerät gilt als online, wenn … | Typischer Einsatz |
|---|---|---|
| Automatisch | Ping antwortet; antwortet nur SNMP, gilt es trotzdem als online | Standard, wie bisher |
| Ping (ICMP) | mindestens 1 von 3 Paketen beantwortet wird (Paketverlust wird angezeigt) | Router, Switches, PCs |
| TCP-Port | der Port eine Verbindung annimmt | Server, die kein Ping beantworten (SSH 22, RDP 3389, Winbox 8291 …) |
| HTTP / HTTPS | Antwort 200–399, optional mit Suchtext; bei HTTPS wird das Ablaufdatum des Zertifikats angezeigt | Webserver, Weboberflächen, Anwendungen |
| DNS-Server | das Gerät einen Namen auflöst (Anfrage direkt an das Gerät) | Router/Server als DNS-Resolver |
| Nur SNMP | das Gerät auf SNMP (sysDescr) antwortet | Geräte mit gesperrtem ICMP |

- Bei allen Prüfarten außer „Nur SNMP“ bestimmt die gewählte Prüfung den Status. Ist eine SNMP-Community eingetragen und das Gerät online, werden zusätzlich Interfaces, Version und Sensoren gelesen, ohne den Status zu ändern. Community leer lassen = kein SNMP.
- Das Hover-Fenster und **Rechtsklick → Ping / Prüfung** zeigen das Ergebnis der eingestellten Prüfart samt Detailtext (z. B. „HTTP 200 · Suchtext gefunden“).
- Alarme (E-Mail, Telegram, WhatsApp) enthalten bei Ausfall den Grund (z. B. „[HTTP 503]“).
- HTTPS-Zertifikate werden bewusst nicht validiert (selbstsignierte Zertifikate sind in Netzwerken üblich). Geprüft wird immer die IP/der Host des Geräts, nie eine frei wählbare URL.

## SNMP-Standardabfragen (pro Gerät wählbar)

Im Gerätedialog unter **SNMP-Standardabfragen** wählst du, welche Werte per SNMP gelesen werden. Sie erscheinen als Sensoren
(Hover-Fenster, Rechtsklick → *Sensoren …*, Verlauf der letzten Stunde) und lassen sich mit Schwellwerten überwachen.
**Abfragen testen** zeigt sofort die echten Werte des Geräts, ohne zu speichern. Nicht gewählte Abfragen werden nicht ausgeführt
(schneller) und ihre alten Sensoren werden entfernt.

| Abfrage | Sensor-Schlüssel | Quelle | Hinweis |
|---|---|---|---|
| CPU-Last | `cpu` | HOST-RESOURCES (hrProcessorLoad), Fallback UCD ssCpuIdle | Durchschnitt aller Kerne in % |
| RAM | `mem` | hrStorage | Linux: „belegt = gesamt − verfügbar“ (wie `free`), ältere Agents: ohne Puffer/Cache |
| Swap / virtueller Speicher | `swap` | hrStorage | Linux „Swap space“, Windows „Virtual Memory“; ohne Swap kein Sensor |
| Festplatten / Partitionen | `disk<Nr>` | hrStorage (FixedDisk/Flash) | Belegung in % je Laufwerk, max. 8; tmpfs, /dev, /run, /snap und Mini-Laufwerke (< 8 MB) werden ausgeblendet |
| Load Average | `load1`, `load5`, `load15` | UCD-SNMP (net-snmp) | Linux |
| Prozesse | `procs` | hrSystemProcesses | Anzahl |
| Betriebszeit | `uptime` | hrSystemUptime / sysUpTime | in Tagen |
| Temperaturen | `temp`, `ctemp`, `ent*`, `lm*` | MikroTik, ENTITY-SENSOR-MIB, lm-sensors | wie bisher |

- **Voreinstellung:** neue Geräte: CPU, RAM, Festplatten, Temperaturen. Bereits vorhandene Geräte behalten beim Update ihr bisheriges Verhalten (CPU, RAM, Temperaturen); Festplatten usw. musst du dort bei Bedarf anhaken.
- **Schwellwerte:** *Standardregeln* legen jetzt auch `swap` > 80 % (10 min) und `disk*` > 90 % (10 min) an. Sensornamen mit Jokerzeichen, z. B. `disk*` für alle Laufwerke.
- **Eigene Werte** (beliebige OID mit Einheit und Faktor) gibt es weiterhin unter *Sensoren …*.
- Die SNMP-Community muss eingetragen sein; das Gerät muss SNMP erlauben (bei Linux: `snmpd` mit `view` auf `.1.3.6.1.2.1.25` und `.1.3.6.1.4.1.2021`, bei Windows der SNMP-Dienst).

## Werte im Kartensymbol

Unter jedem Gerät auf der Karte zeigt NetMon kleine Messwerte, z. B. **Ping 29 ms · CPU 38 % · RAM 8 % · Disk 20 %**.
Über den Knopf **Werte** in der Kopfleiste wählst du, was angezeigt wird (Ping, CPU, RAM, Disk). Die Auswahl gilt pro Browser.

- Werte erscheinen nur bei erreichbaren Geräten. CPU, RAM und Disk kommen aus den SNMP-Standardabfragen des Geräts (siehe oben), sind diese nicht aktiv, entfällt der jeweilige Wert.
- **Disk** zeigt die höchste Belegung aller erfassten Laufwerke.
- Farben: ab 75 % orange, ab 90 % rot (Ping: ab 100 ms orange, ab 200 ms rot).

## Benutzergruppen

**Einstellungen → Gruppen** (nur Administratoren). Eine Gruppe bündelt **Karten** und **Mitglieder**.

- Die sichtbaren Karten eines eingeschränkten Benutzers sind seine **eigenen Karten (Benutzer → 🗂) plus die Karten aller seiner Gruppen**, jeweils mit allen Untermaps. Beispiel: Gruppe „Team A“ hat die Karte „Büro“, Anna ist Mitglied und hat zusätzlich die Karte „Rechenzentrum“ → Anna sieht beide.
- Mitglieder lassen sich in der Gruppe (Mitgliederliste) oder beim Benutzer (🗂-Knopf → Gruppen) zuordnen.
- „Alle Karten“ beim Benutzer hebt die Einschränkung auf, Administratoren sehen immer alles.
- Gruppen mit Subnetzen in der IP-Verwaltung können erst gelöscht werden, wenn diese Subnetze gelöscht sind. Wird eine Karte oder ein Benutzer gelöscht, wird er aus den Gruppen entfernt.
- Rollen (Betrachter, Operator, Administrator) gelten weiterhin pro Benutzer.

## IP-Verwaltung

Eigene Ansicht **IP-Verwaltung** in der Kopfleiste. Die Daten gehören einer **Gruppe**: alle Mitglieder sehen und verwalten dieselben Subnetze und Adressen gemeinsam.
Verschiedene Gruppen sind strikt getrennt und dürfen dieselben Netze verwenden (z. B. 192.168.1.0/24 bei zwei Kunden).

- **Rechte:** Betrachter lesen nur, Operatoren und Administratoren bearbeiten. Administratoren sehen alle Gruppen, alle anderen nur die eigenen. Änderungen anderer Mitglieder erscheinen automatisch (Aktualisierung alle 15 s); jeder Eintrag zeigt, wer ihn zuletzt geändert hat. Alle Änderungen stehen im Audit-Log.
- **Subnetze:** Name, **Verwendung** (z. B. Server, Gäste-WLAN, VoIP; mit Vorschlägen), Netz (IPv4, /16 bis /32), VLAN, Gateway, Beschreibung. Neue Subnetze legst du mit **+ Subnetz** oder der Karte **＋ Neues Subnetz** unter der Liste an. Name und Verwendung stehen in der Liste und im Kopf des Subnetzes. Gibt es noch keine Gruppe, legst du sie direkt in der IP-Verwaltung an. Subnetze einer Gruppe dürfen sich nicht überschneiden. Die Übersicht zeigt die Auslastung.
- **Raster:** jede Adresse als Kästchen (bis /22): belegt, reserviert, DHCP-Pool, Gerät von der Karte, Gateway, Netz/Broadcast, frei. Klick auf ein Kästchen öffnet den Eintrag. Größere Subnetze (/16–/21) werden als Liste angezeigt. Der Filter findet IP, Hostname, MAC, Beschreibung.
- **Adressen:** IP, Hostname, MAC (Formate `aa:bb:..`, `aa-bb-..`, `aabb.ccdd.eeff`), Status (Belegt / Reserviert / DHCP-Pool), Beschreibung. Doppelte MAC-Adressen im Subnetz werden gemeldet. **Ping** prüft eine Adresse.
- **Geräte von der Karte** werden anhand ihrer IP automatisch als belegt erkannt. Namen siehst du nur für Geräte auf Karten, auf die du Zugriff hast.
- **Nächste freie Adresse** (überspringt Gateway, Geräte, Einträge und beim letzten Scan aktive Adressen), **Bereich eintragen** (z. B. DHCP-Pool, max. 1024 Adressen).
- **Scannen:** pingt alle Adressen eines Subnetzes bis /24 parallel. Antwortende Adressen bekommen einen grünen Punkt; aktive Adressen **ohne Eintrag** sind rot markiert (mögliche unbekannte Geräte). Benötigt `ping` (Paket `iputils-ping`).
- **Import/Export (CSV):** `ip;hostname;mac;status;beschreibung`, Trennzeichen `;` `,` oder Tab, Kopfzeile erlaubt, vorhandene Adressen werden aktualisiert. Der Export lässt sich direkt wieder importieren.
- Nur IPv4. IPv6 wird (noch) nicht unterstützt.

## Fehlersuche: Ping geht nicht

**Einstellungen → Systemprüfung** (Administrator) prüft als Webserver-Benutzer, ob Ping, `exec()`, SNMP, SSH, Datenbank und Poller funktionieren, und nennt bei Problemen die Ursache und eine Lösung.

NetMon (Webseite und Poller) läuft als `www-data`, nicht als `root`. Pingst du auf der Kommandozeile als root erfolgreich, heißt das nicht, dass `www-data` es darf. Prüfen:

```
sudo -u www-data ping -c1 127.0.0.1
```

Meldet das „Operation not permitted“, gib `www-data` das Recht für ICMP (eine der beiden Möglichkeiten; `install.sh` richtet das automatisch ein):

```
sudo apt install libcap2-bin && sudo setcap cap_net_raw+ep "$(readlink -f $(command -v ping))"
echo "net.ipv4.ping_group_range = 0 2147483647" | sudo tee /etc/sysctl.d/99-netmon-ping.conf && sudo sysctl --system
```

In unprivilegierten Containern (LXC/Docker) muss ggf. der Container-Host `CAP_NET_RAW` erlauben. Solange ICMP nicht möglich ist, nutzt NetMon automatisch eine **TCP-Ersatzprüfung** (Ports 443, 80, 22, 3389, 445, 8291, 53) und zeigt den Grund im Hover-Fenster („Ping nicht möglich: …“). Die Ausgabe von `ping` wird sprachunabhängig ausgewertet, auch bei deutscher Systemsprache.

## Verbindungen mit Bandbreite und WLAN-Signal

Eine Verbindung legst du per Rechtsklick auf ein Gerät → **Verbinden mit …** und Klick auf das Zielgerät an. Danach öffnet sich der Dialog **Neue Verbindung**:

- **Art:** Kabel (Ethernet/Glasfaser) oder WLAN (Funkstrecke, auf der Karte gepunktet gezeichnet).
- **Interface:** Hat eines der beiden Geräte SNMP aktiviert (Community eingetragen), steht dessen Interface zur Auswahl. Bei WLAN-Verbindungen stehen WLAN-Schnittstellen (📶) oben und werden bei nur einer Schnittstelle automatisch vorgewählt. Gibt es noch keine Interface-Daten, holt **Jetzt abfragen** sie sofort. Die Zuordnung wird über den Interface-Namen gespeichert und bleibt auch bei geänderten Index-Nummern gültig.
- **Beschriftung auf der Linie:** ein kleines Fenster mit Interface-Name und aktueller Bandbreite (↓ eingehend, ↑ ausgehend, jeweils aus Sicht des Geräts). Orange ab 75 %, rot ab 90 % Auslastung der Leitungsgeschwindigkeit. Der Mauszeiger-Tooltip zeigt beide Seiten und die Auslastung.
- **WLAN-Signalstärke:** bei WLAN-Verbindungen zeigt die Beschriftung zusätzlich z. B. `📶 -62 dBm`. Grün bis -67 dBm, orange bis -75 dBm, darunter rot. Der Tooltip nennt außerdem Rauschen, SNR, CCQ und die Anzahl der Clients, soweit das Gerät sie liefert.
- **Bearbeiten und Löschen:** Klick auf die Linie oder ihre Beschriftung (Betrachter sehen nur die Werte). **Verbindungen lösen** im Gerätemenü entfernt weiterhin alle Verbindungen eines Geräts.

Woher das Signal kommt:

| Gerät | Quelle |
|---|---|
| MikroTik, Client-Modus | `mtxrWlStatStrength` (Signal zum Access Point), dazu Rauschen und CCQ |
| MikroTik, Access-Point-Modus | `mtxrWlRtabStrength` der Registrierungstabelle, bei mehreren Clients der Mittelwert |
| Ubiquiti airOS | `ubntWlStatSignal` (Station/PtP), im AP-Modus die Stationstabelle (Mittelwert) |
| anderes Gerät | **Eigene Signal-OID** im Dialog (Wert wird unverändert als dBm angezeigt) |

Hinweise: Gelesen wird auf der Seite, an der das Interface gewählt ist. Haben beide Geräte SNMP, kannst du unter „Signal lesen von“ eine Seite festlegen. Die Beschriftung verschwindet, wenn die Verbindung unterbrochen ist (eines der Geräte offline). Liefert ein Gerät die Werte nicht über diese Standard-Tabellen (z. B. andere Hersteller oder abweichende Firmware), findest du die passende OID mit `snmpwalk` und trägst sie als eigene OID ein; bis dahin zeigt die Linie `📶 –`.

## Benutzermenü, Anwendungsname, Logo und Geräte-Bilder

**Einstellungen** erreichst du über das Benutzermenü: Klick auf deinen Namen oben rechts (neben dem Abmelden-Symbol). Administratoren sehen dort alle Einstellungen, Operatoren und Betrachter nur „Passwort ändern“.

- **Anwendung (Name, Logo):** Name und Logo erscheinen oben links, im Browser-Tab (Logo als Favicon), auf der Anmeldeseite und in den Test-Alarmen. Logo: PNG, JPEG, GIF, WebP oder SVG, höchstens 1 MB, am besten quer oder quadratisch mit transparentem Hintergrund (Anzeige ca. 28 px hoch). Ohne Logo bleibt das Standard-Symbol.
- **Geräte-Bilder:** eigene Bilder (z. B. Foto oder Herstellersymbol) hochladen (mehrere Dateien gleichzeitig möglich), umbenennen und löschen. Beim **Hinzufügen und Bearbeiten eines Geräts** wählst du unter „Symbol / Bild“ ein Bild oder das Standard-Symbol des Gerätetyps. Das Bild ersetzt das Symbol auf der Karte. Wird ein Bild gelöscht, erhalten die betroffenen Geräte wieder das Standard-Symbol. Format wie beim Logo, je Bild höchstens 1 MB und 4000 × 4000 Pixel, insgesamt bis zu 300 Bilder, Anzeige 36 × 36 Pixel.
- **Sicherheit der Uploads:** Der Dateityp wird am Inhalt geprüft (nicht am Namen). SVG-Dateien mit Skripten, Ereignis-Attributen oder Verweisen auf externe Inhalte werden abgelehnt; Auslieferung mit `nosniff` und einer restriktiven Content-Security-Policy. Uploads sind nur für Administratoren möglich; Geräte-Bilder sieht nur, wer angemeldet ist, das Logo ist öffentlich (die Anmeldeseite zeigt es).
- Gespeichert wird in `data/branding/` und `data/images/`. Beim Backup mit sichern.

## Handy, Tablet und Android-App

- **Touch-Bedienung:** Tippen auf ein Gerät zeigt das Info-Fenster, langes Drücken öffnet das Menü (Verbinden, Skripte, …), mit dem Finger ziehen verschiebt Geräte und Karten (Administratoren), die Karte lässt sich scrollen und mit zwei Fingern zoomen. Auf kleinen Bildschirmen ist die Oberfläche kompakter.
- **Angemeldet bleiben:** Auf der Anmeldeseite gibt es die Option „Angemeldet bleiben (30 Tage)“, praktisch für Handy und App, weil die normale Sitzung nach längerer Inaktivität abläuft. Der Token wird nur als SHA-256-Hash gespeichert, das Cookie ist `HttpOnly` (und bei HTTPS `Secure`). Er wird beim Abmelden, bei einer Passwortänderung (eigenes oder durch den Administrator) und beim Löschen des Benutzers widerrufen. Nur auf eigenen Geräten verwenden.
- **Als Web-App installieren (ohne APK):** In Chrome auf Android Menü → „App installieren“ bzw. „Zum Startbildschirm hinzufügen“. Voraussetzung ist HTTPS (z. B. Let's Encrypt über `install.sh -l`). Der Name stammt aus **Anwendung (Name, Logo)**. Ist der Server nicht erreichbar, erscheint eine Offline-Seite; Daten werden bewusst nicht zwischengespeichert.
- **Android-App:** Die App bettet das Webinterface vollständig ein, alle Funktionen kommen also vom Server und sind nach jedem Server-Update aktuell. Installation, Zertifikate und Selbstbau stehen in `README-ANDROID.md` im Paket `netmon-android-src.zip`. Im Benutzermenü erscheinen in der App zusätzlich „App: Server wechseln“, „Seite neu laden“ und „Zertifikat-Vertrauen zurücksetzen“.

## Installation

**Automatisch (Debian 12/13, Ubuntu 22.04/24.04):**

```
unzip netmon.zip && cd netmon
sudo bash install.sh -d netmon.example.com -l -m admin@example.com    # HTTPS mit Let's Encrypt
sudo bash install.sh -d netmon.intern -s                              # HTTPS selbstsigniert (internes Netz)
```

| Option | Bedeutung |
|---|---|
| `-d domain` | Servername für Apache (Standard `netmon.local`) |
| `-p ordner` | Installationsordner (Standard `/var/www/netmon`) |
| `-l` | HTTPS mit **Let's Encrypt** einrichten |
| `-m mail` | E-Mail für Let's Encrypt (Ablaufwarnungen, optional) |
| `-f` | Let's Encrypt auch bei nicht erreichbarer Domain versuchen, ohne Rückfrage |
| `-s` | selbstsigniertes HTTPS (auch Rückfall, falls Let's Encrypt scheitert) |

Das Script installiert Apache, PHP (SQLite, SNMP, SSH), kopiert nach `/var/www/netmon`, setzt ein zufälliges
Admin-Passwort (steht am Ende und in `/root/netmon-credentials.txt`), richtet den VirtualHost mit DocumentRoot `public/`
sowie einen systemd-Timer für `bin/poller.php` ein. Erneutes Ausführen aus einem neueren ZIP = Update, `data/` und vorhandene Zertifikate bleiben erhalten.

**Let's Encrypt im Detail**

- **Voraussetzungen:** eine öffentliche Domain (keine IP, kein `.local`/`.lan`), deren DNS-Eintrag auf diesen Server zeigt, und Port 80 (danach 443) aus dem Internet.
- **Vorabprüfung:** Das Script prüft DNS, ob die Domain auf diesen Server zeigt (lokale und öffentliche IP) und ob ein IPv6-Eintrag passt. Ohne `-l` fragt es im Terminal bei einer erreichbaren Domain, ob Let's Encrypt eingerichtet werden soll.
- **Domain nicht erreichbar?** Dann zeigt das Script die Gründe, erklärt was nötig ist und fragt: *„Trotzdem mit Let's Encrypt installieren und einen Versuch starten? [j/N]“*. Ohne Terminal (z. B. Automatisierung) gilt „Nein“, außer mit `-f`.
- **Ablauf:** certbot (Webroot-Verfahren) führt zuerst einen **Testlauf auf dem Staging-System** aus. Das prüft die Erreichbarkeit wirklich von außen, ohne Zertifikat auszustellen und ohne die Limits des Produktivsystems zu belasten. Erst danach wird das Zertifikat angefordert.
- **Ergebnis:** HTTPS-VirtualHost mit dem Zertifikat, HTTP wird automatisch auf HTTPS umgeleitet, HSTS-Header gesetzt.
- **Erneuerung:** automatisch über `certbot.timer`; nach jeder Erneuerung lädt ein Hook Apache neu.
- **Schlägt es fehl,** läuft die Installation trotzdem durch (HTTP, oder selbstsigniert mit `-s`). Das Script zeigt die certbot-Meldung und nennt den Befehl zum späteren Wiederholen: `sudo bash install.sh -d deine.domain.de -l`. Protokoll: `/var/log/letsencrypt/letsencrypt.log`.
- Eine Firewall (z. B. `ufw allow 80,443/tcp`) und ggf. die Portweiterleitung im Router musst du selbst freigeben.

**Manuell:**

1. `apt install php php-cli php-sqlite3 php-snmp php-ssh2 iputils-ping sshpass` (+ Apache/nginx mit PHP)
2. Ordner an einen beliebigen Platz kopieren, DocumentRoot auf `.../netmon/public` setzen
3. `data/` für den Webserver-Benutzer beschreibbar machen: `chown -R www-data:www-data data`
4. Poller per Cron: `* * * * * www-data php /pfad/netmon/bin/poller.php`
5. Login: **admin / admin** – sofort ändern!

**Zum schnellen Testen (ohne Apache):** `php -S 0.0.0.0:8080 -t public`

**nginx:** `data/` liegt außerhalb von `public/` und ist dadurch nicht erreichbar; ein `fastcgi_pass` auf PHP-FPM genügt.

## Bedienung
- **+ Gerät**: IP, SNMP-Community, SSH-Zugang eintragen. Geräte per Drag & Drop verschieben.
- **Maus über Gerät**: Ping (live), Bandbreite pro Interface (SNMP), Softwareversion.
- **Rechtsklick**: Jetzt abfragen, Ping, Skripte ausführen, Verbinden/Lösen, Bearbeiten, Löschen
  + zusätzliche Features (aktivierbar unter ⚙ Einstellungen: HTTP/HTTPS/SSH/Winbox/IP kopieren/eigene URL-Einträge).
- **Skripte**: unter ⚙ definieren (z.B. `/system resource print`), werden per SSH auf dem Gerät ausgeführt.
- MikroTik: RouterOS-Version wird per SNMP-OID 1.3.6.1.4.1.14988.1.1.4.4.0 gelesen.

## Sicherheit
SSH-Passwörter liegen im Klartext in `data/netmon.db` – Ordner `data/` per Webserver sperren (.htaccess liegt bei; bei nginx manuell sperren), HTTPS nutzen.

## Neu in Version 2
- **Verlauf …** (Rechtsklick): Diagramme für Ping und Bandbreite (1 h / 24 h / 7 Tage), Daten werden 7 Tage gespeichert.
- **🔔 Ereignisse**: Protokoll über Ausfälle und Wiederkehr von Geräten (30 Tage).
- **🔍 Netzwerksuche**: Ping-Sweep eines /24-Netzes, liest per SNMP den Namen und fügt Geräte hinzu.
- Fehlt `ping` auf dem Server, wird ersatzweise per TCP-Verbindung (Ports 80/443/22/8291/161) geprüft.

## Neu in Version 3: SNMP-Traps und Sensoren
**Sensoren** (Rechtsklick → *Sensoren …*, Werte auch im Hover-Fenster): CPU-Last (HOST-RESOURCES, Fallback UCD), RAM-Auslastung, Temperatur
(MikroTik, ENTITY-SENSOR-MIB, LM-SENSORS) und **eigene Sensoren** per OID mit Einheit und Faktor (z.B. Faktor 0.1 für Zehntelgrad). Verlauf der letzten Stunde als Mini-Diagramm.

**SNMP-Traps** werden von `snmptrapd` (Paket `snmptrapd`/`snmp`) empfangen und an `bin/traphandler.php` übergeben:
1. `/etc/snmp/snmptrapd.conf`:
   ```
   authCommunity log,execute,net public
   traphandle default /usr/bin/php /var/www/netmon/bin/traphandler.php
   ```
2. Starten (Port 162, Datenbankzugriff mit Webserver-Benutzer):
   `snmptrapd -f -Lo -u www-data -g www-data`  (oder als systemd-Dienst)
3. Auf dem Gerät (MikroTik): `/snmp set trap-community=public trap-target=<NetMon-IP> trap-version=2 enabled=yes`
   und unter `/snmp set trap-generators=...` bzw. Interfaces die gewünschten Traps aktivieren.

Traps erscheinen unter 🔔 Ereignisse; das betroffene Gerät wird 5 Minuten **orange** markiert. linkUp/linkDown löst sofort eine neue Abfrage aus.

## Neu in Version 4: Benutzer und Rechte
| Rolle | Darf |
|---|---|
| **Betrachter** | Karte, Hover-Fenster, Verlauf, Sensoren und Ereignisse ansehen. Sieht keine Community-Strings, SSH-Daten oder Skriptbefehle. |
| **Operator** | zusätzlich: Geräte abfragen, Skripte ausführen (nur die vom Admin angelegten), Geräte verschieben, Verbindungen ziehen/lösen |
| **Administrator** | alles: Geräte anlegen/bearbeiten/löschen, Skripte definieren, Netzwerksuche, Einstellungen, Benutzerverwaltung, Audit-Log |

- Die Rechte werden **serverseitig** bei jeder Anfrage geprüft, das Ausblenden von Menüpunkten ist nur Komfort.
- 👤 Benutzer (Admin): anlegen, Rolle ändern, Passwort zurücksetzen, löschen. Der letzte Administrator kann nicht gelöscht oder herabgestuft werden. Gelöschte Benutzer verlieren sofort den Zugriff.
- Jeder Benutzer ändert sein eigenes Passwort über das **Benutzermenü** (Klick auf deinen Namen oben rechts → Passwort ändern; für alle Rollen sichtbar) (mind. 6 Zeichen).
- 📜 Audit (Admin): Anmeldungen (auch fehlgeschlagene), Skriptausführungen, Geräte-, Benutzer- und Einstellungsänderungen, 180 Tage gespeichert.
- **Update von Version 1–3:** Das bisherige Admin-Passwort wird automatisch als Benutzer `admin` übernommen. Bei Neuinstallation: admin / admin (rot markierte Warnung, bis das Passwort geändert ist).

## Neu in Version 5: Alarme (E-Mail, Telegram, WhatsApp)
Einrichtung als Administrator über **🚨 Alarme** (Button „Speichern + Test“ sendet eine Testnachricht an alle aktiven Kanäle).

**Auslöser:** Gerät fällt aus · Gerät wieder erreichbar (mit Ausfalldauer) · SNMP-Trap empfangen.
- *Ausfall melden nach N Abfragen* (Standard 2) verhindert Fehlalarme bei kurzen Aussetzern; pro Ausfall kommt genau **ein** Alarm.
- *Trap-Filter*: nur Traps mit bestimmten Begriffen (z.B. `linkDown, authenticationFailure`). Gleiche Traps innerhalb von 60 s lösen nur einen Alarm aus.
- Rechtsklick → *Alarme stummschalten* (🔕) für einzelne Geräte, z.B. Wartung.
- Gesendet wird nach der Antwort an den Browser bzw. im Cron-/Trap-Prozess; Erfolg und Fehler stehen im 📜 Audit-Log (Benutzer „system“).

**E-Mail:** eigener SMTP-Client (STARTTLS 587, SSL 465 oder unverschlüsselt 25, mit/ohne Login). Ohne SMTP-Server wird PHP `mail()` verwendet.
**Telegram:** Bot bei @BotFather anlegen → Token eintragen; Chat-ID(s) z.B. über @userinfobot (Gruppen: Bot hinzufügen). Der Bot muss dem Chat vorher eine Nachricht von Dir erhalten haben (`/start`).
**WhatsApp** (keine Gratis-Schnittstelle von Meta für Alarmtexte vorhanden), zwei Anbieter:
- *CallMeBot* (kostenlos, privat): einmalig dem CallMeBot-Kontakt per WhatsApp eine Freischaltungsnachricht senden, den API-Key eintragen. Inoffizieller Dienst, nur für den eigenen Gebrauch.
- *Twilio* (kostenpflichtig, stabil): Account-SID, Auth-Token, Absender. Im Twilio-Sandbox-Modus muss jeder Empfänger zuerst „join …“ senden; für den Produktivbetrieb sind von Meta freigegebene Vorlagen nötig.

Voraussetzung: PHP `allow_url_fopen=On` (Standard) und ausgehende HTTPS-Verbindungen vom Server. Zugangsdaten liegen im Klartext in `data/netmon.db`.

## Neu in Version 6: Sensor-Schwellwerte
Administrator → **🌡 Schwellwerte** (oder im Sensoren-Fenster eines Geräts → *Schwellwerte …*).
- Regel = Gerät (oder *Alle Geräte*) · Sensor · `>` / `<` · Grenzwert · **Dauer (min)** · **Hysterese**.
- **Dauer:** Alarm erst, wenn die Grenze *durchgehend* so lange verletzt wird („CPU dauerhaft über 90 % für 5 min“); 0 = sofort. Fällt der Wert zwischendurch zurück, beginnt die Zeit neu.
- **Hysterese:** Entwarnung erst, wenn der Wert die Grenze um diesen Betrag unterschreitet (verhindert Flackern um den Grenzwert).
- **Sensornamen:** `cpu`, `mem`, `swap`, `disk*`, `load1`/`load5`/`load15`, `procs`, `uptime`, `temp`, `ctemp`, `ent*` (ENTITY-Sensoren), `lm*` (Linux), `x<ID>` (eigene Sensoren), `*` = alle; Jokerzeichen `*` und `?` erlaubt.
- Eine Regel für ein bestimmtes Gerät **ersetzt** die globale Regel mit gleichem Sensornamen.
- *Standardregeln*: legt globale Vorschläge an (CPU/RAM > 90 % für 5 min, Swap > 80 %, Festplatten > 90 % für 10 min, Temperaturen > 80 °C).
- Bei Überschreitung: Alarm über alle aktiven Kanäle (Option „Sensor-Schwellwert überschritten“ unter 🚨 Alarme), Eintrag unter 🔔 Ereignisse, Gerät **orange** markiert, Wert im Hover-Fenster **rot mit ⚠**. Bei Entwarnung folgt eine zweite Nachricht mit der Dauer der Überschreitung. Stummgeschaltete Geräte (🔕) senden keine Nachricht, der Ereigniseintrag bleibt.

## Neu in Version 7: Interface-Schwellwerte
Administrator → **🌡 Schwellwerte → Interface-Regeln**.
- **Messgrößen:** Auslastung in % der Leitungsgeschwindigkeit (max. aus RX/TX, nur RX oder nur TX) sowie Durchsatz in Mbit/s (RX, TX).
- **Interface:** Name oder Muster, z.B. `ether1`, `ether*`, `sfp-*`, `*` (alle). Groß-/Kleinschreibung egal; Namen mit Leerzeichen oder `/` sind möglich.
- **Dauer, Hysterese, Gerätevorrang** wie bei den Sensor-Regeln („Auslastung > 80 % für 10 min“; Entwarnung unter 75 %). Eine Regel für ein bestimmtes Gerät ersetzt die globale Regel mit gleichem Interface-Muster und gleicher Messgröße.
- **Leitungsgeschwindigkeit:** wird per SNMP gelesen (ifHighSpeed/ifSpeed). Bei Internetleitungen an schnelleren Ports oder virtuellen Interfaces (Geschwindigkeit „unbekannt“) trägst du die tatsächliche Bandbreite unter *Leitungsgeschwindigkeit …* ein (in Mbit/s). Ohne bekannte Geschwindigkeit werden %-Regeln übersprungen, Mbit/s-Regeln funktionieren immer.
- **Anzeige:** Im Hover-Fenster gibt es eine Spalte „Last“ mit der Auslastung; Interfaces mit aktivem Alarm erscheinen rot mit ⚠, das Gerät wird orange markiert. Alarme gehen über alle aktiven Kanäle, Entwarnung folgt automatisch.
- *Standardregeln* legt zusätzlich „Auslastung > 80 % für 10 min“ für alle Geräte an.
- Update von Version 1–6: Datenbank wird beim ersten Start automatisch migriert (Ordner `data/` behalten).

## Neu in Version 8: Einstellungsmenü und Interface-Ausfall
**⚙ Einstellungen ▾** (nur Administrator) ist jetzt der zentrale Menüpunkt für alles Konfigurierbare:
Allgemein (Kontextmenü-Features, eigene Einträge, Skripte, Abfrageintervall) · **Schwellwerte** (Sensoren, Interfaces, Interface-Ausfall) · Alarme · Leitungsgeschwindigkeit · Benutzer · Audit-Log.
In der Symbolleiste bleiben nur „+ Gerät“, „🔍 Netzwerksuche“ und „🔔 Ereignisse“.

**Interface-Ausfall (Status up → down)** – Einstellungen → Schwellwerte → Abschnitt „Interface-Ausfall“:
- Überwacht wird `ifOperStatus` per SNMP. Gemeldet wird nur ein **echter Wechsel von up auf down**; Ports, die nie aktiv waren (unbenutzt), und **administrativ deaktivierte** Ports (`ifAdminStatus` ≠ up) lösen keinen Alarm aus.
- Regeln: Gerät · Interface-Name/Muster (`ether*`, `sfp-*`, `*`) · Modus **überwachen / ausnehmen** · „Ausfall erst melden nach“ (Minuten; verhindert Alarme bei kurzem Flattern, Standardregel: 1 min) · aktiv. Geräteregeln gelten vor globalen, „ausnehmen“ vor „überwachen“ (z.B. Notebook- und Client-Ports ausnehmen).
- Bei Ausfall: Alarm über alle aktiven Kanäle (Option „Interface fällt aus“ unter Alarme), Eintrag unter 🔔 Ereignisse, Gerät **orange**, im Hover-Fenster erscheint das Interface oben, rot mit ⛔ und „DOWN“. Wenn der Port wieder up ist, folgt eine Entwarnung mit der Ausfalldauer.
- *Standardregeln* legt „alle Interfaces überwachen, Meldung nach 1 min“ an. Bei vielen Client-Ports besser mit gezielten Mustern (z.B. nur `sfp*`, `ether1`, `bridge*`) und „ausnehmen“ arbeiten.
- Zusätzlich empfangene `linkDown`-Traps lösen (falls Traps aktiviert sind) eine eigene Meldung aus, Du kannst im Trap-Filter dafür einen anderen Begriff wählen, um Doppelmeldungen zu vermeiden.

## Neu in Version 9: Dashboard
Umschalter oben links: **🗺 Karte** / **📊 Dashboard** (für alle Rollen, aktualisiert sich alle 5 Sekunden). Am Dashboard-Knopf steht die Anzahl der aktuellen Probleme (rot, wenn > 0).
- **Kennzahlen:** Geräte online/gesamt · kritisch · Warnungen · Geräte mit stummgeschalteten Alarmen (🔕) · Alter der letzten Abfrage (zeigt auch, ob das Polling noch läuft).
- **Aktuelle Probleme**, sortiert nach Schwere und Dauer: 🔴 *kritisch* = Gerät antwortet nicht, Interface down; 🟠 *Warnung* = Sensor-/Interface-Schwellwert überschritten (mit aktuellem Wert und Grenze), Traps der letzten 15 Minuten. Bei ausgefallenen Geräten werden deren Einzelmeldungen ausgeblendet, damit nur die Ursache erscheint. „Seit“ zeigt die Dauer des Problems.
- **Klick auf eine Zeile** wechselt zur Karte, scrollt zum Gerät und lässt es aufblinken.
- **Höchste Interface-Auslastung** (Top 6, mit Balken; Interfaces ohne bekannte Geschwindigkeit werden nach Durchsatz einsortiert) und **Letzte Ereignisse**.
- Zusätzlich: Im Dunkelmodus sind Fensterüberschriften jetzt lesbar (vorher schwarz auf dunkel).

## Neu in Version 10: Probleme quittieren
Im **📊 Dashboard** hat jedes Problem eine Spalte **Quittierung** (ab Rolle *Operator*; Betrachter sehen sie nur):
- **Quittieren** → optionale Notiz (z.B. „Techniker unterwegs“) → das Problem zeigt danach **✔ Name · vor X min** samt Notiz, wird abgeblendet und rutscht nach unten. **Alle offenen quittieren** übernimmt alle auf einmal. Mit **✕** nimmt ein Operator/Admin die Quittierung zurück.
- Auf der Karte erhält ein Gerät, dessen Probleme alle quittiert sind, ein **✔** am Namen. Der rote Zähler am Dashboard-Knopf und die Kacheln „Kritisch“/„Warnungen“ zählen nur **offene** Probleme; „Quittiert“ hat eine eigene Kachel.
- Name, Zeit und Notiz stehen in 🔔 Ereignisse und im 📜 Audit-Log (auch das Zurücknehmen).
- **Gilt pro Vorfall:** Ist das Problem behoben, verschwindet die Quittierung automatisch. Tritt es später erneut auf (neuer Startzeitpunkt), muss neu quittiert werden. Bei einem Geräteausfall bleiben Quittierungen der Einzelmeldungen (Schwellwerte, Interfaces) erhalten.
- **Team-Info:** Optional (Einstellungen → Alarme → „Quittierung melden“, standardmäßig an) geht bei jeder Quittierung eine Nachricht über die aktiven Kanäle: „✔ QUITTIERT von otto – … Techniker unterwegs“. So wissen alle, dass sich jemand kümmert.
- **Erinnerungen:** Einstellungen → Alarme → „Erinnerung alle N Minuten“ (0 = aus). Solange ein Geräteausfall, Interface-Ausfall oder eine Schwellwert-Überschreitung unquittiert ist, kommt alle N Minuten **eine** gebündelte Erinnerung. Quittierte Probleme, Traps und stummgeschaltete Geräte erinnern nicht. Die Erinnerung wird beim Abfragen ausgelöst (Browser offen oder Cron `bin/poller.php`).

## Neu in Version 11: Mehrere Karten mit Untermaps
- **Hierarchie:** Es gibt die *Hauptkarte* und beliebig tief verschachtelte **Untermaps** (z.B. Hauptkarte › Standort Wien › Serverraum). Jede Karte hat eigene Geräte und Verbindungslinien.
- **Untermap-Symbol** (gestrichelte 🗂-Box) auf der übergeordneten Karte: **Doppelklick öffnet** die Karte, per Drag & Drop verschiebbar (ab Operator). Die Farbe fasst **alle Geräte der Untermap inklusive aller tieferen Ebenen** zusammen: 🔴 kritisch (Gerät/Interface down), 🟠 Warnung, grün = ok; sind alle Probleme quittiert, bleibt das Symbol grün mit ✔. Tooltip: „3/4 Geräte online, 1 kritisch“.
- **Navigation (alle Rollen):** Breadcrumb („Hauptkarte › Wien › Serverraum“, anklickbar) und **🗂 Karten ▾** mit dem ganzen Baum samt Statusfarbe und Online-Zähler. Die zuletzt geöffnete Karte wird im Browser gemerkt.
- **Verwalten (Administrator):** *Einstellungen → Karten verwalten …* (Baum, Öffnen, Umbenennen/Verschieben, Löschen) oder per **Rechtsklick auf eine freie Stelle**: *Gerät hier hinzufügen*, *Neue Untermap hier*, *Diese Karte umbenennen/verschieben*, *Diese Karte löschen*. Rechtsklick auf ein Untermap-Symbol: Öffnen, Umbenennen/Verschieben, Löschen.
- **Geräte zuordnen:** Neue Geräte landen auf der aktuell geöffneten Karte (auch Treffer der Netzwerksuche). Verschieben: Rechtsklick auf das Gerät → *Auf Karte verschieben …* oder Feld **Karte** im Bearbeiten-Dialog.
- **Löschen einer Karte:** Ihre Geräte und Untermaps wandern eine Ebene nach oben, nichts geht verloren. Die Hauptkarte ist nicht löschbar; Zyklen (Karte unter sich selbst) werden verhindert.
- **Dashboard:** Die Problemliste zeigt unter dem Gerätenamen den Kartenpfad; ein Klick springt auf die richtige Karte und lässt das Gerät aufblinken.
- **Hinweise:** Verbindungslinien werden nur gezeichnet, wenn beide Geräte auf derselben Karte liegen (Verbindungen über Kartengrenzen bleiben gespeichert, sind aber unsichtbar). Alle Benutzer sehen alle Karten.
- **Update:** Bestehende Installationen bekommen automatisch die *Hauptkarte*; alle vorhandenen Geräte liegen dort (Ordner `data/` behalten).

## Neu in Version 12: Kartenrechte pro Benutzer
Einstellungen → **Benutzer** → Knopf **🗂 alle / 🗂 n** in der Zeile eines Benutzers:
- **Alle Karten** (Standard, auch künftige) oder **Nur ausgewählte Karten** per Häkchen im Kartenbaum. Eine zugewiesene Karte schließt **alle ihre Untermaps** ein.
- Eingeschränkte Benutzer sehen **nur** die Geräte, Verbindungen, Probleme, Dashboard-Zahlen, Ereignisse, Verläufe und Sensoren dieser Karten. Die zugewiesenen Karten erscheinen für sie als **oberste Ebene** (der Breadcrumb beginnt dort; Karten darüber sind unsichtbar). Wer mehrere nicht verschachtelte Karten hat, sieht mehrere oberste Ebenen im Menü **🗂 Karten ▾**.
- **Serverseitig erzwungen:** Abfragen, Skripte, Verschieben, Verbinden, Quittieren, Verlauf, Sensoren, Ereignisse und Dashboard prüfen jede Anfrage gegen die erlaubten Karten (Antwort „Kein Zugriff auf diese Karte“). Kenntnis einer Geräte-ID reicht nicht.
- Administratoren sehen immer alles. Die Rolle (Betrachter/Operator) bestimmt weiterhin, **was** getan werden darf, die Kartenrechte bestimmen, **wo**.
- Ohne zugewiesene Karte sieht ein eingeschränkter Benutzer nichts („⚠ Keine Karte zugewiesen“); beim Speichern gibt es dafür eine Rückfrage.
- Löschen einer Karte entzieht ihre Zuweisungen; ihre Geräte wandern in die übergeordnete Karte und sind dann nur für Benutzer mit Zugriff auf diese sichtbar (sicherer Standard). Neue Benutzer starten mit „alle Karten“.
- **Update:** Bestehende Benutzer bleiben uneingeschränkt (Ordner `data/` behalten).
- **Hinweis:** Alarmnachrichten (E-Mail/Telegram/WhatsApp) und Erinnerungen gehen an die konfigurierten Empfänger und sind nicht pro Karte gefiltert; Einstellungen, Audit-Log und Benutzerverwaltung bleiben Administratoren vorbehalten.

## Neu in Version 13: Alarmnachrichten pro Karte und Empfänger
*(ersetzt den Hinweis aus Version 12, dass Alarme nicht nach Karten gefiltert werden)*

**Einstellungen → Alarm-Empfänger (pro Karte) …**
- Jeder **Empfänger** hat Name, Kontaktwege (E-Mail, Telegram-Chat-ID, WhatsApp-Nummer; mehrere durch Komma), **Karten** (alle oder ausgewählte inklusive Untermaps), **Ereignisse** (Gerät fällt aus · wieder erreichbar · SNMP-Traps · Sensor-/Interface-Schwellwerte · Interface-Ausfall · Quittierungen · Erinnerungen) und einen Aktiv-Schalter. Empfänger müssen keine NetMon-Benutzer sein.
- **Routing:** Jede Alarmnachricht kennt ihr Gerät. Sie geht an alle Empfänger, deren Karten dieses Gerät enthalten und die das Ereignis abonniert haben. Ein Ausfall im Serverraum (unter Wien) erreicht also „Techniker Wien“ und Empfänger mit „Alle Karten“, aber nicht „Techniker Graz“.
- **Gebündelte Nachrichten** (Erinnerungen, Quittierungen) werden **je Empfänger auf seine Karten gekürzt** („2 Probleme“ für die Zentrale, „1 Problem“ für den Techniker mit nur seinem Gerät); Empfänger ohne betroffene Zeile erhalten nichts.
- **Eine Adresse bekommt jede Meldung genau einmal**, auch wenn sie in mehreren Empfängern vorkommt (bei gebündelten Meldungen mit der Vereinigung ihrer Karten). E-Mails werden pro Adresse einzeln versendet; Empfänger sehen einander nicht.
- Nachrichten ohne Gerät (Traps unbekannter Absender) erhalten nur Empfänger mit „Alle Karten“.
- **Standard-Empfänger:** Die Zieladressen unter *Alarme* (E-Mail-, Telegram-, WhatsApp-Adresse) bleiben als Empfänger „Standard“ erhalten und bekommen weiterhin **alles** (Leitstelle). Wer ausschließlich nach Karten verteilen will, schaltet unter *Alarme* „Standard-Empfänger erhalten alle Alarme“ aus.
- **Test**-Knopf je Empfänger (inkl. Standard) mit Ergebnis je Kanal; Fehlermeldung, wenn der Kanal unter *Alarme* noch nicht aktiviert ist.
- Zugangsdaten der Kanäle (SMTP-Server, Telegram-Bot-Token, WhatsApp-Anbieter) bleiben zentral unter *Alarme*; Empfänger legen nur fest, **wer** was bekommt.
- Das 📜 Audit-Log zeigt je Alarm, an wen er ging („→ Techniker Wien (E-Mail), Standard (E-Mail)“) bzw. „kein Empfänger/aktiver Kanal für diese Karte“.
- **Update:** bestehende Installationen verhalten sich unverändert (Standard-Empfänger erhält alles), bis Empfänger angelegt werden (Ordner `data/` behalten).

## Neu in Version 14: Bereitschaftszeiten und eigene Zugangsdaten pro Empfänger
**Einstellungen → Alarm-Empfänger → Empfänger bearbeiten**

### Bereitschaft / Ruhezeiten
- **Zeitfenster:** Wochentage (Mo–So) + von/bis + Verhalten: **nur kritische Meldungen** oder **keine Meldungen**. Beispiele: *Nachts 22–06 Uhr nur kritisch*, *Wochenende nur kritisch*, *Montag 12–13 Uhr stumm*. Per Schnellwahl-Knopf oder frei einstellbar; bis zu 10 Fenster je Empfänger.
- **Kritisch** heißt: *Gerät fällt aus* und *Interface-Ausfall*. Alles andere (Wiederkehr, Schwellwerte, Traps, Quittierungen, Erinnerungen) gilt in einer Ruhezeit als nicht kritisch.
- „Von“ = „Bis“ gilt **ganztägig**; Fenster **über Mitternacht** funktionieren (22:00–06:00 gilt auch für den Morgen des Folgetags); überlappen sich Fenster, gilt das **strengere**.
- **Zusammenfassung:** Mit der Option „Zurückgehaltene Meldungen nach der Ruhezeit als eine Zusammenfassung senden“ bekommt der Empfänger nach Ende der Ruhezeit **eine** Nachricht („🌙 ZUSAMMENFASSUNG: 4 Meldung(en) während der Ruhezeit“ mit Uhrzeit je Meldung). Ohne die Option werden Meldungen in der Ruhezeit nicht nachgeholt. Zurückgehaltenes wird nach 3 Tagen verworfen.
- Die Liste zeigt je Empfänger „🌙 n Zeitfenster – **jetzt: nur kritische**“ und wie viele Meldungen auf die Zusammenfassung warten. Das Audit-Log vermerkt, wer wegen Ruhezeit nicht (oder später) informiert wurde.
- **Zeitzone** (Standard `Europe/Vienna`) unter *Einstellungen → Alarme → Zeitzone*; sie gilt für die Zeitfenster und alle Uhrzeiten in Alarmtexten. Der Standard-Empfänger kennt keine Zeitfenster: dafür einen eigenen Empfänger anlegen und „Standard-Empfänger erhalten alle Alarme“ ausschalten.

### Zugangsdaten der Kanäle: allgemein und pro Empfänger
- **Allgemein** (wie bisher): *Einstellungen → Alarme* – SMTP-Server, Telegram-Bot-Token, WhatsApp-Anbieter/Schlüssel. Sie gelten für alle Empfänger.
- **Speziell für einen Empfänger:** Im Bereich *„Eigene Zugangsdaten für diesen Empfänger“* lassen sich SMTP (Server, Port, Verschlüsselung, Benutzer, Passwort, Absender), **Telegram-Bot-Token** und **WhatsApp** (Anbieter, CallMeBot-API-Key, Twilio SID/Token/Absender) hinterlegen. Gefüllte Felder überschreiben die allgemeinen, **leere Felder verwenden die allgemeine Einstellung**.
- Typische Fälle: eigener Telegram-Bot pro Team, **persönlicher CallMeBot-API-Key** (der Schlüssel gehört zu genau einer Rufnummer), Absender-/SMTP-Konto einer Außenstelle.
- Mit eigenen Zugangsdaten ist der Kanal für diesen Empfänger **auch dann nutzbar, wenn er allgemein ausgeschaltet ist**. Der **Test**-Knopf verwendet die eigenen Zugangsdaten.
- Zugangsdaten stehen wie alle anderen im Klartext in `data/netmon.db` und sind nur für Administratoren sichtbar.
- **Update:** Bestehende Empfänger bleiben unverändert (keine Zeitfenster, allgemeine Zugangsdaten); Ordner `data/` behalten.

## Neu in Version 15: Hintergrundbild pro Karte (Lageplan / Gebäudegrundriss)
**Einrichten (Administrator):** Rechtsklick auf eine freie Stelle der Karte → **Hintergrundbild der Karte …**, oder Rechtsklick auf ein Untermap-Symbol → *Hintergrundbild …*, oder *Einstellungen → Karten verwalten →* 🖼. Jede Karte (auch Untermaps) hat ihr eigenes Bild.
- **Formate:** PNG, JPEG, GIF, WebP; bis **8 MB** und **8000 × 8000 Pixel** (36 Megapixel). SVG wird aus Sicherheitsgründen nicht angenommen. Der Dateiinhalt wird geprüft, nicht nur die Endung.
- **Einstellungen:** *Deckkraft* (10–100 %), *Größe* (10–400 %; bei 100 % entspricht 1 Bildpixel 1 Kartenpixel) und *Raster ausblenden*. Die Regler wirken **sofort als Vorschau**; erst „Einstellungen speichern“ übernimmt sie für alle, „Schließen“ verwirft sie. Wird das Bild größer als die Arbeitsfläche (3000 × 2000), wächst die Fläche mit.
- **Geräte platzieren:** Das Bild liegt als unterste Ebene hinter Geräten, Untermap-Symbolen und Linien. Geräte werden wie gewohnt per Drag & Drop auf den Plan gezogen (Einrasten auf 10 px).
- **Ersetzen/Entfernen:** Neue Datei hochladen ersetzt das Bild (die Positionen der Geräte bleiben). *Bild entfernen* löscht die Datei. Wird eine Karte gelöscht, wird auch ihr Bild gelöscht.
- **Sicherheit:** Die Bilder liegen in `data/maps/` (nicht öffentlich erreichbar) und werden nur über `public/mapbg.php` ausgeliefert – **nur für angemeldete Benutzer und nur für Karten, auf die sie Zugriff haben** (Kartenrechte). Upload und Änderung nur durch Administratoren; der Upload ist gegen Cross-Site-Formulare gesichert. Zusätzlich ist das Sitzungs-Cookie jetzt `HttpOnly` und `SameSite=Lax`.
- **PHP-Upload-Limit:** Standard ist oft `upload_max_filesize = 2M` / `post_max_size = 8M`. Größere Pläne erzeugen die Meldung „Datei größer als das PHP-Limit …“; dann in der `php.ini` erhöhen (z.B. `upload_max_filesize = 10M`, `post_max_size = 12M`) und PHP/Webserver neu laden. Bei nginx zusätzlich `client_max_body_size 12m;`. Alternativ das Bild verkleinern (ein Plan mit 2000 × 1500 Pixeln als PNG/JPEG ist meist weit unter 2 MB).
- **Tipp:** Für scharfe Pläne ein PNG/JPEG in der Zielgröße (ca. 1500–3000 px breit) erzeugen und Größe auf 100 % lassen; so passen die Gerätepositionen 1:1 zum Bild.
- **Update:** Bestehende Karten bleiben unverändert (kein Bild); Ordner `data/` behalten.

## Neu in Version 16: Neue Oberfläche
- **Hell und Dunkel:** Der Knopf ☀/🌙 in der Kopfleiste wechselt das Design; die Wahl wird im Browser gemerkt. Beim ersten Start folgt NetMon der Einstellung des Betriebssystems. Auch die Anmeldeseite folgt ihr.
- **Kopfleiste:** Logo, Umschalter *Karte | Dashboard* (mit rotem Zähler offener Probleme), Kartenmenü und anklickbarer Pfad, Statuspille („5 von 6 online“, rot bei Ausfällen), Benutzerchip mit Rolle, Hell/Dunkel-Knopf. Echte Symbole statt Emoji.
- **Karte:** Punktraster statt Linienraster. Geräte als Kacheln mit **Typ-Symbol** (Router, Switch, Server, Access Point, PC, Sonstiges) und **Status-Lampe** (grün, orange, rot). **Ausgefallene Geräte pulsieren leicht** (nur dieses eine Element bewegt sich); Verbindungen sind grün, bei Ausfall rot gestrichelt. Untermaps erscheinen als gestapelte Kachel mit Zähler („3/4“). Leere Karten zeigen einen Hinweis.
- **Hover-Fenster:** Name mit Status-Chip, Kennwerte (IP, Ping, Software), Sensor-Chips, Interface-Tabelle mit rot markierten Problemen.
- **Dialoge und Menüs:** einheitliche Fenster mit festem Titel und fester Knopfleiste (Abbrechen blass, Löschen rot, Hauptaktion hervorgehoben), Eingabefelder mit Fokusrahmen, abgerundetes Kontextmenü. Die Gerätetyp-Auswahl hat deutsche Namen.
- **Dashboard:** Oben ein **Gesundheits-Streifen** („Alles in Ordnung“ oder „3 offene Probleme, 1 kritisch“) mit Balken online/offline und Kennzahlen, darunter die Problemliste mit Schwere-Pillen („Kritisch“/„Warnung“), Top-Interfaces und Ereignisse.
- **Technik:** Farben und Maße sind zentral als Variablen definiert (`:root` im Stil-Block von `index.php`) und lassen sich dort anpassen (z.B. `--accent` für die Akzentfarbe). Es werden keine externen Schriften oder Bibliotheken geladen (funktioniert offline); die Schrift ist die des Betriebssystems (Segoe UI, SF, Roboto o.ä.).
- **Barrierefreiheit:** Kontrastverhältnisse aller Text- und Statusfarben erfüllen in beiden Designs WCAG AA (Text mindestens 4,5:1, Statusfarben 3:1); sichtbare Tastaturfokus-Rahmen; Dialoge mit `role="dialog"`; Animationen entfallen bei aktivierter Systemeinstellung „Bewegung reduzieren“.
- Alle Funktionen, Tastenkürzel und Datenstrukturen sind unverändert; ein Update ersetzt nur `index.php` und `login.php` (Ordner `data/` behalten).
