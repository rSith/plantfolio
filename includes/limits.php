<?php
// Limits on how often something may be done, so that one person or program cannot flood the site with accounts or use up
// the free AI services, or other members with messages (CMIS 3124 lesson 13.09). One row per action and person in request_limits, counted per hour.

require_once __DIR__ . '/db.php';

// Per hour. Sign-ups are counted per internet address, and a whole computer lab can share one: 30 lets a class join.
// 'message' is every chat message a member sends; 'chat' is the conversations they start.
const LIMITS = ['signup' => 30, 'ai' => 20, 'guide' => 10, 'message' => 60, 'chat' => 10];

/**
 * Who is asking: a member by id, a visitor by internet address. The address is stored only as a hash, and rows older
 * than a day are deleted, so the table is no list of visitors.
 */
function limit_who(?int $user_id = null): string
{
    return $user_id !== null ? 'u' . $user_id : hash('sha256', 'plantfolio|' . ($_SERVER['REMOTE_ADDR'] ?? ''));
}

/** Whether this person has already done the action as often as allowed in the current hour. */
function limit_reached(string $action, string $who): bool
{
    $stmt = db()->prepare(
        'SELECT hits FROM request_limits WHERE action = :action AND who = :who AND window_start > NOW() - INTERVAL 1 HOUR'
    );
    $stmt->execute(['action' => $action, 'who' => $who]);
    return (int) $stmt->fetchColumn() >= LIMITS[$action];
}

/** Count one. The first after an hour starts a new hour: hits is set before window_start, which it still has to read. */
function limit_count(string $action, string $who): void
{
    $stmt = db()->prepare(
        'INSERT INTO request_limits (action, who, window_start, hits) VALUES (:action, :who, NOW(), 1)
         ON DUPLICATE KEY UPDATE hits = IF(window_start > NOW() - INTERVAL 1 HOUR, hits + 1, 1),
                                 window_start = IF(window_start > NOW() - INTERVAL 1 HOUR, window_start, NOW())'
    );
    $stmt->execute(['action' => $action, 'who' => $who]);
    db()->exec('DELETE FROM request_limits WHERE window_start < NOW() - INTERVAL 1 DAY');
}

/** The message for an AI photo over the limit: the same words on Identify, Health check and Add plant. */
function ai_limit_message(): string
{
    return 'You have sent ' . LIMITS['ai'] . ' photos in the last hour. That is the limit, because the service is free and shared. Please try again in a while.';
}

/** What stops a member from sending a message now, as words for the form, or null. $is_new: it starts a conversation. */
function chat_limit_message(int $user_id, bool $is_new): ?string
{
    $who = limit_who($user_id);
    if (limit_reached('message', $who)) {
        return 'You have sent ' . LIMITS['message'] . ' messages in the last hour. That is the limit. Please try again in a while.';
    }
    if ($is_new && limit_reached('chat', $who)) {
        return 'You have started ' . LIMITS['chat'] . ' conversations in the last hour. That is the limit. Please try again in a while.';
    }
    return null;
}
