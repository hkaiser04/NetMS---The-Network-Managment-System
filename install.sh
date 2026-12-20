#!/usr/bin/env bash
# =============================================================================
#  NetMon - Installationsscript (Debian 12/13, Ubuntu 22.04/24.04)
#
#  Aufruf (im entpackten ZIP-Ordner):
#     sudo bash install.sh [-d domain] [-p zielordner] [-l [-m mail] [-f]] [-s]
#       -d  Servername / Domain für Apache      (Standard: netmon.local)
#       -p  Installationsordner                 (Standard: /var/www/netmon)
#       -l  HTTPS mit Let's Encrypt einrichten  (Domain muss öffentlich erreichbar sein)
#       -m  E-Mail-Adresse für Let's Encrypt    (Ablaufwarnungen, optional)
#       -f  Let's Encrypt auch bei nicht erreichbarer Domain versuchen (keine Rückfrage)
#       -s  HTTPS mit selbstsigniertem Zertifikat (auch als Rückfall, falls Let's Encrypt scheitert)
#
#  Let's Encrypt: Ohne -l fragt das Script bei einer öffentlichen Domain im Terminal nach.
#  Ist die Domain (noch) nicht erreichbar, gibt es eine Info und eine Rückfrage.
#  Erneutes Ausführen aus einem neueren ZIP = Update (data/ und Zertifikate bleiben erhalten).
# =============================================================================
set -euo pipefail

DOMAIN="netmon.local"
APP_DIR="/var/www/netmon"
SELF_SIGNED=0
LE_REQ=0
LE_FORCE=0
LE_MAIL=""
SRC_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# Pfade (für Tests überschreibbar)
APACHE_DIR="${APACHE_DIR:-/etc/apache2}"
LE_DIR="${LE_DIR:-/etc/letsencrypt}"
SSL_DIR="${SSL_DIR:-/etc/ssl/netmon}"
SYSTEMD_DIR="${SYSTEMD_DIR:-/etc/systemd/system}"
CRED_FILE="${CRED_FILE:-/root/netmon-credentials.txt}"
PHP_INI_GLOB="${PHP_INI_GLOB:-/etc/php/*/apache2/conf.d}"
SYSCTL_DIR="${SYSCTL_DIR:-/etc/sysctl.d}"
TOTAL=7

usage() { sed -n '2,19p' "$0"; }
while getopts "d:p:slm:fh" opt; do
  case $opt in
    d) DOMAIN="$OPTARG" ;;
    p) APP_DIR="${OPTARG%/}" ;;
    s) SELF_SIGNED=1 ;;
    l) LE_REQ=1 ;;
    m) LE_MAIL="$OPTARG" ;;
    f) LE_FORCE=1; LE_REQ=1 ;;
    h) usage; exit 0 ;;
    *) usage; exit 1 ;;
  esac
done

log()  { echo -e "\n\e[1;34m==> $*\e[0m"; }
ok()   { echo -e "\e[1;32m    OK:\e[0m $*"; }
warn() { echo -e "\e[1;33m    Hinweis:\e[0m $*"; }
sub()  { echo -e "    $*"; }
die()  { echo -e "\e[1;31mFEHLER:\e[0m $*" >&2; exit 1; }

