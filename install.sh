#!/usr/bin/env bash
# =============================================================================
#  Netmon - Installationsscript (PHP-Netzwerküberwachung im Dude-Stil)
#  Getestet für: Debian 12/13, Ubuntu 22.04/24.04
#  Aufruf:  sudo bash install.sh [-r repo-url] [-b branch] [-d domain] [-p webroot] [-s]
#     -r  GitHub-Repository mit dem Programm, z. B. https://github.com/USER/netmon.git
#         (Standard: https://github.com/hkaiser04/NetMS---The-Network-Managment-System.git)
#     -b  Branch oder Tag (Standard: main)
#     -d  Servername für Apache (Standard: netmon.local)
#     -p  Installationsverzeichnis (Standard: /var/www/netmon; ohne -p wird nachgefragt)
#     -s  HTTPS mit selbstsigniertem Zertifikat einrichten
#  Privates Repo: Token als Umgebungsvariable übergeben:
#     sudo GITHUB_TOKEN=ghp_xxx bash install.sh -r https://github.com/USER/privat.git
# =============================================================================
set -euo pipefail

DOMAIN="netmon.local"
APP_DIR="/var/www/netmon"
SELF_SIGNED=0
PATH_GIVEN=0
REPO_URL="${NETMON_REPO:-https://github.com/hkaiser04/NetMS---The-Network-Managment-System.git}"
BRANCH="main"
DB_NAME="netmon"
DB_USER="netmon"

while getopts "r:b:d:p:sh" opt; do
  case $opt in
    r) REPO_URL="$OPTARG" ;;
    b) BRANCH="$OPTARG" ;;
    d) DOMAIN="$OPTARG" ;;
    p) APP_DIR="$OPTARG"; PATH_GIVEN=1 ;;
    s) SELF_SIGNED=1 ;;
    *) sed -n '2,16p' "$0"; exit 0 ;;
  esac
done

log()  { echo -e "\n\e[1;34m==> $*\e[0m"; }
ok()   { echo -e "\e[1;32m    OK:\e[0m $*"; }
die()  { echo -e "\e[1;31mFEHLER:\e[0m $*" >&2; exit 1; }

[[ $EUID -eq 0 ]] || die "Bitte als root ausführen (sudo bash install.sh)."
[[ -f /etc/os-release ]] && . /etc/os-release
case "${ID:-}" in
  debian|ubuntu) ;;
  *) die "Nur Debian/Ubuntu werden unterstützt (erkannt: ${ID:-unbekannt})." ;;
esac

rand() { openssl rand -base64 48 | tr -dc 'A-Za-z0-9' | head -c "${1:-24}"; }

# ----------------------------------------------------------------------------
log "1/10 Pakete installieren"
export DEBIAN_FRONTEND=noninteractive
apt-get update -qq
apt-get install -y -qq apache2 mariadb-server openssl \
  php php-cli php-mysql php-snmp php-mbstring php-xml php-curl php-gd php-sodium \
  libapache2-mod-php snmp fping rrdtool git unzip curl composer
# MIB-Downloader ist nur in non-free verfügbar -> optional
apt-get install -y -qq snmp-mibs-downloader 2>/dev/null || \
  echo "    Hinweis: snmp-mibs-downloader nicht verfügbar (nicht nötig, OIDs sind numerisch)."
a2enmod rewrite headers ssl >/dev/null
systemctl enable --now apache2 mariadb >/dev/null
ok "Pakete installiert"

# ----------------------------------------------------------------------------
log "2/10 fping für Webserver-Benutzer freigeben"
setcap cap_net_raw+ep "$(command -v fping)" || echo "    Warnung: setcap fehlgeschlagen"
ok "fping bereit"

