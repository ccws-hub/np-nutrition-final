# NP Nutrition V2.9.1
Lokale Entwicklungsversion vom 17.12.2026 für die gemeinsame Gestaltung von Shop und Konto. Die bisherige Website bleibt eigenständig.

## Auf dem Mac starten
Voraussetzungen sind PHP 8.4 mit PDO SQLite und ein beschreibbarer Projektordner. Das Archiv entpacken und im Terminal im Ordner np-shop-2.9.1 ausführen.

    php tests/catalog.php
    php -S 127.0.0.1:8123 -t public

Im Browser http://127.0.0.1:8123 öffnen. Mit Strg+C beenden. PHP-Dateien können nicht per Doppelklick ausgeführt werden. Der Entwicklungsserver ist nur für den lokalen Rechner bestimmt. Kein Proxy und keine öffentliche Weiterleitung.

## Testkauf
Auf der Startseite Double Chocolate öffnen, Hazelnut wählen, merken und in den Warenkorb legen. Menge auf zwei ändern. Bei 69,80 € Warenwert kommen 4,90 € hinzu. An der Kasse ein lokales Konto mit einer fiktiven Adresse (z. B. alex@example.invalid) und einem eigenen Testpasswort mit mindestens 12 Zeichen anlegen. mail.command öffnen und den achtstelligen Code eingeben. Nur erfundene Adressdaten eingeben. „Weiter zur Zahlung“ wählen, Betrag prüfen und die Testzahlung bestätigen. Die Bestätigung im Konto erneut öffnen, abmelden und erneut anmelden. Das bisherige Shopkonto ist getrennt.

## Wo Änderungen hingehören

| Datei | Aufgabe |
| --- | --- |
| config/shop.php | Versand in Cent, Freigrenze, Mengenlimit, Kategorien, Kampagnen und Auswahl für die Startseite |
| data/catalog/products.json | Lokaler Produktstand nach ID, Verknüpfungen, Entwurfspreise in Cent und Bildpfade |
| app/bootstrap.php | Start, Datenbank und Sitzung |
| views/layout.php | Gemeinsamer Seitenrahmen, Menü, Suche, Fußzeile, Produktkarten und Symbole |
| views/home/index.php und views/catalog/list.php | Startseite, Produkte, Suche, Sortierung und Merkzettel |
| views/catalog/product.php | Produkt und Varianten |
| views/account/index.php und views/checkout/cart.php | Anmeldung, Konto, Service, Warenkorb und Kasse |
| public/index.php | Einstieg und Seitenzuordnung |
| public/assets/styles/shop.css und public/assets/scripts/shop.js | Darstellung und Interaktionen für alle Seiten |
| public/assets | NP-Bilder und Schrift aus der bisherigen Vorschau |
| storage/ | Entsteht beim Start. Enthält nur lokale Sitzungen, Testkonten und Testbestellungen. Privat halten und von der Auslieferung ausschließen. |

## Quelle und Grenzen
Quelle ist https://npnutrition.aharimani.de/api/products vom 16.12.2026 mit 131 Einzelprodukten, 116 Varianten und 55 Familien. Die 32 Familien ohne zugeordnete Varianten bleiben gesperrt. Die drei Einzelartikel source-15097, source-15087 und source-15524 besitzen keinen Entwurfspreis. Der Katalog ist eine Momentaufnahme. Es gibt keine automatische Synchronisierung. Produktbilder und Etiketten wurden für die Ansicht übernommen. Die fachliche Abnahme steht aus.

Das System speichert weder alte Logs noch Produktionsdaten. Neue Testbestellungen enthalten Artikel, Summen, Datum und Kontozuordnung. Adressen werden nur auf das Format geprüft. Merkzettel und Warenkorb gelten für die Sitzung. Abmelden leert die Sitzung. Der PHP-Entwicklungsserver kann Anfragen im Terminal anzeigen.

