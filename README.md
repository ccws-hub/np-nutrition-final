# NP Nutrition 2.9.1

Lokale Shopvorschau. Die Oberfläche bleibt deutsch. Alle Datei- und Ordnernamen sind englisch.

## Geschützter Test auf Plesk

Nur `public` als Dokumentenstamm setzen; PHP 8.4 mit PDO SQLite und OpenSSL, HTTPS mit gültigem Zertifikat und beschreibbares privates `storage` sind Voraussetzung. Der öffentliche Katalog, Warenkorb und Merkzettel sind nutzbar; Gastaktionen verändern ausschließlich die eigene Sitzung. Kundenkonten, Verwaltung und Kaufabschluss bleiben ohne Testzugang gesperrt.

1. Als Subscription-Systembenutzer einmalig `php tools/hosted-test.php` ausführen (in Plesk auch als manuelle PHP-Aufgabe möglich). Den generierten Testcode privat sichern, nicht in Git, E-Mail oder Chat kopieren.
2. Unter `/?p=hosted-test` über HTTPS mit dem Code anmelden. Die Test-Sitzung läuft nach 60 Minuten ab.
3. Nur fiktive Konten und Adressen nutzen. Verifizierungscodes aus `php tools/mail.php` lesen. Mit `php tools/admin.php` separat einen Admin-Testzugang anlegen.
4. Eine simulierte Bestellung, den PDF-Testbeleg, das Konto und die Lageränderung prüfen. Hosted Test verwendet ausschließlich Simulation; Stripe-Webhooks sind serverseitig gesperrt. Kein automatischer Mailversand, keine echte Zahlung, keine Lieferaufträge.
5. Mit `php tools/hosted-test.php --disable` den Testzugang und alle Test-Sitzungen sperren; `--reset` ersetzt den Code. Die lokale Testdatenbank ist keine Produktionsdatenbank.

`php tests/paths.php` prüft die PHP-Voraussetzungen und die Dateistruktur. Keine echten Kundendaten in dieser Installation erfassen. Vor Produktion sind separate geprüfte Bestände, rechtliche Angaben, Mailtransport, Stripe-Live-Integration und Sicherheitstests erforderlich.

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
