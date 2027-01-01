<?php
// The exchange read from and saved to the database: listings, interests, finished exchanges, ratings, towns
// (COM-05 … COM-13). Each read function returns rows shaped like the stage F mock arrays, so the pages did not change;
// mock-data.php fills the old array names from them. Each write function carries its own ownership and state rules
// in the SQL itself (owner, open or closed listing, once per member), so a hand-made request can never get round them.

require_once __DIR__ . '/db.php';

// ── Reading ──────────────────────────────────────────────────────────────────

/** Every town, keyed by name, in the shape of $mock_towns (coordinates as numbers, for the distance formula). */
function towns_by_name(): array
{
    $towns = [];
    foreach (db()->query('SELECT id, name, latitude, longitude FROM towns ORDER BY name')->fetchAll() as $town) {
        $town['latitude']  = (float) $town['latitude'];   // DECIMAL arrives as text
        $town['longitude'] = (float) $town['longitude'];
        $towns[$town['name']] = $town;
    }
    return $towns;
}

/**
 * Every listing, newest first, in the shape of $mock_listings: every column, the town as location, the species
 * (the offered plant's, else the listing's own), the owner's public columns and rating, the live interest count and
 * the categories as a list. accepted_user_id: the member whose request the owner accepted, so an open listing with one
 * is "Reserved"; null when there is none. distance_km is added by mock-data.php, because it depends on who is looking.
 */
function all_listings(): array
{
    $rows = db()->query(
        "SELECT l.id, l.user_id, l.plant_id, l.title, l.description, l.type, l.looking_for, l.town_id, t.name AS location,
                l.km_from_town, l.size, l.plant_condition, l.light_level, l.water_need, l.photo, l.share_email,
                l.share_phone, l.status, l.exchanged_with, l.exchanged_at, l.created_at,
                COALESCE(p.species_id, l.species_id) AS species_id,
                COALESCE(s.common_name, p.custom_species) AS common_name, s.scientific_name,
                u.username, u.full_name, u.avatar,
                (SELECT COUNT(*) FROM listing_interests i WHERE i.listing_id = l.id AND i.status NOT IN ('withdrawn', 'declined')) AS interest_count,
                (SELECT i.user_id FROM listing_interests i WHERE i.listing_id = l.id AND i.status = 'accepted' LIMIT 1) AS accepted_user_id,
                (SELECT ROUND(AVG(r.score), 1) FROM user_ratings r WHERE r.rated_id = l.user_id) AS rating_avg,
                (SELECT COUNT(*) FROM user_ratings r WHERE r.rated_id = l.user_id) AS rating_count,
                (SELECT GROUP_CONCAT(c.category ORDER BY c.category) FROM listing_categories c WHERE c.listing_id = l.id) AS categories
         FROM exchange_listings l
         JOIN users u ON u.id = l.user_id
         JOIN towns t ON t.id = l.town_id
         LEFT JOIN plants p ON p.id = l.plant_id
         LEFT JOIN plant_species s ON s.id = COALESCE(p.species_id, l.species_id)
         ORDER BY l.created_at DESC, l.id DESC"
    )->fetchAll();
    foreach ($rows as &$row) {
        $row['categories'] = $row['categories'] === null ? [] : explode(',', $row['categories']);
        $row['rating_avg'] = (float) $row['rating_avg'];
    }
    return $rows;
}

/** Every extra listing photo, oldest first, in the shape of $mock_listing_photos. */
function all_listing_photos(): array
{
    return db()->query('SELECT id, listing_id, path, created_at FROM listing_photos ORDER BY created_at, id')->fetchAll();
}

/** The interests a member has sent (every status), in the shape of $mock_listing_interests. */
function sent_interests(int $user_id): array
{
    $stmt = db()->prepare(
        'SELECT id, listing_id, user_id, message, status, responded_at, created_at FROM listing_interests WHERE user_id = :user_id ORDER BY created_at DESC'
    );
    $stmt->execute(['user_id' => $user_id]);
    return $stmt->fetchAll();
}

