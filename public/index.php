<?php
// Landing page (P01, wireframe p8): what PlantFolio is, on one screen, and one way in, "Start your garden" (CORE-27).
// Public page. The counts, the avatar row, the collage and the tool examples are read live from the database
// (includes/garden-data.php), from public rows only: only visitors see this page.

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/mock-data.php';   // also loads garden-data.php (the queries below)

// A logged-in member does not need this page: they go to their Dashboard, as stage B will do (wireframe p8).
// To see this page as a visitor, log out first.
if ($current_user) {
    header('Location: ' . url('dashboard.php'));
    exit;
}

// "1,200+": rounded down to the hundred, so the claim stays true however many members there are.
$counts         = site_counts();
$member_count   = (int) $counts['member_count'];
$recent_members = recent_members(4);
$member_text  = $member_count >= 100
    ? number_format(intdiv($member_count, 100) * 100) . '+'
    : number_format($member_count);

// The collage previews the three core features with real public rows: a plant with its soonest reminder, the most
// liked plant and an AI result. Any piece the database cannot fill (a new site with no plants yet) is left out.
$collage_care   = public_care_sample();   // the plant and its reminder, e.g. "Water Monty today"
$featured_plant = featured_plant();
if ($collage_care) {
    $collage_due  = care_due($collage_care['next_due']);
    $collage_when = $collage_due['state'] === 'due' ? 'today' : '· ' . $collage_due['text'];
}

// One ML result of each type on a public plant: the species result feeds the collage chip, both feed the teaser.
$species_result = latest_public_prediction('species');
$disease_result = latest_public_prediction('disease');

// "Fresh on the exchange": the four newest open listings (wireframe p8, UX notes). A closed listing is never
// offered again. (The listing cards still read $mock_listings until the exchange is wired in Phase 4.)
$open_listings  = array_filter($mock_listings, fn ($listing) => $listing['status'] === 'open');
$fresh_listings = array_slice($open_listings, 0, 4);

// The stats strip under the hero: real counts, public rows only (garden-data.php site_counts()).
$stats = [
    ['icon' => 'users',     'value' => $member_text,                                   'label' => 'plant lovers'],
    ['icon' => 'sprout',    'value' => number_format($counts['public_plant_count']),   'label' => 'plants shared'],
    ['icon' => 'repeat',    'value' => number_format($counts['open_listing_count']),   'label' => 'looking for a new home'],
    ['icon' => 'book-open', 'value' => number_format($counts['story_count']),          'label' => 'moments in plant stories'],
];

// "How it works": three steps that mirror the product, add → track → swap (wireframe p8, element 4).
$steps = [
    ['icon' => 'camera',  'title' => 'Add your plants',
     'text' => 'Snap a photo and PlantFolio suggests the species and fills in its care guide.'],
    ['icon' => 'droplet', 'title' => 'Track their care',
     'text' => 'See what to water today and keep a health story for every plant.'],
    ['icon' => 'repeat',  'title' => 'Share and swap',
     'text' => 'Show off your collection and trade cuttings with people nearby.'],
];

$page_title = 'Plant care & exchange community';
$page_css   = 'landing.css';

