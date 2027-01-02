<?php
// Listing Detail (P11, wireframe p18): everything needed to decide on a swap, then the owner's contact details once
// the member says "I'm interested" (COM-08, COM-09). listing.php?id=7 shows Nimali's pothos cuttings.
// Public · interest needs login: anyone may read a listing; a visitor's button leads to Log in and back here.
// State A (before interest): a short note and "I'm interested". State B (after): the request and its answer. Once the
// owner accepts it, the contact details the owner chose to share; once the owner says the plant was handed over, the
// question whether it arrived. The owner sees their own listing instead, and a closed listing takes no interest.
// Reads the listings, photos and interests from the database (includes/exchange-data.php, through mock-data.php);
// contact details come only from listing_contact(), which answers the owner and the member whose request was accepted.

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/mock-data.php';

// ── Which listing ───────────────────────────────────────
// Stage B: SELECT exchange_listings.*, users.username … FROM exchange_listings JOIN users … WHERE exchange_listings.id = ?
// get_text() turns a hand-made id[]=1 into '', and ctype_digit() lets digits only through, so "abc", "-1" and "1e2"
// are simply not found.

$id_param = get_text('id');
$listing  = null;
if (ctype_digit($id_param)) {
    foreach ($mock_listings as $row) {
        if ($row['id'] === (int) $id_param) {
            $listing = $row;
            break;
        }
    }
}

if (!$listing) {
    http_response_code(404);   // tells browsers and search engines that the page does not exist
    $page_title = 'Listing not found';
    include __DIR__ . '/../includes/header.php';
    ?>
    <div class="container page">
      <section class="panel">
        <?php partial('empty-state', [
            'heading' => 'h1',   // the whole page: its one main heading
            'title'   => 'Listing not found',
            'text'    => 'This listing does not exist, or its owner has removed it.',
            'actions' => [['label' => 'Browse the exchange', 'href' => 'community.php?tab=exchange', 'icon' => 'repeat']],
        ]); ?>
      </section>
    </div>
    <?php
    include __DIR__ . '/../includes/footer.php';
    exit;
}

$is_owner = $current_user && $listing['user_id'] === $current_user['id'];
$is_open  = $listing['status'] === 'open';

// The owner as other people see them: public columns only, joined from users (as on the Plant Profile)
$owner       = $mock_users[$listing['user_id']];
$owner_first = first_name($owner['full_name']);

// The viewer's own interest row: state B when it exists and is not withdrawn.
// Stage B: SELECT … FROM listing_interests WHERE listing_id = ? AND user_id = ?
$my_row = null;
if ($current_user && !$is_owner) {
    foreach ($mock_listing_interests as $interest) {
        if ($interest['listing_id'] === $listing['id'] && $interest['user_id'] === $current_user['id']) {
            $my_row = $interest;
        }
    }
}
$my_interest = ($my_row && $my_row['status'] !== 'withdrawn') ? $my_row : null;

// Reserved: the owner accepted someone's request, and the listing is still open
$is_reserved = $is_open && $listing['accepted_user_id'] !== null;
// The owner says the plant was handed over to this viewer, who has not confirmed it yet
$to_confirm  = !$is_open && $current_user && $listing['exchanged_with'] === $current_user['id'] && $listing['exchanged_at'] === null;

