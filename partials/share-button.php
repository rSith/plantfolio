<?php
// Share button for a public page (listing, plant). Expects $title and $path. app.js shows it only when the browser can
// do it: the phone's own share menu, or else copying the link. No script from a social network is loaded, so nobody is
// tracked (CMIS 3124 lessons 11.04 and 12.02).
?>
<button type="button" class="btn btn-ghost btn-sm" data-share data-share-title="<?= e($title) ?> · PlantFolio" data-share-url="<?= e(url($path)) ?>" hidden>
  <?= icon('share-2') ?> <span data-share-label aria-live="polite">Share</span>
</button>