## Vor dem Verkauf
Die Vorschau besitzt keine Live-Funktion. Das Entfernen der lokalen Zugriffsbeschränkung allein reicht nicht für den Betrieb. Vor dem Umzug auf eine getrennte Testinstanz gehören reale Artikel- und Steuerfreigaben, Bestand und Reservierung, Kontoverifizierung, Passwortwiederherstellung, Anmeldeschutz, Admin mit MFA, Bestandskundenübernahme, Datenschutz und Rechtstexte, Stripe mit Webhooks, Rechnungen, E-Mails, Versand und Retouren in die separate Integration. Anschließend den gesamten Bestellweg erneut prüfen. Kein Zugang zur bestehenden Datenbank ist enthalten.

Der optionale Test mit Python und Playwright unter tests/checkout.py erwartet den laufenden lokalen Server auf Port 8123 und installiertes Playwright-Chromium. Er erzeugt zwei neue lokale Testkonten mit je einer Bestellung.

## Kategorien und Direktlinks
Öffne „Kategorien“, dann „Proteine“. Die obere Auswahl führt zu Produktarten. Darunter sind die einzelnen Produkte direkt verlinkt. Auf dem Smartphone öffnet das Menüsymbol dieselbe Auswahl.

- /kategorie/proteine/whey-protein zeigt fünf Whey-Produkte. Isolate und Clear Isolate haben eigene Übersichten.
- /produkt/np-whey-protein-concentrate öffnet die NP-Familie.
- /produkt/np-whey-protein-concentrate/hazelnut-2000 öffnet die Sorte mit 2 kg.
- app/catalog/navigation.php verwaltet die Zuordnung. data/catalog/slugs.php enthält die festen URL-Namen. Bei neuen Artikeln dort auch die ID ergänzen und tests/catalog.php ausführen.
- Die Kurznamen für die 74 Produktarten sind redaktionelle Zuordnungen anhand der vorhandenen Katalogbezeichnungen. Die Quelldaten sind unverändert. Die Anzeige ordnet vier Riegel aus der bisherigen Kategorie Proteine unter Protein Food ein. Bitte die Zuordnung vor Veröffentlichung fachlich prüfen.
- Der lokale PHP-Server löst die Pfade über public/index.php auf. Für Apache liegt eine Rewrite-Regel in public/.htaccess bei. Eine Installation bei einem Hoster wurde nicht geprüft.

Unter /supplements steht ein durchsuchbares Verzeichnis mit 74 Produktarten aus zehn Hauptkategorien bereit. In data/catalog/collections.php sind weitere Gruppen samt Artikel-IDs definiert. Ein Produkt kann mehreren passenden Gruppen zugeordnet sein. Die 157 Hauptartikel und Produktfamilien außerhalb von Bekleidung und Zubehör sind alle mindestens einmal enthalten. Der Test in tests/catalog.php prüft die Vollständigkeit mit den zugehörigen Varianten. Diese Zuordnungen sind Navigationsvorschläge auf Basis der bestehenden Titel. Sie stellen keine Prüfung der Inhaltsstoffe dar.

## Bewegung
Auf der Startseite die Kampagne wechseln und zu den Kategorien scrollen. Die Schrift erscheint versetzt, die Kacheln beim ersten Scrollen. Im Produkt bleiben Menge und Scrollposition beim Wechsel der Variante erhalten. Zurück und Vorwärts im Browser wechseln die Variante mit. Die Einstellung „Bewegung reduzieren“ des Geräts schaltet die Effekte ab. Gestaltung und Bewegungsabläufe stehen in public/assets/styles/shop.css und public/assets/scripts/shop.js.

## Lokale Simulation ohne Zahlungsdienst
Die Kasse führt über die Betragsprüfung zur Bestätigung in views/checkout/payment.php. Erst der Klick auf „Testzahlung bestätigen“ speichert eine Testbestellung mit dem Status simulated. Die Bestätigung zeigt die beim Abschluss gespeicherten Beträge und ist im eigenen Konto unter „Meine Testbestellungen“ abrufbar. Ältere Testbestellungen ohne diesen Status erhalten keine Zahlungsbestätigung. Im Simulationsmodus gibt es keine Verbindung zu Stripe. Die Bestellnachricht liegt im lokalen Postausgang. Es gibt keine steuerliche Rechnung und keine Lieferung.

