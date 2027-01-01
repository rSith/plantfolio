<?php
// What happens to a photo sent to the AI tools (P06, P07, P08): said beside the upload, before the member decides.
// The number of days is the one clean_up_scans() (includes/ml-client.php) really uses, so the sentence cannot go out of date.
?>
<p class="photo-notice" data-photo-notice><?= icon('shield') ?> <span>Your photo is sent to Pl@ntNet, a plant recognition service, to find a match. If you don’t save the result, we delete the photo after <?= e(SCAN_KEEP_DAYS) ?> days. <a href="<?= e(url('privacy.php#others')) ?>">Privacy</a></span></p>
