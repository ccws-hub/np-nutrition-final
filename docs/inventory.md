# Lager und Testbestellungen

1. Im Projektordner start.command öffnen und im Browser die lokale Startseite aufrufen.
2. admin.command einmal öffnen. Das zufällige Passwort im Passwortmanager speichern. Im Shopordner liegt nur ein Passwort-Hash. Zum Zurücksetzen im Projektordner `php tools/admin.php --reset` ausführen.
3. [Verwaltung](http://127.0.0.1:8123/?p=admin) öffnen. Der Zugang endet nach 30 Minuten. Für die Kundensicht ein privates Browserfenster verwenden.
4. Eine Sorte suchen, Preis in Euro und Gesamtmenge ändern und in derselben Zeile speichern. Bei einer zwischenzeitlichen Änderung die Zeile neu laden. Als Gesamtmenge mindestens die bereits reservierte Stückzahl eingeben.
5. Als Kunde eine Testbestellung tätigen. Unter Bestellungen im Admin-Bereich die Bestellung als gepackt markieren und den Versand simulieren. Der neue Status erscheint im Kundenkonto. Keine echten Versandaufträge, Rechnungen oder Nachrichten.

## Daten und Grenzen

Die lokale Datenbank storage/preview.sqlite entsteht beim ersten Aufruf. Es werden 25 Teststücke je Artikel mit positivem Entwurfspreis und null bei fehlendem Preis angelegt. Diese Zahlen sind keine Istbestände. Die Datenbank ist danach für Preise und Bestände maßgeblich. Eine ältere lokale Installation bleibt getrennt.

Die Simulation reserviert und bucht innerhalb einer Transaktion. Stripe-Testzahlungen reservieren vor dem externen Aufruf. Für den Stripe-Listener unbedingt auch checkout.session.expired abonnieren. Ein Abbruch im Browser lässt den Stripe-Link möglicherweise noch offen. Erst der verifizierte Ablauf der Sitzung gibt die Reservierung frei. Wenn beim Aufbau der Stripe-Sitzung die Verbindung abbricht, kann die Reservierung offen bleiben. Dann denselben Zahlungsversuch erneut öffnen und den Status im Testkonto prüfen. Es gibt keinen automatischen Hintergrundabgleich.

## Optionaler Import

Für einen geprüften Auszug aus np_live_products eine UTF-8-Datei mit Semikolon als Trennzeichen ohne BOM verwenden. Die Kopfzeile lautet `id;unit_gross_cents;stock_on_hand;stock_reserved`. IDs müssen exakt zum lokalen Artikel passen. Nur Stückzahlen und Centbeträge als ganze Zahlen verwenden. Keine Kundendaten.

- Nur prüfen mit `php tools/catalog-import.php stock.csv`.
- Nach lokaler Sicherung übernehmen mit `php tools/catalog-import.php stock.csv --apply`.

Die Übernahme ersetzt bei den aufgeführten Positionen Preis und lokale Menge durch den Bruttobetrag und den freien Bestand des Auszugs. Nicht aufgeführte Artikel behalten ihre Testwerte. Unbekannte oder doppelte IDs und offene lokale Reservierungen blockieren die Übernahme. Der Import ist eine Momentaufnahme. Er verbindet den Shop nicht mit der Produktionsdatenbank.

## Technische Zuständigkeiten

- app/inventory/stock.php verwaltet Reservierung, Abbuchung und die gemeinsame Speicherung der Bestellung.
- app/admin/access.php prüft die lokale Admin-Sitzung und verarbeitet Änderungen.
- views/admin/dashboard.php zeigt Lager und Testbestellungen.
- tests/inventory.php prüft den letzten Artikel, Konflikte, Freigabe und Rücknahme einer unvollständigen Bestellung. Mit PHP pcntl laufen zwei Prozesse parallel, sonst nacheinander.
