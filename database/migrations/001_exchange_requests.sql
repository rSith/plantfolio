-- 001 · Tracked exchange requests (IMP-05, COM-09 … COM-12). Run once on a database made before January 2027.
-- A request can now be accepted or declined, and remembers when. "Handed over" needs no new column: the listing is closed
-- with exchanged_with set, and exchanged_at stays NULL until the receiver confirms. Exchanges finished before this change
-- already have exchanged_at, so they stay finished.

ALTER TABLE listing_interests
    MODIFY status ENUM('new','seen','accepted','declined','withdrawn') NOT NULL DEFAULT 'new',
    ADD COLUMN responded_at DATETIME NULL DEFAULT NULL AFTER status;

-- The member each finished exchange went to had, in the new words, an accepted request
UPDATE listing_interests i JOIN exchange_listings l ON l.id = i.listing_id AND l.exchanged_with = i.user_id
SET i.status = 'accepted', i.responded_at = l.exchanged_at
WHERE l.status = 'closed' AND l.exchanged_at IS NOT NULL;

-- To undo:
-- UPDATE listing_interests SET status = 'seen' WHERE status = 'accepted';
-- UPDATE listing_interests SET status = 'withdrawn' WHERE status = 'declined';
-- UPDATE exchange_listings SET exchanged_at = NOW() WHERE status = 'closed' AND exchanged_with IS NOT NULL AND exchanged_at IS NULL;
-- ALTER TABLE listing_interests DROP COLUMN responded_at,
--     MODIFY status ENUM('new','seen','withdrawn') NOT NULL DEFAULT 'new';
