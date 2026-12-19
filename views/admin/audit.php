<h2>Änderungsprotokoll</h2><p class="muted">Die letzten 200 Admin-Aktionen (Zeiten in UTC). Passwörter, Codes und Schlüssel werden nie protokolliert.</p>
<?php $entries=auditEntries(200);if(!$entries):?><p>Noch keine Einträge.</p><?php else:?>
<div class="tableWrap" style="overflow-x:auto"><table><thead><tr><th>Zeit</th><th>Aktion</th><th>Objekt</th><th>Details</th></tr></thead><tbody>
<?php foreach($entries as $entry):?><tr><td><?=h($entry['at'])?></td><td><?=h($entry['action'])?></td><td><?=h($entry['target'])?></td><td><?=h($entry['detail'])?></td></tr><?php endforeach?>
</tbody></table></div><?php endif?>
