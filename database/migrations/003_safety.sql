-- 003 · Safety (IMP-12). Run once on a database made before January 2027.

-- Goes up by one when a member changes their password: a session made before that no longer counts
ALTER TABLE users ADD COLUMN session_version INT UNSIGNED NOT NULL DEFAULT 1 AFTER locked_until;

CREATE TABLE listing_reports (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    listing_id  INT UNSIGNED NOT NULL,
    reporter_id INT UNSIGNED NOT NULL,
    reason      ENUM('money','unsafe','wrong','other') NOT NULL,
    note        VARCHAR(300) NULL DEFAULT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_reports_listing_reporter (listing_id, reporter_id),
    KEY idx_reports_reporter (reporter_id),
    CONSTRAINT fk_reports_listing  FOREIGN KEY (listing_id)  REFERENCES exchange_listings (id) ON DELETE CASCADE,
    CONSTRAINT fk_reports_reporter FOREIGN KEY (reporter_id) REFERENCES users (id)             ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE request_limits (
    action       VARCHAR(20)       NOT NULL,
    who          VARCHAR(70)       NOT NULL,
    window_start DATETIME          NOT NULL,
    hits         SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (action, who)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- To undo:
-- DROP TABLE request_limits;
-- DROP TABLE listing_reports;
-- ALTER TABLE users DROP COLUMN session_version;
