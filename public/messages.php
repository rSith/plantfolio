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
$listing = null;   // id, title, photo, status of the listing it is about
$problem = null;   // title and text when there is nothing to show

if (get_text('id') !== '') {
    $chat_id = id_param('id');
    $chat    = $chat_id !== null ? (member_chats($me, $chat_id)[0] ?? null) : null;
    if ($chat) {
        $other = ['username' => $chat['username'], 'full_name' => $chat['full_name'], 'avatar' => $chat['avatar']];
        if ($chat['listing_id'] !== null) {
            $listing = ['id' => $chat['listing_id'], 'title' => $chat['listing_title'], 'photo' => $chat['listing_photo'], 'status' => $chat['listing_status']];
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
$other_first = $other ? first_name($other['full_name']) : '';
$form_url    = $chat ? url('messages.php?id=' . $chat['id'])
             : query_url('messages.php', ['listing' => $listing['id'] ?? '', 'to' => $listing ? '' : ($other['username'] ?? '')]);

$page_title = $problem ? $problem[0] : ($other ? 'Messages with ' . $other['full_name'] : 'Messages');
$page_css   = 'messages.css';
include __DIR__ . '/../includes/header.php';
?>
<div class="container page messages<?= $is_detail ? ' is-detail' : '' ?>">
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
    <nav class="panel chat-list" aria-label="Conversations">
      <?php if (!$chats): ?>
        <p class="panel-empty">No conversations yet.</p>
      <?php endif; ?>
      <ul>
        <?php foreach ($chats as $row): ?>
          <li>
            <a class="chat-row<?= $row['unread_count'] > 0 ? ' is-unread' : '' ?>" href="<?= e(url('messages.php?id=' . $row['id'])) ?>"<?= $chat && $row['id'] === $chat['id'] ? ' aria-current="page"' : '' ?>>
              <?php partial('avatar', ['member' => $row]); ?>
              <span class="chat-row-text">
                <span class="chat-row-head">
                  <span class="chat-row-name"><?= e($row['full_name']) ?></span>
                  <span class="chat-row-time"><?= e(time_ago($row['last_at'])) ?></span>
                </span>
                <?php if ($row['listing_title'] !== null): ?>
                  <span class="chat-row-listing"><?= icon('repeat') ?> <?= e($row['listing_title']) ?></span>
                <?php endif; ?>
                <span class="chat-row-last"><?= $row['last_sender_id'] === $me ? 'You: ' : '' ?><?= e(excerpt($row['last_body'], 80)) ?></span>
                <?php if (!$row['is_starter'] && $row['status'] === 'pending'): ?>
                  <span class="badge badge-warning">New request</span>
                <?php elseif (chat_is_waiting($row)): ?>
                  <span class="badge badge-neutral">Waiting for a reply</span>
                <?php elseif ($row['unread_count'] > 0): ?>
                  <span class="badge badge-due"><?= e($row['unread_count']) ?> new</span>
                <?php endif; ?>
              </span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </nav>

    <?php if ($problem): ?>
      <section class="panel chat">
        <?php partial('empty-state', [
            'title'   => $problem[0],
            'text'    => $problem[1],
            'actions' => [['label' => 'All messages', 'href' => 'messages.php', 'icon' => 'message-circle']],
        ]); ?>
      </section>

    <?php elseif ($chat || $compose): ?>
      <section class="panel chat" aria-labelledby="chat-title">
        <a class="back-link chat-back" href="<?= e(url('messages.php')) ?>"><?= icon('arrow-left') ?> All messages</a>
        <div class="chat-head">
          <?php partial('avatar', ['member' => $other]); ?>
          <div>
            <h2 class="chat-title" id="chat-title"><?= e($other['full_name']) ?></h2>
            <a class="chat-handle" href="<?= e(query_url('user.php', ['u' => $other['username']])) ?>">@<?= e($other['username']) ?></a>
          </div>
        </div>

        <?php if ($listing): ?>
          <a class="chat-listing" href="<?= e(url('listing.php?id=' . $listing['id'])) ?>">
            <img class="thumb" src="<?= e(photo_small_url($listing['photo'])) ?>" alt="" width="48" height="48">
            <span class="chat-listing-text"><span class="text-small">About this listing</span> <strong><?= e($listing['title']) ?></strong></span>
            <?php if ($listing['status'] !== 'open'): ?><span class="badge badge-neutral">Closed</span><?php endif; ?>
          </a>
        <?php endif; ?>

        <?php if ($chat): ?>
          <?php // tabindex: the history scrolls inside its own box, so a keyboard must be able to reach it ?>
          <div class="chat-history" tabindex="0" role="region" aria-label="Messages with <?= e($other['full_name']) ?>">
            <div>
              <?php if ($history['has_older']): ?>
                <a class="btn btn-ghost btn-sm chat-older" href="<?= e(url('messages.php?id=' . $chat['id'] . '&before=' . $history['messages'][0]['id'])) ?>">Show earlier messages</a>
              <?php endif; ?>
              <?php if (!$history['messages']): ?>
                <p class="panel-empty">There are no earlier messages.</p>
              <?php endif; ?>
              <ol class="chat-messages">
                <?php foreach ($history['messages'] as $message): ?>
                  <?php $is_mine = $message['sender_id'] === $me; ?>
                  <li class="chat-message<?= $is_mine ? ' is-mine' : '' ?>">
                    <span class="visually-hidden"><?= $is_mine ? 'You' : e($other_first) ?>:</span>
                    <p class="chat-bubble"><?= e($message['body']) ?></p>
                    <time class="chat-time" datetime="<?= e(date('c', strtotime($message['created_at']))) ?>"><?= e(date('j M Y, H:i', strtotime($message['created_at']))) ?></time>
                  </li>
                <?php endforeach; ?>
              </ol>
              <?php if ($before_id !== null): ?>
                <a class="btn btn-ghost btn-sm chat-older" href="<?= e(url('messages.php?id=' . $chat['id'])) ?>">Back to the latest messages</a>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>

        <div class="chat-write" id="write">
          <?php if ($is_waiting): ?>
            <p class="alert"><?= icon('clock') ?> <span>Message sent. You can write again when <?= e($other_first) ?> replies.</span></p>
          <?php else: ?>
            <?php if ($is_request): ?>
              <p class="alert"><?= icon('info') ?> <span><?= e($other_first) ?> wrote to you for the first time. They can write again only after you reply.</span></p>
            <?php elseif ($compose): ?>
              <p class="alert"><?= icon('info') ?> <span>You can send one message. When <?= e($other_first) ?> replies, you can both keep writing.</span></p>
            <?php endif; ?>
            <form method="post" action="<?= e($form_url) ?>#write">
              <?= csrf_field() ?>
              <div class="field">
                <label class="field-label" for="chat-body">Message to <?= e($other_first) ?></label>
                <textarea class="input" id="chat-body" name="body" rows="3" maxlength="<?= e(MESSAGE_MAX) ?>" required
                          aria-describedby="chat-body-hint<?= $body_error ? ' chat-body-error' : '' ?>"<?= $body_error ? ' aria-invalid="true"' : '' ?>><?= e($body) ?></textarea>
                <?php if ($body_error): ?>
                  <p class="field-error" id="chat-body-error"><?= e($body_error) ?></p>
                <?php endif; ?>
                <p class="field-hint" id="chat-body-hint">Be careful with phone numbers and addresses. An exchange is agreed on the listing, not here.</p>
              </div>
              <button class="btn btn-primary" type="submit">Send message</button>
            </form>
          <?php endif; ?>
        </div>
      </section>

    <?php else: ?>
      <section class="panel chat chat-none">
        <p class="panel-empty"><?= icon('message-circle') ?> Choose a conversation to read it.</p>
      </section>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
