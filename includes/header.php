<?php
// Page frame, top half: the <head>, the top bar with the navigation, and the opening <main> tag (CORE-06).
// A page sets $page_title and then includes this file; includes/footer.php closes what is opened here.
// A page may also set $page_css, the name of one extra stylesheet in assets/css/ that only it needs (and $page_js,
// one extra script in assets/js/),
// and $hide_bottom_bar = true to leave out the phone bottom bar: inner pages with their own action bar (p23).
// For search engines and shared links a public page may also set (all optional):
//   $page_description  one or two sentences; $page_path  its one true address, e.g. 'listing.php?id=8';
//   $page_image        a photo for the preview; $page_noindex = true  do not show it in search results;
//   $structured        JSON-LD data (json_ld() in helpers.php)
// Expects $current_user from the page: a users row, or null for a visitor (mock data now, the session in stage B).
// The stylesheets go through asset_url(), which adds ?v=<last change time>: after a CSS change every browser
// loads the new file instead of an old copy it kept (Ctrl + F5 is no longer needed).

$is_member       = !empty($current_user);
// A page whose area depends on its data may set $nav_area itself: plant.php is My Garden for its owner, Community for others
$area            = $nav_area ?? current_area();
$show_bottom_bar = $is_member && empty($hide_bottom_bar);   // footer.php prints the phone bar when this is true
// The top bar's .site-header-member follows $is_member, not $show_bottom_bar: a member's bar holds more buttons, so
// layout.css hides its logo text on a tablet, also on a page without the bottom bar (Add plant).

// 'area' is the name current_area() returns for the pages that belong to the link.
$nav_links = $is_member
    ? [
        ['label' => 'Dashboard', 'href' => 'dashboard.php', 'area' => 'dashboard'],
        ['label' => 'My Garden', 'href' => 'garden.php',    'area' => 'garden'],
        // One link for the plants, the exchange and the people: they share the Community page (community.php)
        ['label' => 'Community', 'href' => 'community.php', 'area' => 'community'],
    ]
    : [
        ['label' => 'Community',    'href' => 'community.php',          'area' => 'community'],
        ['label' => 'How it works', 'href' => 'index.php#how-it-works', 'area' => null],
    ];

// The two AI tools share one menu, "Plant Tools" (members only).
$tool_links = [
    ['label' => 'Plant Identifier', 'href' => 'identify.php',     'icon' => 'sparkles'],
    ['label' => 'Health Check',     'href' => 'health-check.php', 'icon' => 'activity'],
];

// The header's own names ($bell_count, not $interest_count): a page's variables share this scope, and the
// Dashboard prints its own $interest_count after including this file, so a shared name would overwrite it.
if ($is_member) {
    $profile_url = url('user.php?u=' . urlencode($current_user['username']));
    // What waits in the exchange (exchange_todos()): new requests, an accepted one, a hand-over to confirm
    $bell_todos  = $current_user['exchange_todos'] ?? [];
    $bell_count  = array_sum(array_column($bell_todos, 'total'));
    $chat_count  = $current_user['unread_chats'] ?? 0;   // conversations with something new (chat-data.php)
    // Requests are answered on "Interests received"; everything else is about requests the member sent
    $bell_url    = url('my-exchanges.php' . ($bell_todos && !in_array('request', array_column($bell_todos, 'kind'), true) ? '?tab=sent' : ''));
}

