-- 004 · Private chat, step 1 (COM-20). Run once on a database made before this change. Only adds two tables.

CREATE TABLE conversations (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    context_key       VARCHAR(40)  NOT NULL,                -- 'direct:3:8' (smaller id first) or 'listing:12:8'
    listing_id        INT UNSIGNED NULL DEFAULT NULL,       -- NULL = started from a profile
    starter_id        INT UNSIGNED NOT NULL,                -- who wrote first
    recipient_id      INT UNSIGNED NOT NULL,
    status            ENUM('pending','open','ignored') NOT NULL DEFAULT 'pending',   -- open once the recipient replies
    starter_read_id   INT UNSIGNED NOT NULL DEFAULT 0,      -- the last message each of the two has seen
    recipient_read_id INT UNSIGNED NOT NULL DEFAULT 0,
    created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_conversations_context (context_key),
    KEY idx_conversations_listing (listing_id),
    KEY idx_conversations_starter (starter_id),
    KEY idx_conversations_recipient (recipient_id),
    CONSTRAINT fk_conversations_listing   FOREIGN KEY (listing_id)   REFERENCES exchange_listings (id) ON DELETE SET NULL,
    CONSTRAINT fk_conversations_starter   FOREIGN KEY (starter_id)   REFERENCES users (id)             ON DELETE CASCADE,
    CONSTRAINT fk_conversations_recipient FOREIGN KEY (recipient_id) REFERENCES users (id)             ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE messages (
    id              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    conversation_id INT UNSIGNED  NOT NULL,
    sender_id       INT UNSIGNED  NOT NULL,
    body            VARCHAR(1000) NOT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_messages_conversation (conversation_id, id),
    KEY idx_messages_sender (sender_id),
    CONSTRAINT fk_messages_conversation FOREIGN KEY (conversation_id) REFERENCES conversations (id) ON DELETE CASCADE,
    CONSTRAINT fk_messages_sender       FOREIGN KEY (sender_id)       REFERENCES users (id)         ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- To undo (deletes every conversation):
-- DROP TABLE messages;
-- DROP TABLE conversations;