/**
 * Interest in a member's own listings, newest first, in the shape of $mock_received_interests: the interest, the
 * requester's public columns and rating, and the listing's title.
 */
function received_interests(int $owner_id): array
{
    $stmt = db()->prepare(
        'SELECT i.id, i.listing_id, i.user_id, i.message, i.status, i.responded_at, i.created_at,
                u.username, u.full_name, u.avatar,
                (SELECT ROUND(AVG(r.score), 1) FROM user_ratings r WHERE r.rated_id = i.user_id) AS rating_avg,
                (SELECT COUNT(*) FROM user_ratings r WHERE r.rated_id = i.user_id) AS rating_count,
                l.title
         FROM listing_interests i
         JOIN exchange_listings l ON l.id = i.listing_id
         JOIN users u ON u.id = i.user_id
         WHERE l.user_id = :owner_id
         ORDER BY i.created_at DESC, i.id DESC'
    );
    $stmt->execute(['owner_id' => $owner_id]);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$row) {
        $row['rating_avg'] = (float) $row['rating_avg'];
    }
    return $rows;
}

/**
 * Ratings with their writer and the listing, newest first, in the shape of $mock_user_ratings. $only_rater: just the
 * ratings that member gave (with or without a comment); null: every rating that has a written comment (reviews).
 * A writer who deleted their account has rater_id NULL: shown as "Former member".
 */
function ratings_with_names(?int $only_rater = null): array
{
    $sql = 'SELECT r.id, r.rater_id, r.rated_id, r.listing_id, r.score, r.comment, r.created_at,
                   u.username AS rater_username, COALESCE(u.full_name, :former) AS rater_full_name, u.avatar AS rater_avatar,
                   l.title AS listing_title
            FROM user_ratings r
            LEFT JOIN users u ON u.id = r.rater_id
            LEFT JOIN exchange_listings l ON l.id = r.listing_id
            WHERE ' . ($only_rater === null ? 'r.comment IS NOT NULL' : 'r.rater_id = :rater') . '
            ORDER BY r.created_at DESC, r.id DESC';
    $stmt = db()->prepare($sql);
    $params = ['former' => 'Former member'];
    if ($only_rater !== null) {
        $params['rater'] = $only_rater;
    }
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** How many ratings of each score every member received, in the shape of $mock_rating_counts. */
function rating_counts(): array
{
    return db()->query('SELECT rated_id, score, COUNT(*) AS rating_count FROM user_ratings GROUP BY rated_id, score ORDER BY rated_id, score DESC')
               ->fetchAll();
}

/**
 * Other members' PUBLIC collections, in the shape of $mock_community_collections: plant_count and cover_photos count
 * and show public plants only, because other people see them. $viewer_id's own are left out (they are in
 * garden_collections()); null for a visitor.
 */
function others_public_collections(?int $viewer_id): array
{
    $stmt = db()->prepare(
        'SELECT c.id, c.user_id, c.name, c.is_public, c.created_at,
                COUNT(p.id) AS plant_count,
                GROUP_CONCAT(p.photo ORDER BY (SELECT COUNT(*) FROM plant_likes k WHERE k.plant_id = p.id) DESC, p.id SEPARATOR "\n") AS photos
         FROM collections c
         LEFT JOIN plants p ON p.collection_id = c.id AND p.is_public = 1
         WHERE c.is_public = 1 AND (:viewer IS NULL OR c.user_id <> :viewer2)
         GROUP BY c.id
         ORDER BY c.user_id, c.created_at, c.id'
    );
    $stmt->execute(['viewer' => $viewer_id, 'viewer2' => $viewer_id]);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$row) {
        $row['cover_photos'] = array_slice(array_filter(explode("\n", (string) $row['photos'])), 0, 3);
        $row['plant_count']  = (int) $row['plant_count'];
        unset($row['photos']);
    }
    return $rows;
}

/**
 * Each member's trader numbers, keyed by id: rating_avg and rating_count (ratings received) and swap_count
 * (finished swaps they took part in, as owner or as the one it went to; exchanged_at is set once both sides agree).
 */