// ── I'm interested · Withdraw interest ──────────────────
// Post/Redirect/Get: the form posts to this page, the change is made, then the browser is sent back to the listing's
// address. A reload repeats only that GET, never the POST, so an interest is never sent twice.
// The CSRF token first. The rules (a member who is not the owner, an open listing, once) are checked here and again
// inside the SQL of send_interest(), because a hand-made request can skip the form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $back = 'listing.php?id=' . $listing['id'];

    if (!$current_user) {
        // A visitor's request, e.g. a page left open after logging out: log in first, then come back here
        header('Location: ' . query_url('login.php', ['next' => $back]));
        exit;
    }

    $action = post_text('action');
    if ($action === 'save' || $action === 'unsave') {
        // Both functions check the listing and the member again in their SQL
        $action === 'save' ? save_for_later($current_user['id'], $listing['id']) : remove_saved($current_user['id'], $listing['id']);
    } elseif ($action === 'report' && !$is_owner) {
        if (isset(report_reasons()[post_text('reason')])) {
            $note = mb_substr(trim(str_replace("\r\n", "\n", post_text('note'))), 0, 300);
            report_listing($current_user['id'], $listing['id'], post_text('reason'), $note === '' ? null : $note);
        }
        header('Location: ' . url($back) . '#report');
        exit;
    } elseif ($is_open && !$is_owner) {
        if ($action === 'interest' && !$my_interest) {
            // The note is optional and kept as typed (at most 300 letters); e() escapes it wherever it is shown.
            // The textarea's maxlength counts a line break as one character, but the browser sends it as two (\r\n),
            // so each \r\n becomes \n first: otherwise a note the textarea accepted would lose its last words here.
            $note = mb_substr(trim(str_replace("\r\n", "\n", post_text('note'))), 0, 300);
            send_interest($current_user['id'], $listing['id'], $note === '' ? null : $note);
        } elseif ($action === 'withdraw' && $my_interest) {
            withdraw_interest($current_user['id'], $listing['id']);
            $back .= '&withdrawn=1';   // the page it returns to says "Interest withdrawn", like Settings' ?saved=
        }
    } elseif ($to_confirm && $action === 'received') {
        // The exchange is finished: straight on to rating the owner
        confirm_received($current_user['id'], $listing['id']);
        header('Location: ' . url('my-exchanges.php?tab=ratings') . '#rate-' . $listing['id']);
        exit;
    } elseif ($to_confirm && $action === 'notreceived') {
        reopen_listing($current_user['id'], $listing['id']);
    }

    // #summary brings the browser back to the title, the "N interested" that just changed and the card: on a phone they
    // are below the photos; on a desktop they are at the top already, so the page moves only past the breadcrumb.
    header('Location: ' . url($back) . '#summary');
    exit;
}

// ── Photo gallery (p18, element 1) ──────────────────────
// The card photo first, then the extra photos of the proposed listing_photos table (stage B: ORDER BY created_at).
// Without JavaScript a thumbnail is a link to the same page with ?photo=2, which shows that photo large.
// Any other value (photo=99, photo=abc, photo[]=1) shows the first photo.

$photos = [$listing['photo']];
foreach ($mock_listing_photos as $photo) {
    if ($photo['listing_id'] === $listing['id']) {
        $photos[] = $photo['path'];
    }
}
$photo_count  = count($photos);
$photo_param  = get_text('photo');
$photo_number = (ctype_digit($photo_param) && (int) $photo_param >= 1 && (int) $photo_param <= $photo_count)
    ? (int) $photo_param
    : 1;

/** Address of one photo of this listing. Photo 1 needs no ?photo=, so the plain address stays the only one for it. */
$photo_url = fn ($number) => query_url('listing.php', ['id' => $listing['id'], 'photo' => $number === 1 ? '' : $number]) . '#gallery';

// ── Comes from (p18, element 3) ─────────────────────────
// A listing made from a garden plant links to that plant's story, which proves its history. A private plant is its
// owner's business, so other people get no "Comes from" line at all. Stage B: the LEFT JOIN on plants adds
// AND (plants.is_public = 1 OR plants.user_id = ?), so a private plant is never even loaded for them.

$source_plant = null;
if ($listing['plant_id'] !== null) {
    foreach (array_merge($mock_plants, $mock_community_plants) as $plant) {
        if ($plant['id'] === $listing['plant_id'] && ($plant['is_public'] || $is_owner)) {
            $source_plant = $plant;
        }
    }
}

// ── Contact details (p18, element 6) ────────────────────

// Only for the member whose request the owner accepted. listing_contact() (exchange-data.php) checks that in its SQL, so
// for anyone else it returns no row at all, and only the fields the owner chose to share are filled.
$contact = $my_interest ? listing_contact($listing['id'], $current_user['id']) : null;

// The owner sees which of their own details interested members will get (their own data, so nothing is revealed)
$own_contact = ($is_owner && $is_open) ? listing_contact($listing['id'], $current_user['id']) : null;

// State A names the shared fields, never their values: "You will see Ruwan's email and phone number."
$shared_words = implode(' and ', array_keys(array_filter([
    'email'        => $listing['share_email'],
    'phone number' => $listing['share_phone'],
])));
if ($shared_words === '') {
    $shared_words = 'contact details';   // the listing form requires one; this only guards against an old row
}

