<?php
// Landing page (P01, wireframe p8): what PlantFolio is, on one screen, and one way in, "Start your garden" (CORE-27).
// Public page. The counts, the sample cards and the tool examples are read live from the database
// (includes/garden-data.php), from public rows only: only visitors see this page.
// The hero is "the windowsill" (UI upgrade, Dec 2026): its wall follows the time of day, see day_part() in helpers.php.

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/mock-data.php';   // also loads garden-data.php (the queries below)

// A logged-in member does not need this page: they go to their Dashboard, as stage B will do (wireframe p8).
// To see this page as a visitor, log out first.
if ($current_user) {
    header('Location: ' . url('dashboard.php'));
    exit;
}

// The sentence under the hero: real counts, public rows only.
$counts = array_map('intval', site_counts());

// The sample cards: a public plant that is doing well, and the most liked other one. The AI's answer and the next care
// task belong to the first plant; either is left out when the database has nothing true to show.
$sample_plant   = public_care_sample();
$featured_plant = featured_plant((int) ($sample_plant['id'] ?? 0));
$sample_species = $sample_plant ? latest_public_prediction('species', (int) $sample_plant['id']) : null;
$sample_due     = $sample_plant ? care_due($sample_plant['next_due']) : null;
if ($sample_due && $sample_due['state'] === 'overdue') {
    $sample_due = null;   // a forgotten watering is its owner's business, not an advertisement
}

// One ML result of each type on a public plant, for the Smart tools section.
$species_result = latest_public_prediction('species');
$disease_result = latest_public_diagnosis();

// "Plants looking for a new home": the four newest open listings (wireframe p8, UX notes). A closed listing is never
// offered again.
$open_listings  = array_filter($mock_listings, fn ($listing) => $listing['status'] === 'open');
$fresh_listings = array_slice($open_listings, 0, 4);

// "How it works": three steps that mirror the product, add → track → swap (wireframe p8, element 4).
$steps = [
    ['title' => 'Add your plants',
     'text' => 'Take a photo and PlantFolio suggests the species and fills in its care guide.'],
    ['title' => 'Track their care',
     'text' => 'See what to water today and keep a health story for every plant.'],
    ['title' => 'Share and swap',
     'text' => 'Show your collection and trade cuttings with people nearby.'],
];

// The three labels on the hero's plant. The key names the CSS class that places the label.
$tags = [
    'light'  => ['title' => 'Light',  'text' => 'A care guide for each species'],
    'health' => ['title' => 'Health', 'text' => 'Check a leaf from one photo'],
    'water'  => ['title' => 'Water',  'text' => 'A reminder on the day it\'s due'],
];

$page_title = 'Plant care & exchange community';
$structured = ['@type' => 'WebSite', 'name' => 'PlantFolio', 'url' => url(),
               'description' => 'A community for plant lovers: plant profiles, care reminders and plant swaps.'];
$page_css   = 'landing.css';
$page_js    = 'landing.js';   // the Pause motion button

include __DIR__ . '/../includes/header.php';
?>
<section class="hero">
  <?php partial('window-light'); ?>
  <div class="container hero-inner">
    <div class="hero-text">
      <h1 class="hero-title">Where your plants tell their story</h1>
      <p class="hero-lead">Give every plant its own profile, never miss a watering, and swap cuttings with plant lovers near you.</p>
      <div class="hero-actions">
        <a class="btn btn-primary btn-lg" href="<?= e(url('register.php')) ?>">Start your garden, it's free</a>
        <a class="hero-link" href="<?= e(url('community.php?tab=plants')) ?>">Explore plants</a>
      </div>
    </div>

    <div class="hero-stage">
      <?php // The plant is decoration (alt=""): the labels on it are real text. The leaves and their
            // shadow are ready-made pictures: as one big SVG with a live blur they kept a phone busy for 2.5 seconds. ?>
      <div class="hero-plant">
        <div class="hero-shadow"><img class="hero-sway" src="<?= e(asset_url('assets/img/plant-monstera-shadow.webp')) ?>" alt="" width="403" height="448"></div>
        <img src="<?= e(asset_url('assets/img/plant-monstera-pot.svg')) ?>" alt="" width="900" height="1000">
        <?php // srcset + sizes: the browser picks the small file for a small plant, the large one for a sharp or wide screen ?>
        <img class="hero-sway" src="<?= e(asset_url('assets/img/plant-monstera-leaves.webp')) ?>"
             srcset="<?= e(asset_url('assets/img/plant-monstera-leaves-760.webp')) ?> 760w, <?= e(asset_url('assets/img/plant-monstera-leaves.webp')) ?> 1180w"
             sizes="(min-width: 1024px) 590px, (min-width: 480px) 430px, 92vw" alt="" width="1180" height="1311" fetchpriority="high">
        <svg class="hero-lines" viewBox="0 0 900 1000" aria-hidden="true">
          <path d="M190 215L292 268M700 178L640 268M640 838L528 754" fill="none"/>
          <circle cx="292" cy="268" r="6"/><circle cx="640" cy="268" r="6"/><circle cx="528" cy="754" r="6"/>
        </svg>
      </div>
      <ul class="hero-tags">
        <?php foreach ($tags as $name => $tag): ?>
          <li class="hero-tag hero-tag-<?= e($name) ?>"><strong><?= e($tag['title']) ?></strong> <span><?= e($tag['text']) ?></span></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
  <div class="hero-sill"></div>
</section>

