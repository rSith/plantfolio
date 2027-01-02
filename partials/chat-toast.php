<?php
// The short message after Ignore or Report in Messages (COM-20). It stays until it is closed. In an open conversation it
// stands above the box to write in, in the page itself, so it never covers Send; elsewhere at the bottom of the screen.
// Expects $toast (message, and id: the request that Undo brings back, or null), $undo_url and $close_url.
?>
<div class="toast-region">
  <div class="toast" role="status">
    <?= icon('check') ?>
    <span class="toast-message"><?= e($toast['message']) ?></span>
    <?php if ($toast['id'] !== null): ?>
      <form method="post" action="<?= e($undo_url) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="restore">
        <button class="toast-action" type="submit">Undo</button>
      </form>
    <?php endif; ?>
    <a class="toast-close" href="<?= e($close_url) ?>" data-toast-close aria-label="Close message"><?= icon('x') ?></a>
  </div>
</div>
