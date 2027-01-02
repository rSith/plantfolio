<?php
// Messages (COM-20): the member's private chats, and one chat with its history and a box to write in. Login required.
//   messages.php               the list
//   messages.php?id=5          one conversation (only for its two members; for anyone else it does not exist)
//   messages.php?to=dinesh.greens · ?listing=12   write the first message, from a profile or a listing
// First contact is one message: the sender waits until the other member replies (write_message() in chat-data.php).
// Chat never changes an exchange: requests, reservations and hand-overs stay on the listing and in My exchanges.

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/mock-data.php';   // also chat-data.php
require_login();

$me = $current_user['id'];

/** A number from the address, or null for anything else: "abc", "-1", a hand-made id[]=1 or one too long for the column. */
function id_param(string $name): ?int
{
    $value = get_text($name);
    return preg_match('/^[1-9][0-9]{0,8}\z/', $value) ? (int) $value : null;
}

// ── Which conversation ──────────────────────────────────
// $chat: a saved one. $compose: the first message to $other, about $listing or not. Neither: only the list, or not found.

$chat    = null;
$compose = false;
$other   = null;   // the other member: username, full_name, avatar
$listing = null;   // id, title, photo, status, type of the listing it is about
$problem = null;   // title and text when there is nothing to show

if (get_text('id') !== '') {
    $chat_id = id_param('id');
    $chat    = $chat_id !== null ? (member_chats($me, $chat_id)[0] ?? null) : null;
    if ($chat) {
        $other = ['username' => $chat['username'], 'full_name' => $chat['full_name'], 'avatar' => $chat['avatar']];
        if ($chat['listing_id'] !== null) {
            $listing = ['id' => $chat['listing_id'], 'title' => $chat['listing_title'], 'photo' => $chat['listing_photo'],
                        'status' => $chat['listing_status'], 'type' => $chat['listing_type']];
        }
    } else {
        // Missing, or between two other members: the same answer, so nobody learns which ids exist
        $problem = ['Conversation not found', 'This conversation does not exist, or it is not yours.'];
    }
} elseif (get_text('listing') !== '' || get_text('to') !== '') {
    if (get_text('listing') !== '') {
        foreach ($mock_listings as $row) {
            if ($row['id'] === id_param('listing')) {
                $listing = $row;
                $other   = $mock_users[$row['user_id']] ?? null;
            }
        }
        $problem = ['Listing not found', 'This listing does not exist, or its owner has removed it.'];
    } else {
        foreach ($mock_users as $row) {
            if ($row['username'] === mb_strtolower(get_text('to'))) {
                $other = $row;
            }
        }
        $problem = ['Member not found', 'There is no member with this username.'];
    }

    if ($other) {
        $problem  = null;
        $existing = $other['id'] !== $me ? find_chat($me, $other['id'], $listing['id'] ?? null) : null;
        if ($other['id'] === $me || ($existing && $_SERVER['REQUEST_METHOD'] !== 'POST')) {
            // Nobody writes to themselves; and a chat that exists already is opened instead of started again
            header('Location: ' . url('messages.php' . ($existing ? '?id=' . $existing : '')));
            exit;
        }
        if ($listing && $listing['status'] !== 'open' && !$existing) {
            $problem = ['This listing is closed', 'It no longer takes questions. There are other plants looking for a home.'];
        } else {
            $compose = true;
        }
    }
}

// ── Send ────────────────────────────────────────────────
// Post/Redirect/Get, like every form. Who sends is the session, never the form; whether they may is checked in the SQL.

