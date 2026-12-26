<div class="table"><table><thead><tr><th>ID</th><th>Name</th><th>Service · location</th><th>Size</th><th>Source</th><th>Status</th></tr></thead><tbody>
<?php foreach ($rows as $e) { ?><tr><td><a href="/admin/enquiries/<?= e($e['id']) ?>"><b>EQ-<?= e($e['id']) ?></b></a><small><?= e(fdatetime($e['created_at'])) ?></small></td><td><?= e($e['name']) ?><small><?= e($e['mobile']) ?></small></td>
<td><?= e(implode(' · ', array_filter([$e['service'], $e['location']])) ?: '–') ?></td><td><?= e(($e['size'] ?? null) ?: '–') ?></td><td><?= e(SOURCES[$e['source']]) ?> <?= $e['estimate'] ? inrShort($e['estimate']) : '' ?></td>
<td><span class="badge s-<?= e($e['status']) ?>"><?= e(ENQUIRY_STATUS[$e['status']]) ?><?= $e['status'] === 'visit' && $e['visit_date'] ? ' ' . fdate($e['visit_date'], false) : '' ?></span></td></tr><?php } ?>
</tbody></table></div>
