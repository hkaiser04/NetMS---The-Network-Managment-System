# NetMon für Android

Die App bettet die Weboberfläche deines NetMon-Servers vollständig ein. **Alle Funktionen** (Karte, SNMP-Werte, Verbindungen,
IP-Verwaltung, Skripte, Gruppen, Einstellungen) kommen direkt vom Server und sind nach jedem Server-Update automatisch aktuell.
Die App liefert den Rahmen: Server-Einrichtung, Touch-Bedienung, Datei-Upload und -Speichern, Dialoge, Zurück-Taste und
Zertifikats-Vertrauen. Voraussetzung: Android 7.0 oder neuer und eine Netzwerkverbindung zum NetMon-Server (LAN oder VPN).

## Installieren
1. `NetMon.apk` aufs Handy kopieren (oder per Link/USB) und öffnen. Android fragt einmalig, ob die Quelle (Browser/Dateien) Apps installieren darf: erlauben.
2. App starten, die Serveradresse eingeben (z. B. `netmon.example.com`; ohne Angabe gilt `https://`) und anmelden.
3. Auf der Anmeldeseite **„Angemeldet bleiben“** anhaken, sonst musst du dich nach längerer Inaktivität neu anmelden.

Die App fragt nur die Berechtigung **Internet**. Sie speichert die Serveradresse und bestätigte Zertifikate lokal, keine Passwörter.

## Bedienung
- **Tippen** auf ein Gerät: Info-Fenster mit Ping, Bandbreite, Version. **Langes Drücken**: Menü (Verbinden, Skripte, Sensoren, …).
- **Gerät mit dem Finger ziehen** (Administrator): verschiebt es auf der Karte. Karte mit einem Finger scrollen, mit zwei Fingern zoomen.
- **Zurück-Taste:** schließt zuerst Dialoge und Menüs, geht dann eine Karten-Ebene hoch bzw. zurück zur Karte; erst dann beendet sie die App (zweimal drücken).
- **Dateien:** Logo, Geräte-Bilder und CSV-Import wählst du über den Android-Dateiauswahl-Dialog. Exporte (z. B. CSV der IP-Verwaltung) landen in **Downloads/NetMon** und lassen sich direkt öffnen.
- **Benutzermenü** (Name oben rechts): zusätzlich „App: Server wechseln“, „App: Seite neu laden“ und „App: Zertifikat-Vertrauen zurücksetzen“.

## Zertifikate
- Mit einem öffentlichen Zertifikat (z. B. Let's Encrypt über `install.sh -l`) funktioniert alles ohne Rückfrage.
- Bei einem **selbstsignierten** Zertifikat zeigt die App Aussteller, Gültigkeit und den **SHA-256-Fingerabdruck**. Vergleiche ihn mit dem Server
  (`openssl x509 -in zertifikat.crt -noout -fingerprint -sha256`) und bestätige nur dieses eine Zertifikat. Ändert es sich, fragt die App erneut.
- `http://`-Adressen werden nach einer Warnung akzeptiert, sind aber unverschlüsselt (Passwörter im Klartext). Nur in einem vertrauenswürdigen Netz oder über VPN verwenden.
- Die App öffnet nur Seiten des eingerichteten Servers. Fremde Links gehen an den Browser.

## Aktualisieren
Server-Updates brauchen keine neue App. Eine neue App-Version installierst du einfach über die alte, sofern sie mit **demselben Schlüssel** (`netmon.jks`) signiert ist.

## Selbst bauen
```
sudo apt install default-jdk-headless aapt zipalign apksigner dalvik-exchange     # Debian/Ubuntu
./build.sh                                                                          # erzeugt NetMon.apk
```
- `build.sh` lädt bei Bedarf die `android.jar` (API 34) von GitHub, kompiliert, erzeugt das Dex, baut, richtet aus und signiert (Android 7+, Signaturschemata v2 und v3).
- Der Quellcode ist reines Java gegen das Android-Framework (ohne AndroidX/Gradle): `src/app/netmon/android/MainActivity.java` (Oberfläche, WebView, Brücke) und `Util.java` (Adress- und Dateinamen-Logik, auf der JVM testbar).
- Test der Logik: `javac -d out src/app/netmon/android/Util.java tests/UtilTest.java && java -cp out app.netmon.android.UtilTest`.
- **Signaturschlüssel:** Dem Paket liegen `netmon.jks` und `keystore.pass` bei, damit du Updates über die installierte App spielen kannst. Der Schlüssel wurde nur für dieses Projekt erzeugt. Wer ihn besitzt, kann Updates für deine App signieren. Bewahre ihn sicher auf. Möchtest du einen eigenen, lösche beide Dateien und rufe `./build.sh` auf (die bereits installierte App muss dann vorher deinstalliert werden).

## Grenzen
- Die App ist ein eingebettetes Webinterface und keine native Neuentwicklung. Es gibt keine Push-Benachrichtigungen; Alarme kommen weiter per E-Mail, Telegram oder WhatsApp (Einstellungen → Alarme).
- Im Hintergrund pausiert Android die Seite. Beim Zurückkehren aktualisiert sich die Ansicht sofort.
- Ein Server pro App (Wechsel über „App: Server wechseln“).
- **Nicht auf einem Gerät getestet:** Die App wurde ohne Android-Gerät oder Emulator gebaut und geprüft (Kompilierung gegen API 34, Struktur- und Signaturprüfung von APK, Dex und Manifest, Test der Adress- und Dateinamen-Logik, Test der angepassten Weboberfläche mit simulierten Touch-Ereignissen). Das Verhalten auf deinem Handy bitte beim ersten Einsatz prüfen und Auffälligkeiten melden.