$body       = '';
$body_error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    // The browser sends a line break as two characters (\r\n) but its maxlength counts one
    $body = trim(str_replace("\r\n", "\n", post_text('body')));
    if ($chat || $compose) {
        $body_error = message_problem($body);
        if ($body_error === null) {
            $sent_id = $chat
                ? (send_message($me, $chat['id'], $body) ? $chat['id'] : null)
                : start_chat($me, $other['id'], $listing['id'] ?? null, $body);
            // Not sent (still waiting for a reply, or the listing closed a moment ago): the chat or the page says why
            $sent_id = $sent_id ?? $chat['id'] ?? find_chat($me, $other['id'], $listing['id'] ?? null);
            header('Location: ' . ($sent_id ? url('messages.php?id=' . $sent_id) . '#write' : query_url('messages.php', ['listing' => $listing['id'] ?? '', 'to' => $listing ? '' : $other['username']])));
            exit;
        }
    }
}

// ── History ─────────────────────────────────────────────

$history   = ['messages' => [], 'has_older' => false];
$before_id = id_param('before');   // "Show earlier messages": the page before this message
if ($chat) {
    $history = chat_messages($me, $chat['id'], $before_id);
    if ($history['messages']) {
        mark_chat_read($me, $chat['id'], end($history['messages'])['id']);
    }
}
$is_waiting = $chat && chat_is_waiting($chat);
$is_request = $chat && !$chat['is_starter'] && $chat['status'] === 'pending';

$chats = member_chats($me);   // after mark_chat_read(), so the open chat is not shown as unread
$current_user['unread_chats'] = unread_chat_count($me);

if ($problem) {
    http_response_code(404);
}
$is_detail   = $chat || $compose || $problem;   // a phone shows the list or the chat, never both
$is_open     = $chat || $compose;               // on a phone an open chat fills the whole screen (messages.css)
$other_first = $other ? first_name($other['full_name']) : '';
$form_url    = $chat ? url('messages.php?id=' . $chat['id'])
             : query_url('messages.php', ['listing' => $listing['id'] ?? '', 'to' => $listing ? '' : ($other['username'] ?? '')]);

