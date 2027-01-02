-- 005 · Private chat, step 4 (COM-20): block a member, report a conversation. Run once, after 004. Only adds two tables.

CREATE TABLE member_blocks (
    blocker_id INT UNSIGNED NOT NULL,
    blocked_id INT UNSIGNED NOT NULL,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (blocker_id, blocked_id),
    KEY idx_blocks_blocked (blocked_id),
    CONSTRAINT fk_blocks_blocker FOREIGN KEY (blocker_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_blocks_blocked FOREIGN KEY (blocked_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE conversation_reports (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    conversation_id INT UNSIGNED NOT NULL,
    reporter_id     INT UNSIGNED NOT NULL,
    reason          ENUM('money','rude','unsafe','other') NOT NULL,
    note            VARCHAR(300) NULL DEFAULT NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_chat_reports_once (conversation_id, reporter_id),
    KEY idx_chat_reports_reporter (reporter_id),
    CONSTRAINT fk_chat_reports_conversation FOREIGN KEY (conversation_id) REFERENCES conversations (id) ON DELETE CASCADE,
    CONSTRAINT fk_chat_reports_reporter     FOREIGN KEY (reporter_id)     REFERENCES users (id)         ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- To undo (everyone is unblocked and the reports are gone; conversations stay):
-- DROP TABLE conversation_reports;
-- DROP TABLE member_blocks;
