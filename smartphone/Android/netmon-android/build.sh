#!/usr/bin/env bash
# Baut und signiert NetMon.apk ohne Gradle/Android Studio.
# Benötigt: JDK (javac, keytool), aapt, zipalign, apksigner und dalvik-exchange (dx) oder d8.
#   Debian/Ubuntu:  sudo apt install default-jdk-headless aapt zipalign apksigner dalvik-exchange
#   (alternativ das Android SDK: build-tools mit aapt, d8, zipalign, apksigner)
# Außerdem eine android.jar (API 24 oder neuer). Fehlt sie, lädt das Script API 34 von GitHub.
set -euo pipefail
cd "$(dirname "$0")"
VERSION_NAME="1.0.0"; VERSION_CODE=1; MIN_SDK=24; TARGET_SDK=34
OUT=build; rm -rf "$OUT"; mkdir -p "$OUT/classes" tools

need() { command -v "$1" >/dev/null 2>&1 || { echo "FEHLER: '$1' fehlt ($2)"; exit 1; }; }
need javac "JDK installieren"; need keytool "JDK installieren"; need aapt "Paket aapt"; need zipalign "Paket zipalign"; need apksigner "Paket apksigner"

# --- android.jar suchen oder laden
JAR="${ANDROID_JAR:-}"
if [[ -z "$JAR" ]]; then
  for c in "${ANDROID_HOME:-/nonexistent}"/platforms/android-3*/android.jar "${ANDROID_HOME:-/nonexistent}"/platforms/android-2[4-9]/android.jar tools/android-34.jar; do
    if [[ -f "$c" ]]; then JAR="$c"; fi
  done
fi
if [[ -z "$JAR" ]]; then
  echo "android.jar nicht gefunden, lade API 34 von GitHub ..."
  curl -fL -o tools/android-34.jar "https://raw.githubusercontent.com/Sable/android-platforms/master/android-34/android.jar"
  JAR="tools/android-34.jar"
fi
echo "android.jar: $JAR"

# --- kompilieren (Java 8, UTF-8) und in Dex umwandeln
javac --release 8 -encoding UTF-8 -Xlint:-options -cp "$JAR" -d "$OUT/classes" $(find src -name '*.java')
if command -v d8 >/dev/null 2>&1; then
  d8 --min-api "$MIN_SDK" --lib "$JAR" --output "$OUT" $(find "$OUT/classes" -name '*.class')
elif command -v dalvik-exchange >/dev/null 2>&1; then
  dalvik-exchange --dex --min-sdk-version="$MIN_SDK" --output="$OUT/classes.dex" "$OUT/classes"
elif command -v dx >/dev/null 2>&1; then
  dx --dex --min-sdk-version="$MIN_SDK" --output="$OUT/classes.dex" "$OUT/classes"
else echo "FEHLER: weder d8 noch dalvik-exchange/dx gefunden"; exit 1; fi

# --- Paket bauen, ausrichten
aapt package -f -M AndroidManifest.xml -S res -I "$JAR" --min-sdk-version "$MIN_SDK" --target-sdk-version "$TARGET_SDK" \
  --version-code "$VERSION_CODE" --version-name "$VERSION_NAME" -F "$OUT/unsigned.apk"
( cd "$OUT" && aapt add unsigned.apk classes.dex >/dev/null )
zipalign -f -p 4 "$OUT/unsigned.apk" "$OUT/aligned.apk"

# --- Signaturschlüssel (einmalig erzeugen; NICHT verlieren: nur damit lassen sich Updates über die installierte App spielen)
if [[ ! -f netmon.jks ]]; then
  PW="$(head -c 24 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' | head -c 20)"
  echo "$PW" > keystore.pass; chmod 600 keystore.pass
  keytool -genkeypair -keystore netmon.jks -storepass "$PW" -keypass "$PW" -alias netmon -keyalg RSA -keysize 2048 -validity 36500 \
    -dname "CN=NetMon, O=NetMon, C=DE" >/dev/null 2>&1
  echo "Neuer Schlüssel netmon.jks erzeugt (Passwort in keystore.pass)."
fi
PW="$(cat keystore.pass)"
apksigner sign --ks netmon.jks --ks-pass "pass:$PW" --key-pass "pass:$PW" --out NetMon.apk "$OUT/aligned.apk"
apksigner verify NetMon.apk && echo "OK: NetMon.apk ($(du -h NetMon.apk | cut -f1)) gebaut und signiert, Version $VERSION_NAME"