// Pages a search engine may show. Everything else, every error page and every search result page is "noindex".
$public_pages = ['index.php', 'community.php', 'listing.php', 'plant.php', 'user.php', 'about.php', 'privacy.php', 'terms.php', 'register.php'];
$is_indexable = in_array(current_page(), $public_pages, true) && http_response_code() === 200 && empty($page_noindex);
$page_description = $page_description ?? 'PlantFolio gives every plant its own profile, care reminders and a story, and helps you swap cuttings with plant lovers near you.';
$canonical_url    = url($page_path ?? (current_page() === 'index.php' ? '' : current_page()));
// Social sites cannot show SVG drawings, so a plant that only has a sample drawing gets the site's own picture
$preview_image    = !empty($page_image) && !str_starts_with($page_image, 'mock/') && preg_match('/\.(jpg|png)$/', $page_image) ? photo_url($page_image) : url('assets/img/share.jpg');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($page_title ?? 'Welcome') ?> · PlantFolio</title>
  <?php // Shown under the page's name in search results ?>
  <meta name="description" content="<?= e($page_description) ?>">
  <?php if ($is_indexable): ?>
    <?php // canonical: the same page can have several addresses (?photo=2, ?saved=1); this is the one that counts ?>
    <link rel="canonical" href="<?= e($canonical_url) ?>">
    <?php // Open Graph: the title, text and picture WhatsApp, Facebook and others show when someone shares the link ?>
    <meta property="og:site_name" content="PlantFolio">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= e($page_title ?? 'PlantFolio') ?>">
    <meta property="og:description" content="<?= e($page_description) ?>">
    <meta property="og:url" content="<?= e($canonical_url) ?>">
    <meta property="og:image" content="<?= e($preview_image) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <?php if (!empty($structured)): ?>
      <?= json_ld($structured) ?>

    <?php endif; ?>
  <?php else: ?>
    <meta name="robots" content="noindex">
  <?php endif; ?>
  <link rel="icon" href="<?= e(asset_url('assets/img/favicon.svg')) ?>" type="image/svg+xml">
  <link rel="apple-touch-icon" href="<?= e(asset_url('assets/img/icon-180.png')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,600;1,400&family=Poppins:wght@400;500;600&display=swap">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/variables.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/components.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/layout.css')) ?>">
  <?php if (!empty($page_css)): ?>
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/' . $page_css)) ?>">
  <?php endif; ?>
  <?php // defer: the script waits until the whole page is read, so the elements it looks for exist ?>
  <script src="<?= e(asset_url('assets/js/app.js')) ?>" defer></script>
  <?php // A page may add its own scripts, like $page_css: $page_js = 'plant.js', or a list: ['plant.js', 'care-guide.js'] ?>
  <?php foreach ((array) ($page_js ?? []) as $script): ?>
    <script src="<?= e(asset_url('assets/js/' . $script)) ?>" defer></script>
  <?php endforeach; ?>
