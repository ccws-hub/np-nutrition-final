"""Loopback-only test with a temporary certificate. No external recipients."""
from pathlib import Path
import tempfile,subprocess,threading,socket,ssl,smtplib,sqlite3,sys,time
from email.parser import BytesParser
from email.policy import default
sys.path.insert(0,str(Path(__file__).resolve().parents[1]/'tools'))
from delivery import send_pending
messages=[]
def receive():
    sock,_=listener.accept()
    with tls.wrap_socket(sock,server_side=True) as conn:
        conn.settimeout(8)
        f=conn.makefile('rb')
        conn.sendall(b'220 localhost test\r\n')
        while True:
            cmd=f.readline().split(b' ')[0].strip().upper()
            if cmd==b'EHLO': reply=b'250-localhost\r\n250 AUTH PLAIN'
            elif cmd==b'AUTH': reply=b'235 OK'
            elif cmd in (b'MAIL',b'RCPT'): reply=b'250 OK'
            elif cmd==b'DATA':
                conn.sendall(b'354 Send\r\n')
                lines=[]
                while (line:=f.readline())!=b'.\r\n':
                    assert line
                    lines.append(line)
                messages.append(BytesParser(policy=default).parsebytes(b''.join(lines)))
                reply=b'250 Accepted'
            elif cmd==b'QUIT':
                conn.sendall(b'221 Bye\r\n')
                return
            else: raise AssertionError('Unexpected command')
            conn.sendall(reply+b'\r\n')
with tempfile.TemporaryDirectory() as tmp, socket.socket() as listener:
    cert=tmp+'/test.pem';key=tmp+'/test.key'
    subprocess.run(['openssl','req','-x509','-newkey','rsa:2048','-nodes','-days','1','-subj','/CN=localhost','-addext','subjectAltName=IP:127.0.0.1','-keyout',key,'-out',cert],check=True,capture_output=True)
    tls=ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
    tls.load_cert_chain(cert,key)
    listener.bind(('127.0.0.1',0));listener.listen(1);listener.settimeout(10)
    worker=threading.Thread(target=receive,daemon=True);worker.start()
    db=sqlite3.connect(':memory:')
    db.executescript("""CREATE TABLE outbox(id INTEGER PRIMARY KEY, uid INTEGER, kind TEXT, subject TEXT, body TEXT, created INTEGER, delivered INTEGER);
    CREATE TABLE users(id INTEGER, email TEXT);
    INSERT INTO users VALUES(1,'alex@example.invalid');""")
    for kind in ('verify','order','reset'):
        db.execute("INSERT INTO outbox(uid,kind,subject,body,created) VALUES(1,?,?,?,?)",(kind,'NP · '+kind,'Prüfung · 74,70 €',int(time.time())))
    db.commit()
    with smtplib.SMTP_SSL('127.0.0.1',listener.getsockname()[1],local_hostname='localhost',context=ssl.create_default_context(cafile=cert),timeout=10) as smtp:
        smtp.login('test','fixture')
        for n in (3,0):
            assert send_pending(db,smtp,'shop@example.invalid','alex@example.invalid')==n
    worker.join(5)
    assert [str(m['Subject']) for m in messages]==['NP · '+k for k in ('verify','order','reset')]
    assert all(m.get_content().strip()=='Prüfung · 74,70 €' for m in messages)
print('SMTP loopback with TLS OK')
