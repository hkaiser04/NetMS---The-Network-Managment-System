# NetMon – Netzwerküberwachung im The-Dude-Stil (PHP)

## Voraussetzungen
- PHP 8.0+ mit `pdo_sqlite`, `snmp` (php-snmp), optional `ssh2` (php-ssh2); alternativ `sshpass` + `ssh` auf dem Server
- `ping` (iputils) auf dem Server
- Schreibrechte auf `data/`

  Debian/Ubuntu: `apt install php php-sqlite3 php-snmp php-ssh2 iputils-ping`

## Start
- Testweise: `php -S 0.0.0.0:8080` im Ordner, dann http://SERVER:8080
- Login: **admin / admin** (sofort unter ⚙ Einstellungen ändern!)
- Optional Cron für Dauerabfrage ohne offenen Browser: `* * * * * php /pfad/netmon/poller.php`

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

**SNMP-Traps** werden von `snmptrapd` (Paket `snmptrapd`/`snmp`) empfangen und an `traphandler.php` übergeben:
1. `/etc/snmp/snmptrapd.conf`:
   ```
   authCommunity log,execute,net public
   traphandle default /usr/bin/php /pfad/netmon/traphandler.php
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
- Jeder Benutzer ändert sein eigenes Passwort über „Passwort ändern“ in der oberen Leiste (mind. 6 Zeichen).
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
- **Sensornamen:** `cpu`, `mem`, `temp`, `ctemp`, `ent*` (ENTITY-Sensoren), `lm*` (Linux), `x<ID>` (eigene Sensoren), `*` = alle; Jokerzeichen `*` und `?` erlaubt.
- Eine Regel für ein bestimmtes Gerät **ersetzt** die globale Regel mit gleichem Sensornamen.
- *Standardregeln*: legt globale Vorschläge an (CPU/RAM > 90 % für 5 min, Temperaturen > 80 °C).
- Bei Überschreitung: Alarm über alle aktiven Kanäle (Option „Sensor-Schwellwert überschritten“ unter 🚨 Alarme), Eintrag unter 🔔 Ereignisse, Gerät **orange** markiert, Wert im Hover-Fenster **rot mit ⚠**. Bei Entwarnung folgt eine zweite Nachricht mit der Dauer der Überschreitung. Stummgeschaltete Geräte (🔕) senden keine Nachricht, der Ereigniseintrag bleibt.