</head>
<body<?= $show_bottom_bar ? ' class="has-bottom-bar"' : '' ?>>
  <a class="skip-link" href="#main">Skip to content</a>

  <header class="site-header<?= $is_member ? ' site-header-member' : '' ?>">
    <div class="container site-header-inner">
      <?php // A member's home is the Dashboard; a visitor's is the top of the Landing page ?>
      <a class="logo" href="<?= e(url($is_member ? 'dashboard.php' : 'index.php')) ?>" aria-label="PlantFolio home">
        <span class="logo-mark"><?= icon('leaf') ?></span>
        <span class="logo-text">PlantFolio</span>
      </a>

      <nav class="site-nav" aria-label="Main">
        <?php foreach ($nav_links as $link): ?>
          <a class="nav-link<?= $link['area'] === $area ? ' is-active' : '' ?>" href="<?= e(url($link['href'])) ?>"<?= nav_current($link['area'] === $area, $link['href']) ?>><?= e($link['label']) ?></a>
        <?php endforeach; ?>

        <?php if ($is_member): ?>
          <!-- <details> opens and closes by itself, so the menu works without JavaScript.
               Menus that share a name close each other: only one is open at a time. -->
          <details class="menu" name="site-menu">
            <summary class="nav-link<?= $area === 'tools' ? ' is-active' : '' ?>">
              <?= icon('sparkles') ?> Plant Tools <span class="menu-chevron"><?= icon('chevron-down') ?></span>
            </summary>
            <div class="menu-panel">
              <?php foreach ($tool_links as $link): ?>
                <a class="menu-item" href="<?= e(url($link['href'])) ?>"<?= $link['href'] === current_page() ? ' aria-current="page"' : '' ?>><?= icon($link['icon']) ?> <?= e($link['label']) ?></a>
              <?php endforeach; ?>
            </div>
          </details>
        <?php endif; ?>
      </nav>

      <div class="header-actions">
        <?php if ($is_member): ?>
          <?php // No Search or Add plant buttons here: search is on Community, Add plant on My Garden (and the phone's + menu) ?>
          <a class="icon-btn" href="<?= e($bell_url) ?>" aria-label="Notifications<?= $bell_count > 0 ? ': ' . e($bell_count) . ' new' : '' ?>">
            <?= icon('bell') ?>
            <?php if ($bell_count > 0): ?><span class="icon-btn-dot"></span><?php endif; ?>
          </a>
          <a class="icon-btn" href="<?= e(url('messages.php')) ?>" aria-label="Messages<?= $chat_count > 0 ? ': ' . e(count_words($chat_count, 'unread conversation', 'unread conversations')) : '' ?>"<?= nav_current($area === 'messages', 'messages.php') ?>>
            <?= icon('message-circle') ?>
            <?php // Conversations, not messages. The label above says the exact number, so the short one is hidden from it ?>
            <?php if ($chat_count > 0): ?><span class="icon-btn-count" aria-hidden="true"><?= e($chat_count > 9 ? '9+' : $chat_count) ?></span><?php endif; ?>
          </a>
          <details class="menu" name="site-menu">
            <?php // The name starts with the initials people see, so "click NP" works with voice control (WCAG 2.5.3) ?>
            <summary class="avatar-toggle" aria-label="<?= empty($current_user['avatar']) ? e(initials($current_user['full_name'])) . ', account menu' : 'Account menu' ?>"><?php partial('avatar', ['member' => $current_user]); ?></summary>
            <div class="menu-panel menu-panel-right">
              <div class="menu-head">
                <strong><?= e($current_user['full_name']) ?></strong>
                <span class="text-small">@<?= e($current_user['username']) ?></span>
              </div>
              <?php // Marked only on the page itself: your own profile ('profile' area on user.php) and Settings ?>
              <a class="menu-item" href="<?= e($profile_url) ?>"<?= nav_current($area === 'profile' && current_page() === 'user.php', $profile_url) ?>><?= icon('user') ?> My public profile</a>
              <a class="menu-item" href="<?= e(url('settings.php')) ?>"<?= nav_current(current_page() === 'settings.php', 'settings.php') ?>><?= icon('settings') ?> Settings</a>
              <?php // A form, not a link: logging out changes the session, so it is a POST with the CSRF token.
                    // As a plain link, any other website could log a member out with one hidden <img>. ?>
              <form method="post" action="<?= e(url('logout.php')) ?>">
                <?= csrf_field() ?>
                <button class="menu-item" type="submit"><?= icon('log-out') ?> Log out</button>
              </form>
            </div>
          </details>
        <?php else: ?>
          <a class="btn btn-ghost btn-sm header-login" href="<?= e(url('login.php')) ?>">Log in</a>
          <a class="btn btn-primary btn-sm" href="<?= e(url('register.php')) ?>">Join free</a>
          <!-- Phone only: the links that do not fit in the bar -->
          <details class="menu header-menu-mobile" name="site-menu">
            <summary class="icon-btn" aria-label="Menu"><?= icon('menu') ?></summary>
            <div class="menu-panel menu-panel-right">
              <?php foreach ($nav_links as $link): ?>
                <a class="menu-item" href="<?= e(url($link['href'])) ?>"><?= e($link['label']) ?></a>
              <?php endforeach; ?>
              <hr class="menu-divider">
              <a class="menu-item" href="<?= e(url('login.php')) ?>">Log in</a>
            </div>
          </details>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main id="main" class="site-main">