## Studiofotos
Die 64 Premium-Motive stammen aus assets/products/studio/studio-premium-*.webp der NP-Vorschau. Der Katalog ordnet sie über den Dateinamen der jeweiligen Verpackung zu. Auf der Produktseite öffnet ein Klick auf das Foto die Originalverpackung. Weitere Marken und Artikel ohne passendes Studiomotiv behalten ihre bisherigen Bilder.

## Stripe im lokalen Testmodus

Der Standardablauf ist die lokale Simulation. Sie ist im Rundgang zu sehen. Für Stripe Checkout enthält app/payments/stripe.php einen zweiten, getrennten Ablauf. Der Shop läuft nur auf dem lokalen Rechner. PHP benötigt OpenSSL, einen gültigen Zertifikatsspeicher und allow_url_fopen für die Stripe-API.

1. Im Stripe-Testkonto die Stripe CLI anmelden. In einem separaten Terminal die Weiterleitung starten.

       stripe listen --events checkout.session.completed,checkout.session.async_payment_succeeded,checkout.session.expired --forward-to http://127.0.0.1:8123/stripe-webhook

2. Im Prozess des PHP-Servers die Umgebungsvariablen NP_PAYMENT=stripe-test und NP_ORIGIN=http://127.0.0.1:8123 setzen. NP_STRIPE_KEY aus dem Stripe-Testkonto und NP_STRIPE_WEBHOOK aus dem laufenden Listener über die lokale Geheimnisverwaltung laden. Keine Schlüssel in das Projekt oder den Chat schreiben. Live-Schlüssel werden abgewiesen.
3. PHP neu starten und das Fenster unter http://127.0.0.1:8123 öffnen. Nur fiktive Daten verwenden. Nach „Weiter zu Stripe“ Abbruch, erneutes Öffnen und eine erfolgreiche Testzahlung prüfen. Im Listener die Antwort 204 prüfen. Ein erneuter Aufruf darf keine zweite Bestellung anlegen.
4. Über das Konto die Bestätigung erneut aufrufen. Bei ausstehender Zahlung die Statusseite aktualisieren. Die Rückkehr-URL allein erzeugt keine Bestellung. Die Bestätigung erfordert eine verifizierte Stripe-API-Antwort oder einen signierten Webhook.
5. Mit php tests/stripe.php die lokalen Prüfungen ohne Netzwerk ausführen. tests/checkout.py prüft den vollständigen Simulationsablauf bei abgeschaltetem Stripe-Modus.

## Stand vom 17.12.2026
Die Startseite übernimmt die Bereiche der bisherigen NP-Seite mit sechs Kampagnen und Originalfotos. Kundenbewertungen ohne verifizierte Daten werden nicht angezeigt. Der lokale Test umfasste 388 Routen, Desktop und Mobilbreite, Merkzettel, Varianten, Warenkorb, Registrierung, Testkauf, Bestellhistorie und die Trennung zweier Konten. Die Stripe-Prüfungen liefen mit nachgebildeten Antworten einschließlich signierter Testereignisse. Ein Test mit echten Stripe-Testzugängen und dem gehosteten Zahlungsformular steht aus.

## Übergang zum bestehenden Shop
Das bestehende Backend in ccws-hub/np-nutrition-shop besitzt eigene Konten, Bestellnummern, Lagerreservierungen und Stripe-Routen in private/live-account-route.php und private/live-stripe-live-http.php. Die lokale SQLite-Datenbank ist davon getrennt. Das Archiv ist kein Ersatz für das Serververzeichnis. Für den Produktivbetrieb muss die Oberfläche an die Konten und den freigegebenen Katalog dieses Backends angebunden werden. Die lokalen Testbestellungen dürfen nicht als echte Bestellungen übernommen werden. Vor Veröffentlichung auf einer separaten Testinstanz auch Lagerabzug, Abbruch, Rückerstattung, Passwort-Reset, Mails, Rechnung, Versand und die Freigaben aus dem Abschnitt „Vor dem Verkauf“ prüfen.
