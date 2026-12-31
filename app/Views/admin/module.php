<?php
$moduleIcons=['customers'=>'people','coupons'=>'ticket-perforated','payments'=>'credit-card','withdrawals'=>'cash-stack','reviews'=>'star','disputes'=>'shield-exclamation','cms'=>'file-earmark-richtext','notifications'=>'bell','activity-logs'=>'clock-history'];
$moduleIcon=$moduleIcons[$sectionKey??'']??'grid';
?>
<section class="admin-module-page admin-module-page-<?= e(preg_replace('/[^a-z0-9-]/i','',(string)($sectionKey??'module'))) ?>">
  <div class="admin-page-heading">
    <div>
      <span class="admin-module-kicker"><i class="bi bi-<?= e($moduleIcon) ?>"></i> <?= e(strtoupper($pageTitle)) ?></span>
      <h1><?= e($pageTitle) ?></h1>
      <p><?= e($description) ?></p>
    </div>
    <?php if($rows): ?><span class="admin-module-count"><i class="bi bi-collection"></i> <?= count($rows) ?> <?= $sectionKey==='customers'?'accounts':'records' ?></span><?php endif; ?>
  </div>
  <div class="admin-card admin-module-card">
    <?php if($rows): ?>
      <div class="table-responsive">
        <table class="table align-middle mb-0 admin-module-table">
          <thead><tr><?php foreach($columns as $column): ?><th><?= e($column) ?></th><?php endforeach; ?></tr></thead>
          <tbody>
            <?php foreach($rows as $row): ?>
              <tr>
                <?php foreach($row as $index=>$value): ?>
                  <td>
                    <?php if(($sectionKey??'')==='customers' && $index===0): ?>
                      <span class="admin-customer-name"><span class="admin-customer-avatar"><?= e(mb_substr(trim((string)$value),0,1,'UTF-8')?:'C') ?></span><strong><?= e($value?:'Unknown customer') ?></strong></span>
                    <?php elseif(($sectionKey??'')==='customers' && $index===3): ?>
                      <?php $customerStatus=strtolower((string)$value); ?><span class="admin-module-status status-<?= e(preg_replace('/[^a-z0-9_-]/i','',$customerStatus)) ?>"><i class="bi bi-circle-fill"></i><?= e(ucfirst($customerStatus)) ?></span>
                    <?php elseif(($sectionKey??'')==='customers' && $index===4 && $value!==''): ?>
                      <time class="admin-module-date" datetime="<?= e($value) ?>"><?= e(date('M j, Y · g:i A',strtotime((string)$value))) ?></time>
                    <?php else: ?>
                      <?= e($value===null||$value===''?'—':$value) ?>
                    <?php endif; ?>
                  </td>
                <?php endforeach; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="admin-module-empty mb-0"><?= e($emptyMessage??('No '.strtolower($pageTitle).' to show yet.')) ?></p>
    <?php endif; ?>
  </div>
</section>
