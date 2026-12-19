<p><strong><?=h($company['name'])?></strong><br><?=h($company['street'])?><br><?=h($company['zip'].' '.$company['city'])?></p>
<p>Vertreten durch den Geschäftsführer <?=h($company['managing_director'])?>.</p>
<h2>Kontakt</h2>
<p>Telefon: <?=h($company['phone'])?><br>E-Mail: <a href="mailto:<?=h($company['email'])?>"><?=h($company['email'])?></a></p>
<h2>Registereintrag</h2>
<p><?=$company['register_court']!==''?h($company['register_court']).', ':''?><?=h($company['register_number'])?></p>
<?php if($company['vat_id']!==''):?><h2>Umsatzsteuer-Identifikationsnummer</h2><p>Umsatzsteuer-Identifikationsnummer nach § 27a Umsatzsteuergesetz: <?=h($company['vat_id'])?></p><?php endif?>
<h2>Streitbeilegung</h2>
<p>Wir sind nicht bereit und nicht verpflichtet, an Streitbeilegungsverfahren vor einer Verbraucherschlichtungsstelle teilzunehmen.</p>
