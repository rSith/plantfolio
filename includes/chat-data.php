<?php
// Private chat (COM-20): every query of messages.php, one function per question. A conversation belongs to exactly two
// members. It is about one listing ("Ask about this plant") or direct (the Message button on a profile).
// Every function takes the id of the logged-in member and puts it in its SQL, so a changed ?id= finds nothing.
// A message never changes an exchange: accepting, reserving, handing over and confirming stay in exchange-data.php.

require_once __DIR__ . '/db.php';

const MESSAGE_MAX       = 1000;   // letters; messages.body is VARCHAR(1000)
const MESSAGES_PER_PAGE = 30;
const GROUP_MINUTES     = 5;      // messages of one member this close together are shown as one group, with one time

/**
 * Who may start a chat about the listing l: it is open, it is not their own, and its owner has not declined their request.
 * One copy of the rule, used by the button on listing.php, the page that writes the message and the INSERT itself.
 */
const MAY_ASK_SQL = "l.status = 'open' AND l.user_id <> :asker1 AND NOT EXISTS (
    SELECT 1 FROM listing_interests i WHERE i.listing_id = l.id AND i.user_id = :asker2 AND i.status = 'declined')";

/** What is wrong with a message, as words for the form, or null when it can be sent. Expects it already trimmed. */
function message_problem(string $body): ?string
{
    // At least one character that can be seen: spaces, line breaks and invisible characters alone are an empty message
    if (!preg_match('/[^\p{Z}\p{C}\s]/u', $body)) {
        return 'Write a message first.';
    }
    if (mb_strlen($body) > MESSAGE_MAX) {
        return 'Keep your message to ' . MESSAGE_MAX . ' characters or fewer.';
    }
    return null;
}

/**
 * The one key a conversation can have, kept unique by the database, so two members never get the same chat twice.
 * (A UNIQUE over listing_id would not do: MySQL allows any number of rows where it is NULL.)
 */
function chat_key(int $member_id, int $other_id, ?int $listing_id): string
{
    return $listing_id !== null
        ? 'listing:' . $listing_id . ':' . $member_id   // the member who asks; the other one is always the owner
        : 'direct:' . min($member_id, $other_id) . ':' . max($member_id, $other_id);
}

/** The member's conversation with someone, directly or about a listing of theirs: its id, or null when there is none yet. */
function find_chat(int $member_id, int $other_id, ?int $listing_id): ?int
{
    $stmt = db()->prepare(
        'SELECT id FROM conversations WHERE context_key = :context_key AND (starter_id = :a OR recipient_id = :b)'
    );
    $stmt->execute(['context_key' => chat_key($member_id, $other_id, $listing_id), 'a' => $member_id, 'b' => $member_id]);
    $id = $stmt->fetchColumn();
    return $id === false ? null : (int) $id;
}

/**
 * The member's conversations, the latest message first; with $chat_id only that one (none when it is not theirs).
 * Each row: the conversation, the other member's public columns (never email or phone), the listing it is about, the
 * last message and how many are unread. exchange_status: how far the exchange of this listing between these two is, or
 * null when its owner has not accepted a request. It is only shown; exchange-data.php alone changes it.
 */
function member_chats(int $member_id, ?int $chat_id = null): array
{
    $stmt = db()->prepare(
        "SELECT c.id, c.listing_id, c.starter_id, c.status, c.starter_id = :me1 AS is_starter,
                u.id AS other_id, u.username, u.full_name, u.avatar,
                l.title AS listing_title, l.photo AS listing_photo, l.status AS listing_status, l.type AS listing_type,
                CASE WHEN l.exchanged_with = c.starter_id AND l.status = 'closed'
                          THEN IF(l.exchanged_at IS NULL, 'handed_over', 'exchanged')
                     WHEN l.status = 'open' AND EXISTS (SELECT 1 FROM listing_interests i WHERE i.listing_id = l.id
                                                        AND i.user_id = c.starter_id AND i.status = 'accepted')
                          THEN 'reserved' END AS exchange_status,
                m.body AS last_body, m.sender_id AS last_sender_id, m.created_at AS last_at,
                (SELECT COUNT(*) FROM messages n
                 WHERE n.conversation_id = c.id AND n.sender_id <> :me2
                   AND n.id > IF(c.starter_id = :me3, c.starter_read_id, c.recipient_read_id)) AS unread_count
         FROM conversations c
         JOIN users u ON u.id = IF(c.starter_id = :me4, c.recipient_id, c.starter_id)
         JOIN messages m ON m.id = (SELECT MAX(x.id) FROM messages x WHERE x.conversation_id = c.id)
         LEFT JOIN exchange_listings l ON l.id = c.listing_id
         WHERE (c.starter_id = :me5 OR c.recipient_id = :me6)" . ($chat_id !== null ? ' AND c.id = :chat_id' : '') . '
         ORDER BY m.id DESC'
    );
    $stmt->execute(array_fill_keys(['me1', 'me2', 'me3', 'me4', 'me5', 'me6'], $member_id)
                   + ($chat_id !== null ? ['chat_id' => $chat_id] : []));
    return $stmt->fetchAll();
}

