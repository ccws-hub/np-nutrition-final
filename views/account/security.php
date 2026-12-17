<?php $next=($_GET['next']??'')==='checkout'?'&amp;next=checkout':'';?>
<small>Mein Konto</small><h1><?=h($pages[$page])?></h1>
<?php if($page==='forgot'):?>
<p>Gib die E-Mail-Adresse deines Testkontos ein.</p>
<form method="post" class="fields"><?php form('forgot')?><label>E-Mail-Adresse<input type="email" name="email" required autocomplete="email"></label><button class="btn">Code anfordern</button></form>
<?php else:?>
<p><?=$page==='verify'?'Bestätige deine E-Mail-Adresse, um fortzufahren.':'Wenn ein Konto zu deiner Adresse existiert, wurde ein Code erstellt.'?></p>
<?php if(defined('NP_HOSTED_PREVIEW')):?>
<?php if(smtpReady()):?><p class="muted">Der achtstellige Bestätigungscode wird an die E-Mail-Adresse deines Testkontos gesendet und ist 15 Minuten gültig. Prüfe auch den Spam-Ordner.</p>
<?php else:?><p class="muted">Der E-Mail-Versand ist noch nicht eingerichtet. Der Betreiber kann den Testcode im privaten Postausgang abrufen. Der Code gilt 15 Minuten.</p><?php endif?>
<?php else:?><p class="muted">Öffne im Projektordner <b>mail.command</b>. Der achtstellige Code gilt 15 Minuten.</p><?php endif?>
<form method="post" class="fields"><?php form($page)?>
<label>Bestätigungscode<input name="code" inputmode="numeric" pattern="[0-9]{8}" maxlength="8" autocomplete="one-time-code" required></label>
<?php if($page==='reset'):?><label>Neues Passwort<input name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required></label><?php endif?>
<button class="btn"><?=$page==='reset'?'Passwort speichern':'E-Mail bestätigen'?> <?=icon('arrow')?></button></form>
<?php if($page==='verify'):?><form method="post"><?php form('resend')?><button class="payLink">Code erneut anfordern</button></form><p class="muted">Ein neuer Code ist nach 60 Sekunden möglich.</p>
<?php else:?><a class="payLink" href="/?p=forgot<?=$next?>">Neuen Code anfordern</a><?php endif?>
<?php endif?><a class="payLink" href="/?p=login<?=$next?>">Zur Anmeldung</a>