<section class="counts" aria-label="PlantFolio in numbers">
  <div class="container counts-inner">
    <p class="counts-text">
      <strong><?= e(count_words($counts['member_count'], 'member', 'members')) ?></strong> so far, with
      <strong><?= e(count_words($counts['public_plant_count'], 'plant', 'plants')) ?></strong> on show and
      <strong><?= e(count_words($counts['story_count'], 'entry', 'entries')) ?></strong> in their stories.
      <strong><?= e(count_words($counts['open_listing_count'], 'listing', 'listings')) ?></strong> open for a swap or a new home.
    </p>
    <?php // Shown by landing.js, only when there is motion to pause ?>
    <button type="button" class="motion-toggle" data-motion-toggle hidden>Pause motion</button>
  </div>
</section>

<?php // The header's "How it works" link jumps here (index.php#how-it-works) ?>
<section class="landing-section how" id="how-it-works" aria-labelledby="how-title">
  <div class="container how-inner">
    <?php // A picture made of real components. Hidden from screen readers: the steps say the same in words. ?>
    <?php if ($sample_plant): ?>
      <div class="collage" aria-hidden="true">
        <div class="card collage-card collage-card-main">
          <div class="card-media">
            <img src="<?= e(photo_small_url($sample_plant['photo'])) ?>" alt="" width="400" height="300" loading="lazy">
            <?php partial('status-badge', ['status' => $sample_plant['health_status']]); ?>
          </div>
          <div class="card-body">
            <p class="plant-card-name"><?= e($sample_plant['nickname']) ?></p>
            <p class="scientific-name"><?= e($sample_plant['scientific_name']) ?></p>
            <?php if ($sample_species || $sample_due): ?>
              <div class="collage-notes">
                <?php if ($sample_species): ?>
                  <span><?= icon('sparkles') ?> Identified from a photo, <?= e(round($sample_species['confidence'] * 100)) ?>%</span>
                <?php endif; ?>
                <?php if ($sample_due): ?>
                  <span><?= icon(task_icon($sample_plant['task'])) ?> <?= e(task_label($sample_plant['task'])) ?>: <?= e($sample_due['text']) ?></span>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
        <?php if ($featured_plant): ?>
          <div class="card collage-card collage-card-side">
            <div class="card-media">
              <img src="<?= e(photo_small_url($featured_plant['photo'])) ?>" alt="" width="400" height="300" loading="lazy">
            </div>
            <div class="collage-card-owner">
              <?php partial('avatar', ['member' => $featured_plant, 'size' => 'sm']); ?>
              <span class="collage-username">@<?= e($featured_plant['username']) ?></span>
              <span class="collage-likes"><?= icon('heart') ?> <?= e($featured_plant['like_count']) ?></span>
            </div>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <div>
      <h2 id="how-title">Three simple habits for happier plants</h2>
      <ol class="steps">
        <?php foreach ($steps as $step): ?>
          <li class="step">
            <h3><?= e($step['title']) ?></h3>
            <p><?= e($step['text']) ?></p>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>
  </div>
</section>

<section class="landing-section tools" aria-labelledby="tools-title">
  <div class="container">
    <h2 id="tools-title">A second opinion when you need one</h2>
    <p class="section-lead">Two helpers built on machine learning. They suggest, you decide: nothing joins your garden until you save it,
      and when the match is not clear, they say so.</p>
    <div class="tool-grid">
      <article class="tool-card">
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
        <a class="tool-link" href="<?= e(url('identify.php')) ?>">Try Plant Identifier</a>
      </article>

      <article class="tool-card">
        <h3>Health Check</h3>
        <p>Spots or yellow leaves? Get the likely cause and simple care steps, then add the result to your plant's story.</p>
        <?php if ($disease_result): ?>
          <div class="tool-example">
            <p class="tool-example-name">
              <?= e($disease_result['plant_nickname']) ?> the <?= e(mb_strtolower((string) $disease_result['plant_common_name'])) ?>: <strong><?= e(prediction_name($disease_result)) ?></strong> found
            </p>
            <?php partial('confidence-meter', ['prediction' => $disease_result, 'level' => $disease_result['level']]); ?>
          </div>
        <?php else: ?>
          <?php // No saved answer to show yet: say what an answer looks like instead of inventing one ?>
          <ul class="tool-example tool-answers">
            <li><strong>Possible match</strong> when one problem clearly stands out</li>
            <li><strong>Not sure</strong> when nothing does, so no problem is named</li>
          </ul>
        <?php endif; ?>
        <a class="tool-link" href="<?= e(url('health-check.php')) ?>">Try Health Check</a>
      </article>
    </div>
  </div>
</section>

<?php // id="fresh": the visitor header's Exchange link jumps here ?>
<section class="landing-section fresh" id="fresh" aria-labelledby="fresh-title">
  <div class="container">
    <div class="fresh-head">
      <h2 id="fresh-title">Plants looking for a new home</h2>
      <a class="tool-link" href="<?= e(url('community.php?tab=exchange')) ?>">See all <?= e(count_words($counts['open_listing_count'], 'listing', 'listings')) ?></a>
    </div>
    <div class="fresh-grid">
      <?php foreach ($fresh_listings as $listing): ?>
        <?php partial('listing-card', ['listing' => $listing]); ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php // The last word before the footer: one clear way in, for a visitor who has scrolled the whole page ?>
<section class="landing-cta" aria-labelledby="cta-title">
  <img class="cta-plant" src="<?= e(asset_url('assets/img/plant-pothos-hanging.svg')) ?>" alt="" width="430" height="620" loading="lazy">
  <div class="container">
    <h2 id="cta-title">Every plant has a story. Start writing yours.</h2>
    <p>It's free and takes a minute. Add your first plant from a photo, and PlantFolio helps with the rest.</p>
    <div class="hero-actions">
      <a class="btn btn-light btn-lg" href="<?= e(url('register.php')) ?>">Start your garden</a>
      <a class="hero-link" href="<?= e(url('community.php?tab=exchange')) ?>">Browse the exchange</a>
    </div>
  </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
