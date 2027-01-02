<?php
// Landing page (P01, wireframe p8): what PlantFolio is, on one screen, and one way in, "Start your garden" (CORE-27).
// Public page. The plant in the hero is one fixed example, so its photo, name and care always belong together. The tool
// examples and the listings are read live from the database (includes/garden-data.php), from public rows only.

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/mock-data.php';   // also loads garden-data.php (the queries below)

// A logged-in member does not need this page: they go to their Dashboard, as stage B will do (wireframe p8).
// To see this page as a visitor, log out first.
if ($current_user) {
    header('Location: ' . url('dashboard.php'));
    exit;
}

$counts = site_counts();

// The example plant in the hero. Fixed, not a member's plant: light, water and pets are its row in plant_species.
$example = [
    'nickname' => 'Penny', 'common_name' => 'Chinese money plant', 'scientific_name' => 'Pilea peperomioides',
    'facts' => [
        ['icon' => 'droplet',   'label' => 'Water', 'value' => 'Every 7 days'],
        ['icon' => 'sun',       'label' => 'Light', 'value' => 'Bright, indirect'],
        ['icon' => 'paw-print', 'label' => 'Pets',  'value' => 'Safe'],
    ],
];

// One ML result of each type on a public plant: they fill the two Smart tools cards.
$species_result = latest_public_prediction('species');
$disease_result = latest_public_diagnosis();

// "Fresh on the exchange": the four newest open listings (wireframe p8, UX notes). A closed listing is never
// offered again. (The listing cards still read $mock_listings until the exchange is wired in Phase 4.)
$open_listings  = array_filter($mock_listings, fn ($listing) => $listing['status'] === 'open');
$fresh_listings = array_slice($open_listings, 0, 4);

// "How it works": three steps in the order of the headline, know → care → share (wireframe p8, element 4).
$steps = [
    ['photo' => 'step-add',   'title' => 'Add your plants', 'alt' => 'A hand photographing red flowers with a phone',
     'text' => 'Take a photo to get species suggestions, or type the name yourself.'],
    ['photo' => 'step-care',  'title' => 'Care for them',   'alt' => 'A succulent being watered with a green watering can',
     'text' => 'See what needs water today and keep a health story for every plant.'],
    ['photo' => 'step-share', 'title' => 'Share and swap',  'alt' => 'Two hands holding out a small potted plant',
     'text' => 'Show your collection and swap cuttings with people near you.'],
];

/** The two sizes of a landing photo for srcset: the browser picks the smaller one on a small screen. */
function landing_srcset(string $name): string
{
    return asset_url("assets/img/landing/$name-360.webp") . ' 360w, ' . asset_url("assets/img/landing/$name-720.webp") . ' 720w';
}

$page_title = 'Plant care & exchange community';
$structured = ['@type' => 'WebSite', 'name' => 'PlantFolio', 'url' => url(),
               'description' => 'A community for plant lovers: plant profiles, care reminders and plant swaps.'];
$page_css   = 'landing.css';

