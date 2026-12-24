<?php
// Community panel beside the sign-up and log-in forms: a real entry from a member's plant story, on the same painted
// wall as the Landing page (CORE-07, wireframe p9, element 6; redrawn in the UI upgrade, Phase 1).
// Expects $story — a row from public_story_note() (note, logged_at, nickname, plant_id, username, full_name, avatar),
// or null when no thriving public plant has a note: then only the picture shows.
// It builds trust; it carries no task, so a screen reader meets it after the form (it comes second in the HTML).
?>
<aside class="auth-panel" aria-label="From our community">
  <?php partial('window-light'); ?>
  <?php // Shown only when the panel is tall enough (Sign up); auth.css decides ?>
  <img class="auth-hanging" src="<?= e(asset_url('assets/img/plant-pothos-hanging.svg')) ?>" alt="" width="430" height="620" loading="lazy">
  <?php if ($story): ?>
    <figure class="auth-story">
      <blockquote>
        <p><?= e($story['note']) ?></p>
      </blockquote>
      <figcaption class="auth-story-member">
        <?php partial('avatar', ['member' => $story, 'size' => 'sm']); ?>
        <span>
          <strong>@<?= e($story['username']) ?></strong>
          <span class="text-small">in <?= e($story['nickname']) ?>'s story, <?= e(date('j F Y', strtotime($story['logged_at']))) ?></span>
        </span>
      </figcaption>
    </figure>
  <?php endif; ?>
  <div class="auth-plant">
    <img src="<?= e(asset_url('assets/img/plant-monstera-pot.svg')) ?>" alt="" width="900" height="1000" loading="lazy">
    <img src="<?= e(asset_url('assets/img/plant-monstera-leaves.webp')) ?>" alt="" width="1180" height="1311" loading="lazy">
  </div>
</aside>