// ── Private chat (COM-20) ───────────────────────────────
// "Ask about this plant" opens messages.php. A question is not a request: nothing here changes the exchange. A chat that
// exists stays reachable after the listing closes; a new one needs an open listing and no declined request.
$chat_id  = ($current_user && !$is_owner) ? find_chat($current_user['id'], $listing['user_id'], $listing['id']) : null;
$can_ask  = !$is_owner && ($chat_id || ($current_user ? may_ask_about($current_user['id'], $listing['id']) : $is_open));

// ── Words for the page ──────────────────────────────────

$type          = listing_type($listing['type']);
$posted        = format_day($listing['created_at']);
$show_distance = !$is_owner && $listing['distance_km'] !== null;   // visitors have no town; the owner needs no distance
$arrange       = $listing['type'] === 'free' ? 'the pick-up' : 'the swap';
$owner_url     = url('user.php?u=' . urlencode($owner['username']));
$login_url     = query_url('login.php', ['next' => 'listing.php?id=' . $listing['id']]);
$form_action   = url('listing.php?id=' . $listing['id']);
$interest_text = count_words($listing['interest_count'], 'person is interested', 'people are interested');

// "Interest withdrawn" after the redirect above, only when the viewer's row really is withdrawn: a hand-made
// ?withdrawn=1 on any other listing shows nothing
$just_withdrawn = get_text('withdrawn') === '1' && $is_open && $my_row && $my_row['status'] === 'withdrawn';

// Who the owner exchanged a closed listing with (exchanged_with), told to the owner only
$exchanged_with = (!$is_open && $is_owner && $listing['exchanged_with'] !== null)
    ? ($mock_users[$listing['exchanged_with']] ?? null)
    : null;

$is_saved = $current_user && isset(saved_listing_ids($current_user['id'])[$listing['id']]);

// Up to three other listings like this one, each with its reason; none: the section is not there at all
$similar = similar_listings($listing, $mock_listings, $current_user['id'] ?? null);

$page_title       = $listing['title'];
$page_description = excerpt($type['label'] . ' in ' . $listing['location'] . '. ' . $listing['description']);
$page_path        = 'listing.php?id=' . $listing['id'];
$page_image       = $listing['photo'];
$page_noindex     = !$is_open;   // a closed listing is history, not something to find
$structured       = breadcrumb_data([['Exchange', 'community.php'], [$listing['title'], $page_path]]);
$page_css   = 'listing.css';

