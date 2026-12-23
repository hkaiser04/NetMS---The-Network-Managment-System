package app.netmon.android;
public class UtilTest {
    static int ok=0, bad=0;
    static void eq(String what, Object exp, Object got){ if(String.valueOf(exp).equals(String.valueOf(got))){ok++;} else {bad++; System.out.println("FEHLER "+what+": erwartet <"+exp+"> erhalten <"+got+">");} }
    public static void main(String[] a){
        // Eingabe vereinheitlichen
        eq("ohne Schema","https://netmon.example.com",Util.normalize("netmon.example.com"));
        eq("Leerzeichen+Slash","https://x.de",Util.normalize("  https://x.de/  "));
        eq("http mit Port","http://10.0.0.5:8080",Util.normalize("http://10.0.0.5:8080//"));
        eq("leer","",Util.normalize("   ")); eq("null","",Util.normalize(null));
        eq("Unterordner","https://example.com/netmon",Util.normalize("example.com/netmon/"));
        // gültige Serveradressen
        for(String u: new String[]{"https://netmon.example.com","http://10.0.0.5:8080","https://[::1]:8443","https://example.com/netmon"}) eq("gültig "+u,true,Util.isValidServer(u));
        for(String u: new String[]{"javascript:alert(1)","https://","file:///etc/passwd","ftp://x.de","https:// bad host","","content://x","https:///pfad"}) eq("ungültig '"+u+"'",false,Util.isValidServer(u));
        // gleicher Server? (Sicherheit: nur diese Seiten dürfen in der App laden und die Brücke nutzen)
        String S="https://netmon.example.com";
        eq("gleiche Seite",true,Util.sameServer(S,"https://netmon.example.com/index.php?x=1"));
        eq("Großschreibung + Standardport",true,Util.sameServer(S,"https://NETMON.Example.com:443/a"));
        eq("Benutzerinfo davor, echter Host",true,Util.sameServer(S,"https://evil.com@netmon.example.com/"));
        eq("Host-Anhängsel .evil.com",false,Util.sameServer(S,"https://netmon.example.com.evil.com/"));
        eq("Benutzerinfo-Trick (Host ist evil.com)",false,Util.sameServer(S,"https://netmon.example.com@evil.com/"));
        eq("Adresse im Query-String",false,Util.sameServer(S,"https://evil.com/?u=https://netmon.example.com"));
        eq("anderer Port",false,Util.sameServer(S,"https://netmon.example.com:8443/"));
        eq("Herabstufung auf http",false,Util.sameServer(S,"http://netmon.example.com/"));
        eq("javascript:",false,Util.sameServer(S,"javascript:alert(1)")); eq("about:blank",false,Util.sameServer(S,"about:blank"));
        eq("data:",false,Util.sameServer(S,"data:text/html,x")); eq("leerer Server",false,Util.sameServer("","https://netmon.example.com"));
        eq("http-Server mit Port",true,Util.sameServer("http://10.0.0.5:8080","http://10.0.0.5:8080/api.php"));
        eq("http-Server anderer Port",false,Util.sameServer("http://10.0.0.5:8080","http://10.0.0.5:8081/"));
        eq("http-Standardport 80",true,Util.sameServer("http://nm.lan","http://nm.lan:80/x"));
        eq("Fehlerseiten-Basis ist fremd",false,Util.sameServer(S,"https://app.netmon.invalid/error"));
        eq("Host+Port für Zertifikat-Vertrauen","netmon.example.com",Util.hostPort("https://netmon.example.com/x"));
        eq("Host+Port Nicht-Standard","10.0.0.5:8443",Util.hostPort("https://10.0.0.5:8443/"));
        // Weitergabe an andere Apps
        for(String u: new String[]{"https://x.de","http://x.de","mailto:a@b.de","tel:+4912345"}) eq("extern ok "+u,true,Util.isSafeExternal(u));
        for(String u: new String[]{"intent://scan/#Intent;scheme=zxing;end","javascript:alert(1)","file:///sdcard/x","content://media/x","market://details?id=x","",null}) eq("extern gesperrt "+u,false,Util.isSafeExternal(u));
        // Dateinamen
        eq("normal","export.csv",Util.safeName("export.csv"));
        eq("Pfadtrenner","a_b_c.csv",Util.safeName("a/b\\c.csv"));
        String t=Util.safeName("../../etc/passwd"); eq("Pfad-Trick ohne / und ..",true,!t.contains("/")&&!t.contains("..")&&!t.contains("\\"));
        eq("leer","netmon-export.txt",Util.safeName("")); eq("null","netmon-export.txt",Util.safeName(null)); eq("nur Punkte","netmon-export.txt",Util.safeName("..."));
        eq("führender Punkt","hidden.csv",Util.safeName(".hidden.csv"));
        eq("Länge <= 80",true,Util.safeName("x".repeat(200)+".csv").length()<=80);
        eq("Steuerzeichen+Sonderzeichen","a_b_c_d.csv",Util.safeName("a\nb:c*d.csv"));
        eq("Umlaute bleiben","Übersicht äöü.csv",Util.safeName("Übersicht äöü.csv"));
        // HTML + Fingerabdruck
        eq("HTML","&lt;b&gt;&amp;&quot;",Util.escapeHtml("<b>&\"")); eq("Fingerabdruck","0A:FF:01",Util.hexColon(new byte[]{0x0a,(byte)0xff,0x01}));
        System.out.println("Util-Tests: "+ok+" bestanden, "+bad+" fehlgeschlagen"); System.exit(bad==0?0:1);
    }
}
