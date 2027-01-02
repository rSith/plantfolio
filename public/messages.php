<?php
// Messages (COM-20): the member's private chats, and one chat with its history and a box to write in. Login required.
//   messages.php               the list
//   messages.php?filter=unread the list, only unread conversations; also requests, and ignored (the link under Requests)
//   messages.php?id=5          one conversation (only for its two members; for anyone else it does not exist)
//   messages.php?id=5&confirm=block   the Block or Report form in the page; with JavaScript it is a popup instead
//   messages.php?to=dinesh.greens · ?listing=12   write the first message, from a profile or a listing
// First contact is one message: the sender waits until the other member replies (write_message() in chat-data.php). Until
// then it is a request, and its recipient can reply (which accepts it) or ignore it. The sender is not told.
// Chat never changes an exchange: requests, reservations and hand-overs stay on the listing and in My exchanges.

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/mock-data.php';   // also chat-data.php
require_once __DIR__ . '/../includes/limits.php';
require_login();

$me = $current_user['id'];

/** A number from the address, or null for anything else: "abc", "-1", a hand-made id[]=1 or one too long for the column. */
function id_param(string $name): ?int
{
    $value = get_text($name);
    return preg_match('/^[1-9][0-9]{0,8}\z/', $value) ? (int) $value : null;
}

$filter = get_text('filter');
if (!in_array($filter, ['unread', 'requests', 'ignored'], true)) {
    $filter = 'all';
}
/** This page's address with the chosen filter kept: $page(['id' => 5]). */
$page = fn(array $params = []): string => query_url('messages.php', $params + ['filter' => $filter === 'all' ? '' : $filter]);

// ── Which conversation ──────────────────────────────────
// $chat: a saved one. $compose: the first message to $other, about $listing or not. Neither: only the list, or not found.

$chat    = null;
$compose = false;
$other   = null;   // the other member: username, full_name, avatar
$listing = null;   // id, title, photo, status, type of the listing it is about; exchange: see member_chats()
$problem = null;   // title and text when there is nothing to show, and optionally a link: [label, href, icon]
$existing = null;  // the chat that "write to" found already there

if (get_text('id') !== '') {
    $chat_id = id_param('id');
    $chat    = $chat_id !== null ? (member_chats($me, $chat_id)[0] ?? null) : null;
    if ($chat) {
        $other = ['username' => $chat['username'], 'full_name' => $chat['full_name'], 'avatar' => $chat['avatar']];
        if ($chat['listing_id'] !== null) {
            $listing = ['id' => $chat['listing_id'], 'title' => $chat['listing_title'], 'photo' => $chat['listing_photo'],
                        'status' => $chat['listing_status'], 'type' => $chat['listing_type'], 'exchange' => $chat['exchange_status']];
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
        } elseif ($listing && !$existing && !may_ask_about($me, $listing['id'])) {
            $problem = ['You can’t ask about this listing', first_name($other['full_name']) . ' chose someone else. There are other plants looking for a home.'];
        } elseif (!$existing && ($who = blocked_by($me, $other['id'])) !== null) {
            // The blocked member learns only that it does not work, not why
            $problem = $who === 'me'
                ? ['You blocked ' . first_name($other['full_name']), 'To write to each other again, unblock this member in Settings.', ['Blocked members', 'settings.php#blocked', 'settings']]
                : ['You can’t message this member', 'Messages between the two of you are not available.'];
        } else {
            $compose = true;
        }
    }
}

// ── Ignore, and Undo ────────────────────────────────────

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $chat && in_array(post_text('action'), ['ignore', 'restore'], true)) {
    check_csrf();
    // Ignored already counts too, so a double click on Ignore changes nothing
    if (post_text('action') === 'ignore' && (ignore_request($me, $chat['id']) || chat_state($chat) === 'ignored')) {
        $_SESSION['chat_toast'] = ['id' => $chat['id'], 'message' => 'Request from ' . first_name($chat['full_name']) . ' ignored.'];
        header('Location: ' . $page());
        exit;
    }
    if (post_text('action') === 'restore') {
        restore_request($me, $chat['id']);
    }
    // Restored, or too late to ignore (answered in another tab): the conversation shows how it is now
    header('Location: ' . query_url('messages.php', ['id' => $chat['id'], 'filter' => in_array($filter, ['all', 'ignored'], true) ? '' : $filter]));
    exit;
}

