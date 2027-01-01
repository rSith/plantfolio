<?php
// Terms page: the rules for using PlantFolio in plain words: whose photos they are, what a swap is, and what we do not
// promise (CMIS 3124 lessons 10.11 and 12.07). Public, linked from the footer and agreed to on Sign up.

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/mock-data.php';

$sections = [
    'account'  => 'Your account',
    'content'  => 'Your photos and words',
    'swaps'    => 'Swaps',
    'ai'       => 'AI suggestions',
    'promise'  => 'What we can’t promise',
];

$page_title       = 'Terms';
$page_description = 'The PlantFolio terms in plain words: your account, your photos, swapping plants safely, and what to expect from the AI tools.';

include __DIR__ . '/../includes/header.php';
?>
<div class="container page">
  <div class="prose">
    <h1>Terms</h1>
    <p>Short rules for using PlantFolio. They go together with the <a href="<?= e(url('about.php#guidelines')) ?>">community guidelines</a>.</p>

    <nav class="prose-nav" aria-label="On this page">
      <?php foreach ($sections as $id => $label): ?>
        <a class="chip" href="#<?= e($id) ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>

    <section id="account" aria-labelledby="account-title">
      <h2 id="account-title">Your account</h2>
      <p>PlantFolio is free. Use your own details, keep your password to yourself, and make one account for yourself only. You can delete it at any time in Settings.</p>
    </section>

    <section id="content" aria-labelledby="content-title">
      <h2 id="content-title">Your photos and words stay yours</h2>
      <p>You own what you upload. By adding something public, you allow PlantFolio to show it on this site. That ends when you delete it or make it private.</p>
      <p>Upload only photos you took yourself or are allowed to use, and no photos of other people without their permission.</p>
    </section>

    <section id="swaps" aria-labelledby="swaps-title">
      <h2 id="swaps-title">Swaps are between members</h2>
      <ul>
        <li>Plants are swapped or given away. Nothing is sold here, and PlantFolio never handles money.</li>
        <li>PlantFolio introduces people but is not part of the swap. Look at the plant before you agree, and meet in a public place.</li>
        <li>Describe plants truthfully, including pests and disease.</li>
        <li>Don’t offer plants that are protected, or that the law does not let you move or give away.</li>
        <li>Rate honestly, and only about the swap itself.</li>
      </ul>
    </section>

    <section id="ai" aria-labelledby="ai-title">
      <h2 id="ai-title">AI suggestions can be wrong</h2>
      <p>Identify a plant, Health check and the care guides give suggestions, not expert advice. Never decide that a plant is safe to eat, or safe for a child or a pet, from an answer on this site.</p>
    </section>

    <section id="promise" aria-labelledby="promise-title">
      <h2 id="promise-title">What we can’t promise</h2>
      <p>This is a student project. It can have faults, be offline, or be switched off after the course, so keep your own copy of photos that matter to you. We may remove content or accounts that break these rules.</p>
      <p class="text-small">Last changed on 1 January 2027. This page is written for a university project and is not legal advice.</p>
    </section>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