function trader_numbers(): array
{
    $rows = db()->query(
        "SELECT u.id,
                COALESCE((SELECT ROUND(AVG(r.score), 1) FROM user_ratings r WHERE r.rated_id = u.id), 0) AS rating_avg,
                (SELECT COUNT(*) FROM user_ratings r WHERE r.rated_id = u.id) AS rating_count,
                (SELECT COUNT(*) FROM exchange_listings l
                 WHERE l.exchanged_at IS NOT NULL AND l.type = 'swap' AND (l.user_id = u.id OR l.exchanged_with = u.id)) AS swap_count
         FROM users u"
    )->fetchAll();
    $numbers = [];
    foreach ($rows as $row) {
        $numbers[(int) $row['id']] = ['rating_avg' => (float) $row['rating_avg'], 'rating_count' => (int) $row['rating_count'],
                                      'swap_count' => (int) $row['swap_count']];
    }
    return $numbers;
}

/**
 * What waits for the member in the exchange: the dot on the header's bell and the Exchanges box on the Dashboard.
 * One row per listing: kind, listing_id, title, other_name (the other person's first name is taken from it) and
 * total (how many people). The kinds: 'request' (new requests on your open listing), 'accepted' (the owner accepted
 * yours: get in touch) and 'confirm' (the owner says you received it: did you?).
 */
function exchange_todos(int $user_id): array
{
    $stmt = db()->prepare(
        "SELECT 'confirm' AS kind, l.id AS listing_id, l.title, u.full_name AS other_name, 1 AS total
         FROM exchange_listings l JOIN users u ON u.id = l.user_id
         WHERE l.exchanged_with = :a AND l.status = 'closed' AND l.exchanged_at IS NULL
         UNION ALL
         SELECT 'accepted', l.id, l.title, u.full_name, 1
         FROM listing_interests i JOIN exchange_listings l ON l.id = i.listing_id JOIN users u ON u.id = l.user_id
         WHERE i.user_id = :b AND i.status = 'accepted' AND l.status = 'open'
         UNION ALL
         SELECT 'request', l.id, l.title, MAX(u.full_name), COUNT(*)
         FROM listing_interests i JOIN exchange_listings l ON l.id = i.listing_id JOIN users u ON u.id = i.user_id
         WHERE l.user_id = :c AND i.status = 'new' AND l.status = 'open'
         GROUP BY l.id, l.title"
    );
    $stmt->execute(['a' => $user_id, 'b' => $user_id, 'c' => $user_id]);
    return $stmt->fetchAll();
}

/**
 * The contact details a listing's owner chose to share, for one viewer, or null. Only two people ever get a row:
 * the owner (their own details) and the member whose request the owner accepted, until the exchange is finished. Fields
 * not shared are null.
 * The contact columns are read here and nowhere else, so no page can print them by mistake (privacy rule).
 */