// ── Block, Unblock and Report ───────────────────────────

$confirm      = null;   // 'block' or 'report': show its form in the page
$report_error = null;
if ($chat) {
    $chat_address = $page(['id' => $chat['id']]);
    $may_report   = can_report_chat($chat) && !has_reported_chat($me, $chat['id']);
    $action       = $_SERVER['REQUEST_METHOD'] === 'POST' ? post_text('action') : '';
    if (in_array($action, ['block', 'unblock', 'report'], true)) {
        check_csrf();
        if ($action === 'report' && !isset(chat_report_reasons()[post_text('reason')])) {
            $report_error = 'Choose what is wrong.';
        } else {
            // The other member is read from the conversation, never from the form
            if ($action === 'block') {
                block_member($me, $chat['other_id']);
            } elseif ($action === 'unblock') {
                unblock_member($me, $chat['other_id']);
            } else {
                $note = mb_substr(trim(post_text('note')), 0, 300);
                report_chat($me, $chat['id'], post_text('reason'), $note === '' ? null : $note);
                $_SESSION['chat_toast'] = ['id' => null, 'message' => 'Report sent. The project team will look at it.'];
            }
            header('Location: ' . $chat_address);
            exit;
        }
    }
    $confirm = $report_error ? 'report' : get_text('confirm');
    if (!($confirm === 'block' && !$chat['i_blocked']) && !($confirm === 'report' && $may_report)) {
        $confirm = null;
    }
}
$toast = $_SESSION['chat_toast'] ?? null;   // shown once
unset($_SESSION['chat_toast']);

// ── Send ────────────────────────────────────────────────
// Post/Redirect/Get, like every form. Who sends is the session, never the form; whether they may is checked in the SQL.

