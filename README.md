# NP Nutrition 2.9.1

Lokale Shopvorschau. Die Oberfläche bleibt deutsch. Alle Datei- und Ordnernamen sind englisch.

## Geschützter Test auf Plesk

Nur `public` als Dokumentenstamm setzen; PHP 8.4 mit PDO SQLite und OpenSSL, HTTPS mit gültigem Zertifikat und beschreibbares privates `storage` sind Voraussetzung. Der öffentliche Katalog, Warenkorb und Merkzettel sind nutzbar; Gastaktionen verändern ausschließlich die eigene Sitzung. Kundenkonten, Verwaltung und Kaufabschluss bleiben ohne Testzugang gesperrt.

1. `php tools/hosted-check.php` prüft PHP-Syntax, Erweiterungen, den privaten Speicher und die SQLite-Testdatenbank. `php tests/paths.php` prüft zusätzlich die Dateistruktur und Bildpfade.
2. Als Subscription-Systembenutzer einmalig `php tools/hosted-test.php` ausführen. Den generierten Testcode privat sichern. Unter `/?p=hosted-test` über HTTPS anmelden. Die Test-Sitzung läuft nach 60 Minuten ab. Mit `--disable` alle Test-Sitzungen sperren; `--reset` ersetzt den Code.
3. `config/server-test.example.php` ausschließlich auf Plesk nach `config/local.php` kopieren. Die Datei enthält private Zugangsdaten, ist in Git ignoriert und gehört nie unter `public`. Bei Deployments und Sicherungen `storage` und `config/local.php` erhalten.
4. SMTP für genau ein autorisiertes eigenes Testpostfach konfigurieren. `smtp.enabled` auf true setzen, Host, Port (465 TLS oder 587 STARTTLS), Benutzer, Passwort, Absender und erlaubten Empfänger eintragen. `php tools/mail-worker.php --check` prüft Anmeldung und TLS ohne Versand. Danach `php tools/mail-worker.php` ohne Argumente als aktive PHP-Aufgabe jede Minute (`* * * * *`) ausführen. Bestätigungscode, Passwort-Reset und Bestellnachricht werden aus der privaten Outbox zugestellt; unklare Übertragungen werden nicht blind wiederholt. Bei abgelaufenem Code einen neuen anfordern.
5. Stripe im Sandbox-Modus konfigurieren. Endpoint `https://shop.aharimani.de/stripe-webhook` in Stripe Sandbox registrieren; Events `checkout.session.completed`, `checkout.session.expired` und `checkout.session.async_payment_succeeded` wählen. In `config/local.php` den Test-Secret-Key (sk_test_), das Signing Secret (whsec_) und Modus stripe-test hinterlegen. Rückkehr-URL ist fest auf https://shop.aharimani.de eingestellt. Der Webhook benötigt keine Browser-Sitzung, prüft aber die Stripe-Signatur und akzeptiert keine Live-Events. `php tools/reconcile.php` kann offene Stripe-Testversuche abgleichen.
6. Mit `php tools/admin.php` separat einen Admin-Testzugang anlegen. Unter `/?p=admin` nach Anmeldung am Testzugang Bestände und Bestellungen prüfen. Nur Testdaten verwenden.
7. Testbestellung über Registrierung, E-Mail-Code, Checkout, Sandbox-Zahlung, Bestellübersicht, PDF-Testbeleg und Lageränderung prüfen.

Die Installation unterstützt keine echten Abbuchungen und Lieferaufträge. Die persistente SQLite-Testdatenbank ist keine freigegebene Produktionsdatenbank. Vor Produktion sind gesicherte Istbestände, rechtliche Angaben, dauerhafte Datenbank-/Backup-Strategie, Kundendaten- und E-Mail-Sicherheit, Stripe-Live-Integration und Abnahmetests erforderlich.

## Auf dem Mac starten

