<footer class="npFooter" aria-label="Fußzeile">
<div class="npFooterLead"><div class="wrap npFooterLeadInner">
<div><small>NP NUTRITION</small><h2>Dein nächstes Training wartet.</h2><p>Entdecke unsere Sporternährung und behalte deine Bestellungen im Blick.</p></div>
<div class="npFooterLeadActions"><a class="npFooterCta" href="/?p=shop">Zum Sortiment <?=icon('arrow')?></a><a href="/?p=account">Mein Konto <?=icon('arrow')?></a></div>
</div></div>
<div class="wrap">
<div class="npFooterGrid">
<section aria-labelledby="footer-service"><h3 id="footer-service">Kundenservice</h3><a href="/?p=account">Mein Konto</a><a href="/?p=help">Versand &amp; Lieferung</a><a href="/?p=legal&amp;doc=withdrawal">Widerruf &amp; Rücksendung</a><a href="/?p=saved">Merkzettel</a><a href="/?p=cart">Warenkorb</a></section>
<section aria-labelledby="footer-company"><h3 id="footer-company">Unternehmen</h3><a href="https://npnutritionme.com/">NP Nutrition</a><a href="/?p=legal&amp;doc=imprint">Impressum</a><a href="/?p=legal&amp;doc=terms">AGB</a><a href="/?p=legal&amp;doc=privacy">Datenschutz</a><a href="/?p=legal&amp;doc=withdrawal">Widerrufsbelehrung</a></section>
<section aria-labelledby="footer-categories"><h3 id="footer-categories">Kategorien</h3><a href="/?p=shop">Alle Produkte</a><?php foreach($cats as $k=>$label):?><a href="<?=h(categoryUrl($k))?>"><?=h($label)?></a><?php endforeach?><a href="/supplements">Supplements A–Z</a></section>
<section aria-labelledby="footer-products"><h3 id="footer-products">Produkte</h3><a href="/?p=shop&amp;premium=1">NP Premium</a><?php foreach(['premium-whey'=>'Whey Protein','premium-isolate'=>'Whey Isolate','premium-clear'=>'Clear Isolate','premium-eaa'=>'EAA','premium-creatine-natural-500'=>'Kreatin Monohydrat','premium-glutamine-natural-500'=>'L-Glutamin','premium-citrulline-natural-500'=>'L-Citrullin','premium-oats'=>'Protein Oats','premium-magnesium-natural-500'=>'Magnesium'] as $key=>$label):if(isset($items[$key])):?><a href="<?=h(productUrl($key))?>"><?=h($label)?></a><?php endif;endforeach?></section>
</div>
<div class="npFooterCommerce">
<section><h3>Zahlungsarten</h3><div class="npFooterBadges"><span class="npFooterBadge"><svg aria-hidden="true" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 9h18M6 15h4"/></svg>Kartenzahlung · Stripe-Test</span></div></section>
<section><h3>Versand</h3><div class="npFooterBadges"><span class="npFooterBadge"><?=icon('truck')?> Deutschland</span><span>Versandkostenfrei ab <?=h(eur($config['free_from']))?></span></div></section>
<section><h3>Region &amp; Sprache</h3><span>Deutschland · Deutsch · EUR</span></section>
</div>
<div class="npFooterBottom"><a class="logo" href="/" aria-label="NP Nutrition Startseite"><img src="/assets/brand/logo-white.png" alt="NP Nutrition" loading="lazy"></a><div><span>© <?=date('Y')?> NP Nutrition</span><span>Geschützter Testbetrieb</span></div><span>Made by Cloud Creative Webservices</span></div>
</div></footer>