/**
 * What a conversation is for the member: 'open', 'request' (someone wrote to them first), 'ignored' (a request they set
 * aside) or 'waiting' (they wrote first). The one who waits gets the same answer whether they are ignored or not.
 */
function chat_state(array $chat): string
{
    if ($chat['status'] === 'open') {
        return 'open';
    }
    if ($chat['is_starter']) {
        return 'waiting';
    }
    return $chat['status'] === 'ignored' ? 'ignored' : 'request';
}

/** The label of a state, the same in the list and in the chat: its words and its .badge class. Null for an open chat. */
function chat_label(string $state): ?array
{
    return [
        'request' => ['New request', 'badge-warning'],
        'waiting' => ['Waiting for a reply', 'badge-neutral'],
        'ignored' => ['Ignored', 'badge-neutral'],
    ][$state] ?? null;
}

/** The words and the icon for an exchange_status of member_chats(). */
function exchange_label(string $status): array
{
    return ['reserved' => ['Reserved', 'lock'], 'handed_over' => ['Handed over', 'repeat'], 'exchanged' => ['Exchanged', 'check']][$status];
}

/** The conversations of one filter: all, unread, requests or ignored. An ignored request is only in the last one. */
function filter_chats(array $chats, string $filter): array
{
    return array_values(array_filter($chats, function (array $chat) use ($filter): bool {
        $state = chat_state($chat);
        return match ($filter) {
            'unread'   => $state !== 'ignored' && $chat['unread_count'] > 0,
            'requests' => $state === 'request',
            'ignored'  => $state === 'ignored',
            default    => $state !== 'ignored',
        };
    }));
}

/** Whether the member may start a chat about this listing (MAY_ASK_SQL). */
function may_ask_about(int $member_id, int $listing_id): bool
{
    $stmt = db()->prepare('SELECT 1 FROM exchange_listings l WHERE l.id = :listing_id AND ' . MAY_ASK_SQL);
    $stmt->execute(['listing_id' => $listing_id, 'asker1' => $member_id, 'asker2' => $member_id]);
    return (bool) $stmt->fetchColumn();
}

/**
 * One page of a conversation, oldest first: the latest messages, or those before message $before_id.
 * Returns ['messages' => rows, 'has_older' => bool]; no rows when the conversation is not the member's.
 */
function chat_messages(int $member_id, int $chat_id, ?int $before_id = null): array
{
    // One more than a page holds is read: if it is there, older messages exist
    $stmt = db()->prepare(
        'SELECT m.id, m.sender_id, m.body, m.created_at
         FROM messages m JOIN conversations c ON c.id = m.conversation_id
         WHERE m.conversation_id = :chat_id AND (c.starter_id = :a OR c.recipient_id = :b)'
        . ($before_id !== null ? ' AND m.id < :before_id' : '') . '
         ORDER BY m.id DESC LIMIT ' . (MESSAGES_PER_PAGE + 1)
    );
    $stmt->execute(['chat_id' => $chat_id, 'a' => $member_id, 'b' => $member_id]
                   + ($before_id !== null ? ['before_id' => $before_id] : []));
    $rows = $stmt->fetchAll();
    return [
        'messages'  => array_reverse(array_slice($rows, 0, MESSAGES_PER_PAGE)),
        'has_older' => count($rows) > MESSAGES_PER_PAGE,
    ];
}

/**
 * How a page of messages is drawn: each row gets 'new_day' (the first message of its day), 'is_first' and 'is_last' (of
 * its group). A group is what one member wrote with no more than GROUP_MINUTES between one message and the next.
 */
