# Kundenkonto und Testnachrichten

Die Vorschau verwendet eigene Konten. Nur fiktive Adressen und Testpasswörter benutzen. Der Zugriff auf den lokalen Rechner und den Projektordner erlaubt das Lesen aller Testnachrichten. Das ist keine Prüfung des Besitzes eines externen Postfachs.

## Testablauf

1. Im Shop ein Konto erstellen. Im Projektordner mail.command öffnen oder im Terminal `php tools/mail.php` ausführen.
2. Den Code aus der neuesten Nachricht für die richtige Adresse im gleichen Browser eingeben. Er gilt einmalig für 15 Minuten. Nach fünf Fehlversuchen ist er gesperrt. Nach 60 Sekunden kann ein neuer Code erstellt werden.
3. Die Testbestellung abschließen. Beim Speichern entsteht genau eine Bestellnachricht. Das lokale Postfach erneut öffnen. Die Bestellübersicht enthält die Produktnamen und Kosten. Der PDF-Beleg ist im eigenen Konto und auf der Bestätigungsseite verfügbar.
4. Zum Passwortwechsel abmelden, „Passwort vergessen?“ öffnen und einen neuen Code anfordern. Nach dem Zurücksetzen erneut anmelden. Andere Browser müssen sich bei ihrer nächsten Anfrage ebenfalls neu anmelden.

## Optionaler externer Testversand

Im Lieferzustand verlässt keine Nachricht den Rechner. Für einen separat autorisierten Test mit genau einem eigenen Testpostfach nutzt tools/delivery.py Python 3 und SMTP über TLS auf Port 465. Es gibt keinen automatischen Hintergrunddienst. Zugangsdaten ausschließlich lokal als Umgebungsvariablen setzen, nie im Archiv oder Chat.

- NP_SMTP_HOST, NP_SMTP_USER und NP_SMTP_PASSWORD für den Testserver
- NP_SMTP_FROM als Absenderadresse
- NP_SMTP_RECIPIENT als exakt übereinstimmende Adresse des eigenen Testkontos
- NP_SEND_TEST_MAIL auf yes für die ausdrückliche Aktivierung

Vor dem Aufruf von `python3 tools/delivery.py` den lokalen Postausgang prüfen. Das Werkzeug übergibt alle noch offenen Bestellnachrichten und noch gültigen Codes für die konfigurierte Adresse. Bei unklarer Übertragung werden Nachrichten nicht automatisch wiederholt. Bei Bedarf einen neuen Code anfordern. Für die Produktion fehlen ein geschützter Maildienst mit Zustellüberwachung und der Anschluss an die bestehenden Kundendaten.

## Prüfungen

Im Projektordner `php tests/accounts.php` und `python3 -B tests/mail.py` ausführen. Die Tests senden keine E-Mails. Bei laufendem Shop und installiertem Playwright mit Chromium prüft `python3 tests/checkout.py` den Ablauf auf zwei Bildschirmbreiten. Dabei werden zwei lokale Konten angelegt und vier Teststücke Hazelnut abgebucht. Der Test setzt den unveränderten Preis und ausreichenden lokalen Bestand voraus.
