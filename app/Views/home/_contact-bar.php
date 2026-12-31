<?php
$contactEmail=trim(setting('site_email'));
$contactMobile=trim(setting('site_mobile'));
$socialLinks=[
    ['key'=>'social_facebook','label'=>'Facebook','icon'=>'facebook'],
    ['key'=>'social_instagram','label'=>'Instagram','icon'=>'instagram'],
    ['key'=>'social_youtube','label'=>'YouTube','icon'=>'youtube'],
    ['key'=>'social_whatsapp','label'=>'WhatsApp','icon'=>'whatsapp'],
    ['key'=>'social_tiktok','label'=>'TikTok','icon'=>'tiktok'],
    ['key'=>'social_x','label'=>'X','icon'=>'twitter-x'],
    ['key'=>'social_linkedin','label'=>'LinkedIn','icon'=>'linkedin'],
];
$configuredSocialLinks=[];
foreach($socialLinks as $social){
    $social['url']=trim(setting($social['key']));
    if($social['url']!==''){$configuredSocialLinks[]=$social;}
}
?>
<?php if($contactEmail!=='' || $contactMobile!=='' || $configuredSocialLinks): ?>
<div class="store-announcement">
  <div class="store-announcement-inner">
    <div class="store-contact-links">
      <?php if($contactEmail!==''): ?><a href="mailto:<?= e($contactEmail) ?>" aria-label="Email us at <?= e($contactEmail) ?>" title="<?= e($contactEmail) ?>"><i class="bi bi-envelope"></i><span><?= e($contactEmail) ?></span></a><?php endif; ?>
      <?php if($contactMobile!==''): ?><a href="tel:<?= e(preg_replace('/[^0-9+]/','',$contactMobile)) ?>" aria-label="Call us at <?= e($contactMobile) ?>" title="<?= e($contactMobile) ?>"><i class="bi bi-telephone"></i><span><?= e($contactMobile) ?></span></a><?php endif; ?>
    </div>
    <nav class="store-social-links" aria-label="Social media">
      <?php foreach($configuredSocialLinks as $social): ?>
        <a href="<?= e($social['url']) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e($social['label']) ?>" title="<?= e($social['label']) ?>"><i class="bi bi-<?= e($social['icon']) ?>"></i></a>
      <?php endforeach; ?>
    </nav>
  </div>
</div>
<?php endif; ?>