function group_messages(array $messages): array
{
    foreach ($messages as $i => $message) {
        $before  = $messages[$i - 1] ?? null;
        $new_day = !$before || substr($before['created_at'], 0, 10) !== substr($message['created_at'], 0, 10);
        $follows = !$new_day && $before['sender_id'] === $message['sender_id']
                   && strtotime($message['created_at']) - strtotime($before['created_at']) <= GROUP_MINUTES * 60;
        $messages[$i] += ['new_day' => $new_day, 'is_first' => !$follows, 'is_last' => true];
        if ($follows) {
            $messages[$i - 1]['is_last'] = false;
        }
    }
    return $messages;
}

/** When the last message of a conversation was written, short enough for the list: "12:25", "Yesterday", "28 Dec". */
function chat_time(string $datetime): string
{
    $days = -days_until($datetime);
    if ($days <= 0) {
        return date('H:i', strtotime($datetime));
    }
    // The year only once "28 Dec" could mean two different days
    return $days === 1 ? 'Yesterday' : date($days < 330 ? 'j M' : 'j M Y', strtotime($datetime));
}

/** The heading above a day's messages: "Today", "Yesterday", "Monday 28 December". */
function chat_day(string $datetime): string
{
    $days = -days_until($datetime);
    if ($days <= 1) {
        return $days === 1 ? 'Yesterday' : 'Today';
    }
    return date($days < 330 ? 'l j F' : 'j F Y', strtotime($datetime));
}

/** The member has now seen the messages up to $message_id. GREATEST: an older page never makes read messages unread. */
function mark_chat_read(int $member_id, int $chat_id, int $message_id): void
{
    $stmt = db()->prepare(
        'UPDATE conversations
         SET starter_read_id   = IF(starter_id   = :a, GREATEST(starter_read_id,   :m1), starter_read_id),
             recipient_read_id = IF(recipient_id = :b, GREATEST(recipient_read_id, :m2), recipient_read_id)
         WHERE id = :chat_id AND (starter_id = :c OR recipient_id = :d)'
    );
    $stmt->execute(['a' => $member_id, 'b' => $member_id, 'c' => $member_id, 'd' => $member_id,
                    'm1' => $message_id, 'm2' => $message_id, 'chat_id' => $chat_id]);
}

/** How many conversations have something new for the member: the number on the header's Messages icon. Not ignored ones. */
function unread_chat_count(int $member_id): int
{
    $stmt = db()->prepare(
        "SELECT COUNT(*) FROM conversations c
         WHERE (c.starter_id = :a OR (c.recipient_id = :b AND c.status <> 'ignored'))
           AND EXISTS (SELECT 1 FROM messages m
                       WHERE m.conversation_id = c.id AND m.sender_id <> :c
                         AND m.id > IF(c.starter_id = :d, c.starter_read_id, c.recipient_read_id))"
    );
    $stmt->execute(['a' => $member_id, 'b' => $member_id, 'c' => $member_id, 'd' => $member_id]);
    return (int) $stmt->fetchColumn();
}

/** Ignore a request: it leaves the inbox and the unread number. Only its recipient, and only before they reply. */
function ignore_request(int $member_id, int $chat_id): bool
{
    return set_request_status($member_id, $chat_id, 'pending', 'ignored');
}

/** Undo that: the request is new again. */
function restore_request(int $member_id, int $chat_id): bool
{
    return set_request_status($member_id, $chat_id, 'ignored', 'pending');
}

/** For the two functions above. False when it is not the member's request, or it is not in the state $from any more. */
function set_request_status(int $member_id, int $chat_id, string $from, string $to): bool
{
    $stmt = db()->prepare(
        'UPDATE conversations SET status = :to WHERE id = :id AND recipient_id = :member_id AND status = :from'
    );
    $stmt->execute(['to' => $to, 'id' => $chat_id, 'member_id' => $member_id, 'from' => $from]);
    return $stmt->rowCount() === 1;
}

/**
 * Write the first message. $listing_id null: to the member $other_id; otherwise to the owner of that open listing, and
 * the owner is read from the listing, never from the form. Both are saved or neither, so no conversation is empty.
 * When the conversation exists already (a second tab, a double click), the rules of send_message() apply.
 * Returns the conversation's id, or null when nothing was sent: no such member, a listing they may not ask about
 * (MAY_ASK_SQL), yourself, or waiting.
 */