function listing_contact(int $listing_id, int $viewer_id): ?array
{
    $stmt = db()->prepare(
        "SELECT IF(l.share_email, u.email, NULL) AS email, IF(l.share_phone, u.phone, NULL) AS phone
         FROM exchange_listings l JOIN users u ON u.id = l.user_id
         WHERE l.id = :id
           AND ((l.status = 'open' AND l.user_id = :viewer)
                OR (l.status = 'open' AND EXISTS (SELECT 1 FROM listing_interests i
                                                  WHERE i.listing_id = l.id AND i.user_id = :viewer2 AND i.status = 'accepted'))
                OR (l.status = 'closed' AND l.exchanged_with = :viewer3 AND l.exchanged_at IS NULL))"
    );
    $stmt->execute(['id' => $listing_id, 'viewer' => $viewer_id, 'viewer2' => $viewer_id, 'viewer3' => $viewer_id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * "Similar listings" on Listing Detail: up to $limit open listings that are like this one, best first, each with a
 * 'reason' the page prints, so the suggestion explains itself (a content-based recommendation, CMIS 3124 lesson 10.08).
 * Points: 4 for the same species, 1 for each shared category, 1 for the same type, 1 for the same town. Type and town
 * only decide the order: without a shared species or category a listing is not similar. Left out: this listing, closed
 * and reserved ones, and the viewer's own.
 */
function similar_listings(array $listing, array $listings, ?int $viewer_id, int $limit = 3): array
{
    $similar = [];
    foreach ($listings as $other) {
        if ($other['id'] === $listing['id'] || $other['status'] !== 'open' || $other['accepted_user_id'] !== null || $other['user_id'] === $viewer_id) {
            continue;
        }
        $same_species = $listing['species_id'] !== null && $other['species_id'] === $listing['species_id'];
        $shared       = array_values(array_intersect($listing['categories'], $other['categories']));
        if (!$same_species && !$shared) {
            continue;
        }
        // The most telling shared category is named: nearly every listing is an indoor or outdoor plant
        usort($shared, fn ($a, $b) => in_array($a, ['indoor', 'outdoor'], true) <=> in_array($b, ['indoor', 'outdoor'], true));
        $other['score']  = ($same_species ? 4 : 0) + count($shared)
                         + ($other['type'] === $listing['type'] ? 1 : 0) + ($other['location'] === $listing['location'] ? 1 : 0);
        $other['reason'] = ($same_species ? 'Same species' : 'Also in ' . listing_categories()[$shared[0]]['label']) . ' · ' . $other['location'];
        $similar[] = $other;
    }
    usort($similar, fn ($a, $b) => [$b['score'], $b['created_at']] <=> [$a['score'], $a['created_at']]);   // equal points: newest first
    return array_slice($similar, 0, $limit);
}

/** The listings a member saved, the latest first: listing id => when it was saved. */
function saved_listing_ids(int $user_id): array
{
    $stmt = db()->prepare('SELECT listing_id, created_at FROM saved_listings WHERE user_id = :user_id ORDER BY created_at DESC, listing_id DESC');
    $stmt->execute(['user_id' => $user_id]);
    return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

/** What a member can report about a listing: listing_reports.reason => the words on the form. */
function report_reasons(): array
{
    return [
        'money'  => 'It asks for money',
        'unsafe' => 'It looks unsafe or not allowed',
        'wrong'  => 'The photo or text is not true',
        'other'  => 'Something else',
    ];
}

/** Whether this member has reported the listing already. */
function has_reported(int $user_id, int $listing_id): bool
{
    $stmt = db()->prepare('SELECT 1 FROM listing_reports WHERE listing_id = :listing_id AND reporter_id = :user_id');
    $stmt->execute(['listing_id' => $listing_id, 'user_id' => $user_id]);
    return (bool) $stmt->fetchColumn();
}

// ── Saving ───────────────────────────────────────────────────────────────────

/**
 * "I'm interested" (COM-09): one row per member and listing (UNIQUE (listing_id, user_id)), so showing interest again
 * after withdrawing turns the old row back to 'new'; any other row, such as a declined one, stays as it is. Only an open
 * listing, and never your own: both are in the SQL.
 * Returns true when the interest was saved.
 */
function send_interest(int $user_id, int $listing_id, ?string $message): bool
{
    $stmt = db()->prepare(
        "INSERT INTO listing_interests (listing_id, user_id, message, status)
         SELECT l.id, :user_id, :message, 'new' FROM exchange_listings l
         WHERE l.id = :listing_id AND l.status = 'open' AND l.user_id <> :user_id2
         ON DUPLICATE KEY UPDATE
             message    = IF(listing_interests.status = 'withdrawn', VALUES(message), listing_interests.message),
             created_at = IF(listing_interests.status = 'withdrawn', NOW(), listing_interests.created_at),
             status     = IF(listing_interests.status = 'withdrawn', 'new', listing_interests.status)"
    );
    $stmt->execute(['user_id' => $user_id, 'message' => $message, 'listing_id' => $listing_id, 'user_id2' => $user_id]);
    return $stmt->rowCount() > 0;
}

/** Report someone else's listing, once (UNIQUE (listing_id, reporter_id)). The project team reads the table. */
function report_listing(int $user_id, int $listing_id, string $reason, ?string $note): void
{
    $stmt = db()->prepare(
        'INSERT IGNORE INTO listing_reports (listing_id, reporter_id, reason, note)
         SELECT id, :user_id, :reason, :note FROM exchange_listings WHERE id = :listing_id AND user_id <> :user_id2'
    );
    $stmt->execute(['user_id' => $user_id, 'reason' => $reason, 'note' => $note, 'listing_id' => $listing_id, 'user_id2' => $user_id]);
}

/** Keep a listing for later. Only an open one of someone else; INSERT IGNORE: saving it twice changes nothing. */
function save_for_later(int $user_id, int $listing_id): void
{
    $stmt = db()->prepare(
        "INSERT IGNORE INTO saved_listings (user_id, listing_id)
         SELECT :user_id, id FROM exchange_listings WHERE id = :listing_id AND status = 'open' AND user_id <> :user_id2"
    );
    $stmt->execute(['user_id' => $user_id, 'listing_id' => $listing_id, 'user_id2' => $user_id]);
}

/** Take a listing off the member's saved list. */
function remove_saved(int $user_id, int $listing_id): void
{
    $stmt = db()->prepare('DELETE FROM saved_listings WHERE user_id = :user_id AND listing_id = :listing_id');
    $stmt->execute(['user_id' => $user_id, 'listing_id' => $listing_id]);
}

/**
 * Withdraw interest: the row stays, marked 'withdrawn', so it no longer counts (COM-09). Only the member's own row, and
 * only while the listing is open. A declined row cannot be withdrawn: asking again would undo the owner's answer.
 */
function withdraw_interest(int $user_id, int $listing_id): void
{
    $stmt = db()->prepare(
        "UPDATE listing_interests i JOIN exchange_listings l ON l.id = i.listing_id
         SET i.status = 'withdrawn', i.responded_at = NULL
         WHERE i.listing_id = :listing_id AND i.user_id = :user_id AND l.status = 'open' AND i.status <> 'declined'"
    );
    $stmt->execute(['listing_id' => $listing_id, 'user_id' => $user_id]);
}

/**
 * Accept one request: the listing is now reserved for that member, and only they see the contact details. At most one
 * request per listing can be accepted. FOR UPDATE locks the listing's row, so two Accept clicks at the same moment wait
 * for each other and the second one finds the listing already reserved. The listing is found first and locked alone: if
 * each click locked its own request as well, they could wait for each other forever (a deadlock). Returns true when the
 * request was accepted.
 */
function accept_interest(int $owner_id, int $interest_id): bool
{
    $stmt = db()->prepare('SELECT listing_id FROM listing_interests WHERE id = :id');
    $stmt->execute(['id' => $interest_id]);
    $wanted_id = (int) $stmt->fetchColumn();

    db()->beginTransaction();
    try {
        $stmt = db()->prepare("SELECT id FROM exchange_listings WHERE id = :id AND user_id = :owner_id AND status = 'open' FOR UPDATE");
        $stmt->execute(['id' => $wanted_id, 'owner_id' => $owner_id]);
        $listing_id = $stmt->fetchColumn();

        $taken = db()->prepare("SELECT 1 FROM listing_interests WHERE listing_id = :listing_id AND status = 'accepted' LIMIT 1 FOR UPDATE");
        $taken->execute(['listing_id' => (int) $listing_id]);
        if ($listing_id === false || $taken->fetchColumn()) {
            db()->rollBack();
            return false;
        }

        $stmt = db()->prepare(
            "UPDATE listing_interests SET status = 'accepted', responded_at = NOW() WHERE id = :id AND status IN ('new', 'seen')"
        );
        $stmt->execute(['id' => $interest_id]);
        $accepted = $stmt->rowCount() === 1;
        db()->commit();
        return $accepted;
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}

/** Decline a request that waits for an answer. It is final: the same member cannot ask for this listing again. */
function decline_interest(int $owner_id, int $interest_id): bool
{
    $stmt = db()->prepare(
        "UPDATE listing_interests i JOIN exchange_listings l ON l.id = i.listing_id
         SET i.status = 'declined', i.responded_at = NOW()
         WHERE i.id = :interest_id AND l.user_id = :owner_id AND l.status = 'open' AND i.status IN ('new', 'seen')"
    );
    $stmt->execute(['interest_id' => $interest_id, 'owner_id' => $owner_id]);
    return $stmt->rowCount() === 1;
}

/** Cancel a reservation: the request goes back to waiting, and the member no longer sees the contact details. */
function unaccept_interest(int $owner_id, int $interest_id): bool
{
    $stmt = db()->prepare(
        "UPDATE listing_interests i JOIN exchange_listings l ON l.id = i.listing_id
         SET i.status = 'seen', i.responded_at = NULL
         WHERE i.id = :interest_id AND l.user_id = :owner_id AND l.status = 'open' AND i.status = 'accepted'"
    );
    $stmt->execute(['interest_id' => $interest_id, 'owner_id' => $owner_id]);
    return $stmt->rowCount() === 1;
}

/**
 * Handed over (COM-11): the owner says the plant went to the member whose request they accepted. The listing closes, but
 * the exchange is finished only when the receiver confirms (confirm_received()): until then exchanged_at is NULL and
 * nobody can rate. So nobody can be drawn into an exchange, or a rating, they never agreed to.
 */
function hand_over(int $owner_id, int $interest_id): bool
{
    $stmt = db()->prepare(
        "UPDATE exchange_listings l JOIN listing_interests i ON i.listing_id = l.id
         SET l.status = 'closed', l.exchanged_with = i.user_id, l.exchanged_at = NULL
         WHERE i.id = :interest_id AND l.user_id = :owner_id AND l.status = 'open' AND i.status = 'accepted'"
    );
    $stmt->execute(['interest_id' => $interest_id, 'owner_id' => $owner_id]);
    return $stmt->rowCount() > 0;
}

/** "Yes, I have it": the receiver confirms, the exchange is finished and both may rate. */
function confirm_received(int $receiver_id, int $listing_id): bool
{
    $stmt = db()->prepare(
        "UPDATE exchange_listings SET exchanged_at = NOW()
         WHERE id = :id AND exchanged_with = :receiver_id AND status = 'closed' AND exchanged_at IS NULL"
    );
    $stmt->execute(['id' => $listing_id, 'receiver_id' => $receiver_id]);
    return $stmt->rowCount() === 1;
}

/**
 * Open a closed listing again, as long as its exchange is not finished: the owner (a mistake, or the receiver never
 * confirmed) or the receiver ("No, I don't have it"). An accepted request stays accepted.
 */
function reopen_listing(int $member_id, int $listing_id): bool
{
    $stmt = db()->prepare(
        "UPDATE exchange_listings SET status = 'open', exchanged_with = NULL
         WHERE id = :id AND status = 'closed' AND exchanged_at IS NULL AND (user_id = :owner OR exchanged_with = :receiver)"
    );
    $stmt->execute(['id' => $listing_id, 'owner' => $member_id, 'receiver' => $member_id]);
    return $stmt->rowCount() === 1;
}

/**
 * Rate the other member of a finished exchange (COM-12). Only its two members may rate, once it is confirmed, each once
 * (UNIQUE (rater_id, listing_id)); the one rated is always the other side, worked out by the SQL, never sent by the
 * form. Returns true when the rating was saved, false when it was not allowed or already given.
 */
function rate_exchange(int $rater_id, int $listing_id, int $score, ?string $comment): bool
{
    try {
        $stmt = db()->prepare(
            "INSERT INTO user_ratings (rater_id, rated_id, listing_id, score, comment)
             SELECT :rater, IF(l.user_id = :rater2, l.exchanged_with, l.user_id), l.id, :score, :comment
             FROM exchange_listings l
             WHERE l.id = :listing_id AND l.exchanged_at IS NOT NULL AND l.exchanged_with IS NOT NULL
               AND (l.user_id = :rater3 OR l.exchanged_with = :rater4)"
        );
        $stmt->execute(['rater' => $rater_id, 'rater2' => $rater_id, 'score' => $score, 'comment' => $comment,
                        'listing_id' => $listing_id, 'rater3' => $rater_id, 'rater4' => $rater_id]);
        return $stmt->rowCount() > 0;
    } catch (PDOException $error) {
        if ($error->getCode() === '23000') {
            return false;   // rated this exchange already
        }
        throw $error;
    }
}

/**
 * Save a listing (COM-06) and its categories in one transaction. $listing_id null: a new listing; otherwise the
 * member's own open listing is updated (closed or someone else's: nothing changes, false is returned).
 * $fields: plant_id, species_id, title, description, type, looking_for, town_id, km_from_town, size, plant_condition,
 * light_level, water_need, photo, share_email, share_phone. Returns the listing id, or false.
 */
function save_listing(int $user_id, ?int $listing_id, array $fields, array $categories)
{
    $columns = ['plant_id', 'species_id', 'title', 'description', 'type', 'looking_for', 'town_id', 'km_from_town', 'size',
                'plant_condition', 'light_level', 'water_need', 'photo', 'share_email', 'share_phone'];
    $params = [];
    foreach ($columns as $column) {
        $params[$column] = $fields[$column];
    }
    db()->beginTransaction();
    try {
        if ($listing_id === null) {
            $stmt = db()->prepare(
                'INSERT INTO exchange_listings (user_id, ' . implode(', ', $columns) . ')
                 VALUES (:user_id, :' . implode(', :', $columns) . ')'
            );
            $stmt->execute($params + ['user_id' => $user_id]);
            $listing_id = (int) db()->lastInsertId();
        } else {
            $owner = db()->prepare("SELECT 1 FROM exchange_listings WHERE id = :id AND user_id = :user_id AND status = 'open'");
            $owner->execute(['id' => $listing_id, 'user_id' => $user_id]);
            if (!$owner->fetchColumn()) {
                db()->rollBack();
                return false;
            }
            $set  = implode(', ', array_map(fn ($column) => $column . ' = :' . $column, $columns));
            $stmt = db()->prepare('UPDATE exchange_listings SET ' . $set . ' WHERE id = :id AND user_id = :user_id');
            $stmt->execute($params + ['id' => $listing_id, 'user_id' => $user_id]);
        }
        // The categories are replaced as a whole: delete the old pairs, insert the chosen ones
        db()->prepare('DELETE FROM listing_categories WHERE listing_id = :id')->execute(['id' => $listing_id]);
        $insert = db()->prepare('INSERT INTO listing_categories (listing_id, category) VALUES (:id, :category)');
        foreach (array_unique($categories) as $category) {
            $insert->execute(['id' => $listing_id, 'category' => $category]);
        }
        db()->commit();
        return $listing_id;
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}

/** Close one of the member's open listings without an exchange (it stays, closed, for the history). */
function close_listing(int $user_id, int $listing_id): bool
{
    $stmt = db()->prepare("UPDATE exchange_listings SET status = 'closed' WHERE id = :id AND user_id = :user_id AND status = 'open'");
    $stmt->execute(['id' => $listing_id, 'user_id' => $user_id]);
    return $stmt->rowCount() === 1;
}

/** The owner has now seen the new interest in one of their listings: those rows turn from 'new' to 'seen'. */
function mark_interests_seen(int $owner_id, int $listing_id): void
{
    $stmt = db()->prepare(
        "UPDATE listing_interests i JOIN exchange_listings l ON l.id = i.listing_id
         SET i.status = 'seen'
         WHERE i.listing_id = :listing_id AND l.user_id = :owner_id AND i.status = 'new'"
    );
    $stmt->execute(['listing_id' => $listing_id, 'owner_id' => $owner_id]);
}