include __DIR__ . '/../includes/header.php';
?>
<section class="hero">
  <?php // Two large outline leaves behind the hero: decoration only, so screen readers skip them ?>
  <span class="hero-leaf hero-leaf-1" aria-hidden="true"><?= icon('leaf') ?></span>
  <span class="hero-leaf hero-leaf-2" aria-hidden="true"><?= icon('leaf') ?></span>
  <div class="container hero-inner">
    <div class="hero-text">
      <p class="hero-tag"><?= icon('leaf') ?> Plant care &amp; exchange community</p>
      <h1 class="display hero-title">Where your plants tell their <em>story</em></h1>
      <p class="hero-lead">Give every plant its own profile, never miss a watering, and swap cuttings with plant lovers near you.</p>

      <div class="hero-actions">
        <a class="btn btn-primary btn-lg" href="<?= e(url('register.php')) ?>">Start your garden, it's free</a>
        <a class="btn btn-secondary btn-lg" href="<?= e(url('community.php?tab=plants')) ?>">Explore plants</a>
      </div>

      <div class="hero-proof">
        <span class="avatar-stack">
          <?php foreach ($recent_members as $member): ?>
            <?php partial('avatar', ['member' => $member, 'size' => 'sm']); ?>
          <?php endforeach; ?>
        </span>
        <p>Join <strong><?= e($member_text) ?></strong> plant lovers sharing their gardens</p>
      </div>
    </div>

    <?php // A picture made of real components. Hidden from screen readers: "How it works" says the same in words. ?>
    <div class="collage" aria-hidden="true">
      <?php if ($collage_care): ?>
        <div class="card collage-card collage-card-main">
          <div class="card-media">
            <img src="<?= e(photo_url($collage_care['photo'])) ?>" alt="">
            <?php partial('status-badge', ['status' => $collage_care['health_status']]); ?>
          </div>
          <div class="card-body">
            <p class="plant-card-name"><?= e($collage_care['nickname']) ?></p>
            <p class="scientific-name"><?= e($collage_care['scientific_name']) ?></p>
          </div>
        </div>
      <?php endif; ?>

      <?php if ($featured_plant): ?>
        <div class="card collage-card collage-card-side">
          <div class="card-media">
            <img src="<?= e(photo_url($featured_plant['photo'])) ?>" alt="">
          </div>
          <div class="collage-card-owner">
            <?php partial('avatar', ['member' => $featured_plant, 'size' => 'sm']); ?>
            <span class="collage-username">@<?= e($featured_plant['username']) ?></span>
            <span class="collage-likes"><?= icon('heart') ?> <?= e($featured_plant['like_count']) ?></span>
          </div>
        </div>
      <?php endif; ?>

      <?php if ($species_result): ?>
        <p class="collage-chip collage-chip-ai">
          <?= icon('sparkles') ?> Identified: <?= e(prediction_name($species_result)) ?> · <?= e(round($species_result['confidence'] * 100)) ?>%
        </p>
      <?php endif; ?>
      <?php if ($collage_care): ?>
        <p class="collage-chip collage-chip-care collage-chip-<?= e($collage_due['state']) ?>">
          <?= icon(task_icon($collage_care['task'])) ?> <?= e(task_label($collage_care['task'])) ?> <?= e($collage_care['nickname']) ?> <?= e($collage_when) ?>
        </p>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php // Leafy strips in the empty side margins of wide screens (landing.css): decoration only, so screen readers skip them ?>
<div class="landing-margin landing-margin-left" aria-hidden="true"></div>
<div class="landing-margin landing-margin-right" aria-hidden="true"></div>

<section class="stats" aria-label="PlantFolio in numbers">
  <ul class="container stats-list">
    <?php foreach ($stats as $stat): ?>
      <li class="stat">
        <span class="stat-icon"><?= icon($stat['icon']) ?></span>
        <span class="stat-value"><?= e($stat['value']) ?></span>
        <span class="stat-label"><?= e($stat['label']) ?></span>
      </li>
    <?php endforeach; ?>
  </ul>
</section>

