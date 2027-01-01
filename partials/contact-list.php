<?php
// The contact details a listing's owner shared with the one member they accepted (P11).
// Expects $contact — the row of listing_contact(): email and phone, null when not shared — and $intro, the line above.
?>
<p class="listing-shared-intro"><?= e($intro) ?></p>
<ul class="listing-contact">
  <?php if ($contact['email'] ?? null): ?>
    <li><a class="listing-contact-item" href="mailto:<?= e($contact['email']) ?>"><?= icon('mail') ?> <?= e($contact['email']) ?></a></li>
  <?php endif; ?>
  <?php if ($contact['phone'] ?? null): ?>
    <li><a class="listing-contact-item" href="<?= e(tel_href($contact['phone'])) ?>"><?= icon('phone') ?> <?= e($contact['phone']) ?></a></li>
  <?php endif; ?>
</ul>
