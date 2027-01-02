<?php
// Privacy page: what PlantFolio keeps about a member, why, for how long and who else receives it (CMIS 3124 lessons
// 10.10 GDPR and 12.02). Public, linked from the footer, Sign up and the AI upload notice.
// Every sentence describes what the code really does: when a feature changes what is stored, change this page too.

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/mock-data.php';
require_once __DIR__ . '/../includes/ml-client.php';   // SCAN_KEEP_DAYS, so the page and the clean-up always agree

$sections = [
    'keep'    => 'What we keep',
    'sees'    => 'Who can see it',
    'others'  => 'Who else receives it',
    'howlong' => 'How long we keep it',
    'rights'  => 'Your choices',
];

$page_title       = 'Privacy';
$page_description = 'What PlantFolio keeps about you, who can see it, how long it stays and how to delete it, in plain words.';

include __DIR__ . '/../includes/header.php';
?>
<div class="container page">
  <div class="prose">
    <h1>Privacy</h1>
    <p>PlantFolio is a student project. We ask for as little as we can, we show no advertising, and we never sell or trade your details.</p>

    <nav class="prose-nav" aria-label="On this page">
      <?php foreach ($sections as $id => $label): ?>
        <a class="chip" href="#<?= e($id) ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>

    <section id="keep" aria-labelledby="keep-title">
      <h2 id="keep-title">What we keep, and why</h2>
      <dl class="fact-list">
        <div>
          <dt>Your account</dt>
          <dd>Name, username, email and password, to log you in. The password is stored scrambled, so nobody can read it, not even us.</dd>
        </div>
        <div>
          <dt>Your profile, if you add it</dt>
          <dd>Photo, short bio, nearest town and roughly how far you live from it. They help people nearby find your listings. We never ask for an address. A phone number, only if you want to share it on a listing.</dd>
        </div>
        <div>
          <dt>Your garden</dt>
          <dd>Plants, collections, photos, stories and reminders, because that is what PlantFolio is for. Photos are made smaller when you upload them, which also removes the location a phone may have hidden inside.</dd>
        </div>
        <div>
          <dt>Exchanges</dt>
          <dd>Your listings, the requests you send and how they were answered, the listings you save, and ratings given and received.</dd>
        </div>
        <div>
          <dt>Messages</dt>
          <dd>What you write to other members, when you wrote it, and how far each of you has read, so that we can mark new messages.</dd>
        </div>
        <div>
          <dt>Photos for the AI tools</dt>
          <dd>The photo you send to Identify a plant or Health check, and the answer that came back.</dd>
        </div>
        <div>
          <dt>Reports and limits</dt>
          <dd>A report you send about a listing or a conversation, with your name, so the team can ask you about it. To stop floods, we count how many messages you send and how often you use the AI tools, and we keep a scrambled form of your internet address when you sign up. Both are deleted after about a day.</dd>
        </div>
        <div>
          <dt>Blocked members</dt>
          <dd>Who you blocked in Messages, and when.</dd>
        </div>
        <div>
          <dt>Cookies</dt>
          <dd>One keeps you logged in while you visit. A second one, only if you tick “Remember me”, lasts 30 days. There are no tracking cookies. Small display choices, such as closing “How the exchange works”, stay in your own browser.</dd>
        </div>
      </dl>
    </section>

    <section id="sees" aria-labelledby="sees-title">
      <h2 id="sees-title">Who can see it</h2>
      <ul>
        <li><strong>Everyone:</strong> your username, name, photo, bio, town, ratings, open listings, and the plants and collections you mark as public.</li>
        <li><strong>Only you:</strong> private plants and collections, your reminders, the listings you saved, the members you blocked and your AI results.</li>
        <li><strong>The two people in a conversation:</strong> its messages. Other members cannot open them. They are not encrypted, so the project team could read them in the database, and does so when one of you reports the conversation. The other person is not told about a report.</li>
        <li><strong>One person at a time:</strong> your email or phone number, when you accept that member’s request for one of your listings, and only if you chose to share it. They stop seeing it when the swap is finished.</li>
      </ul>
    </section>

    <section id="others" aria-labelledby="others-title">
      <h2 id="others-title">Who else receives it</h2>
      <ul>
        <li><strong>Pl@ntNet</strong>, a plant recognition service, receives each photo you send to the AI tools. It does not get your name or email. Don’t use photos that show people.</li>
        <li><strong>Google Fonts</strong> delivers our typeface, so Google sees your browser’s internet address when a page loads.</li>
        <li><strong>AI care guides</strong> are written by a model on our own computer. It is given the plant’s species, never anything about you.</li>
      </ul>
    </section>

    <section id="howlong" aria-labelledby="howlong-title">
      <h2 id="howlong-title">How long we keep it</h2>
      <ul>
        <li><strong>AI photos you don’t save:</strong> deleted after <?= e(SCAN_KEEP_DAYS) ?> days, together with the answer.</li>
        <li><strong>Everything else:</strong> until you delete it, or your account.</li>
        <li><strong>After you delete your account:</strong> your plants, photos, stories, listings, the ratings you received and your conversations are gone at once. A conversation disappears for the other person too, with any report about it. Ratings you wrote about other members stay, without your name, because they are part of someone else’s record.</li>
      </ul>
    </section>

    <section id="rights" aria-labelledby="rights-title">
      <h2 id="rights-title">Your choices</h2>
      <ul>
        <li><strong>Change it:</strong> your name, photo, bio, town, email, phone number and password are in <a href="<?= e(url('settings.php')) ?>">Settings</a>.</li>
        <li><strong>Hide it:</strong> make a plant or a collection private.</li>
        <li><strong>Stop messages:</strong> block a member from your conversation with them. You can unblock them there or in <a href="<?= e(url('settings.php#blocked')) ?>">Settings</a>.</li>
        <li><strong>Take it back:</strong> withdraw a request, close a listing, or delete a plant at any time.</li>
        <li><strong>Delete it all:</strong> <a href="<?= e(url('settings.php#delete')) ?>">Delete account</a> is at the bottom of Settings. It needs only your password.</li>
      </ul>
      <p class="text-small">Last changed on 2 January 2027. This page is written for a university project and is not legal advice.</p>
    </section>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
