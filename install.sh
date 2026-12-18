#!/usr/bin/env bash
# =============================================================================
#  NetMon - Installationsscript (Debian 12/13, Ubuntu 22.04/24.04)
#
#  Aufruf (im entpackten ZIP-Ordner):
#     sudo bash install.sh [-d domain] [-p zielordner] [-s]
#       -d  Servername für Apache          (Standard: netmon.local)
#       -p  Installationsordner            (Standard: /var/www/netmon)
#       -s  HTTPS mit selbstsigniertem Zertifikat einrichten
#
#  Erneutes Ausführen aus einem neueren ZIP = Update (data/ bleibt erhalten).
# =============================================================================
set -euo pipefail

DOMAIN="netmon.local"
APP_DIR="/var/www/netmon"
SELF_SIGNED=0
SRC_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

while getopts "d:p:sh" opt; do
  case $opt in
    d) DOMAIN="$OPTARG" ;;
    p) APP_DIR="${OPTARG%/}" ;;
    s) SELF_SIGNED=1 ;;
    *) sed -n '2,12p' "$0"; exit 0 ;;
  esac
done

log() { echo -e "\n\e[1;34m==> $*\e[0m"; }
ok()  { echo -e "\e[1;32m    OK:\e[0m $*"; }
die() { echo -e "\e[1;31mFEHLER:\e[0m $*" >&2; exit 1; }

