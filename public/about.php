<?php
// About page: what PlantFolio is, the community guidelines and where to get help.
// An extra public page (not in the wireframes) that the footer and the sign-up form link to. No task ID yet.

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/photo-credits.php';
require_once __DIR__ . '/../includes/mock-data.php';

// The sections of this page; the footer links jump straight to them (about.php#guidelines).
$sections = [
    'about'      => 'About',
    'guidelines' => 'Community guidelines',
    'contact'    => 'Help',
];

// The rules a member agrees to at sign-up. A first draft: the team edits the wording before release.
$guidelines = [
    ['title' => 'Be kind',
     'text'  => 'Write comments and messages the way you would talk to a neighbour over the garden fence. No insults, harassment or spam.'],
    ['title' => 'Describe plants honestly',
     'text'  => 'Say what the plant really is and how healthy it is, including any pests or disease. Use your own photos.'],
    ['title' => 'Swap or give, never sell',
     'text'  => 'The exchange is for swaps and free plants between members. Listings that ask for money are removed.'],
    ['title' => 'Meet safely',
     'text'  => 'Hand plants over in a public place in daylight, and tell someone where you are going.'],
    ['title' => 'Respect privacy',
     'text'  => 'Contact details are shown to you for one swap. Do not pass them on or use them for anything else.'],
    ['title' => 'Treat AI results as suggestions',
     'text'  => 'The Plant Identifier and the Health Check can be wrong. Check a result before you act on it.'],
];

$page_title       = 'About';
$page_description = 'What PlantFolio is, the guidelines that keep swaps friendly and fair, and where to find help.';

include __DIR__ . '/../includes/header.php';
?>
<div class="container page">
  <div class="prose">
    <h1>About PlantFolio</h1>
    <p>Where your plants tell their story.</p>

    <nav class="prose-nav" aria-label="On this page">
      <?php foreach ($sections as $id => $label): ?>
        <a class="chip" href="#<?= e($id) ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>

    <section id="about" aria-labelledby="about-title">
      <h2 id="about-title">What PlantFolio is</h2>
      <p>PlantFolio is a community for people who love plants. Every plant gets its own profile with photos,
        a health story and care reminders, so you always know what it needs today.</p>
      <p>Members swap cuttings and spare plants with people nearby, and two smart tools help along the way:
        one suggests the species from a photo, the other looks for signs of disease on a leaf.</p>
      <p>The site is a group project by Computer Science students at Wayamba University of Sri Lanka.</p>
      <p>To show how it works, the team filled it with sample members, plants and listings. Their names and stories are invented,
        and the photos do not show them.</p>
      <?php // The photos' Creative Commons licences ask for title, author, source and licence. <details> opens without JavaScript. ?>
      <details class="photo-credits">
        <summary>Photo credits</summary>
        <p class="text-small">Photos of the sample members and plants, from Wikimedia Commons, cropped and made smaller:</p>
        <ul class="text-small">
          <?php foreach (PHOTO_CREDITS as [$title, $author, $licence]): ?>
            <li>
              <a href="https://commons.wikimedia.org/wiki/File:<?= e(rawurlencode($title)) ?>"><?= e(str_replace('_', ' ', pathinfo($title, PATHINFO_FILENAME))) ?></a>
              by <?= e($author) ?>,
              <?php if (isset(LICENCE_PAGES[$licence])): ?><a href="<?= e(LICENCE_PAGES[$licence]) ?>"><?= e($licence) ?></a><?php else: ?><?= e(strtolower($licence)) ?><?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      </details>
    </section>

    <section id="guidelines" aria-labelledby="guidelines-title">
      <h2 id="guidelines-title">Community guidelines</h2>
      <p>Everyone agrees to these when they join. They keep PlantFolio friendly and the exchange fair.</p>
      <ol class="rule-list">
        <?php foreach ($guidelines as $rule): ?>
          <li>
            <h3><?= e($rule['title']) ?></h3>
            <p><?= e($rule['text']) ?></p>
          </li>
        <?php endforeach; ?>
      </ol>
    </section>

    <section id="contact" aria-labelledby="contact-title">
      <h2 id="contact-title">Help</h2>
      <p>PlantFolio is a student project, so there is no support desk and no email address to write to.</p>
      <h3 id="password">I forgot my password</h3>
      <p>PlantFolio can’t send emails, so it can’t reset a password for you. Ask the person who showed you PlantFolio:
        the project team can set a new one. You can also <a href="<?= e(url('register.php')) ?>">create a new account</a> with another email.</p>
      <h3>Something is wrong with a listing</h3>
      <p>Open the listing and choose “Report this listing”. The project team reads the reports. The owner is not told who sent one.</p>
      <h3>Someone sends me unwanted messages</h3>
      <p>Open the conversation and choose “Block” or “Report conversation” in its menu. The other member is not notified.</p>
      <h3>I want to see, change or delete my details</h3>
      <p>You can do all of it yourself in <a href="<?= e(url('settings.php')) ?>">Settings</a>. <a href="<?= e(url('privacy.php')) ?>">Privacy</a> explains what is kept.</p>
    </section>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
