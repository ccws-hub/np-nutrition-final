# Systemcheck und Verbindung zum bestehenden Shop

## Auf dem Mac

1. start.command öffnen und die lokale Vorschau aufrufen. admin.command richtet das lokale Admin-Passwort ein.
2. Unter [Verwaltung](http://127.0.0.1:8123/?p=admin) den Reiter **Systemcheck** wählen. Die drei Bereiche trennen lokale Werte, den öffentlichen Katalog und den privaten Bericht. Die obere Statistik zeigt ausschließlich den Testshop.
3. **compare.command** aktualisiert die öffentliche Momentaufnahme von https://npnutrition.aharimani.de/api/products und prüft einen vorhandenen Serverbericht. Bei einem Fehler bleibt die letzte erfolgreiche Momentaufnahme mit Datum sichtbar. Zum Aktualisieren im Browser neu laden.
4. Über „Ohne Entwurfspreis“ die noch offenen Artikel prüfen. Ein gesperrter API-Eintrag beweist weder einen leeren Lagerraum noch einen leeren Produktionskatalog.

## Privaten Bericht erstellen

Für den vorhandenen PHP-Shop mit live-account.php. Das separate WordPress-Verzeichnis bleibt unverändert. Kein Upload des gesamten ZIPs auf den Server.

1. Nur tools/server-report.php in den privaten Ordner des bisherigen Shops neben live-account.php und live-production-operations-cli.php kopieren. Der Ordner muss außerhalb des Webstamms liegen. Die Datei enthält keine Passwörter. Sie nutzt ausschließlich die vorhandene lokale Backend-Konfiguration.
2. Über die PHP-Aufgaben des Servers server-report.php einmal ausführen. Alternativ im privaten Verzeichnis mit PHP 8.4 und den bestehenden PHP-Erweiterungen `php server-report.php` starten. Ein erfolgreicher Lauf meldet die Anzahl der Artikel, Bestellungen und Rechnungen. Bei Fehlern das Datum prüfen. Eine alte Datei bleibt bei Fehlern erhalten.
3. Die neu erzeugte Datei np-server-report.json privat herunterladen und lokal in storage/ ablegen. Sie enthält Bestands- und Preisangaben, Steuersätze in Basispunkten, Konfigurationsmerkmale, Summenzähler und den Zeitpunkt. Sie enthält keine Kundendatensätze, Zugangsdaten, Zahlungsdetails oder Bestellpositionen. Die Datei vertraulich behandeln.
4. compare.command öffnen. Alternativ im Projektordner `php tools/compare.php --server storage/np-server-report.json`. Unter Systemcheck auf „Serverabweichungen“ filtern. Der Vergleich nutzt exakte IDs und den verfügbaren Bestand nach Reservierungen. Er speichert keine Preise oder Bestände im Shop und erteilt keine Freigaben.

Die Serverabfrage verwendet eine Lesetransaktion. Die Ausgabedatei wird im privaten Ordner aktualisiert. Der Code wurde anhand des vorhandenen GitHub-Backends vorbereitet. Auf dem Hosting ist er noch nicht ausgeführt worden. Konfiguration bedeutet keine nachgewiesene Zustellung, Abrechnung oder Live-Freigabe.

## Stripe und Nachrichten

Im Stripe-Testmodus kann `php tools/reconcile.php` vorhandene Testzahlungen erneut beim Anbieter abfragen. Das Werkzeug speichert bestätigte Testbestellungen und gibt nachweislich abgelaufene, unbezahlte Reservierungen frei. Es legt keine neue Zahlung an. Unklare Antworten oder fehlende Sitzungs-IDs bleiben zur Prüfung offen. Es gibt keinen eingerichteten Zeitplan. Die Einrichtung ist in shop-guide.md beschrieben.

Der lokale Transporttest läuft mit `python3 -B tests/mail-transport.py` und benötigt OpenSSL mit Unterstützung für -addext. Das Ziel ist ausschließlich 127.0.0.1. Die Einstellungen für SMTP sind in accounts.md beschrieben.

Vor dem Livebetrieb stehen insbesondere die echte Kontoanbindung, die rechtliche und steuerliche Prüfung, Rechnungsdaten, der reale Lagerabgleich, die Stripe-Testzahlung mit einem Stripe-Testkonto, die Zustellung an ein autorisiertes Postfach und die Freigabe auf dem Zielserver aus. Die lokale Vorschau bleibt gesperrt für externe Aufrufe.

## Plesk-Ausgabe vom 17.12.2026
Die vom Betreiber übermittelte Textausgabe ist als datierte Zusammenfassung in data/reference/server-summary.json hinterlegt. Ein importierter Serverbericht hat Vorrang. Null Verkaufsartikel sagen nichts über die Anzahl der Entwürfe aus.

Zum Prüfen der Entwürfe ausschließlich tools/catalog-check.php neben live-account.php im privaten Backend-Verzeichnis ablegen und einmal als PHP-CLI-Aufgabe ausführen. Die Ausgabe enthält nur Summen. Planbestände sind keine gezählten Lagerbestände. Die Prüfung zur Revision ist keine Freigabeprüfung des Inhalts oder der Prüfsumme. Es werden keine Daten geschrieben.
