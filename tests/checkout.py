from playwright.sync_api import sync_playwright
import time,os,sqlite3,re
from pathlib import Path
def message(email,kind):
 with sqlite3.connect('storage/preview.sqlite') as db:
  rows=db.execute('SELECT body FROM outbox JOIN users ON users.id=outbox.uid WHERE users.email=? AND kind=?',(email,kind)).fetchall()
  assert len(rows)==1
  return rows[0][0]
def code(email,kind):
 return re.search(r'[0-9]{8}',message(email,kind))[0]
with sync_playwright() as s:
 b=s.chromium.launch()
 previous=None
 for w,h in [(1440,940),(390,844)]:
  p=b.new_page(viewport={'width':w,'height':h},reduced_motion='reduce')
  p.set_default_timeout(3200)
  p.on('pageerror',lambda e: print('ERROR',e))
  p.on('response',lambda r:print('BAD',r.status,r.url) if r.status>=400 else None)
  def shot(name):
   p.wait_for_timeout(240)
   assert p.evaluate('document.documentElement.scrollWidth<=innerWidth'),name
  url='http://127.0.0.1:8123/'
  p.goto(url);shot('home')
  p.click('#next');assert p.locator('.active h1').inner_text()=='Cherry'
  p.click('#prev');p.click('.active .btn');shot('detail')
  p.locator('.options a').nth(1).click();p.wait_for_url('**hazelnut*');assert 'hazelnut' in p.url
  p.click('.large .fav button');p.click('.buy button');p.click('button[aria-label=Mehr]');shot('cart')
  p.click('aside .btn');shot('login');p.click('main .link');shot('register')
  email='alex'+str(w)+str(time.time_ns())[-5:]+'@example.invalid';passwd=os.urandom(14).hex()
  def login():
   p.fill('[name=email]',email);p.fill('[name=password]',passwd);p.click('.fields button')
  p.fill('[name=name]','Alex');login();shot('verify')
  p.fill('[name=code]',code(email,'verify'));p.click('.fields button');shot('checkout')
  for key,val in zip(['street','zip','city'],['Teststraße 1','50667','Köln']):p.fill('[name='+key+']',val)
  p.click('aside .btn');shot('payment')
  assert '74,70' in p.inner_text('aside')
  p.click('aside .btn');p.wait_for_selector('.payMeta');shot('receipt')
  assert 'Hazelnut' in message(email,'order')
  pdf=p.locator('.pdfLink').get_attribute('href')
  doc=p.request.get(url.rstrip('/')+pdf)
  assert doc.body().startswith(b'%PDF')
  if os.getenv('NP_TEST_PDF'):Path(os.environ['NP_TEST_PDF']).write_bytes(doc.body())
  receipt=p.url
  p.reload();assert '74,70' in p.inner_text('aside')
  p.click('aside .btn');p.click('summary');shot('account')
  assert 'Hazelnut' in p.inner_text('details')
  p.locator('details .link').first.click();assert p.url==receipt
  p.click('aside .btn')
  p.click('text=Abmelden');p.click('a[aria-label="Mein Konto"]');login();assert p.locator('details').count()==1
  if previous:
   assert 'application/pdf' not in p.request.get(previous.replace('p=receipt','p=document')).headers.get('content-type','')
   p.goto(previous)
   assert p.url.endswith('p=account') and not p.locator('.payMeta').count()
  other=b.new_page()
  other.goto(url+'?p=forgot')
  other.fill('[name=email]',email);other.click('.fields button')
  other.fill('[name=code]',code(email,'reset'))
  passwd=os.urandom(16).hex()
  other.fill('[name=password]',passwd);other.click('.fields button')
  other.wait_for_url('**p=login*')
  p.goto(url+'?p=account');assert 'p=login' in p.url
  login();assert p.locator('details').count()==1
  other.close()
  previous=receipt
  p.fill('input[name=q]','Cherry');p.press('input[name=q]','Enter');shot('search')
  p.goto(url+'?p=shop');shot('shop');print(w,p.locator('article').count());p.close()