function start_chat(int $member_id, int $other_id, ?int $listing_id, string $body): ?int
{
    $key = chat_key($member_id, $other_id, $listing_id);
    db()->beginTransaction();
    try {
        // The unique key makes a second click wait here until the first one is saved. It then changes nothing (id = id).
        if ($listing_id !== null) {
            $stmt = db()->prepare(
                'INSERT INTO conversations (context_key, listing_id, starter_id, recipient_id)
                 SELECT :context_key, l.id, :member_id, l.user_id FROM exchange_listings l
                 WHERE l.id = :listing_id AND ' . MAY_ASK_SQL . '
                 ON DUPLICATE KEY UPDATE id = conversations.id'
            );
            $stmt->execute(['context_key' => $key, 'member_id' => $member_id, 'listing_id' => $listing_id,
                            'asker1' => $member_id, 'asker2' => $member_id]);
        } else {
            $stmt = db()->prepare(
                'INSERT INTO conversations (context_key, starter_id, recipient_id)
                 SELECT :context_key, :member_id, u.id FROM users u WHERE u.id = :other_id AND u.id <> :member_id2
                 ON DUPLICATE KEY UPDATE id = conversations.id'
            );
            $stmt->execute(['context_key' => $key, 'member_id' => $member_id, 'other_id' => $other_id, 'member_id2' => $member_id]);
        }
        $is_new = $stmt->rowCount() === 1;   // 0: it was there already, or there is nobody to write to

        $stmt = db()->prepare('SELECT id FROM conversations WHERE context_key = :context_key');
        $stmt->execute(['context_key' => $key]);
        $chat_id = (int) $stmt->fetchColumn();
        $sent    = $chat_id > 0 && write_message($member_id, $chat_id, $body, $is_new);
        $sent ? db()->commit() : db()->rollBack();
        return $sent ? $chat_id : null;
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}

/** Send a message in one of the member's own conversations. Returns false when it is not theirs or they have to wait. */
function send_message(int $member_id, int $chat_id, string $body): bool
{
    db()->beginTransaction();
    try {
        $sent = write_message($member_id, $chat_id, $body, false);
        $sent ? db()->commit() : db()->rollBack();
        return $sent;
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}

/**
 * The rules of sending, for the two functions above, which open the transaction. First contact is one message: the one
 * who wrote first waits until the other replies, and that reply opens the conversation for both, also an ignored one.
 * FOR UPDATE locks the conversation, so two messages at the same moment are checked one after the other.
 */
function write_message(int $member_id, int $chat_id, string $body, bool $is_first): bool
{
    $stmt = db()->prepare(
        'SELECT starter_id, status FROM conversations WHERE id = :id AND (starter_id = :a OR recipient_id = :b) FOR UPDATE'
    );
    $stmt->execute(['id' => $chat_id, 'a' => $member_id, 'b' => $member_id]);
    $chat = $stmt->fetch();
    if (!$chat || message_problem($body) !== null) {
        return false;
    }
    if ($chat['status'] !== 'open' && !$is_first) {
        if ($chat['starter_id'] === $member_id) {
            return false;
        }
        $stmt = db()->prepare("UPDATE conversations SET status = 'open' WHERE id = :id");
        $stmt->execute(['id' => $chat_id]);
    }

    $stmt = db()->prepare('INSERT INTO messages (conversation_id, sender_id, body) VALUES (:chat_id, :sender_id, :body)');
    $stmt->execute(['chat_id' => $chat_id, 'sender_id' => $member_id, 'body' => $body]);
    return true;
}

/**
 * Delete every conversation of a member who deletes their account, for both people (privacy.php says so). Called inside
 * the transaction of settings.php, before the users row goes. The foreign keys would delete them too (CASCADE); doing it
 * first keeps the promise visible in the code, and a chat about the member's own listing is then never reached twice in
 * one DELETE (as a person and through the listing), the situation that failed with error 1452 for ratings.
 */
function delete_member_chats(int $member_id): void
{
    $stmt = db()->prepare('DELETE FROM conversations WHERE starter_id = :a OR recipient_id = :b');
    $stmt->execute(['a' => $member_id, 'b' => $member_id]);   // their messages follow (CASCADE)
}