# ---- Eingaben prüfen (landen später in Apache-Konfiguration und Befehlen) -----------------
[[ $EUID -eq 0 ]] || die "Bitte als root ausführen (sudo bash install.sh)."
[[ -f /etc/os-release ]] && . /etc/os-release
case "${ID:-}" in debian|ubuntu) ;; *) die "Nur Debian/Ubuntu werden unterstützt (erkannt: ${ID:-unbekannt})." ;; esac
[[ -f "$SRC_DIR/lib/core.php" && -d "$SRC_DIR/public" ]] || die "Dieses Script muss im entpackten NetMon-Ordner liegen (lib/ und public/ fehlen)."
[[ "$APP_DIR" == /* && "$APP_DIR" != "/" ]] || die "Installationsordner muss ein absoluter Pfad sein."
[[ "$DOMAIN" =~ ^[A-Za-z0-9]([A-Za-z0-9.-]*[A-Za-z0-9])?$ ]] || die "Ungültige Domain: '$DOMAIN'"
if [[ -n "$LE_MAIL" && ! "$LE_MAIL" =~ ^[^@[:space:]]+@[^@[:space:]]+\.[^@[:space:]]+$ ]]; then die "Ungültige E-Mail-Adresse: '$LE_MAIL'"; fi

# ---- Interaktiv? (Rückfragen nur mit Terminal) ---------------------------------------------
INTERACTIVE=0; TTY_IN=/dev/stdin
if [[ -t 0 ]]; then INTERACTIVE=1
elif [[ -r /dev/tty ]] && ( : </dev/tty ) 2>/dev/null; then INTERACTIVE=1; TTY_IN=/dev/tty; fi
ask_yn() { # ask_yn "Frage" j|n  -> Rückgabe 0 = ja. Ohne Terminal gilt die Voreinstellung.
  local q="$1" def="${2:-n}" hint a=""
  if [[ "$def" == j ]]; then hint="J/n"; else hint="j/N"; fi
  if [[ $INTERACTIVE -ne 1 ]]; then [[ "$def" == j ]]; return; fi
  read -r -p "$q [$hint] " a <"$TTY_IN" || a=""
  case "${a,,}" in j|ja|y|yes) return 0 ;; n|nein|no) return 1 ;; *) [[ "$def" == j ]]; return ;; esac
}

# ---- Let's Encrypt: Vorabprüfung ------------------------------------------------------------
is_public_fqdn() {
  local d="${1,,}"
  [[ "$d" =~ ^([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$ ]] || return 1
  case "$d" in *.local|*.lan|*.localdomain|*.internal|*.intranet|*.home|*.arpa|*.test|*.example|*.invalid|*.localhost) return 1 ;; esac
  return 0
}
domain_ips4()  { getent ahostsv4 "$1" 2>/dev/null | awk '{print $1}' | sort -u || true; }
domain_ips6()  { getent ahostsv6 "$1" 2>/dev/null | awk '{print $1}' | sort -u || true; }
local_ips4()   { ip -4 -o addr show scope global 2>/dev/null | awk '{print $4}' | cut -d/ -f1 || true; }
local_ips6()   { ip -6 -o addr show scope global 2>/dev/null | awk '{print $4}' | cut -d/ -f1 || true; }
public_ip4()   { curl -4 -fsS --max-time 5 https://api.ipify.org 2>/dev/null | grep -E '^[0-9]{1,3}(\.[0-9]{1,3}){3}$' || true; }
LE_PROBLEMS=()
le_precheck() { # füllt LE_PROBLEMS mit Gründen, warum die Domain von außen nicht erreichbar sein könnte
  LE_PROBLEMS=()
  local dips lips pub d match=0
  dips="$(domain_ips4 "$DOMAIN")"; lips="$(local_ips4)"; pub="$(public_ip4)"
  if [[ -z "$dips" ]]; then
    LE_PROBLEMS+=("Der DNS-Eintrag von $DOMAIN ist nicht auflösbar (kein A-Eintrag gefunden).")
  else
    for d in $dips; do
      if grep -qxF "$d" <<<"$lips"$'\n'"$pub"; then match=1; fi
    done
    if [[ $match -eq 0 ]]; then
      if [[ -n "$pub" ]]; then
        LE_PROBLEMS+=("$DOMAIN zeigt auf $(echo $dips), dieser Server ist aber unter $pub erreichbar.")
      else
        LE_PROBLEMS+=("$DOMAIN zeigt auf $(echo $dips). Ob das dieser Server ist, ließ sich nicht prüfen (lokale Adressen: $(echo $lips); öffentliche Adresse nicht ermittelbar).")
      fi
    fi
  fi
  local a6; a6="$(domain_ips6 "$DOMAIN")"
  if [[ -n "$a6" ]]; then
    match=0; for d in $a6; do if grep -qxF "$d" <<<"$(local_ips6)"; then match=1; fi; done
    if [[ $match -eq 0 ]]; then LE_PROBLEMS+=("Es gibt einen IPv6-Eintrag (AAAA: $(echo $a6)), der nicht zu diesem Server passt. Let's Encrypt versucht IPv6 zuerst.") ; fi
  fi
  return 0
}
LE_EXISTING=0
if [[ -s "$LE_DIR/live/$DOMAIN/fullchain.pem" && -s "$LE_DIR/live/$DOMAIN/privkey.pem" ]]; then LE_EXISTING=1; fi

decide_letsencrypt() {
  if [[ $LE_EXISTING -eq 1 ]]; then
    LE_REQ=0; echo "Vorhandenes Let's Encrypt-Zertifikat für $DOMAIN erkannt, es wird weiterverwendet."; return 0
  fi
  if ! is_public_fqdn "$DOMAIN"; then
    if [[ $LE_REQ -eq 1 ]]; then
      warn "Let's Encrypt stellt für „$DOMAIN“ kein Zertifikat aus (nötig: öffentlich auflösbare Domain, keine IP und kein .local/.lan)."
      sub "Verwende -d mit deiner echten Domain oder -s für ein selbstsigniertes Zertifikat. Die Installation läuft ohne Let's Encrypt weiter."
    fi
    LE_REQ=0; return 0
  fi
  local asked=0
  if [[ $LE_REQ -eq 0 ]]; then            # kein -l: nur im Terminal nachfragen
    [[ $INTERACTIVE -eq 1 ]] || return 0
    asked=1
  fi
  le_precheck
  if [[ ${#LE_PROBLEMS[@]} -gt 0 ]]; then
    echo
    echo -e "\e[1;33mDie Domain „$DOMAIN“ ist von außen vermutlich nicht erreichbar:\e[0m"
    local p; for p in "${LE_PROBLEMS[@]}"; do echo "   • $p"; done
    echo "   Let's Encrypt prüft die Domain über Port 80 aus dem Internet. Dafür muss"
    echo "     1. der DNS-Eintrag (A/AAAA) von $DOMAIN auf diesen Server zeigen und"
    echo "     2. Port 80 (danach auch 443) aus dem Internet auf diesen Server gelangen (Firewall, Router-Portweiterleitung)."
    if [[ $LE_FORCE -eq 1 ]]; then
      echo "   (-f: Let's Encrypt wird trotzdem versucht.)"; LE_REQ=1; return 0
    fi
    if ask_yn "Trotzdem mit Let's Encrypt installieren und einen Versuch starten?" n; then LE_REQ=1
    else
      LE_REQ=0
      warn "Let's Encrypt wird übersprungen. Später nachholen: sudo bash install.sh -d $DOMAIN -l"
      if [[ $INTERACTIVE -ne 1 ]]; then sub "(Kein Terminal: mit -f wird es trotz Hinweis versucht.)"; fi
    fi
    return 0
  fi
  if [[ $asked -eq 1 ]]; then
    if ask_yn "Domain $DOMAIN ist erreichbar. Let's Encrypt-Zertifikat (HTTPS) einrichten?" j; then LE_REQ=1; else LE_REQ=0; fi
  fi
  return 0
}
decide_letsencrypt
if [[ $LE_REQ -eq 1 && -z "$LE_MAIL" && $INTERACTIVE -eq 1 ]]; then
  read -r -p "E-Mail-Adresse für Let's Encrypt (Ablaufwarnungen; Enter = keine): " LE_MAIL <"$TTY_IN" || LE_MAIL=""
  if [[ -n "$LE_MAIL" && ! "$LE_MAIL" =~ ^[^@[:space:]]+@[^@[:space:]]+\.[^@[:space:]]+$ ]]; then warn "Ungültige E-Mail-Adresse, es wird ohne E-Mail registriert."; LE_MAIL=""; fi
fi

# ----------------------------------------------------------------------------
log "1/$TOTAL Pakete installieren"
export DEBIAN_FRONTEND=noninteractive
apt-get update -qq
apt-get install -y -qq apache2 libapache2-mod-php php-cli php-sqlite3 php-snmp \
  iputils-ping snmp sshpass openssl curl
# php-ssh2 ist optional (sonst wird sshpass + ssh verwendet)
apt-get install -y -qq php-ssh2 2>/dev/null || echo "    Hinweis: php-ssh2 nicht verfügbar, sshpass wird verwendet."
a2enmod rewrite headers >/dev/null
systemctl enable --now apache2 >/dev/null
ok "Pakete installiert"

# ----------------------------------------------------------------------------
log "2/$TOTAL Dateien nach $APP_DIR kopieren"
mkdir -p "$APP_DIR"
if [[ "$SRC_DIR" != "$APP_DIR" ]]; then
  for item in public lib bin docs README.md LICENSE; do
    if [[ -e "$SRC_DIR/$item" ]]; then rm -rf "${APP_DIR:?}/$item"; cp -a "$SRC_DIR/$item" "$APP_DIR/"; fi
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
log "3/$TOTAL PHP-Einstellungen und Ping-Berechtigung"
for d in $PHP_INI_GLOB; do
  if [[ -d "$d" ]]; then printf 'upload_max_filesize = 10M\npost_max_size = 12M\n' > "$d/99-netmon.ini"; fi
done
ok "Upload-Limit 10 MB"
# Webserver und Poller laufen als www-data, nicht als root: ICMP-Ping muss für diesen Benutzer erlaubt sein
www_ping() { runuser -u www-data -- ping -n -c1 -W2 127.0.0.1 >/dev/null 2>&1; }
if www_ping; then
  ok "ping funktioniert für den Webserver-Benutzer (www-data)"
else
  warn "ping ist für www-data nicht erlaubt (NetMon könnte Geräte sonst nicht anpingen). Berechtigung wird eingerichtet …"
  apt-get install -y -qq libcap2-bin >/dev/null 2>&1 || true
  PING_BIN="$(command -v ping || true)"
  if [[ -n "$PING_BIN" ]] && command -v setcap >/dev/null 2>&1; then setcap cap_net_raw+ep "$(readlink -f "$PING_BIN")" 2>/dev/null || true; fi
  if ! www_ping; then   # Rückfall: ICMP-Sockets für alle Gruppen erlauben
    mkdir -p "$SYSCTL_DIR"
    printf 'net.ipv4.ping_group_range = 0 2147483647\n' > "$SYSCTL_DIR/99-netmon-ping.conf"
    sysctl -q -p "$SYSCTL_DIR/99-netmon-ping.conf" >/dev/null 2>&1 || true
  fi
  if www_ping; then
    ok "ping-Berechtigung für www-data eingerichtet"
  else
    rm -f "$SYSCTL_DIR/99-netmon-ping.conf"
    warn "ICMP-Ping ist für www-data hier nicht möglich (z. B. in einem unprivilegierten Container)."
    sub "NetMon nutzt dann automatisch eine TCP-Ersatzprüfung. Für echtes Ping im Container-Host CAP_NET_RAW erlauben"
    sub "bzw. net.ipv4.ping_group_range setzen. Den Stand zeigt später: Einstellungen → Systemprüfung."
  fi
fi

# ----------------------------------------------------------------------------
log "4/$TOTAL Datenbank initialisieren, Admin-Passwort setzen"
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
log "5/$TOTAL Apache konfigurieren"
ensure_selfsigned() {
  mkdir -p "$SSL_DIR"
  if [[ ! -f "$SSL_DIR/netmon.crt" ]]; then
    openssl req -x509 -nodes -newkey rsa:3072 -days 825 -keyout "$SSL_DIR/netmon.key" -out "$SSL_DIR/netmon.crt" \
      -subj "/CN=$DOMAIN" -addext "subjectAltName=DNS:$DOMAIN" 2>/dev/null
  fi
  chmod 600 "$SSL_DIR/netmon.key"
}
write_vhost() { # $1 = http | selfsigned | letsencrypt
  local mode="$1" cert="" key="" f="$APACHE_DIR/sites-available/netmon.conf"
  local common="  ServerName $DOMAIN
  DocumentRoot $APP_DIR/public
  <Directory $APP_DIR/public>
    AllowOverride All
    Require all granted
  </Directory>
  ErrorLog \${APACHE_LOG_DIR}/netmon_error.log
  CustomLog \${APACHE_LOG_DIR}/netmon_access.log combined"
  mkdir -p "$APACHE_DIR/sites-available"
  case "$mode" in
    selfsigned)  ensure_selfsigned; cert="$SSL_DIR/netmon.crt"; key="$SSL_DIR/netmon.key" ;;
    letsencrypt) cert="$LE_DIR/live/$DOMAIN/fullchain.pem"; key="$LE_DIR/live/$DOMAIN/privkey.pem" ;;
  esac
  {
    echo "<VirtualHost *:80>"; echo "$common"
    if [[ "$mode" == letsencrypt ]]; then   # alles auf HTTPS umleiten, außer die Let's-Encrypt-Prüfung
      echo "  RewriteEngine On"
      echo "  RewriteCond %{REQUEST_URI} !^/\\.well-known/acme-challenge/"
      echo "  RewriteRule ^ https://$DOMAIN%{REQUEST_URI} [R=301,L]"
    fi
    echo "</VirtualHost>"
    if [[ -n "$cert" ]]; then
      echo; echo "<VirtualHost *:443>"; echo "$common"
      echo "  SSLEngine on"
      echo "  SSLCertificateFile    $cert"
      echo "  SSLCertificateKeyFile $key"
      echo "  Header always set Strict-Transport-Security \"max-age=31536000\""
      echo "</VirtualHost>"
    fi
  } > "$f"
  if [[ -n "$cert" ]]; then a2enmod ssl >/dev/null; fi
}
MODE="http"
if [[ $SELF_SIGNED -eq 1 ]]; then MODE="selfsigned"; fi
if [[ $LE_EXISTING -eq 1 ]]; then MODE="letsencrypt"; fi
write_vhost "$MODE"
a2dissite 000-default >/dev/null 2>&1 || true
a2ensite netmon >/dev/null
apache2ctl configtest
systemctl restart apache2
ok "VirtualHost $DOMAIN (DocumentRoot $APP_DIR/public, Modus: $MODE)"

# ----------------------------------------------------------------------------
log "6/$TOTAL Let's Encrypt"
LE_INFO=""
le_failed() { # $1 = Ausgabe von certbot
  warn "Let's Encrypt konnte kein Zertifikat für $DOMAIN ausstellen. Die Installation läuft ohne Let's Encrypt weiter."
  local d; d="$(grep -E "Domain:|Type:|Detail:|Problem|rate limit|too many|Timeout|refused|NXDOMAIN|unauthorized|Fehler" <<<"$1" | head -8 || true)"
  if [[ -z "$d" ]]; then d="$(tail -n 6 <<<"$1")"; fi
  while IFS= read -r l; do [[ -n "$l" ]] && sub "  $l"; done <<<"$d"
  sub "Bitte prüfen: DNS-Eintrag auf diesen Server, Port 80/443 offen (Firewall, Router), kein anderer Dienst auf Port 80."
  sub "Später erneut versuchen: sudo bash install.sh -d $DOMAIN -l     (Protokoll: /var/log/letsencrypt/letsencrypt.log)"
  LE_INFO="Let's Encrypt: NICHT aktiv (siehe Hinweis oben)"
}
if [[ $LE_EXISTING -eq 1 ]]; then
  ok "vorhandenes Zertifikat wird verwendet"
  LE_INFO="Let's Encrypt: Zertifikat vorhanden, gültig bis $(openssl x509 -enddate -noout -in "$LE_DIR/live/$DOMAIN/fullchain.pem" 2>/dev/null | cut -d= -f2)"
elif [[ $LE_REQ -eq 1 ]]; then
  apt-get install -y -qq certbot
  mkdir -p "$APP_DIR/public/.well-known/acme-challenge"; chmod 755 "$APP_DIR/public/.well-known" "$APP_DIR/public/.well-known/acme-challenge"
  MAILOPT=(--register-unsafely-without-email)
  if [[ -n "$LE_MAIL" ]]; then MAILOPT=(-m "$LE_MAIL" --no-eff-email); fi
  CB=(certonly --webroot -w "$APP_DIR/public" -d "$DOMAIN" --cert-name "$DOMAIN" --non-interactive --agree-tos "${MAILOPT[@]}")
  sub "Testlauf bei Let's Encrypt (Staging, es wird noch nichts ausgestellt) …"
  if ! OUT="$(certbot "${CB[@]}" --dry-run 2>&1)"; then le_failed "$OUT"
  else
    sub "Testlauf erfolgreich, Zertifikat wird ausgestellt …"
    if ! OUT="$(certbot "${CB[@]}" 2>&1)" || [[ ! -s "$LE_DIR/live/$DOMAIN/fullchain.pem" ]]; then le_failed "$OUT"
    else
      write_vhost letsencrypt
      if apache2ctl configtest >/dev/null 2>&1; then
        systemctl reload apache2
        MODE="letsencrypt"
        # nach jeder Erneuerung Apache neu laden
        mkdir -p "$LE_DIR/renewal-hooks/deploy"
        printf '#!/bin/sh\nsystemctl reload apache2\n' > "$LE_DIR/renewal-hooks/deploy/netmon-apache-reload.sh"
        chmod 755 "$LE_DIR/renewal-hooks/deploy/netmon-apache-reload.sh"
        RENEW="unbekannt"
        if systemctl list-unit-files certbot.timer 2>/dev/null | grep -q certbot.timer; then systemctl enable --now certbot.timer >/dev/null 2>&1 || true; RENEW="systemd-Timer certbot.timer"
        elif [[ -e /etc/cron.d/certbot ]]; then RENEW="Cron (/etc/cron.d/certbot)"; fi
        EXP="$(openssl x509 -enddate -noout -in "$LE_DIR/live/$DOMAIN/fullchain.pem" 2>/dev/null | cut -d= -f2)"
        ok "Zertifikat ausgestellt (gültig bis $EXP), HTTP wird auf HTTPS umgeleitet"
        sub "Automatische Erneuerung: $RENEW"
        LE_INFO="Let's Encrypt: aktiv, gültig bis $EXP, automatische Erneuerung ($RENEW)"
      else
        write_vhost "$([[ $SELF_SIGNED -eq 1 ]] && echo selfsigned || echo http)"
        warn "Die Apache-Konfiguration mit dem Zertifikat ist fehlerhaft, die vorherige Konfiguration wurde wiederhergestellt."
        LE_INFO="Let's Encrypt: Zertifikat ausgestellt, aber Apache-Konfiguration fehlgeschlagen"
        systemctl reload apache2
      fi
    fi
  fi
else
  sub "übersprungen (Aktivieren mit: sudo bash install.sh -d deine.domain.de -l)"
fi

# ----------------------------------------------------------------------------
log "7/$TOTAL Poller (jede Minute, auch ohne offenen Browser)"
cat > "$SYSTEMD_DIR/netmon-poller.service" <<UNIT
[Unit]
Description=NetMon Poller
After=network-online.target

[Service]
Type=oneshot
User=www-data
ExecStart=/usr/bin/php $APP_DIR/bin/poller.php
TimeoutStartSec=120
UNIT
cat > "$SYSTEMD_DIR/netmon-poller.timer" <<UNIT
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
PROTO="http"; if [[ "$MODE" != "http" ]]; then PROTO="https"; fi
if [[ -n "$ADMIN_PASS" ]]; then
  umask 077
  printf 'NetMon Zugangsdaten (%s)\nURL:   %s://%s\nLogin: admin / %s\n' "$(date)" "$PROTO" "$DOMAIN" "$ADMIN_PASS" > "$CRED_FILE"
fi
echo
echo -e "\e[1;32m============================================================\e[0m"
echo -e "\e[1;32m NetMon ist installiert\e[0m"
echo -e "\e[1;32m============================================================\e[0m"
echo " URL:    $PROTO://$DOMAIN   (ggf. in DNS bzw. /etc/hosts eintragen)"
if [[ -n "$ADMIN_PASS" ]]; then
  echo " Login:  admin / $ADMIN_PASS   (auch in $CRED_FILE)"
else
  echo " Login:  bestehende Benutzer (data/ wurde übernommen)"
fi
if [[ -n "$LE_INFO" ]]; then echo " $LE_INFO"; fi
if [[ "$MODE" == "selfsigned" ]]; then echo " HTTPS:  selbstsigniertes Zertifikat (Browser zeigt eine Warnung)"; fi
if [[ "$MODE" == "http" ]]; then echo " Achtung: nur HTTP (Passwörter unverschlüsselt). HTTPS mit -l (Let's Encrypt) oder -s (selbstsigniert) einrichten."; fi
echo
echo " Nächste Schritte: Geräte unter '+ Gerät' anlegen, SNMP auf den Geräten aktivieren."
echo " SNMP-Traps (optional): siehe README.md, Abschnitt 'SNMP-Traps'."
if command -v ufw >/dev/null 2>&1 && ufw status 2>/dev/null | grep -q "Status: active"; then
  echo " Firewall (ufw) ist aktiv: Ports freigeben mit  ufw allow 80,443/tcp"
fi