$page_title = $problem ? $problem[0] : ($other ? 'Messages with ' . $other['full_name'] : 'Messages');
$page_css   = 'messages.css';
$page_js    = 'messages.js';
$hide_bottom_bar = $is_open;   // the box to write in takes its place; the back button leads to the list
include __DIR__ . '/../includes/header.php';
?>
<div class="container page messages<?= $is_detail ? ' is-detail' : '' ?><?= $is_open ? ' is-open' : '' ?>">
  <h1 class="messages-title">Messages</h1>

  <?php if (!$chats && !$is_detail): ?>
    <section class="panel">
      <?php partial('empty-state', [
          'title'   => 'No messages yet',
          'text'    => 'Ask about a plant on its listing, or press Message on a member’s profile.',
          'actions' => [
              ['label' => 'Browse the exchange', 'href' => 'community.php?tab=exchange', 'icon' => 'repeat'],
              ['label' => 'Find people', 'href' => 'community.php?tab=people', 'icon' => 'users'],
          ],
      ]); ?>
    </section>
  <?php else: ?>
  <div class="messages-layout">
    <nav class="chat-list" aria-label="Conversations">
      <?php if (!$chats): ?>
        <p class="chat-list-empty">Your conversations will be listed here.</p>
      <?php endif; ?>
      <ul>
        <?php foreach ($chats as $row): ?>
          <li>
            <a class="chat-row<?= $row['unread_count'] > 0 ? ' is-unread' : '' ?>" href="<?= e(url('messages.php?id=' . $row['id'])) ?>"<?= $chat && $row['id'] === $chat['id'] ? ' aria-current="page"' : '' ?>>
              <?php partial('avatar', ['member' => $row]); ?>
              <span class="chat-row-text">
                <span class="chat-row-line">
                  <span class="chat-row-name"><?= e($row['full_name']) ?></span>
                  <time class="chat-row-time" datetime="<?= e(date('c', strtotime($row['last_at']))) ?>"><?= e(chat_time($row['last_at'])) ?></time>
                </span>
                <?php if ($row['listing_title'] !== null): ?>
                  <span class="chat-row-listing"><?= icon('leaf') ?> <?= e($row['listing_title']) ?></span>
                <?php endif; ?>
                <span class="chat-row-line">
                  <span class="chat-row-last"><?= $row['last_sender_id'] === $me ? 'You: ' : '' ?><?= e(excerpt($row['last_body'], 80)) ?></span>
                  <?php if ($row['unread_count'] > 0): ?>
                    <span class="chat-row-count"><?= e($row['unread_count'] > 99 ? '99+' : $row['unread_count']) ?><span class="visually-hidden"> unread</span></span>
                  <?php endif; ?>
                </span>
                <?php if (!$row['is_starter'] && $row['status'] === 'pending'): ?>
                  <span class="badge badge-warning">New request</span>
                <?php elseif (chat_is_waiting($row)): ?>
                  <span class="badge badge-neutral">Waiting for a reply</span>
                <?php endif; ?>
              </span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </nav>

    <?php if ($problem): ?>
      <section class="chat">
        <?php partial('empty-state', [
            'title'   => $problem[0],
            'text'    => $problem[1],
            'actions' => [['label' => 'All messages', 'href' => 'messages.php', 'icon' => 'message-circle']],
        ]); ?>
      </section>

    <?php elseif ($is_open): ?>
      <section class="chat" aria-labelledby="chat-title">
        <div class="chat-head">
          <a class="icon-btn chat-back" href="<?= e(url('messages.php')) ?>" aria-label="All messages"><?= icon('arrow-left') ?></a>
          <?php partial('avatar', ['member' => $other]); ?>
          <div class="chat-who">
            <h2 class="chat-title" id="chat-title"><?= e($other['full_name']) ?></h2>
            <a class="chat-handle" href="<?= e(query_url('user.php', ['u' => $other['username']])) ?>">@<?= e($other['username']) ?></a>
          </div>
          <details class="menu" name="site-menu">
            <summary class="icon-btn" aria-label="More actions for this conversation"><?= icon('ellipsis') ?></summary>
            <div class="menu-panel menu-panel-right">
              <a class="menu-item" href="<?= e(query_url('user.php', ['u' => $other['username']])) ?>"><?= icon('user') ?> View profile</a>
              <a class="menu-item" href="<?= e(url('about.php#guidelines')) ?>"><?= icon('info') ?> Community guidelines</a>
            </div>
          </details>
        </div>

        <?php if ($listing): ?>
          <a class="chat-listing" href="<?= e(url('listing.php?id=' . $listing['id'])) ?>">
            <img class="thumb" src="<?= e(photo_small_url($listing['photo'])) ?>" alt="" width="40" height="40">
            <span class="chat-listing-text"><span class="text-small">About this listing</span> <strong><?= e($listing['title']) ?></strong></span>
            <?php if ($listing['status'] === 'open'): ?>
              <span class="badge badge-tag"><?= e(listing_type($listing['type'])['label']) ?></span>
            <?php else: ?>
              <span class="badge badge-neutral">Closed</span>
            <?php endif; ?>
            <?= icon('chevron-right') ?>
          </a>
        <?php endif; ?>

        <?php if ($chat): ?>
          <?php // tabindex: the history scrolls inside its own box, so a keyboard must be able to reach it ?>
          <div class="chat-history" tabindex="0" role="region" aria-label="Messages with <?= e($other['full_name']) ?>">
            <div>
              <?php if ($history['has_older']): ?>
                <a class="btn btn-ghost btn-sm chat-older" href="<?= e(url('messages.php?id=' . $chat['id'] . '&before=' . $history['messages'][0]['id'])) ?>">Show earlier messages</a>
              <?php elseif ($history['messages']): ?>
                <p class="chat-tip"><?= icon('shield') ?> <span>Be careful with phone numbers and addresses. An exchange is agreed on the listing, not here.</span></p>
              <?php else: ?>
                <p class="chat-tip">There are no earlier messages.</p>
              <?php endif; ?>
              <ol class="chat-messages">
                <?php foreach (group_messages($history['messages']) as $message): ?>
                  <?php $is_mine = $message['sender_id'] === $me; ?>
                  <?php if ($message['new_day']): ?>
                    <li class="chat-day"><?= e(chat_day($message['created_at'])) ?></li>
                  <?php endif; ?>
                  <li class="chat-message<?= $is_mine ? ' is-mine' : '' ?><?= $message['is_last'] ? ' is-last' : '' ?>">
                    <?php if ($message['is_first']): ?><span class="visually-hidden"><?= $is_mine ? 'You' : e($other_first) ?>:</span><?php endif; ?>
                    <p class="chat-bubble"><?= e($message['body']) ?></p>
                    <?php if ($message['is_last']): ?>
                      <time class="chat-time" datetime="<?= e(date('c', strtotime($message['created_at']))) ?>"><?= e(date('H:i', strtotime($message['created_at']))) ?></time>
                    <?php endif; ?>
                  </li>
                <?php endforeach; ?>
              </ol>
              <?php if ($before_id !== null): ?>
                <a class="btn btn-ghost btn-sm chat-older" href="<?= e(url('messages.php?id=' . $chat['id'])) ?>">Back to the latest messages</a>
              <?php endif; ?>
            </div>
          </div>
        <?php else: ?>
          <?php // The first message: what will happen is said where the messages will be ?>
          <div class="chat-history chat-intro">
            <div>
              <h3 class="chat-intro-title"><?= $listing ? 'Ask ' . e($other_first) . ' about this plant' : 'Say hello to ' . e($other_first) ?></h3>
              <p id="chat-intro-text">You can send one message. When <?= e($other_first) ?> replies, you can both keep writing.</p>
              <p class="chat-tip"><?= icon('shield') ?> <span>Be careful with phone numbers and addresses. An exchange is agreed on the listing, not here.</span></p>
            </div>
          </div>
        <?php endif; ?>

        <div class="chat-write" id="write">
          <?php if ($is_waiting): ?>
            <p class="alert"><?= icon('clock') ?> <span>Message sent. You can write again when <?= e($other_first) ?> replies.</span></p>
          <?php else: ?>
            <?php if ($is_request): ?>
              <p class="alert"><?= icon('info') ?> <span><?= e($other_first) ?> wrote to you for the first time. They can write again only after you reply.</span></p>
            <?php endif; ?>
            <form class="chat-form" method="post" action="<?= e($form_url) ?>#write">
              <?= csrf_field() ?>
              <label class="visually-hidden" for="chat-body">Message to <?= e($other_first) ?></label>
              <textarea class="input" id="chat-body" name="body" rows="2" maxlength="<?= e(MESSAGE_MAX) ?>" required placeholder="Write to <?= e($other_first) ?>"
                        aria-describedby="chat-body-left<?= $compose ? ' chat-intro-text' : '' ?><?= $body_error ? ' chat-body-error' : '' ?>"<?= $body_error ? ' aria-invalid="true"' : '' ?>><?= e($body) ?></textarea>
              <button class="btn btn-primary" type="submit">Send</button>
              <?php if ($body_error): ?>
                <p class="field-error" id="chat-body-error"><?= e($body_error) ?></p>
              <?php endif; ?>
              <?php // Filled by messages.js near the limit; empty and invisible until then ?>
              <p class="field-hint" id="chat-body-left"></p>
            </form>
          <?php endif; ?>
        </div>
      </section>

    <?php else: ?>
      <section class="chat chat-none">
        <span class="chat-none-icon"><?= icon('message-circle') ?></span>
        <h2 class="chat-none-title">Choose a conversation</h2>
        <p>To start a new one, ask about a plant on its listing or press Message on a member’s profile.</p>
      </section>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
