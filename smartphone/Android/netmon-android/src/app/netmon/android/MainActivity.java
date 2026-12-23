package app.netmon.android;

import android.app.Activity;
import android.app.AlertDialog;
import android.app.DownloadManager;
import android.content.ActivityNotFoundException;
import android.content.ContentValues;
import android.content.DialogInterface;
import android.content.Intent;
import android.content.SharedPreferences;
import android.graphics.Color;
import android.net.Uri;
import android.net.http.SslCertificate;
import android.net.http.SslError;
import android.os.Build;
import android.os.Bundle;
import android.os.Environment;
import android.os.Handler;
import android.os.Looper;
import android.provider.MediaStore;
import android.text.InputType;
import android.util.Base64;
import android.util.TypedValue;
import android.view.Gravity;
import android.view.KeyEvent;
import android.view.View;
import android.view.ViewGroup;
import android.view.inputmethod.EditorInfo;
import android.webkit.CookieManager;
import android.webkit.DownloadListener;
import android.webkit.JavascriptInterface;
import android.webkit.JsPromptResult;
import android.webkit.JsResult;
import android.webkit.SslErrorHandler;
import android.webkit.URLUtil;
import android.webkit.ValueCallback;
import android.webkit.WebChromeClient;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.Button;
import android.widget.EditText;
import android.widget.FrameLayout;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.TextView;
import android.widget.Toast;

import java.io.File;
import java.io.FileOutputStream;
import java.io.OutputStream;
import java.security.MessageDigest;

/**
 * NetMon-App: bettet die Weboberfläche des eigenen NetMon-Servers vollständig ein.
 * Alle Funktionen (Karte, SNMP, IP-Verwaltung, Skripte, Rechte, Einstellungen) kommen vom Server
 * und sind damit nach jedem Server-Update automatisch aktuell. Die App liefert nur den Rahmen:
 * Server-Einrichtung, Datei-Upload/-Speichern, Dialoge, Zurück-Taste und Zertifikats-Vertrauen.
 */
public class MainActivity extends Activity {
    private static final int REQ_FILE = 1001;
    private static final String PREFS = "netmon";
    private static final String P_SERVER = "server";
    private static final String P_PIN = "pin_";
    private static final String ERROR_BASE = "https://app.netmon.invalid/error";

    private SharedPreferences prefs;
    private FrameLayout root;
    private WebView web;
    private ProgressBar progress;
    private View setup;
    private ValueCallback<Uri[]> fileCallback;
    private volatile String lastUrl = "";
    private long lastBack = 0;
    private final Handler ui = new Handler(Looper.getMainLooper());

    // ------------------------------------------------------------------ Lebenszyklus
    @Override
    protected void onCreate(Bundle b) {
        super.onCreate(b);
        prefs = getSharedPreferences(PREFS, MODE_PRIVATE);
        getWindow().setStatusBarColor(0xFF0E7490);
        root = new FrameLayout(this);
        root.setBackgroundColor(0xFF0B1520);
        setContentView(root);
        buildWebView();
        if (server().isEmpty()) showSetup(); else loadServer();
    }

    @Override protected void onResume() {
        super.onResume();
        if (web != null) {
            web.onResume();
            // nach der Rückkehr sofort aktualisieren (im Hintergrund ruht die Seite)
            web.evaluateJavascript("try{if(typeof load==='function')load()}catch(e){}", null);
        }
    }

    @Override protected void onPause() {
        super.onPause();
        CookieManager.getInstance().flush();
        if (web != null) web.onPause();
    }

    @Override protected void onDestroy() {
        if (web != null) { root.removeView(web); web.destroy(); web = null; }
        super.onDestroy();
    }

    // ------------------------------------------------------------------ Server-Adresse
    private String server() { return prefs.getString(P_SERVER, ""); }

    private boolean sameServer(String url) { return Util.sameServer(server(), url); }

    private void loadServer() {
        if (setup != null) { root.removeView(setup); setup = null; }
        web.setVisibility(View.VISIBLE);
        web.loadUrl(server() + "/");
    }

