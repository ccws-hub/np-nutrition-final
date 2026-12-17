"""One-shot SMTP test worker. Only mail addressed to a configured test mailbox is eligible."""
from email.message import EmailMessage
from email.utils import formatdate
from pathlib import Path
import os, re, smtplib, ssl, sqlite3, time

DB = Path(__file__).resolve().parents[1] / 'storage' / 'preview.sqlite'

def send_pending(db, smtp, sender, recipient):
    for address in (sender, recipient):
        if not re.fullmatch(r"[a-zA-Z0-9._+-]+@[a-zA-Z0-9.-]+", address):
            raise ValueError('Check mailbox settings')
    count = 0
    while True:
        with db:
            db.execute("BEGIN IMMEDIATE")
            row = db.execute("""SELECT o.id, o.subject, o.body, o.created FROM outbox o
                JOIN users u ON u.id=o.uid WHERE u.email=? AND o.delivered IS NULL
                AND (o.kind='order' OR o.created>?) ORDER BY o.id LIMIT 1""",
                (recipient.lower(), int(time.time()) - 900)).fetchone()
            if not row:
                return count
            key, subject, body, created = row
            msg = EmailMessage()
            msg['From'], msg['To'], msg['Subject'] = sender, recipient, subject
            msg['Date'] = formatdate(created)
            msg['Message-ID'] = f"<np-test-{created}-{key}@{sender.split('@')[1]}>"
            msg.set_content(body, cte='quoted-printable')
            # Prevent duplicate sends if the worker stops after handing off the message.
            db.execute("UPDATE outbox SET delivered=-1 WHERE id=?", (key,))
        smtp.send_message(msg)
        with db:
            db.execute("UPDATE outbox SET delivered=? WHERE id=?", (int(time.time()), key))
        count += 1

def main():
    if (DB.parent.parent / 'config' / 'local.php').exists():
        raise SystemExit('Hosted configuration detected; use tools/mail-worker.php instead.')
    if not DB.exists() or os.getenv('NP_SEND_TEST_MAIL') != 'yes':
        raise SystemExit('Testversand aus oder Datenbank fehlt.')
    settings = [os.getenv('NP_SMTP_'+k) for k in ('HOST','USER','PASSWORD','FROM','RECIPIENT')]
    if not all(settings):
        raise SystemExit('SMTP-Einstellungen fehlen.')
    host, user, password, sender, recipient = settings
    try:
        with sqlite3.connect(DB) as db, smtplib.SMTP_SSL(host, 465, timeout=15, context=ssl.create_default_context()) as server:
            server.login(user, password)
            print('Testnachrichten übergeben:', send_pending(db, server, sender, recipient))
    except (OSError, sqlite3.Error, ValueError, smtplib.SMTPException):
        raise SystemExit('Versand nicht bestätigt. Postfach und SMTP-Einstellungen prüfen.')
if __name__ == '__main__':
    main()