$body       = '';
$body_error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$report_error) {
    check_csrf();
    // The browser sends a line break as two characters (\r\n) but its maxlength counts one
    $body = trim(str_replace("\r\n", "\n", post_text('body')));
    if ($chat || $compose) {
        $is_new     = $compose && !$existing;
        $body_error = message_problem($body);
        if ($body_error === null && ($is_new || ($chat && can_write(chat_state($chat))))) {
            $body_error = chat_limit_message($me, $is_new);   // the text stays in the box, to send later
        }
        if ($body_error === null) {
            $sent_id = $chat
                ? (send_message($me, $chat['id'], $body) ? $chat['id'] : null)
                : start_chat($me, $other['id'], $listing['id'] ?? null, $body);
            if ($sent_id !== null) {
                limit_count('message', limit_who($me));
                if ($is_new) {
                    limit_count('chat', limit_who($me));
                }
            }
            // Not sent (waiting for a reply, blocked, or the listing closed a moment ago): the chat or the page says why
            $sent_id = $sent_id ?? $chat['id'] ?? find_chat($me, $other['id'], $listing['id'] ?? null);
            header('Location: ' . ($sent_id ? $page(['id' => $sent_id]) . '#write' : query_url('messages.php', ['listing' => $listing['id'] ?? '', 'to' => $listing ? '' : $other['username']])));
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
$state = $chat ? chat_state($chat) : 'open';

$all_chats = member_chats($me);   // after mark_chat_read(), so the open chat is not shown as unread
$chats     = filter_chats($all_chats, $filter);
if ($chat && !in_array($chat['id'], array_column($chats, 'id'), true)) {
    // The open chat stays in the list, in its place, although reading or answering it took it out of the filter
    $shown = array_column($chats, 'id');
    $chats = array_values(array_filter($all_chats, fn($row) => $row['id'] === $chat['id'] || in_array($row['id'], $shown, true)));
}
$filters = ['all' => ['All', 0], 'unread' => ['Unread', count(filter_chats($all_chats, 'unread'))],
            'requests' => ['Requests', count(filter_chats($all_chats, 'requests'))]];
$ignored_count = count(filter_chats($all_chats, 'ignored'));
$nothing_here  = [   // an empty filter: title and text
    'all'      => ['No conversations', 'Ask about a plant on its listing, or press Message on a member’s profile.'],
    'unread'   => ['You have read everything', 'New messages will be listed here.'],
    'requests' => ['No new requests', 'When a member writes to you for the first time, their message waits here for your reply.'],
    'ignored'  => ['No ignored requests', 'Requests you ignore are kept here, in case you change your mind.'],
][$filter];
$current_user['unread_chats'] = unread_chat_count($me);

if ($problem) {
    http_response_code(404);
}
$is_detail   = $chat || $compose || $problem;   // a phone shows the list or the chat, never both
$is_open     = $chat || $compose;               // on a phone an open chat fills the whole screen (messages.css)
$other_first = $other ? first_name($other['full_name']) : '';
$form_url    = $chat ? $page(['id' => $chat['id']])
             : query_url('messages.php', ['listing' => $listing['id'] ?? '', 'to' => $listing ? '' : ($other['username'] ?? '')]);

$page_title = $problem ? $problem[0] : ($other ? 'Messages with ' . $other['full_name'] : 'Messages');
$page_css   = 'messages.css';
$page_js    = 'messages.js';
$hide_bottom_bar = $is_open;   // the box to write in takes its place; the back button leads to the list
include __DIR__ . '/../includes/header.php';
?>
<div class="container page messages<?= $is_detail ? ' is-detail' : '' ?><?= $is_open ? ' is-open' : '' ?>">
  <h1 class="messages-title">Messages</h1>

  <?php if (!$all_chats && !$is_detail): ?>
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
    <div class="chat-side">
      <nav class="chat-filters" aria-label="Filter conversations">
        <?php foreach ($filters as $key => [$label, $count]): ?>
          <?php $selected = $key === ($filter === 'ignored' ? 'requests' : $filter); ?>
          <a class="chip<?= $selected ? ' is-selected' : '' ?>" href="<?= e(query_url('messages.php', ['filter' => $key === 'all' ? '' : $key])) ?>"<?= $selected ? ' aria-current="true"' : '' ?>><?= e($label) ?><?php if ($count > 0): ?> <span class="chip-count"><?= e($count) ?></span><?php endif; ?></a>
        <?php endforeach; ?>
      </nav>
      <nav class="chat-list" aria-label="Conversations">
        <?php if ($filter === 'ignored'): ?>
          <p class="chat-list-note"><strong>Ignored requests</strong> <a href="<?= e(query_url('messages.php', ['filter' => 'requests'])) ?>">Back to requests</a></p>
        <?php endif; ?>
        <?php if (!$chats): ?>
          <div class="chat-list-empty">
            <p><strong><?= e($nothing_here[0]) ?></strong></p>
            <p><?= e($nothing_here[1]) ?></p>
            <?php if ($filter === 'unread' || $filter === 'requests'): ?>
              <a class="btn btn-secondary btn-sm" href="<?= e(url('messages.php')) ?>">Show all conversations</a>
            <?php endif; ?>
          </div>
        <?php endif; ?>
        <ul>
          <?php foreach ($chats as $row): ?>
            <?php $row_label = chat_label(chat_state($row)); ?>
            <li>
              <a class="chat-row<?= $row['unread_count'] > 0 ? ' is-unread' : '' ?>" href="<?= e($page(['id' => $row['id']])) ?>"<?= $chat && $row['id'] === $chat['id'] ? ' aria-current="page"' : '' ?>>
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
                  <?php if ($row_label): ?>
                    <span class="badge <?= e($row_label[1]) ?>"><?= e($row_label[0]) ?></span>
                  <?php endif; ?>
                </span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
        <?php if ($filter === 'requests' && $ignored_count > 0): ?>
          <p class="chat-list-note"><a href="<?= e(query_url('messages.php', ['filter' => 'ignored'])) ?>">Ignored requests (<?= e($ignored_count) ?>)</a></p>
        <?php endif; ?>
      </nav>
    </div>

    <?php if ($problem): ?>
      <section class="chat">
        <?php partial('empty-state', [
            'title'   => $problem[0],
            'text'    => $problem[1],
            'actions' => array_merge(
                isset($problem[2]) ? [['label' => $problem[2][0], 'href' => $problem[2][1], 'icon' => $problem[2][2]]] : [],
                [['label' => 'All messages', 'href' => 'messages.php', 'icon' => 'message-circle']]
            ),
        ]); ?>
      </section>

    <?php elseif ($is_open): ?>
      <section class="chat" aria-labelledby="chat-title">
        <div class="chat-head">
          <a class="icon-btn chat-back" href="<?= e($page()) ?>" aria-label="Back to the list"><?= icon('arrow-left') ?></a>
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
              <?php if ($chat): ?>
                <hr class="menu-divider">
                <?php if ($may_report): ?>
                  <a class="menu-item" href="<?= e($chat_address . '&confirm=report') ?>" data-dialog="chat-report" aria-haspopup="dialog"><?= icon('flag') ?> Report conversation</a>
                <?php elseif (can_report_chat($chat)): ?>
                  <p class="chat-menu-note"><?= icon('check') ?> You reported this conversation</p>
                <?php endif; ?>
                <?php if ($chat['i_blocked']): ?>
                  <form method="post" action="<?= e($chat_address) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="unblock">
                    <button class="menu-item" type="submit"><?= icon('user') ?> Unblock <?= e($other_first) ?></button>
                  </form>
                <?php else: ?>
                  <a class="menu-item menu-item-danger" href="<?= e($chat_address . '&confirm=block') ?>" data-dialog="chat-block" aria-haspopup="dialog"><?= icon('shield') ?> Block <?= e($other_first) ?></a>
                <?php endif; ?>
              <?php endif; ?>
            </div>
          </details>
        </div>

        <?php if ($listing): ?>
          <a class="chat-listing" href="<?= e(url('listing.php?id=' . $listing['id'])) ?>">
            <img class="thumb" src="<?= e(photo_small_url($listing['photo'])) ?>" alt="" width="40" height="40">
            <span class="chat-listing-text"><span class="text-small">About this listing</span> <strong><?= e($listing['title']) ?></strong></span>
            <?php if (!empty($listing['exchange'])): ?>
              <?php [$exchange_word, $exchange_icon] = exchange_label($listing['exchange']); ?>
              <span class="badge badge-tag"><?= icon($exchange_icon) ?> <?= e($exchange_word) ?></span>
            <?php elseif ($listing['status'] === 'open'): ?>
              <span class="badge badge-tag"><?= e(listing_type($listing['type'])['label']) ?></span>
            <?php else: ?>
              <span class="badge badge-neutral">Closed</span>
            <?php endif; ?>
            <?= icon('chevron-right') ?>
          </a>
        <?php endif; ?>

        <?php if ($confirm): ?>
          <div class="chat-confirm">
            <?php partial('chat-confirm', ['kind' => $confirm, 'name' => $other_first, 'action' => $chat_address, 'back' => $chat_address, 'in_dialog' => false,
                                           'error' => $report_error, 'reason' => post_text('reason'), 'note' => post_text('note')]); ?>
          </div>
        <?php elseif ($chat): ?>
          <?php // tabindex: the history scrolls inside its own box, so a keyboard must be able to reach it ?>
          <div class="chat-history" tabindex="0" role="region" aria-label="Messages with <?= e($other['full_name']) ?>">
            <div>
              <?php if ($history['has_older']): ?>
                <a class="btn btn-ghost btn-sm chat-older" href="<?= e($page(['id' => $chat['id'], 'before' => $history['messages'][0]['id']])) ?>">Show earlier messages</a>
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
                <a class="btn btn-ghost btn-sm chat-older" href="<?= e($page(['id' => $chat['id']])) ?>">Back to the latest messages</a>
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

        <?php if (!$confirm): ?>
        <div class="chat-write" id="write">
          <?php if ($state === 'closed'): ?>
            <p class="chat-state">You can’t send messages in this conversation.</p>
          <?php endif; ?>
          <?php // What this conversation is waiting for, with the same label as in the list ?>
          <?php if ($label = chat_label($state)): ?>
            <div class="chat-state">
              <p id="chat-state-text">
                <span class="badge <?= e($label[1]) ?>"><?= e($label[0]) ?></span>
                <?php if ($state === 'waiting'): ?>
                  You can write again when <?= e($other_first) ?> replies.
                <?php elseif ($state === 'blocked'): ?>
                  Neither of you can write here until you unblock <?= e($other_first) ?>.
                <?php elseif ($state === 'request'): ?>
                  Your first reply accepts the request. Then you can both keep writing.
                <?php else: ?>
                  <?= e($other_first) ?> is not told. You can still reply, and that accepts the request.
                <?php endif; ?>
              </p>
              <?php if ($state !== 'waiting'): ?>
                <?php [$state_action, $state_button] = ['request' => ['ignore', 'Ignore'], 'ignored' => ['restore', 'Move back to requests'], 'blocked' => ['unblock', 'Unblock']][$state]; ?>
                <form class="chat-state-actions" method="post" action="<?= e($form_url) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="<?= e($state_action) ?>">
                  <button class="btn btn-secondary btn-sm" type="submit"><?= e($state_button) ?></button>
                  <?php if ($state === 'request'): ?>
                    <a class="btn btn-danger btn-sm" href="<?= e($chat_address . '&confirm=block') ?>" data-dialog="chat-block" aria-haspopup="dialog">Block</a>
                  <?php endif; ?>
                </form>
              <?php endif; ?>
            </div>
          <?php endif; ?>
          <?php if (can_write($state)): ?>
            <form class="chat-form" method="post" action="<?= e($form_url) ?>#write">
              <?= csrf_field() ?>
              <label class="visually-hidden" for="chat-body">Message to <?= e($other_first) ?></label>
              <textarea class="input" id="chat-body" name="body" rows="2" maxlength="<?= e(MESSAGE_MAX) ?>" required placeholder="Write to <?= e($other_first) ?>"
                        aria-describedby="chat-body-left<?= $compose ? ' chat-intro-text' : '' ?><?= $state !== 'open' ? ' chat-state-text' : '' ?><?= $body_error ? ' chat-body-error' : '' ?>"<?= $body_error ? ' aria-invalid="true"' : '' ?>><?= e($body) ?></textarea>
              <button class="btn btn-primary" type="submit"><?= $state === 'open' ? 'Send' : 'Reply' ?></button>
              <?php if ($body_error): ?>
                <p class="field-error" id="chat-body-error"><?= e($body_error) ?></p>
              <?php endif; ?>
              <?php // Filled by messages.js near the limit; empty and invisible until then ?>
              <p class="field-hint" id="chat-body-left"></p>
            </form>
          <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php // The popups of the links above (app.js, data-dialog) ?>
        <?php foreach ($chat && !$confirm ? array_keys(array_filter(['block' => !$chat['i_blocked'], 'report' => $may_report])) : [] as $kind): ?>
          <dialog class="modal" id="chat-<?= e($kind) ?>" aria-labelledby="chat-<?= e($kind) ?>-title">
            <?php partial('chat-confirm', ['kind' => $kind, 'name' => $other_first, 'action' => $chat_address, 'back' => $chat_address, 'in_dialog' => true,
                                           'error' => null, 'reason' => '', 'note' => '']); ?>
          </dialog>
        <?php endforeach; ?>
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

  <?php if ($toast): ?>
    <div class="toast-region">
      <div class="toast" role="status">
        <?= icon('check') ?>
        <span class="toast-message"><?= e($toast['message']) ?></span>
        <?php if ($toast['id'] !== null): ?>
          <form method="post" action="<?= e($page(['id' => $toast['id']])) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="restore">
            <button class="toast-action" type="submit">Undo</button>
          </form>
        <?php endif; ?>
        <a class="toast-close" href="<?= e($chat ? $chat_address : $page()) ?>" data-toast-close aria-label="Close message"><?= icon('x') ?></a>
      </div>
    </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
