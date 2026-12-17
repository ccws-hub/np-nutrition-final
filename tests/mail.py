from pathlib import Path
import sqlite3, sys, time
sys.path.insert(0,str(Path(__file__).resolve().parents[1]/'tools'))
from delivery import send_pending
db=sqlite3.connect(':memory:')
db.executescript("""CREATE TABLE outbox(id INTEGER PRIMARY KEY, uid INTEGER, kind TEXT, subject TEXT, body TEXT, created INTEGER, delivered INTEGER);
CREATE TABLE users(id INTEGER, email TEXT);
INSERT INTO users VALUES(1,'alex@example.invalid'),(2,'other@example.invalid');""")
for uid,kind,age in [(1,'order',4000),(1,'verify',0),(1,'reset',1000),(2,'order',0)]:
    db.execute("INSERT INTO outbox(uid,kind,subject,body,created) VALUES(?,?,?,?,?)",(uid,kind,'Test · '+kind,'Beispiel',int(time.time())-age))
db.commit()
class Capture:
    def send_message(self,msg):
        assert msg['To']=='alex@example.invalid'
        assert msg.get_content().strip()=='Beispiel'
        assert msg['Subject'] in ('Test · order','Test · verify')
for expected in (2,0):
    assert send_pending(db,Capture(),'shop@example.invalid','alex@example.invalid')==expected
print('Mail fixtures OK')