include __DIR__ . '/../includes/header.php';
?>
<div class="container page">
  <nav aria-label="Breadcrumb">
    <ol class="breadcrumb listing-breadcrumb">
      <li><a href="<?= e(url('community.php?tab=exchange')) ?>">Exchange</a></li>
      <li><span aria-current="page"><?= e($listing['title']) ?></span></li>
    </ol>
  </nav>

  <?php // Four parts in reading order: photos, then the summary and interest card, then About, then the owner and tips
        // cards. A phone shows them in this order, one under the other; a desktop puts them in two columns (listing.css). ?>
  <div class="listing-layout">
    <?php // Photo gallery (p18, element 1) ?>
    <div class="listing-gallery" id="gallery">
      <img class="listing-photo" src="<?= e(photo_url($photos[$photo_number - 1])) ?>"
           alt="<?= $photo_count > 1 ? 'Photo ' . e($photo_number) . ' of ' . e($photo_count) . ': ' : 'Photo of ' ?><?= e($listing['title']) ?>">
      <?php if ($photo_count > 1): ?>
        <ul class="listing-thumbs" aria-label="All photos">
          <?php foreach ($photos as $index => $path): ?>
            <?php $number = $index + 1; ?>
            <li>
              <a class="listing-thumb" href="<?= e($photo_url($number)) ?>"<?= $number === $photo_number ? ' aria-current="true"' : '' ?>>
                <img width="64" height="64" src="<?= e(photo_small_url($path)) ?>" alt="Show photo <?= e($number) ?> of <?= e($photo_count) ?>" loading="lazy">
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>

    <div class="listing-side listing-side-top">
      <?php // Listing summary (p18, elements 2 and 4). After I'm interested, Withdraw or Log in the browser returns to
            // #summary, so the title, the count and the interest card under it (or beside it) are in view. ?>
      <section class="panel listing-summary" id="summary">
        <p class="listing-summary-meta">
          <span class="badge badge-type-<?= e($listing['type']) ?>"><?= icon($type['icon']) ?> <?= e($type['label']) ?></span>
          <?php if (!$is_open): ?>
            <span class="badge badge-neutral">Closed</span>
          <?php elseif ($is_reserved): ?>
            <span class="badge badge-tag"><?= icon('lock') ?> Reserved</span>
          <?php endif; ?>
          <span>Posted <?= e($posted) ?><?php if ($listing['interest_count'] > 0): ?> · <?= e($listing['interest_count']) ?> interested<?php endif; ?></span>
        </p>
        <h1 class="listing-title"><?= e($listing['title']) ?></h1>
        <p class="listing-place">
          <?= icon('map-pin') ?>
          <span><?= e($listing['location']) ?><?php if ($show_distance): ?> · <?= $listing['distance_km'] === 0 ? 'in your town' : 'about ' . e($listing['distance_km']) . ' km from you' ?><?php endif; ?></span>
        </p>
        <div class="listing-wants">
          <p class="label">Looking for</p>
          <p><?= e(ucfirst(listing_wants($listing))) ?></p>
        </div>

        <?php // Save for later: the list is in My exchanges. aria-pressed tells a screen reader whether it is saved. ?>
        <div class="listing-summary-actions">
          <?php if (!$is_owner && ($is_open || $is_saved)): ?>
            <?php if ($current_user): ?>
              <form method="post" action="<?= e($form_action) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $is_saved ? 'unsave' : 'save' ?>">
                <button type="submit" class="btn btn-ghost btn-sm listing-save" aria-pressed="<?= $is_saved ? 'true' : 'false' ?>"><?= icon('bookmark') ?> <?= $is_saved ? 'Saved' : 'Save for later' ?></button>
              </form>
            <?php else: ?>
              <a class="btn btn-ghost btn-sm" href="<?= e($login_url) ?>"><?= icon('bookmark') ?> Log in to save</a>
            <?php endif; ?>
          <?php endif; ?>
          <?php partial('share-button', ['title' => $listing['title'], 'path' => 'listing.php?id=' . $listing['id']]); ?>
        </div>
      </section>

      <?php // Interest and contact reveal (p18, element 6): one card, whatever the situation ?>
      <section class="panel listing-interest<?= $contact ? ' is-sent' : '' ?>" aria-labelledby="interest-title">
        <?php if ($to_confirm): ?>
          <?php // Handed over, says the owner. The exchange counts, and both can rate, only when the receiver agrees. ?>
          <h2 class="panel-title" id="interest-title">Did you receive this plant?</h2>
          <p class="listing-interest-text"><?= e($owner_first) ?> says it was handed over to you. When you confirm, the exchange is finished and you can rate each other.</p>
          <form method="post" action="<?= e($form_action) ?>">
            <?= csrf_field() ?>
            <div class="listing-confirm">
              <button type="submit" class="btn btn-primary" name="action" value="received"><?= icon('check') ?> Yes, I have it</button>
              <button type="submit" class="btn btn-secondary" name="action" value="notreceived">No, not yet</button>
            </div>
          </form>
          <?php partial('contact-list', ['contact' => $contact, 'intro' => 'Something not right? Contact ' . $owner_first]); ?>

        <?php elseif (!$is_open): ?>
          <?php // Closed or exchanged: no form and no contact details ?>
          <h2 class="panel-title" id="interest-title"><?= icon('lock') ?> This listing is closed</h2>
          <?php if ($is_owner): ?>
            <p class="listing-interest-text">
              <?php if ($exchanged_with && $listing['exchanged_at'] === null): ?>
                Waiting for <?= e($exchanged_with['full_name']) ?> to confirm that the plant arrived.
              <?php else: ?>
                <?= $exchanged_with ? 'You exchanged this plant with ' . e($exchanged_with['full_name']) . '.' : 'You closed this listing.' ?>
              <?php endif; ?>
            </p>
            <a class="btn btn-primary listing-interest-btn" href="<?= e(url('my-exchanges.php')) ?>"><?= icon('repeat') ?> Go to My exchanges</a>
          <?php else: ?>
            <p class="listing-interest-text"><?= $listing['exchanged_with'] !== null ? 'This plant has found a new home, so the listing no longer takes requests.' : 'The owner closed this listing, so it no longer takes requests.' ?></p>
            <a class="btn btn-primary listing-interest-btn" href="<?= e(url('community.php?tab=exchange')) ?>"><?= icon('repeat') ?> Browse the exchange</a>
          <?php endif; ?>

        <?php elseif ($is_owner): ?>
          <?php // The owner's own listing: no interest form. Requests are answered in My Exchanges (P13). ?>
          <h2 class="panel-title" id="interest-title">This is your listing</h2>
          <p class="listing-interest-text">
            <?= $listing['interest_count'] > 0 ? e($interest_text) . '.' : 'No one is interested yet.' ?>
            <?php if ($is_reserved): ?>Reserved for <?= e($mock_users[$listing['accepted_user_id']]['full_name']) ?>.<?php endif; ?>
          </p>
          <p class="listing-shared-intro">The member you accept sees your:</p>
          <ul class="listing-contact">
            <?php if ($own_contact['email']): ?>
              <li><span class="listing-contact-item"><?= icon('mail') ?> <?= e($own_contact['email']) ?></span></li>
            <?php endif; ?>
            <?php if ($own_contact['phone']): ?>
              <li><span class="listing-contact-item"><?= icon('phone') ?> <?= e($own_contact['phone']) ?></span></li>
            <?php endif; ?>
          </ul>
          <div class="listing-owner-actions">
            <a class="btn btn-primary" href="<?= e(url('my-exchanges.php?listing=' . $listing['id'])) ?>"><?= icon('repeat') ?> Manage in My exchanges</a>
            <a class="btn btn-secondary" href="<?= e(url('listing-form.php?id=' . $listing['id'])) ?>"><?= icon('pencil') ?> Edit listing</a>
          </div>

        <?php elseif (!$current_user): ?>
          <?php // A visitor: showing interest needs an account. Log in brings them straight back to this listing. ?>
          <h2 class="panel-title" id="interest-title">Interested in this plant?</h2>
          <p class="listing-interest-text">Log in to tell <?= e($owner_first) ?>. When <?= e($owner_first) ?> accepts, you see the <?= e($shared_words) ?> to arrange <?= e($arrange) ?>.</p>
          <a class="btn btn-primary listing-interest-btn" href="<?= e($login_url) ?>">Log in to show interest</a>
          <p class="listing-signup">New to PlantFolio? <a href="<?= e(url('register.php')) ?>">Create a free account</a></p>

        <?php elseif ($my_interest && $my_interest['status'] === 'declined'): ?>
          <?php // Declined: final for this listing, said kindly and with somewhere else to go ?>
          <h2 class="panel-title" id="interest-title"><?= e($owner_first) ?> chose someone else</h2>
          <p class="listing-interest-text">Your request was not accepted this time. There are other plants looking for a home.</p>
          <a class="btn btn-primary listing-interest-btn" href="<?= e(url('community.php?tab=exchange')) ?>"><?= icon('repeat') ?> Browse the exchange</a>

        <?php elseif ($my_interest): ?>
          <?php // State B: the request was sent. Contact details only once the owner has accepted it. ?>
          <?php if ($contact): ?>
            <h2 class="visually-hidden" id="interest-title">Your request was accepted</h2>
            <p class="alert alert-success listing-sent"><?= icon('check') ?> <span><?= e($owner_first) ?> accepted your request<?= $my_interest['responded_at'] !== null ? ' · ' . e(format_day($my_interest['responded_at'])) : '' ?></span></p>
            <?php partial('contact-list', ['contact' => $contact, 'intro' => 'Contact ' . $owner_first . ' to arrange ' . $arrange]); ?>
          <?php else: ?>
            <h2 class="panel-title" id="interest-title">Request sent</h2>
            <p class="listing-interest-text">
              Sent <?= e(format_day($my_interest['created_at'])) ?>.
              <?php if ($is_reserved): ?>
                The plant is reserved for someone else for now. Your request stays in line in case that falls through.
              <?php else: ?>
                When <?= e($owner_first) ?> accepts, you see the <?= e($shared_words) ?> here to arrange <?= e($arrange) ?>.
              <?php endif; ?>
            </p>
          <?php endif; ?>
          <?php if ($my_interest['message'] !== null): ?>
            <p class="listing-note"><span class="listing-note-label">Your note</span> <span class="listing-note-text"><?= e($my_interest['message']) ?></span></p>
          <?php endif; ?>
          <form class="listing-interest-actions" method="post" action="<?= e($form_action) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="withdraw">
            <button type="submit" class="btn btn-ghost listing-withdraw">Withdraw request</button>
          </form>

        <?php else: ?>
          <?php // State A: before interest. The member's own details are not shared: the owner sees only the request. ?>
          <h2 class="visually-hidden" id="interest-title">Show interest</h2>
          <?php if ($just_withdrawn): ?>
            <p class="alert listing-withdrawn" role="status"><?= icon('info') ?> <span>Request withdrawn. <?= e($owner_first) ?> no longer sees your request.</span></p>
          <?php endif; ?>
          <?php if ($is_reserved): ?>
            <p class="listing-interest-text">Reserved for another member. You can still ask, in case that falls through.</p>
          <?php endif; ?>
          <form method="post" action="<?= e($form_action) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="interest">
            <div class="field">
              <label class="field-label" for="interest-note">Add a short note <span class="field-optional">(optional)</span></label>
              <textarea class="input" id="interest-note" name="note" rows="3" maxlength="300" aria-describedby="interest-note-hint"
                        placeholder="Hi <?= e($owner_first) ?>, …"></textarea>
              <p class="field-hint" id="interest-note-hint">Up to 300 characters. <?= e($owner_first) ?> sees it with your request.</p>
            </div>
            <button type="submit" class="btn btn-primary listing-interest-btn">I'm interested</button>
          </form>
          <p class="listing-privacy"><?= icon('lock') ?> <span>Your contact is not shared. When <?= e($owner_first) ?> accepts, you see the <?= e($shared_words) ?> to arrange <?= e($arrange) ?>.</span></p>
        <?php endif; ?>

        <?php if ($can_ask): ?>
          <a class="btn btn-secondary listing-interest-btn listing-ask" href="<?= e(url('messages.php?' . ($chat_id ? 'id=' . $chat_id : 'listing=' . $listing['id']))) ?>"><?= icon('message-circle') ?> <?= $chat_id ? 'Open your chat with ' . e($owner_first) : 'Ask about this plant' ?></a>
        <?php endif; ?>
      </section>
    </div>

    <section class="listing-about" aria-labelledby="about-title">
      <h2 class="listing-about-title" id="about-title">About this plant</h2>
      <p class="listing-description"><?= e($listing['description']) ?></p>
      <dl class="listing-details">
        <div>
          <dt>Species</dt>
          <dd>
            <?= e($listing['common_name'] ?? 'Not known') ?>
            <?php // "Aloe vera (Aloe vera)" says nothing twice: the scientific name only when it differs. A species the
                  // owner typed has no scientific name at all: no empty brackets then. ?>
            <?php if ($listing['scientific_name'] !== null && $listing['scientific_name'] !== $listing['common_name']): ?>
              <span class="scientific-name">(<?= e($listing['scientific_name']) ?>)</span>
            <?php endif; ?>
          </dd>
        </div>
        <?php if ($listing['size'] !== null): ?>
          <div><dt>Size</dt><dd><?= e($listing['size']) ?></dd></div>
        <?php endif; ?>
        <?php if ($listing['plant_condition'] !== null): ?>
          <div><dt>Condition</dt><dd><?= e($listing['plant_condition']) ?></dd></div>
        <?php endif; ?>
        <?php // Where to collect it: the town, and how far from its centre the owner said (the pick-up slider) ?>
        <?php if ($listing['km_from_town'] !== null): ?>
          <div>
            <dt>Pick-up</dt>
            <dd><?= $listing['km_from_town'] === 0 ? 'In ' . e($listing['location']) : 'About ' . e($listing['km_from_town']) . ' km from ' . e($listing['location']) ?></dd>
          </div>
        <?php endif; ?>
        <?php // What the owner filed it under on Create Listing: the same words as the Exchange filters, so a visitor
              // sees why it matched. Light and watering only when the owner was sure. ?>
        <?php if ($listing['categories']): ?>
          <div>
            <dt>Category</dt>
            <dd class="listing-categories">
              <?php foreach ($listing['categories'] as $key): ?>
                <span class="badge badge-tag"><?= icon(listing_categories()[$key]['icon']) ?> <?= e(listing_categories()[$key]['label']) ?></span>
              <?php endforeach; ?>
            </dd>
          </div>
        <?php endif; ?>
        <?php if ($listing['light_level'] !== null): ?>
          <div><dt>Light</dt><dd><?= e(light_levels()[$listing['light_level']]) ?></dd></div>
        <?php endif; ?>
        <?php if ($listing['water_need'] !== null): ?>
          <div><dt>Watering</dt><dd><?= e(water_needs()[$listing['water_need']]) ?></dd></div>
        <?php endif; ?>
        <?php if ($source_plant): ?>
          <?php // Link to the plant's story (p18, element 3). "See her story" on p18: no he or she in page text. ?>
          <div>
            <dt>Comes from</dt>
            <dd>
              <?= e($source_plant['nickname']) ?> ·
              <a class="listing-story-link" href="<?= e(url('plant.php?id=' . $source_plant['id'])) ?>">See the story<span class="visually-hidden"> of <?= e($source_plant['nickname']) ?></span></a>
            </dd>
          </div>
        <?php endif; ?>
      </dl>
    </section>

    <div class="listing-side listing-side-bottom">
      <?php // Owner trust card (p18, element 5). Never contact details: those are only in the interest card, after interest. ?>
      <aside class="panel listing-owner" aria-labelledby="owner-title">
        <h2 class="label" id="owner-title">Offered by</h2>
        <div class="listing-owner-member">
          <?php partial('avatar', ['member' => $owner]); ?>
          <span>
            <strong><?= e($owner['full_name']) ?></strong>
            <span class="text-small">@<?= e($owner['username']) ?> · <?= e($owner['location']) ?></span>
          </span>
        </div>
        <p class="listing-owner-stats">
          <?php partial('rating', ['rating' => $owner]); ?>
          <span>· <?= e(count_words($owner['swap_count'], 'swap', 'swaps')) ?> · since <?= e(date('M Y', strtotime($owner['created_at']))) ?></span>
        </p>
        <a class="btn btn-secondary listing-owner-btn" href="<?= e($owner_url) ?>">View profile</a>
      </aside>

      <?php // Safe swapping tips (p18, element 7) ?>
      <aside class="panel listing-tips" aria-labelledby="tips-title">
        <h2 class="panel-title" id="tips-title"><?= icon('shield') ?> Safe swapping</h2>
        <ul class="listing-tips-list">
          <li><?= icon('check') ?> Meet in a public place</li>
          <li><?= icon('check') ?> Check the plant before you swap</li>
          <li><?= icon('check') ?> Rate each other afterwards</li>
        </ul>
        <a class="listing-tips-link" href="<?= e(url('about.php#guidelines')) ?>">Read the community guidelines</a>

        <?php // Report: <details> opens without JavaScript. The owner is never told who reported, or that someone did. ?>
        <?php if (!$is_owner): ?>
          <div class="listing-report" id="report">
            <?php if (!$current_user): ?>
              <a class="listing-report-link" href="<?= e($login_url) ?>"><?= icon('flag') ?> Log in to report this listing</a>
            <?php elseif (has_reported($current_user['id'], $listing['id'])): ?>
              <p class="listing-report-done"><?= icon('check') ?> <span>Thank you, your report is saved. The project team will look at it.</span></p>
            <?php else: ?>
              <details>
                <summary class="listing-report-link"><?= icon('flag') ?> Report this listing</summary>
                <form method="post" action="<?= e($form_action) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="report">
                  <fieldset class="form-fieldset">
                    <legend class="field-label">What is wrong?</legend>
                    <?php foreach (report_reasons() as $value => $label): ?>
                      <label class="check"><input type="radio" name="reason" value="<?= e($value) ?>" required> <span><?= e($label) ?></span></label>
                    <?php endforeach; ?>
                  </fieldset>
                  <div class="field">
                    <label class="field-label" for="report-note">Tell us more <span class="field-optional">(optional)</span></label>
                    <textarea class="input" id="report-note" name="note" rows="2" maxlength="300"></textarea>
                  </div>
                  <button type="submit" class="btn btn-secondary btn-sm">Send report</button>
                </form>
              </details>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </aside>
    </div>
  </div>

  <?php if ($similar): ?>
    <section class="listing-similar" aria-labelledby="similar-title">
      <h2 class="listing-similar-title" id="similar-title">Similar listings</h2>
      <ul class="listing-similar-grid">
        <?php foreach ($similar as $other): ?>
          <li>
            <p class="listing-similar-reason"><?= e($other['reason']) ?></p>
            <?php partial('listing-card', ['listing' => $other]); ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