[[ $EUID -eq 0 ]] || die "Bitte als root ausführen (sudo bash install.sh)."
[[ -f /etc/os-release ]] && . /etc/os-release
case "${ID:-}" in debian|ubuntu) ;; *) die "Nur Debian/Ubuntu werden unterstützt (erkannt: ${ID:-unbekannt})." ;; esac
[[ -f "$SRC_DIR/lib/core.php" && -d "$SRC_DIR/public" ]] || die "Dieses Script muss im entpackten NetMon-Ordner liegen (lib/ und public/ fehlen)."
[[ "$APP_DIR" == /* && "$APP_DIR" != "/" ]] || die "Installationsordner muss ein absoluter Pfad sein."

# ----------------------------------------------------------------------------
log "1/6 Pakete installieren"
export DEBIAN_FRONTEND=noninteractive
apt-get update -qq
apt-get install -y -qq apache2 libapache2-mod-php php-cli php-sqlite3 php-snmp \
  iputils-ping snmp sshpass openssl
# php-ssh2 ist optional (sonst wird sshpass + ssh verwendet)
apt-get install -y -qq php-ssh2 2>/dev/null || echo "    Hinweis: php-ssh2 nicht verfügbar, sshpass wird verwendet."
a2enmod rewrite headers >/dev/null
[[ $SELF_SIGNED -eq 1 ]] && a2enmod ssl >/dev/null
systemctl enable --now apache2 >/dev/null
ok "Pakete installiert"

# ----------------------------------------------------------------------------
log "2/6 Dateien nach $APP_DIR kopieren"
mkdir -p "$APP_DIR"
if [[ "$SRC_DIR" != "$APP_DIR" ]]; then
  for item in public lib bin docs README.md LICENSE; do
    [[ -e "$SRC_DIR/$item" ]] && { rm -rf "${APP_DIR:?}/$item"; cp -a "$SRC_DIR/$item" "$APP_DIR/"; }
  done
fi
mkdir -p "$APP_DIR/data/maps"
[[ -f "$APP_DIR/data/.htaccess" ]] || printf 'Require all denied\n' > "$APP_DIR/data/.htaccess"
chown -R root:www-data "$APP_DIR"
find "$APP_DIR" -type d -exec chmod 750 {} \;
find "$APP_DIR" -type f -exec chmod 640 {} \;
chown -R www-data:www-data "$APP_DIR/data"
chmod 770 "$APP_DIR/data" "$APP_DIR/data/maps"
ok "Dateien kopiert, data/ gehört www-data"

# ----------------------------------------------------------------------------
log "3/6 PHP-Einstellungen (Upload für Kartenhintergründe)"
for d in /etc/php/*/apache2/conf.d; do
  [[ -d "$d" ]] && printf 'upload_max_filesize = 10M\npost_max_size = 12M\n' > "$d/99-netmon.ini"
done
ok "Upload-Limit 10 MB"

# ----------------------------------------------------------------------------
log "4/6 Datenbank initialisieren, Admin-Passwort setzen"
ADMIN_PASS=""
NEWPW="$(openssl rand -base64 48 | tr -dc 'A-Za-z0-9' | head -c 14)"
RESULT="$(cd "$APP_DIR" && NEWPW="$NEWPW" runuser -u www-data -- php -d session.save_path=/tmp -r '
  require "lib/core.php";
  $u = db()->query("SELECT id, hash FROM users WHERE username=\"admin\"")->fetch(PDO::FETCH_ASSOC);
  if ($u && password_verify("admin", $u["hash"])) {
    db()->prepare("UPDATE users SET hash=? WHERE id=?")->execute([password_hash(getenv("NEWPW"), PASSWORD_DEFAULT), $u["id"]]);
    echo "set";
  } else { echo "keep"; }
' 2>&1)" || die "Datenbank konnte nicht initialisiert werden: $RESULT"
if [[ "$RESULT" == "set" ]]; then ADMIN_PASS="$NEWPW"; ok "Datenbank angelegt, zufälliges Admin-Passwort gesetzt"
else ok "Datenbank vorhanden, Admin-Passwort unverändert"; fi

# ----------------------------------------------------------------------------
log "5/6 Apache konfigurieren"
cat > /etc/apache2/sites-available/netmon.conf <<CONF
<VirtualHost *:80>
  ServerName $DOMAIN
  DocumentRoot $APP_DIR/public
  <Directory $APP_DIR/public>
    AllowOverride All
    Require all granted
  </Directory>
  ErrorLog \${APACHE_LOG_DIR}/netmon_error.log
  CustomLog \${APACHE_LOG_DIR}/netmon_access.log combined
</VirtualHost>
CONF
if [[ $SELF_SIGNED -eq 1 ]]; then
  mkdir -p /etc/ssl/netmon
  [[ -f /etc/ssl/netmon/netmon.crt ]] || openssl req -x509 -nodes -newkey rsa:3072 -days 825 \
    -keyout /etc/ssl/netmon/netmon.key -out /etc/ssl/netmon/netmon.crt \
    -subj "/CN=$DOMAIN" -addext "subjectAltName=DNS:$DOMAIN" 2>/dev/null
  chmod 600 /etc/ssl/netmon/netmon.key
  cat >> /etc/apache2/sites-available/netmon.conf <<CONF

<VirtualHost *:443>
  ServerName $DOMAIN
  DocumentRoot $APP_DIR/public
  SSLEngine on
  SSLCertificateFile    /etc/ssl/netmon/netmon.crt
  SSLCertificateKeyFile /etc/ssl/netmon/netmon.key
  <Directory $APP_DIR/public>
    AllowOverride All
    Require all granted
  </Directory>
  Header always set Strict-Transport-Security "max-age=31536000"
  ErrorLog \${APACHE_LOG_DIR}/netmon_error.log
  CustomLog \${APACHE_LOG_DIR}/netmon_access.log combined
</VirtualHost>
CONF
fi
a2dissite 000-default >/dev/null 2>&1 || true
a2ensite netmon >/dev/null
apache2ctl configtest
systemctl restart apache2
ok "VirtualHost $DOMAIN (DocumentRoot $APP_DIR/public)"

# ----------------------------------------------------------------------------
log "6/6 Poller (jede Minute, auch ohne offenen Browser)"
cat > /etc/systemd/system/netmon-poller.service <<UNIT
[Unit]
Description=NetMon Poller
After=network-online.target

[Service]
Type=oneshot
User=www-data
ExecStart=/usr/bin/php $APP_DIR/bin/poller.php
TimeoutStartSec=120
UNIT
cat > /etc/systemd/system/netmon-poller.timer <<UNIT
[Unit]
Description=NetMon Poller jede Minute

[Timer]
OnCalendar=*:*:00
AccuracySec=1s

[Install]
WantedBy=timers.target
UNIT
systemctl daemon-reload
systemctl enable --now netmon-poller.timer >/dev/null
ok "Timer aktiv (systemctl list-timers | grep netmon)"

# ----------------------------------------------------------------------------
PROTO="http"; [[ $SELF_SIGNED -eq 1 ]] && PROTO="https"
if [[ -n "$ADMIN_PASS" ]]; then
  umask 077
  printf 'NetMon Zugangsdaten (%s)\nURL:   %s://%s\nLogin: admin / %s\n' "$(date)" "$PROTO" "$DOMAIN" "$ADMIN_PASS" > /root/netmon-credentials.txt
fi
echo
echo -e "\e[1;32m============================================================\e[0m"
echo -e "\e[1;32m NetMon ist installiert\e[0m"
echo -e "\e[1;32m============================================================\e[0m"
echo " URL:    $PROTO://$DOMAIN   (ggf. in DNS bzw. /etc/hosts eintragen)"
if [[ -n "$ADMIN_PASS" ]]; then
  echo " Login:  admin / $ADMIN_PASS   (auch in /root/netmon-credentials.txt)"
else
  echo " Login:  bestehende Benutzer (data/ wurde übernommen)"
fi
echo
echo " Nächste Schritte: Geräte unter '+ Gerät' anlegen, SNMP auf den Geräten aktivieren."
echo " SNMP-Traps (optional): siehe README.md, Abschnitt 'SNMP-Traps'."
echo " Unbedingt HTTPS verwenden (Passwörter!), z. B. mit -s oder Let's Encrypt."