1. ZIP vollständig entpacken. Den Ordner np-shop-2.9.1 zusammenlassen. Der übergeordnete Ordner darf Leerzeichen enthalten.
2. PHP 8.4 mit PDO SQLite und OpenSSL muss installiert sein. Prüfen mit `php -v` und `php -m` im Terminal.
3. Im Finder auf **start.command** doppelklicken. Alternativ im Terminal `bash ` mit Leerzeichen eingeben, start.command in das Fenster ziehen und die Eingabetaste drücken.
4. Sobald der Server läuft, [Shop öffnen](http://127.0.0.1:8123). Das Terminal offen lassen. Zum Beenden Strg+C drücken.

Der Starthelfer prüft Dateien, Katalog und lokale Zahlungstests. Bei „Address already in use“ zuerst die ältere Vorschau im anderen Terminal mit Strg+C beenden. Fehlt eine Datei, das Archiv erneut in einen leeren Ordner entpacken. Keine alten Shopversionen darüberkopieren.

## Testkonto und Bestellbeleg

Beim Registrieren **mail.command** im Projektordner öffnen. Den achtstelligen Code im selben Browser eingeben. Nach einem Testkauf mail.command neu öffnen und die Bestellbestätigung prüfen. Im Kundenkonto die Bestellung aufklappen und den PDF-Testbeleg herunterladen. [Anleitung zu Konto und Testversand](docs/accounts.md).

## Systemcheck

**compare.command** aktualisiert die öffentliche Katalogansicht. Die Verwaltung zeigt lokale Werte und Serverdaten getrennt an. [Anleitung zum Serverbericht und Zahlungsabgleich](docs/connection.md).

## Verwaltung

Nach dem ersten Shopaufruf **admin.command** für das lokale Passwort öffnen. Danach [Verwaltung öffnen](http://127.0.0.1:8123/?p=admin). [Anleitung zu Lager und Bestellungen](docs/inventory.md). Die Mengen sind Testdaten.

## Wo ändere ich was?

| Aufgabe | Pfad |
|---|---|
| Versand, Kategorien, Startseitenauswahl | config/shop.php |
| Artikel, Preise und Bilder | data/catalog/products.json |
| Gruppen und feste URL-Namen | data/catalog/collections.php und data/catalog/slugs.php |
| Bilder | public/assets/products/ mit studio, packaging und catalog |
| Kampagnen und Training | public/assets/campaigns |
| Logo und Schrift | public/assets/brand und public/assets/fonts |
| Design und Bewegung | public/assets/styles und public/assets/scripts |
| Startseite | views/home |
| Navigation und gemeinsamer Rahmen | views/shared und views/layout.php |
| Kategorien und Produkte | views/catalog |
| Kundenkonto | views/account |
| Warenkorb, Zahlung und Bestätigung | views/checkout |
| Shoplogik | app/catalog, app/checkout und app/shared |
| Stripe-Testmodus | app/payments/stripe.php |
| Datenbank und Sitzungen | storage wird beim Start erzeugt und bleibt privat |
| Pfadprüfung | tests/paths.php und tests/files.txt |
| Ausführliche Testanleitung | [docs/shop-guide.md](docs/shop-guide.md) |

## Pfade und Veröffentlichung

Nur **public** ist der Webstamm. Die Adresse beginnt direkt bei / und enthält weder den Projektordner noch /public. Keine Installation unter einem URL-Unterordner. Die deutschen Pfade /produkt und /kategorie sind Browseradressen. Die Zuordnung steht in app/catalog/navigation.php. Bei geplanten Dateiänderungen auch die zugehörigen Verweise und tests/files.txt pflegen. Die Prüfung unterscheidet Groß- und Kleinschreibung.

Dieses Paket für den lokalen Test getrennt vom WordPress- und Live-Shop aufbewahren. Keine echten Kundendaten eingeben. Standardmäßig wird die Zahlung simuliert. Keine Live-Zahlungen oder Lieferungen. Der externe Testversand ist standardmäßig ausgeschaltet.

## Typografie
Die zentrale Schriftdefinition steht in public/assets/styles/typography.css. NP Sans verwendet Inter Variable und für arabische und persische Zeichen Vazirmatn Variable. Beide Dateien liegen in public/assets/fonts. Es gibt keine externen Schriftanfragen. Die Lizenzen liegen in docs/licenses. Der PDF-Testbeleg verwendet weiterhin PDF-Standardschriften.

## Gemeinsame Funktionsabnahme (Plesk / DirectAdmin)

- `php tools/release-check.php --check` prüft MariaDB-Logik in temporären Tabellen, aktiven Treiber, PHP-Syntax, Admin-MFA, SMTP-TLS/Anmeldung und den lesenden Stripe-Sandbox-API-Zugriff. Es sendet keine E-Mail und erstellt keine Zahlung.
- Nach erfolgreichem MariaDB-Logiktest in der privaten `config/local.php` unter `database` den Wert `'driver'=>'mysql'` setzen. Vorher sichern; vorhandene SQLite-Testkonten werden nicht automatisch migriert. Neu anmelden.
- `php tools/release-check.php --prepare` legt bei erfolgreichem MariaDB-Logiktest und aktivem mysql-Treiber die Bewertungstabelle an, sofern sie fehlt. Keine Bestandsänderung und keine Überschreibung bestehender Bewertungen. Danach `php tools/database-lock.php --confirm` ausführen.
- Passwort und MFA bei Bedarf mit den separaten Admin-Skripten einrichten. Geheimnisse ausschließlich privat sichern. `php tools/mail-worker.php --send-test` sendet eine Nachricht an das autorisierte Testpostfach; Eingang prüfen.
- Cronjobs und Stripe-Webhook wie oben einrichten. Browser-Test vollständig durchführen. Ein erfolgreicher Vorcheck ist keine Produktionsfreigabe.
