package app.netmon.android;

import java.net.URI;
import java.util.Locale;

/** Reine Hilfsfunktionen ohne Android-Abhängigkeit (auf der JVM testbar). */
final class Util {
    private Util() {}

    /** Server-Eingabe vereinheitlichen: ohne Schema wird https:// ergänzt, abschließende Schrägstriche entfallen. */
    static String normalize(String in) {
        String s = in == null ? "" : in.trim();
        if (s.isEmpty()) return "";
        if (!s.contains("://")) s = "https://" + s;
        while (s.endsWith("/")) s = s.substring(0, s.length() - 1);
        return s;
    }

    /** Nur http(s)-Adressen mit Host sind als Serveradresse gültig. */
    static boolean isValidServer(String url) {
        String h = hostPort(url);
        return !h.isEmpty() && (url.startsWith("https://") || url.startsWith("http://"));
    }

    /** "host" oder "host:port" in Kleinbuchstaben; leer bei Fehlern. Benutzerinfo (user@) wird NICHT als Host gewertet. */
    static String hostPort(String url) {
        try {
            URI u = new URI(url);
            String h = u.getHost();
            if (h == null || h.isEmpty()) return "";
            String s = u.getScheme() == null ? "" : u.getScheme().toLowerCase(Locale.ROOT);
            int p = u.getPort();
            if (p == 80 && s.equals("http") || p == 443 && s.equals("https")) p = -1; // Standardports gleich behandeln
            return h.toLowerCase(Locale.ROOT) + (p > 0 ? ":" + p : "");
        } catch (Exception e) {
            return "";
        }
    }

    /** Ursprung "schema://host[:port]" (Standardports entfernt); leer bei Fehlern oder fremden Schemas. */
    static String origin(String url) {
        String h = hostPort(url);
        if (h.isEmpty()) return "";
        try {
            String s = new URI(url).getScheme().toLowerCase(Locale.ROOT);
            return s.equals("http") || s.equals("https") ? s + "://" + h : "";
        } catch (Exception e) {
            return "";
        }
    }

    /** Gehört die Adresse zum eingerichteten Server (gleiches Schema, gleicher Host, gleicher Port)? */
    static boolean sameServer(String server, String url) {
        String a = origin(server);
        return !a.isEmpty() && a.equals(origin(url));
    }

    /** Schemas, die aus der App heraus an andere Apps übergeben werden dürfen. */
    static boolean isSafeExternal(String url) {
        String u = url == null ? "" : url.toLowerCase(Locale.ROOT);
        return u.startsWith("https://") || u.startsWith("http://") || u.startsWith("mailto:") || u.startsWith("tel:");
    }

    /** Dateiname für gespeicherte Exporte: keine Pfadtrenner oder Sonderzeichen, höchstens 80 Zeichen. */
    static String safeName(String n) {
        String s = n == null ? "" : n.replaceAll("[\\\\/:*?\"<>|\\p{Cntrl}]", "_").trim();
        while (s.startsWith(".")) s = s.substring(1);
        s = s.replace("..", "_");
        if (s.length() > 80) s = s.substring(s.length() - 80);
        return s.isEmpty() ? "netmon-export.txt" : s;
    }

    static String escapeHtml(String s) {
        return s == null ? "" : s.replace("&", "&amp;").replace("<", "&lt;").replace(">", "&gt;").replace("\"", "&quot;");
    }

    /** SHA-256-Fingerabdruck im üblichen Format AA:BB:CC. */
    static String hexColon(byte[] h) {
        StringBuilder sb = new StringBuilder();
        for (int i = 0; i < h.length; i++) {
            if (i > 0) sb.append(':');
            sb.append(String.format("%02X", h[i] & 0xff));
        }
        return sb.toString();
    }
}
