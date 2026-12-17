from playwright.sync_api import sync_playwright
import json
with sync_playwright() as s:
 b=s.chromium.launch()
 for w,h in [(1440,940),(390,844)]:
  p=b.new_page(viewport={'width':w,'height':h},reduced_motion='reduce')
  p.set_default_timeout(3400)
  p.on('pageerror',lambda e: print('ERROR',e))
  p.on('response',lambda r:print('BAD',r.status,r.url) if r.status>=400 else None)
  def shot(name):
   p.wait_for_timeout(340)
   assert p.evaluate('document.documentElement.scrollWidth<=innerWidth'),name
  url='http://127.0.0.1:8123/'
  p.goto(url);p.click('#all' if w>800 else '#menu')
  if w<800:p.click('[data-panel="protein"]')
  shot('menu')
  p.click('.types a[href$="whey-protein"]');shot('wheylist')
  print(p.title(),p.locator('article').count())
  assert p.locator('article').count()==5
  p.locator('article a').first.click();shot('wheydetail')
  p.click('.options a:has-text("Hazelnut")');p.wait_for_url('**hazelnut*');p.click('.options a:has-text("2000 g")');p.wait_for_url('**hazelnut-2000');assert p.url.endswith('hazelnut-2000')
  p.reload();assert p.locator('.chosen').all_text_contents()==['Hazelnut','2000 g']
  shot('hazel')
  p.click('.crumb a:has-text("Whey Protein")');p.select_option('select','name');p.wait_for_timeout(400);assert p.locator('article').count()==5
  print('passed',w)