# ----------------------------------------------------------------------------
log "3/10 Installationsverzeichnis festlegen"
if [[ $PATH_GIVEN -eq 0 && -r /dev/tty ]]; then
  while true; do
    read -r -p "    Wohin soll Netmon installiert werden? [$APP_DIR]: " INPUT_DIR </dev/tty || INPUT_DIR=""
    INPUT_DIR="${INPUT_DIR:-$APP_DIR}"
    INPUT_DIR="${INPUT_DIR%/}"
    if [[ "$INPUT_DIR" != /* || "$INPUT_DIR" == "/" ]]; then
      echo "    Bitte einen absoluten Pfad angeben (z. B. /var/www/netmon)."; continue
    fi
    if [[ -d "$INPUT_DIR" && -n "$(ls -A "$INPUT_DIR" 2>/dev/null)" && ! -d "$INPUT_DIR/.git" ]]; then
      echo "    $INPUT_DIR existiert und ist nicht leer. Bitte anderen Pfad wählen."; continue
    fi
    read -r -p "    Installation nach '$INPUT_DIR' - korrekt? [J/n]: " CONFIRM </dev/tty || CONFIRM="J"
    [[ "${CONFIRM:-J}" =~ ^[JjYy]$ ]] && { APP_DIR="$INPUT_DIR"; break; }
  done
fi
ok "Installationsverzeichnis: $APP_DIR (wird für alle weiteren Schritte verwendet)"

log "4/10 Programm von GitHub herunterladen"
if [[ -n "$REPO_URL" ]]; then
  CLONE_URL="$REPO_URL"
  if [[ -n "${GITHUB_TOKEN:-}" ]]; then
    CLONE_URL="${REPO_URL/https:\/\//https://x-access-token:${GITHUB_TOKEN}@}"
  fi
  if [[ -d "$APP_DIR/.git" ]]; then
    echo "    Repository vorhanden, aktualisiere ..."
    git -C "$APP_DIR" fetch --depth 1 origin "$BRANCH"
    git -C "$APP_DIR" checkout -q "$BRANCH" 2>/dev/null || true
    git -C "$APP_DIR" reset --hard "origin/$BRANCH" 2>/dev/null || git -C "$APP_DIR" pull --ff-only
  else
    if [[ -d "$APP_DIR" && -n "$(ls -A "$APP_DIR" 2>/dev/null)" ]]; then
      die "$APP_DIR existiert und ist nicht leer. Anderes Verzeichnis (-p) wählen oder leeren."
    fi
    git clone --depth 1 --branch "$BRANCH" "$CLONE_URL" "$APP_DIR" \
      || die "git clone fehlgeschlagen (URL, Branch, Token prüfen)."
  fi
  # Token nicht in .git/config stehen lassen
  git -C "$APP_DIR" remote set-url origin "$REPO_URL"
  ok "Programm aus $REPO_URL ($BRANCH), Commit $(git -C "$APP_DIR" rev-parse --short HEAD)"
else
  echo "    Kein Repository angegeben (-r) - überspringe Download, es werden Platzhalter angelegt."
fi

mkdir -p "$APP_DIR"/{public/api,src,bin,config,plugins,storage/ssh}
ok "Verzeichnisstruktur in $APP_DIR"

# ----------------------------------------------------------------------------
log "5/10 Datenbank einrichten"
DB_PASS="$(rand 28)"
APP_SECRET="$(rand 48)"
ADMIN_PASS="$(rand 14)"
ADMIN_HASH="$(ADMIN_PASS="$ADMIN_PASS" php -r 'echo password_hash(getenv("ADMIN_PASS"), PASSWORD_DEFAULT);')"

if [[ -f "$APP_DIR/config/schema.sql" ]]; then
  echo "    Verwende schema.sql aus dem Repository."
else
cat > "$APP_DIR/config/schema.sql" <<'SQL'
CREATE TABLE IF NOT EXISTS devices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  type VARCHAR(30) DEFAULT 'router',
  snmp_version ENUM('2c','3') DEFAULT '2c',
  snmp_community VARCHAR(255),
  snmp_v3_user VARCHAR(100),
  snmp_v3_auth_pass VARBINARY(255),
  snmp_v3_priv_pass VARBINARY(255),
  ssh_user VARCHAR(100),
  ssh_port INT DEFAULT 22,
  map_x INT DEFAULT 100,
  map_y INT DEFAULT 100,
  sw_version VARCHAR(255),
  uptime BIGINT NULL,
  status ENUM('up','down','unknown') DEFAULT 'unknown',
  ping_ms FLOAT NULL,
  last_poll DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS interfaces (
  id INT AUTO_INCREMENT PRIMARY KEY,
  device_id INT NOT NULL,
  if_index INT NOT NULL,
  name VARCHAR(100),
  in_bps BIGINT DEFAULT 0,
  out_bps BIGINT DEFAULT 0,
  last_in_octets BIGINT UNSIGNED NULL,
  last_out_octets BIGINT UNSIGNED NULL,
  last_poll DATETIME NULL,
  UNIQUE KEY dev_if (device_id, if_index),
  FOREIGN KEY (device_id) REFERENCES devices(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS links (
  id INT AUTO_INCREMENT PRIMARY KEY,
  device_a INT NOT NULL,
  device_b INT NOT NULL,
  FOREIGN KEY (device_a) REFERENCES devices(id) ON DELETE CASCADE,
  FOREIGN KEY (device_b) REFERENCES devices(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS scripts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  description VARCHAR(255),
  command TEXT NOT NULL,
  min_role ENUM('viewer','operator','admin') DEFAULT 'admin'
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS script_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  device_id INT, script_id INT, user VARCHAR(100),
  output MEDIUMTEXT,
  run_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','operator','viewer') DEFAULT 'viewer'
) ENGINE=InnoDB;
SQL
fi

if mysql -N -e "SHOW DATABASES LIKE '$DB_NAME'" | grep -q "$DB_NAME"; then
  die "Datenbank '$DB_NAME' existiert bereits. Abbruch, um Daten nicht zu überschreiben."
fi

mysql <<SQL
CREATE DATABASE \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$DB_USER'@'localhost';
FLUSH PRIVILEGES;
SQL
mysql "$DB_NAME" < "$APP_DIR/config/schema.sql"

# Admin-Benutzer und Beispiel-Scripts (RouterOS)
mysql "$DB_NAME" <<SQL
INSERT INTO users (username, password_hash, role) VALUES ('admin', '$ADMIN_HASH', 'admin');
INSERT INTO scripts (name, description, command, min_role) VALUES
 ('Ressourcen anzeigen', 'CPU, RAM, Uptime', '/system resource print', 'viewer'),
 ('Log (letzte 50)',     'Letzte Logeinträge', '/log print last 50',   'operator'),
 ('Backup erstellen',    'Binäres Backup auf dem Gerät', '/system backup save name=netmon-backup', 'admin');
SQL
ok "Datenbank '$DB_NAME' und Benutzer '$DB_USER' angelegt"

# ----------------------------------------------------------------------------
log "6/10 Konfiguration schreiben"
cat > "$APP_DIR/config/config.php" <<PHP
<?php
return [
  'db' => [
    'dsn'  => 'mysql:host=localhost;dbname=$DB_NAME;charset=utf8mb4',
    'user' => '$DB_USER',
    'pass' => '$DB_PASS',
  ],
  'poll_interval' => 60,
  'ssh_key'       => '$APP_DIR/storage/ssh/id_ed25519',
  'secret_key'    => '$APP_SECRET',   // zum Verschlüsseln von SNMP-/SSH-Passwörtern
];
PHP

# Platzhalter-Startseite, bis der Anwendungscode eingespielt wird
if [[ ! -f "$APP_DIR/public/index.php" ]]; then
cat > "$APP_DIR/public/index.php" <<'PHP'
<?php
$cfg = require __DIR__ . '/../config/config.php';
try {
  $pdo = new PDO($cfg['db']['dsn'], $cfg['db']['user'], $cfg['db']['pass']);
  $n = $pdo->query('SELECT COUNT(*) FROM devices')->fetchColumn();
  $msg = "Datenbank OK, Geräte: " . (int)$n;
} catch (Throwable $e) { $msg = "Datenbankfehler"; }
?><!doctype html><meta charset="utf-8"><title>Netmon</title>
<body style="font-family:sans-serif;margin:3rem">
<h1>Netmon ist installiert</h1>
<p><?= htmlspecialchars($msg) ?></p>
<p>SNMP-Erweiterung: <?= extension_loaded('snmp') ? 'geladen' : 'FEHLT' ?></p>
<p>Anwendungscode (Karte, API) in <code>public/</code> ablegen.</p></body>
PHP
fi

# Minimaler Poller-Platzhalter, damit der Timer sauber läuft
if [[ ! -f "$APP_DIR/bin/poller.php" ]]; then
cat > "$APP_DIR/bin/poller.php" <<'PHP'
<?php
// Platzhalter - hier kommt die Poller-Logik (Ping, SNMP, Interface-Zähler) hin.
echo date('c') . " poller: noch keine Logik installiert\n";
PHP
fi
ok "config.php, Startseite und Poller-Platzhalter erstellt"

# ----------------------------------------------------------------------------
log "7/10 PHP-Abhängigkeiten (phpseclib für SSH-Scripts)"
export COMPOSER_ALLOW_SUPERUSER=1
(
  cd "$APP_DIR"
  [[ -f composer.json ]] || composer init -n --name=local/netmon >/dev/null 2>&1
  if [[ -f composer.lock ]]; then composer install -n -q --no-dev; fi
  composer show phpseclib/phpseclib >/dev/null 2>&1 || composer require -n -q phpseclib/phpseclib:~3.0
)
ok "Composer-Abhängigkeiten installiert"

# ----------------------------------------------------------------------------
log "8/10 SSH-Schlüssel für Script-Ausführung erzeugen"
KEY="$APP_DIR/storage/ssh/id_ed25519"
[[ -f "$KEY" ]] || ssh-keygen -t ed25519 -f "$KEY" -N "" -C "netmon@$(hostname)" -q
ok "Schlüssel: $KEY"

# ----------------------------------------------------------------------------
log "9/10 Apache konfigurieren"
cat > /etc/apache2/sites-available/netmon.conf <<CONF
<VirtualHost *:80>
  ServerName $DOMAIN
  DocumentRoot $APP_DIR/public
  <Directory $APP_DIR/public>
    AllowOverride All
    Require all granted
  </Directory>
  Header always set X-Content-Type-Options "nosniff"
  Header always set X-Frame-Options "SAMEORIGIN"
  ErrorLog \${APACHE_LOG_DIR}/netmon_error.log
  CustomLog \${APACHE_LOG_DIR}/netmon_access.log combined
</VirtualHost>
CONF

if [[ $SELF_SIGNED -eq 1 ]]; then
  mkdir -p /etc/ssl/netmon
  openssl req -x509 -nodes -newkey rsa:3072 -days 825 \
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
systemctl reload apache2
ok "VirtualHost $DOMAIN aktiv"

# ----------------------------------------------------------------------------
log "10/10 Rechte setzen und Poller-Timer einrichten"
chown -R root:www-data "$APP_DIR"
find "$APP_DIR" -type d -exec chmod 750 {} \;
find "$APP_DIR" -type f -exec chmod 640 {} \;
chmod 700 "$APP_DIR/storage/ssh"
chown -R www-data:www-data "$APP_DIR/storage"
chmod 600 "$KEY"; chmod 644 "$KEY.pub"
chmod 640 "$APP_DIR/config/config.php"

cat > /etc/systemd/system/netmon-poller.service <<UNIT
[Unit]
Description=Netmon Poller
After=network-online.target mariadb.service

[Service]
Type=oneshot
User=www-data
ExecStart=/usr/bin/php $APP_DIR/bin/poller.php
TimeoutStartSec=55
UNIT

cat > /etc/systemd/system/netmon-poller.timer <<UNIT
[Unit]
Description=Netmon Poller jede Minute

[Timer]
OnCalendar=*:*:00
AccuracySec=1s

[Install]
WantedBy=timers.target
UNIT

systemctl daemon-reload
systemctl enable --now netmon-poller.timer >/dev/null
ok "Timer aktiv"

# Lokale Dateien nicht ins Repo/Update einbeziehen
if [[ -d "$APP_DIR/.git" ]]; then
  printf 'config/config.php\nstorage/\nvendor/\n' >> "$APP_DIR/.git/info/exclude"
  cat > /usr/local/bin/netmon-update <<UPD
#!/usr/bin/env bash
# Aktualisiert Netmon aus GitHub (Branch $BRANCH)
set -euo pipefail
git -C "$APP_DIR" pull --ff-only
cd "$APP_DIR" && COMPOSER_ALLOW_SUPERUSER=1 composer install -n -q --no-dev
chown -R root:www-data "$APP_DIR"; chown -R www-data:www-data "$APP_DIR/storage"
systemctl reload apache2
echo "Netmon aktualisiert: \$(git -C "$APP_DIR" rev-parse --short HEAD)"
UPD
  chmod 750 /usr/local/bin/netmon-update
  ok "Update-Befehl: sudo netmon-update"
fi

# ----------------------------------------------------------------------------
PROTO="http"; [[ $SELF_SIGNED -eq 1 ]] && PROTO="https"
CRED="/root/netmon-credentials.txt"
umask 077
cat > "$CRED" <<EOF
Netmon Zugangsdaten ($(date))
URL:            $PROTO://$DOMAIN
Web-Login:      admin / $ADMIN_PASS
Datenbank:      $DB_NAME  Benutzer $DB_USER  Passwort $DB_PASS
SSH-Public-Key: $(cat "$KEY.pub")
EOF

echo
echo -e "\e[1;32m============================================================\e[0m"
echo -e "\e[1;32m Installation abgeschlossen\e[0m"
echo -e "\e[1;32m============================================================\e[0m"
echo " URL:         $PROTO://$DOMAIN   (ggf. in /etc/hosts bzw. DNS eintragen)"
echo " Login:       admin / $ADMIN_PASS"
echo " Zugangsdaten gespeichert in: $CRED (nur root lesbar)"
echo
echo " Öffentlicher SSH-Schlüssel für die Geräte (z. B. MikroTik):"
echo "   $(cat "$KEY.pub")"
echo
echo " Nächste Schritte:"
echo "  1. SNMP auf den Geräten aktivieren (siehe Installationsanleitung, Abschnitt 6)"
echo "  2. SSH-Schlüssel auf den Geräten hinterlegen (Abschnitt 7)"
echo "  3. Updates aus GitHub:  sudo netmon-update   (Code ggf. nach $APP_DIR einspielen, falls kein Repo angegeben)"
echo "  4. Poller-Status:  systemctl list-timers | grep netmon"
echo "  5. Admin-Passwort nach dem ersten Login ändern"
