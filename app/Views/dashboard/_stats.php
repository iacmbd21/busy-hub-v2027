<div class="row g-3 mb-4">
<?php foreach($items as $item): ?><div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-icon"><i class="bi bi-<?= e($item[2]) ?>"></i></div><div><small><?= e($item[0]) ?></small><h3><?= e($item[1]) ?></h3></div></div></div><?php endforeach; ?>
</div>