    // ------------------------------------------------------------------ Einrichtung
    private int dp(int v) { return (int) TypedValue.applyDimension(TypedValue.COMPLEX_UNIT_DIP, v, getResources().getDisplayMetrics()); }

    private void showSetup() {
        if (setup != null) root.removeView(setup);
        web.setVisibility(View.INVISIBLE);
        LinearLayout box = new LinearLayout(this);
        box.setOrientation(LinearLayout.VERTICAL);
        box.setGravity(Gravity.CENTER_VERTICAL);
        box.setPadding(dp(24), dp(24), dp(24), dp(24));
        box.setBackgroundColor(0xFF0B1520);

        TextView title = new TextView(this);
        title.setText("Mit NetMon verbinden");
        title.setTextSize(TypedValue.COMPLEX_UNIT_SP, 24);
        title.setTextColor(Color.WHITE);
        box.addView(title);

        TextView info = new TextView(this);
        info.setText("Gib die Adresse deines NetMon-Servers ein, z. B. netmon.example.com. Ohne Angabe wird https:// verwendet. Anmeldung und alle Funktionen kommen direkt vom Server.");
        info.setTextColor(0xFF9DB1C3);
        info.setPadding(0, dp(8), 0, dp(16));
        box.addView(info);

        final EditText url = new EditText(this);
        url.setHint("https://netmon.example.com");
        url.setHintTextColor(0xFF5E7488);
        url.setTextColor(Color.WHITE);
        url.setSingleLine(true);
        url.setInputType(InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_VARIATION_URI);
        url.setImeOptions(EditorInfo.IME_ACTION_GO);
        url.setText(server());
        box.addView(url);

        final TextView err = new TextView(this);
        err.setTextColor(0xFFFF8A80);
        err.setPadding(0, dp(8), 0, 0);
        box.addView(err);

        Button go = new Button(this);
        go.setText("Verbinden");
        LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        lp.topMargin = dp(16);
        box.addView(go, lp);

        final Runnable connect = new Runnable() {
            @Override public void run() { trySave(url.getText().toString(), err); }
        };
        go.setOnClickListener(new View.OnClickListener() {
            @Override public void onClick(View v) { connect.run(); }
        });
        url.setOnEditorActionListener(new TextView.OnEditorActionListener() {
            @Override public boolean onEditorAction(TextView v, int actionId, KeyEvent e) { connect.run(); return true; }
        });
        setup = box;
        root.addView(setup, new FrameLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT));
    }

    private void trySave(String input, TextView err) {
        final String u = Util.normalize(input);
        if (!Util.isValidServer(u)) {
            err.setText("Bitte eine gültige Adresse eingeben (z. B. netmon.example.com).");
            return;
        }
        if (u.startsWith("http://")) {
            new AlertDialog.Builder(this)
                .setTitle("Unverschlüsselte Verbindung")
                .setMessage("Die Adresse beginnt mit http://. Benutzername, Passwort und alle Daten werden unverschlüsselt übertragen. Das ist nur in einem vertrauenswürdigen Netz (z. B. über VPN) sinnvoll. Trotzdem verbinden?")
                .setNegativeButton("Abbrechen", null)
                .setPositiveButton("Trotzdem verbinden", new DialogInterface.OnClickListener() {
                    @Override public void onClick(DialogInterface d, int w) { saveServer(u); }
                }).show();
            return;
        }
        saveServer(u);
    }

    private void saveServer(String u) {
        if (!u.equalsIgnoreCase(server())) CookieManager.getInstance().removeAllCookies(null); // anderer Server: keine alte Anmeldung mitnehmen
        prefs.edit().putString(P_SERVER, u).apply();
        loadServer();
    }

    // ------------------------------------------------------------------ WebView
    private void buildWebView() {
        web = new WebView(this);
        root.addView(web, new FrameLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT));
        progress = new ProgressBar(this, null, android.R.attr.progressBarStyleHorizontal);
        progress.setMax(100);
        progress.setVisibility(View.GONE);
        root.addView(progress, new FrameLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, dp(3), Gravity.TOP));

        WebSettings s = web.getSettings();
        s.setJavaScriptEnabled(true);
        s.setDomStorageEnabled(true);
        s.setAllowFileAccess(false);
        s.setAllowContentAccess(false);
        s.setMixedContentMode(WebSettings.MIXED_CONTENT_NEVER_ALLOW);
        s.setSupportZoom(true);
        s.setBuiltInZoomControls(true);
        s.setDisplayZoomControls(false);
        s.setUserAgentString(s.getUserAgentString() + " NetMonApp/" + version());
        CookieManager cm = CookieManager.getInstance();
        cm.setAcceptCookie(true);
        cm.setAcceptThirdPartyCookies(web, false);
        web.setBackgroundColor(0xFF0B1520);
        web.addJavascriptInterface(new Bridge(), "NetMonApp");

        web.setWebViewClient(new WebViewClient() {
            @Override public boolean shouldOverrideUrlLoading(WebView v, WebResourceRequest r) {
                String u = r.getUrl().toString();
                if (sameServer(u)) return false;
                openExternal(u);       // fremde Adressen (Links, mailto:, tel:) im Browser statt in der App
                return true;
            }
            @Override public void onPageStarted(WebView v, String url, android.graphics.Bitmap f) { lastUrl = url; }
            @Override public void onPageFinished(WebView v, String url) { lastUrl = url; CookieManager.getInstance().flush(); }
            @Override public void onReceivedError(WebView v, WebResourceRequest r, WebResourceError e) {
                if (r.isForMainFrame()) showError(e.getDescription() == null ? "Unbekannter Fehler" : e.getDescription().toString());
            }
            @Override public void onReceivedSslError(WebView v, SslErrorHandler h, SslError e) { handleSsl(h, e); }
        });

        web.setWebChromeClient(new WebChromeClient() {
            @Override public void onProgressChanged(WebView v, int p) {
                progress.setProgress(p);
                progress.setVisibility(p >= 100 ? View.GONE : View.VISIBLE);
            }
            @Override public boolean onShowFileChooser(WebView v, ValueCallback<Uri[]> cb, FileChooserParams fp) {
                if (fileCallback != null) fileCallback.onReceiveValue(null);
                fileCallback = cb;
                try { startActivityForResult(fp.createIntent(), REQ_FILE); }
                catch (ActivityNotFoundException ex) { fileCallback = null; cb.onReceiveValue(null); toast("Kein Dateiauswahl-Dialog verfügbar"); return false; }
                return true;
            }
            // NetMon verwendet alert() und confirm() (z. B. Löschen bestätigen): WebView zeigt sie nur, wenn die App sie anzeigt
            @Override public boolean onJsAlert(WebView v, String url, String msg, final JsResult r) {
                new AlertDialog.Builder(MainActivity.this).setMessage(msg).setCancelable(false)
                    .setPositiveButton("OK", new DialogInterface.OnClickListener() { @Override public void onClick(DialogInterface d, int w) { r.confirm(); } }).show();
                return true;
            }
            @Override public boolean onJsConfirm(WebView v, String url, String msg, final JsResult r) {
                new AlertDialog.Builder(MainActivity.this).setMessage(msg).setCancelable(false)
                    .setPositiveButton("OK", new DialogInterface.OnClickListener() { @Override public void onClick(DialogInterface d, int w) { r.confirm(); } })
                    .setNegativeButton("Abbrechen", new DialogInterface.OnClickListener() { @Override public void onClick(DialogInterface d, int w) { r.cancel(); } }).show();
                return true;
            }
            @Override public boolean onJsPrompt(WebView v, String url, String msg, String def, final JsPromptResult r) {
                final EditText in = new EditText(MainActivity.this);
                in.setText(def);
                new AlertDialog.Builder(MainActivity.this).setMessage(msg).setView(in).setCancelable(false)
                    .setPositiveButton("OK", new DialogInterface.OnClickListener() { @Override public void onClick(DialogInterface d, int w) { r.confirm(in.getText().toString()); } })
                    .setNegativeButton("Abbrechen", new DialogInterface.OnClickListener() { @Override public void onClick(DialogInterface d, int w) { r.cancel(); } }).show();
                return true;
            }
        });

        web.setDownloadListener(new DownloadListener() {
            @Override public void onDownloadStart(String url, String ua, String cd, String mime, long len) { download(url, ua, cd, mime); }
        });
    }

    private String version() {
        try { return getPackageManager().getPackageInfo(getPackageName(), 0).versionName; } catch (Exception e) { return "1"; }
    }

    private void openExternal(String url) {
        if (!Util.isSafeExternal(url)) return;
        try { startActivity(new Intent(Intent.ACTION_VIEW, Uri.parse(url))); }
        catch (Exception e) { toast("Kann nicht geöffnet werden: " + url); }
    }

    private void toast(String m) { Toast.makeText(this, m, Toast.LENGTH_LONG).show(); }

    @Override protected void onActivityResult(int req, int res, Intent data) {
        if (req == REQ_FILE && fileCallback != null) {
            Uri[] r = res == RESULT_OK ? WebChromeClient.FileChooserParams.parseResult(res, data) : null;
            fileCallback.onReceiveValue(r);
            fileCallback = null;
            return;
        }
        super.onActivityResult(req, res, data);
    }

    // ------------------------------------------------------------------ Fehlerseite
    private void showError(String why) {
        String html = "<html><head><meta name='viewport' content='width=device-width,initial-scale=1'></head>"
            + "<body style='margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#0b1520;color:#e6eef5;font:16px/1.5 sans-serif'>"
            + "<div style='max-width:420px;padding:24px;text-align:center'><h2 style='margin:0 0 8px'>Server nicht erreichbar</h2>"
            + "<p style='color:#9db1c3'>" + Util.escapeHtml(server()) + "<br>" + Util.escapeHtml(why) + "</p>"
            + "<p style='color:#9db1c3;font-size:14px'>Prüfe Netzwerk oder VPN und die Serveradresse.</p>"
            + "<button onclick='NetMonApp.retry()' style='padding:11px 22px;border:0;border-radius:10px;background:#0e7490;color:#fff;font-size:16px;margin:6px'>Erneut versuchen</button>"
            + "<button onclick='NetMonApp.changeServer()' style='padding:11px 22px;border:1px solid #35506a;border-radius:10px;background:transparent;color:#e6eef5;font-size:16px;margin:6px'>Server ändern</button>"
            + "</div></body></html>";
        lastUrl = ERROR_BASE;
        web.loadDataWithBaseURL(ERROR_BASE, html, "text/html", "utf-8", null);
    }

    // ------------------------------------------------------------------ Zertifikate (selbstsigniert: Vertrauen pro Fingerabdruck)
    private String fingerprint(SslCertificate c) {
        try {
            Bundle st = SslCertificate.saveState(c);
            byte[] der = st.getByteArray("x509-certificate");
            if (der == null) return "";
            return Util.hexColon(MessageDigest.getInstance("SHA-256").digest(der));
        } catch (Exception e) { return ""; }
    }

    private void handleSsl(final SslErrorHandler h, SslError e) {
        final String host = Util.hostPort(e.getUrl());
        if (!sameServer(e.getUrl())) { h.cancel(); return; }   // nur für den eigenen Server überhaupt nachfragen
        final String fp = fingerprint(e.getCertificate());
        if (!fp.isEmpty() && fp.equals(prefs.getString(P_PIN + host, ""))) { h.proceed(); return; } // bekanntes, bestätigtes Zertifikat
        String why;
        switch (e.getPrimaryError()) {
            case SslError.SSL_UNTRUSTED: why = "Das Zertifikat stammt nicht von einer vertrauenswürdigen Stelle (z. B. selbstsigniert)."; break;
            case SslError.SSL_IDMISMATCH: why = "Der Name im Zertifikat passt nicht zur Serveradresse."; break;
            case SslError.SSL_EXPIRED: why = "Das Zertifikat ist abgelaufen."; break;
            case SslError.SSL_NOTYETVALID: why = "Das Zertifikat ist noch nicht gültig."; break;
            default: why = "Das Zertifikat ist ungültig.";
        }
        SslCertificate c = e.getCertificate();
        String msg = why + "\n\nServer: " + host
            + "\nAusgestellt für: " + c.getIssuedTo().getCName()
            + "\nAusgestellt von: " + c.getIssuedBy().getCName()
            + "\nGültig bis: " + c.getValidNotAfter()
            + "\n\nSHA-256-Fingerabdruck:\n" + fp
            + "\n\nVergleiche den Fingerabdruck mit dem deines Servers (openssl x509 -fingerprint -sha256), bevor du vertraust. Vertraust du nur diesem einen Zertifikat, wird bei einer Änderung erneut gefragt.";
        new AlertDialog.Builder(this).setTitle("Zertifikat nicht bestätigt").setMessage(msg).setCancelable(false)
            .setNegativeButton("Abbrechen", new DialogInterface.OnClickListener() {
                @Override public void onClick(DialogInterface d, int w) { h.cancel(); showError("Verbindung abgebrochen (Zertifikat nicht bestätigt)"); }
            })
            .setPositiveButton("Diesem Zertifikat vertrauen", new DialogInterface.OnClickListener() {
                @Override public void onClick(DialogInterface d, int w) { if (!fp.isEmpty()) prefs.edit().putString(P_PIN + host, fp).apply(); h.proceed(); }
            }).show();
    }

    // ------------------------------------------------------------------ Downloads / Dateien speichern
    private void download(String url, String ua, String cd, String mime) {
        if (!(url.startsWith("http://") || url.startsWith("https://")) || !sameServer(url)) { toast("Download nicht möglich"); return; }
        try {
            String name = URLUtil.guessFileName(url, cd, mime);
            DownloadManager.Request rq = new DownloadManager.Request(Uri.parse(url));
            rq.addRequestHeader("Cookie", CookieManager.getInstance().getCookie(url));
            rq.addRequestHeader("User-Agent", ua);
            rq.setMimeType(mime);
            rq.setNotificationVisibility(DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED);
            if (Build.VERSION.SDK_INT >= 29) rq.setDestinationInExternalPublicDir(Environment.DIRECTORY_DOWNLOADS, "NetMon/" + name);
            else rq.setDestinationInExternalFilesDir(this, Environment.DIRECTORY_DOWNLOADS, name);
            ((DownloadManager) getSystemService(DOWNLOAD_SERVICE)).enqueue(rq);
            toast("Download gestartet: " + name);
        } catch (Exception e) { toast("Download fehlgeschlagen: " + e.getMessage()); }
    }

    /** Brücke zur Weboberfläche (window.NetMonApp). Nur Aufrufe von Seiten des eigenen Servers werden ausgeführt. */
    public class Bridge {
        private boolean trusted() { return sameServer(lastUrl) || lastUrl.startsWith(ERROR_BASE); }

        @JavascriptInterface public String version() { return MainActivity.this.version(); }

        @JavascriptInterface public void saveFile(final String name, final String mime, final String b64) {
            if (!trusted() || b64 == null || b64.length() > 30 * 1024 * 1024) return;
            final String fn = Util.safeName(name);
            try {
                byte[] data = Base64.decode(b64, Base64.DEFAULT);
                final Uri saved;
                final String where;
                if (Build.VERSION.SDK_INT >= 29) {
                    ContentValues cv = new ContentValues();
                    cv.put(MediaStore.MediaColumns.DISPLAY_NAME, fn);
                    cv.put(MediaStore.MediaColumns.MIME_TYPE, mime == null || mime.isEmpty() ? "application/octet-stream" : mime.split(";")[0]);
                    cv.put(MediaStore.MediaColumns.RELATIVE_PATH, Environment.DIRECTORY_DOWNLOADS + "/NetMon");
                    cv.put(MediaStore.MediaColumns.IS_PENDING, 1);
                    Uri u = getContentResolver().insert(MediaStore.Downloads.EXTERNAL_CONTENT_URI, cv);
                    if (u == null) throw new Exception("Speichern nicht möglich");
                    OutputStream os = getContentResolver().openOutputStream(u);
                    try { os.write(data); } finally { os.close(); }
                    cv.clear();
                    cv.put(MediaStore.MediaColumns.IS_PENDING, 0);
                    getContentResolver().update(u, cv, null, null);
                    saved = u;
                    where = "Downloads/NetMon/" + fn;
                } else {
                    File dir = getExternalFilesDir(Environment.DIRECTORY_DOWNLOADS);
                    File f = new File(dir, fn);
                    FileOutputStream os = new FileOutputStream(f);
                    try { os.write(data); } finally { os.close(); }
                    saved = null;
                    where = f.getAbsolutePath();
                }
                final String mt = mime == null || mime.isEmpty() ? "*/*" : mime.split(";")[0];
                ui.post(new Runnable() {
                    @Override public void run() {
                        AlertDialog.Builder b = new AlertDialog.Builder(MainActivity.this).setTitle("Gespeichert").setMessage(where)
                            .setNegativeButton("OK", null);
                        if (saved != null) b.setPositiveButton("Öffnen", new DialogInterface.OnClickListener() {
                            @Override public void onClick(DialogInterface d, int w) {
                                try { startActivity(new Intent(Intent.ACTION_VIEW).setDataAndType(saved, mt).addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)); }
                                catch (Exception e) { toast("Keine App zum Öffnen gefunden"); }
                            }
                        });
                        b.show();
                    }
                });
            } catch (final Exception e) {
                ui.post(new Runnable() { @Override public void run() { toast("Speichern fehlgeschlagen: " + e.getMessage()); } });
            }
        }

        @JavascriptInterface public void changeServer() {
            if (!trusted()) return;
            ui.post(new Runnable() { @Override public void run() { showSetup(); } });
        }

        @JavascriptInterface public void reload() {
            if (!trusted()) return;
            ui.post(new Runnable() { @Override public void run() { if (sameServer(lastUrl)) web.reload(); else loadServer(); } });
        }

        @JavascriptInterface public void retry() {
            if (!trusted()) return;
            ui.post(new Runnable() { @Override public void run() { loadServer(); } });
        }

        @JavascriptInterface public void clearTrust() {
            if (!trusted()) return;
            ui.post(new Runnable() {
                @Override public void run() {
                    new AlertDialog.Builder(MainActivity.this).setTitle("Zertifikat-Vertrauen zurücksetzen")
                        .setMessage("Bestätigte Zertifikate werden vergessen. Bei einem nicht vertrauenswürdigen Zertifikat wird beim nächsten Start erneut gefragt.")
                        .setNegativeButton("Abbrechen", null)
                        .setPositiveButton("Zurücksetzen", new DialogInterface.OnClickListener() {
                            @Override public void onClick(DialogInterface d, int w) {
                                SharedPreferences.Editor ed = prefs.edit();
                                for (String k : prefs.getAll().keySet()) if (k.startsWith(P_PIN)) ed.remove(k);
                                ed.apply();
                                toast("Zurückgesetzt");
                            }
                        }).show();
                }
            });
        }
    }

    // ------------------------------------------------------------------ Zurück-Taste
    @Override public void onBackPressed() {
        if (setup != null) {
            if (!server().isEmpty()) loadServer(); else finish();
            return;
        }
        // erst Dialog/Menü schließen, dann eine Karten-Ebene hoch, dann zur Karte; erst danach beenden
        String js = "(function(){try{var w=document.querySelectorAll('.win');if(w.length){w[w.length-1].remove();return 'x'}"
            + "var m=document.getElementById('menu');if(m&&m.style.display==='block'){m.style.display='none';return 'x'}"
            + "if(typeof V!=='undefined'&&V!=='map'){view('map');return 'x'}"
            + "if(typeof M!=='undefined'&&typeof mapById==='function'){var c=mapById(M);if(c&&c.parent_id&&mapById(c.parent_id)){openMap(c.parent_id);return 'x'}}"
            + "}catch(e){}return ''})()";
        web.evaluateJavascript(js, new ValueCallback<String>() {
            @Override public void onReceiveValue(String v) {
                if (v != null && v.contains("x")) return;
                long now = System.currentTimeMillis();
                if (now - lastBack < 2000) finish();
                else { lastBack = now; toast("Noch einmal zurück zum Beenden"); }
            }
        });
    }
}