<?php // The header's "How it works" link jumps here (index.php#how-it-works) ?>
<section class="landing-section how" id="how-it-works" aria-labelledby="how-title">
  <div class="container">
    <div class="section-head" data-reveal>
      <p class="label">How it works</p>
      <h2 id="how-title">Three simple habits for happier plants</h2>
    </div>
    <ol class="steps" data-reveal-group>
      <?php foreach ($steps as $number => $step): ?>
        <li class="step">
          <span class="step-icon"><?= icon($step['icon']) ?></span>
          <p class="label step-number">Step <?= e($number + 1) ?></p>
          <h3><?= e($step['title']) ?></h3>
          <p><?= e($step['text']) ?></p>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<section class="landing-section tools" aria-labelledby="tools-title">
  <div class="container">
    <div class="section-head" data-reveal>
      <p class="label"><?= icon('sparkles') ?> Smart tools</p>
      <h2 id="tools-title">A second opinion when you need one</h2>
      <p class="section-lead">Two helpers built on machine learning. They suggest, you decide: nothing is saved until you press Save,
        and when the model is not sure, it says so.</p>
    </div>
    <div class="tool-grid" data-reveal-group>
      <article class="tool-card">
        <span class="step-icon"><?= icon('sparkles') ?></span>
        <h3>Plant Identifier</h3>
        <p>Not sure what you brought home? Take a photo and get the three most likely species, each with how sure the model is.</p>
        <?php if ($species_result): ?>
          <div class="tool-example">
            <p class="tool-example-name">
              <?= e($species_result['plant_nickname']) ?> looks like a <strong><?= e(prediction_name($species_result)) ?></strong>
              <span class="scientific-name"><?= e($species_result['predicted_label']) ?></span>
            </p>
            <?php partial('confidence-meter', ['prediction' => $species_result]); ?>
          </div>
        <?php endif; ?>
        <a class="tool-link" href="<?= e(url('identify.php')) ?>">Try Plant Identifier <?= icon('arrow-right') ?></a>
      </article>

      <article class="tool-card">
        <span class="step-icon"><?= icon('activity') ?></span>
        <h3>Health Check</h3>
        <p>Spots or yellow leaves? Get the likely cause and simple care steps, then add the result to your plant's story.</p>
        <?php if ($disease_result): ?>
          <div class="tool-example">
            <p class="tool-example-name">
              <?= e($disease_result['plant_nickname']) ?> the <?= e(mb_strtolower((string) $disease_result['plant_common_name'])) ?>: <strong><?= e(prediction_name($disease_result)) ?></strong> found
            </p>
            <?php partial('confidence-meter', ['prediction' => $disease_result]); ?>
          </div>
        <?php endif; ?>
        <a class="tool-link" href="<?= e(url('health-check.php')) ?>">Try Health Check <?= icon('arrow-right') ?></a>
      </article>
    </div>
  </div>
</section>

<?php // id="fresh": the visitor header's Exchange link jumps here ?>
<section class="landing-section fresh" id="fresh" aria-labelledby="fresh-title">
  <div class="container">
    <div class="fresh-head" data-reveal>
      <div>
        <p class="label">Fresh on the exchange</p>
        <h2 id="fresh-title">Plants looking for a new home</h2>
      </div>
      <a class="tool-link" href="<?= e(url('community.php?tab=exchange')) ?>">See all <?= e($counts['open_listing_count']) ?> listings <?= icon('arrow-right') ?></a>
    </div>
    <div class="fresh-grid" data-reveal-group>
      <?php foreach ($fresh_listings as $listing): ?>
        <?php partial('listing-card', ['listing' => $listing]); ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php // The last word before the footer: one clear way in, for a visitor who has scrolled the whole page ?>
<section class="landing-cta" aria-labelledby="cta-title">
  <div class="container">
    <div class="cta-panel" data-reveal>
      <span class="cta-leaf" aria-hidden="true"><?= icon('sprout') ?></span>
      <h2 id="cta-title">Every plant has a story. Start writing yours.</h2>
      <p>It's free and takes a minute. Add your first plant from a photo, and PlantFolio helps with the rest.</p>
      <div class="cta-actions">
        <a class="btn btn-light btn-lg" href="<?= e(url('register.php')) ?>">Start your garden</a>
        <a class="cta-link" href="<?= e(url('community.php?tab=exchange')) ?>">Browse the exchange <?= icon('arrow-right') ?></a>
      </div>
    </div>
  </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