include __DIR__ . '/../includes/header.php';
?>
<section class="hero">
  <div class="container hero-inner">
    <div class="hero-text">
      <p class="hero-tag"><?= icon('leaf') ?> Plant care &amp; exchange community</p>
      <h1 class="display hero-title"><span>Know your plants.</span> <span>Care for them.</span> <em>Share them.</em></h1>
      <p class="hero-lead">Give every plant its own profile, see what needs water today, and swap cuttings with plant lovers near you.</p>

      <div class="hero-actions">
        <a class="btn btn-primary btn-lg" href="<?= e(url('register.php')) ?>">Start your garden, it's free</a>
        <a class="btn btn-secondary btn-lg" href="<?= e(url('community.php?tab=plants')) ?>">Explore plants</a>
      </div>
      <p class="hero-note">Free to join. Plants are swapped or given away.</p>
    </div>

    <?php // One plant profile as a member sees it, and up to three labels for what PlantFolio does with it ?>
    <figure class="hero-plant">
      <div class="card hero-card">
        <div class="card-media">
          <img src="<?= e(asset_url('assets/img/landing/hero-pilea-720.webp')) ?>" srcset="<?= e(landing_srcset('hero-pilea')) ?>"
               sizes="320px" width="720" height="540" alt="<?= e($example['common_name']) ?> with round green leaves in a terracotta pot" fetchpriority="high">
          <?php partial('status-badge', ['status' => 'thriving']); ?>
        </div>
        <div class="card-body">
          <p class="hero-card-name"><?= e($example['nickname']) ?></p>
          <p class="hero-card-species"><?= e($example['common_name']) ?> · <i class="scientific-name"><?= e($example['scientific_name']) ?></i></p>
          <dl class="hero-facts">
            <?php foreach ($example['facts'] as $fact): ?>
              <div>
                <dt><?= icon($fact['icon']) ?> <?= e($fact['label']) ?></dt>
                <dd><?= e($fact['value']) ?></dd>
              </div>
            <?php endforeach; ?>
          </dl>
        </div>
      </div>
      <ul class="hero-labels">
        <li class="hero-label hero-label-care"><?= icon('droplet') ?> Water <?= e($example['nickname']) ?> in 2 days</li>
        <li class="hero-label hero-label-identify"><?= icon('sparkles') ?> Identified from a photo</li>
        <li class="hero-label hero-label-swap"><?= icon('repeat') ?> Cuttings to swap</li>
      </ul>
      <figcaption>An example plant profile</figcaption>
    </figure>
  </div>
</section>

<?php // The header's "How it works" link jumps here (index.php#how-it-works) ?>
<section class="landing-section how" id="how-it-works" aria-labelledby="how-title">
  <div class="container">
    <div class="section-head">
      <p class="label">How it works</p>
      <h2 id="how-title">Three simple habits for happier plants</h2>
    </div>
    <ol class="steps">
      <?php foreach ($steps as $number => $step): ?>
        <li class="step <?= e($step['photo']) ?>">
          <img src="<?= e(asset_url('assets/img/landing/' . $step['photo'] . '-720.webp')) ?>" srcset="<?= e(landing_srcset($step['photo'])) ?>"
               sizes="(min-width: 768px) 330px, 180px" width="720" height="480" alt="<?= e($step['alt']) ?>" loading="lazy">
          <div class="step-text">
            <h3><?= e($number + 1) ?>. <?= e($step['title']) ?></h3>
            <p><?= e($step['text']) ?></p>
          </div>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<section class="landing-section tools" aria-labelledby="tools-title">
  <div class="container">
    <div class="section-head">
      <p class="label"><?= icon('sparkles') ?> Smart tools</p>
      <h2 id="tools-title">A second opinion when you need one</h2>
      <p class="section-lead">Two helpers built on machine learning. They suggest, you decide: nothing joins your garden until you save it,
        and when the match is not clear, they say so.</p>
    </div>
    <div class="tool-grid">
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
            <?php partial('confidence-meter', ['prediction' => $disease_result, 'level' => $disease_result['level']]); ?>
          </div>
        <?php else: ?>
          <?php // No saved answer to show yet: say what an answer looks like instead of inventing one ?>
          <ul class="tool-example tool-answers">
            <li><strong>Possible match</strong> when one problem clearly stands out</li>
            <li><strong>Not sure</strong> when nothing does, so no problem is named</li>
          </ul>
        <?php endif; ?>
        <a class="tool-link" href="<?= e(url('health-check.php')) ?>">Try Health Check <?= icon('arrow-right') ?></a>
      </article>
    </div>
  </div>
</section>

<?php // id="fresh": the visitor header's Exchange link jumps here ?>
<section class="landing-section fresh" id="fresh" aria-labelledby="fresh-title">
  <div class="container">
    <div class="fresh-head">
      <div>
        <p class="label">Fresh on the exchange</p>
        <h2 id="fresh-title">Plants looking for a new home</h2>
      </div>
      <a class="tool-link" href="<?= e(url('community.php?tab=exchange')) ?>">See all <?= e($counts['open_listing_count']) ?> listings <?= icon('arrow-right') ?></a>
    </div>
    <div class="fresh-grid">
      <?php foreach ($fresh_listings as $listing): ?>
        <?php partial('listing-card', ['listing' => $listing]); ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
