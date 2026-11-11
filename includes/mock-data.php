<?php
// Stage F only: arrays shaped like future database rows (MOD-01 foundation, week 1).
// Each array is replaced by a PDO query in stage B, then removed from this file.
// Sample content comes from the wireframes so pages can be compared with the PDF and Figma.

require_once __DIR__ . '/auth.php';   // start_session(), current_user(): stage B, used by the bridge below

/**
 * Mock-only helper: the date N days from today (-2 is two days ago, 0 is today).
 * Reminder and listing dates are counted from today, so "Water today" and "Overdue 2 days"
 * stay true on whatever day the page is opened — including the day of the demo.
 */
function mock_date($days)
{
    return date('Y-m-d', strtotime($days . ' days'));
}

// The signed-in member — one row of the `users` table (wireframes p21, p22).
// password_hash, failed_logins and locked_until are left out: pages never display them.
$current_user = [
    'id'         => 1,
    'username'   => 'nimali.grows',
    'full_name'  => 'Nimali Perera',
    'email'      => 'nimali.p@example.com',
    'phone'      => '+94 77 000 1234',       // p18 and p19: shared only with people interested in a listing
    'bio'        => 'Balcony gardener growing aroids and far too many pothos. Always happy to swap cuttings.',
    'location'   => 'Kurunegala',
    'km_from_town' => 3,   // users.km_from_town: Nimali lives about 3 km from Kurunegala's centre (invented)
    'avatar'     => null,                    // no photo: pages show the initials "NP" instead
    'created_at' => '2025-03-14 09:00:00',   // "Member since Mar 2025"

    // Preferences from Settings (wireframe p22, cards 4 and 5): users columns accepted in DES-07, each a TINYINT 0/1.
    // No listing-area setting: a listing always shows the town only (DES-07 removed show_listing_area).
    'new_plants_public'   => 1,   // Privacy: new plants start Public on the Add Plant form
    'dashboard_reminders' => 1,   // Reminders: care tasks appear on the Dashboard

    // Not columns of `users`: stage B calculates these with COUNT() and AVG() on other tables.
    // Her own pages count everything, private plants and collections included. Other people see smaller,
    // public-only numbers: those are in $mock_users below (13 plants, 2 collections).
    // 20 = the 18 in her three collections (p11) + Penny and Heidi, who are in no collection yet.
    'plant_count'      => 20,
    'collection_count' => 3,
    'swap_count'       => 12,
    'rating_avg'       => 4.9,
    'rating_count'     => 23,
    'new_interest_count' => 4,   // people newly interested in her listings (p10): the dot on the header bell
];

// Who is logged in. The preview works like a real login, kept in the session from page to page:
// a new browser starts as a visitor; Log in (or Create account) makes it Nimali; Log out makes it a visitor again.
// Nothing else changes it: opening the Landing page never logs anyone out.
// Shortcuts for testing: ?member jumps straight to Nimali, ?guest to a visitor.
// A visitor has no users row, so $current_user is null — exactly what the session will give in stage B.
start_session();   // auth.php: the same safe cookie settings as stage B
if (!isset($_SESSION['preview_visitor'])) {
    $_SESSION['preview_visitor'] = true;   // a new browser has not logged in yet
}
if (isset($_GET['guest'])) {
    $_SESSION['preview_visitor'] = true;
}
if (isset($_GET['member'])) {
    $_SESSION['preview_visitor'] = false;
    // ?member starts Nimali clean: the interests and listings of the mock data, nothing rated and no reminders added,
    // in both previews (see mock_send_interest(), mock_mark_exchanged(), mock_rate_exchange(), mock_add_reminder(),
    // mock_add_collection())
    foreach (['interests', 'exchanges', 'ratings', 'reminders', 'health_logs', 'collections', 'collection_plants', 'deleted_collections', 'plants', 'deleted_plants'] as $list) {
        $_SESSION['preview_' . $list]          = [];
        $_SESSION['preview_' . $list . '_new'] = [];
    }
}
// Stage B bridge (CORE-07), until each page reads the database: a member who really signed up or logged in replaces
// the preview. Nimali (user 1) keeps her mock garden, with her real row laid over the mock one. Any other real member
// sees the brand-new-member view (the same as ?empty=1), because their own plants are not read from the database yet.
$real_new_member = false;
$session_user    = current_user();
if ($session_user) {
    if ($session_user['id'] === 1) {
        $current_user = array_merge($current_user, $session_user);
    } else {
        $current_user = $session_user + ['plant_count' => 0, 'collection_count' => 0, 'swap_count' => 0,
                                          'rating_avg' => 0, 'rating_count' => 0, 'new_interest_count' => 0];
        $real_new_member = true;
    }
} elseif (!empty($_SESSION['preview_visitor'])) {
    $current_user = null;
}

// Preview switch: ?empty=1 shows Nimali as a brand-new member, before her first plant (state S1). It belongs to the
// address, not the session, so each browser tab keeps its own: url() (helpers.php) copies empty=1 onto every link and
// form of such a page, and a page opened without it shows her full garden. (In a session, a second tab opened as a
// new member would have turned the first tab's next page empty too.) Create account starts it.
$preview_empty = isset($_GET['empty']);

/**
 * Mock-only: the session key of one list of preview actions (interests, exchanges, ratings, reminders). The new-member
 * preview keeps its own copy, so two tabs never mix what was done in each: preview_key('ratings') is 'preview_ratings'
 * for the full garden and 'preview_ratings_new' for the new member.
 */
function preview_key($list)
{
    return 'preview_' . $list . (!empty($GLOBALS['preview_empty']) || !empty($GLOBALS['real_new_member']) ? '_new' : '');
}

/** Mock-only: log out, i.e. switch the preview to visitor mode (logout.php). Returns null for $current_user. */
function mock_become_visitor()
{
    $_SESSION['preview_visitor'] = true;
    return null;
}

/**
 * Mock-only: "log in" without checking anything, then open $page. Used by the Log in and Sign up forms, so a demo can
 * walk from the Landing page into the member pages. Stage B replaces it with the real checks and session_regenerate_id().
 * $new_account = true (Sign up) starts the empty-garden preview, because a brand-new account has no plants yet.
 */
function mock_log_in_and_go($page, $new_account = false)
{
    $_SESSION['preview_visitor'] = false;
    if ($new_account) {
        // A brand-new account has done nothing yet, and its pages carry empty=1 from here on
        foreach (['interests', 'exchanges', 'ratings', 'reminders', 'health_logs', 'collections', 'collection_plants', 'deleted_collections', 'plants', 'deleted_plants'] as $list) {
            $_SESSION['preview_' . $list . '_new'] = [];
        }
        header('Location: ' . url($page) . (str_contains($page, '?') ? '&' : '?') . 'empty=1');
        exit;
    }
    header('Location: ' . url($page));
    exit;
}

// Nimali's plants — rows of `plants` (wireframe p11), each joined with:
//   plant_species  → scientific_name, common_name
//   collections    → collection_name
//   care_reminders → task, interval_days, next_due of the plant's soonest reminder
//   health_logs    → last_logged_at, the date of the plant's newest log (My Garden's "Recently updated" sort)
// The order is the order of wireframe p11.
$mock_plants = [
    ['id' => 42, 'user_id' => 1, 'collection_id' => 1, 'species_id' => 1, 'nickname' => 'Monty',
     'photo' => 'mock/monty.svg', 'acquired_on' => '2025-03-20', 'health_status' => 'thriving', 'is_public' => 1,
     'scientific_name' => 'Monstera deliciosa', 'common_name' => 'Swiss cheese plant',
     'collection_name' => 'Living room',
     'task' => 'water', 'interval_days' => 7, 'next_due' => mock_date(0),
     'last_logged_at' => mock_date(-5) . ' 18:20:00'],

    ['id' => 43, 'user_id' => 1, 'collection_id' => 1, 'species_id' => 2, 'nickname' => 'Goldie',
     'photo' => 'mock/goldie.svg', 'acquired_on' => '2025-04-02', 'health_status' => 'needs_attention', 'is_public' => 1,
     'scientific_name' => 'Epipremnum aureum', 'common_name' => 'Golden pothos',
     'collection_name' => 'Living room',
     'task' => 'water', 'interval_days' => 5, 'next_due' => mock_date(-2),
     'last_logged_at' => mock_date(-3) . ' 18:10:00'],

    ['id' => 44, 'user_id' => 1, 'collection_id' => 1, 'species_id' => 3, 'nickname' => 'Sergeant',
     'photo' => 'mock/sergeant.svg', 'acquired_on' => '2025-05-11', 'health_status' => 'thriving', 'is_public' => 1,
     'scientific_name' => 'Dracaena trifasciata', 'common_name' => 'Snake plant',
     'collection_name' => 'Living room',
     'task' => 'fertilise', 'interval_days' => 30, 'next_due' => mock_date(0),
     'last_logged_at' => mock_date(-12) . ' 09:00:00'],

    ['id' => 45, 'user_id' => 1, 'collection_id' => 1, 'species_id' => 4, 'nickname' => 'Figgy',
     'photo' => 'mock/figgy.svg', 'acquired_on' => '2025-06-18', 'health_status' => 'stable', 'is_public' => 1,
     'scientific_name' => 'Ficus lyrata', 'common_name' => 'Fiddle-leaf fig',
     'collection_name' => 'Living room',
     'task' => 'water', 'interval_days' => 7, 'next_due' => mock_date(3),
     'last_logged_at' => mock_date(-9) . ' 17:30:00'],

    // Two more snake plants in Living room, so Sergeant and these two show as one stack in My Garden (prototype on
    // feature/plant-stacks). They are two of Living room's 7 that had no sample row yet, so no count changes.
    // Public like the rest of Living room (13 public plants = Living room 7 + Balcony 6). Stripes is sick on purpose:
    // the stack card must show that one of three is in trouble.
    ['id' => 64, 'user_id' => 1, 'collection_id' => 1, 'species_id' => 3, 'nickname' => 'Stripes',
     'photo' => 'mock/sergeant.svg', 'acquired_on' => '2025-05-11', 'health_status' => 'sick', 'is_public' => 1,
     'scientific_name' => 'Dracaena trifasciata', 'common_name' => 'Snake plant',
     'collection_name' => 'Living room',
     'task' => 'water', 'interval_days' => 14, 'next_due' => mock_date(-1),
     'last_logged_at' => mock_date(-2) . ' 17:05:00'],

    ['id' => 65, 'user_id' => 1, 'collection_id' => 1, 'species_id' => 3, 'nickname' => 'Slim',
     'photo' => 'mock/sergeant.svg', 'acquired_on' => '2025-05-11', 'health_status' => 'thriving', 'is_public' => 1,
     'scientific_name' => 'Dracaena trifasciata', 'common_name' => 'Snake plant',
     'collection_name' => 'Living room',
     'task' => 'water', 'interval_days' => 14, 'next_due' => mock_date(5),
     'last_logged_at' => mock_date(-12) . ' 09:00:00'],

    ['id' => 48, 'user_id' => 1, 'collection_id' => 1, 'species_id' => 7, 'nickname' => 'Lily',
     'photo' => 'mock/lily.svg', 'acquired_on' => '2025-09-02', 'health_status' => 'stable', 'is_public' => 1,
     'scientific_name' => 'Spathiphyllum wallisii', 'common_name' => 'Peace lily',
     'collection_name' => 'Living room',
     'task' => 'water', 'interval_days' => 4, 'next_due' => mock_date(1),
     'last_logged_at' => mock_date(-15) . ' 08:40:00'],

    ['id' => 46, 'user_id' => 1, 'collection_id' => 3, 'species_id' => 5, 'nickname' => 'Vera',
     'photo' => 'mock/vera.svg', 'acquired_on' => '2025-07-06', 'health_status' => 'thriving', 'is_public' => 0,
     'scientific_name' => 'Aloe vera', 'common_name' => 'Aloe vera',
     'collection_name' => 'Succulents',
     'task' => 'water', 'interval_days' => 14, 'next_due' => mock_date(9),
     'last_logged_at' => mock_date(-20) . ' 16:00:00'],

    ['id' => 47, 'user_id' => 1, 'collection_id' => 2, 'species_id' => 6, 'nickname' => 'Tommy',
     'photo' => 'mock/tommy.svg', 'acquired_on' => '2025-08-23', 'health_status' => 'sick', 'is_public' => 1,
     'scientific_name' => 'Solanum lycopersicum', 'common_name' => 'Tomato',
     'collection_name' => 'Balcony',
     'task' => 'water', 'interval_days' => 2, 'next_due' => mock_date(1),
     'last_logged_at' => mock_date(-1) . ' 07:46:00'],   // the Health Check on the Dashboard

    // Pearl is in the private Succulents collection, so she is private too, like Vera
    ['id' => 49, 'user_id' => 1, 'collection_id' => 3, 'species_id' => 8, 'nickname' => 'Pearl',
     'photo' => 'mock/pearl.svg', 'acquired_on' => '2025-09-27', 'health_status' => 'thriving', 'is_public' => 0,
     'scientific_name' => 'Echeveria elegans', 'common_name' => 'Mexican snowball',
     'collection_name' => 'Succulents',
     'task' => 'water', 'interval_days' => 10, 'next_due' => mock_date(6),
     'last_logged_at' => mock_date(-26) . ' 10:15:00'],

    // Two new plants not sorted into a collection yet (collection_id NULL, "No collection" on Add plant), so the
    // New collection popup has plants to pick (CORE-13). Private, so the public counts (13 plants) stay the same.
    // No reminder yet: task, interval_days and next_due are NULL, as the LEFT JOIN on care_reminders gives.
    ['id' => 62, 'user_id' => 1, 'collection_id' => null, 'species_id' => 11, 'nickname' => 'Penny',
     'photo' => 'mock/pip.svg', 'acquired_on' => mock_date(-6), 'health_status' => 'stable', 'is_public' => 0,
     'scientific_name' => 'Pilea peperomioides', 'common_name' => 'Chinese money plant',
     'collection_name' => null,
     'task' => null, 'interval_days' => null, 'next_due' => null,
     'last_logged_at' => mock_date(-6) . ' 11:00:00'],

    ['id' => 63, 'user_id' => 1, 'collection_id' => null, 'species_id' => 12, 'nickname' => 'Heidi',
     'photo' => 'mock/goldie.svg', 'acquired_on' => mock_date(-4), 'health_status' => 'thriving', 'is_public' => 0,
     'scientific_name' => 'Philodendron hederaceum', 'common_name' => 'Heartleaf philodendron',
     'collection_name' => null,
     'task' => null, 'interval_days' => null, 'next_due' => null,
     'last_logged_at' => mock_date(-4) . ' 15:30:00'],
];

// Nimali's collections — rows of `collections` (wireframe p11, element 2), plus two calculated columns:
//   plant_count  — a COUNT() on plants
//   cover_photos — the photos of up to three of its plants, most liked first: the collage on her Public Profile
//                  (p21, element 5). Stage B: GROUP_CONCAT(plants.photo ORDER BY like_count DESC), split with explode().
// My Garden counts every plant. The Public Profile's query adds AND plants.is_public = 1 to both calculated columns,
// because a public collection may hold a private plant (Add plant allows it). Here her 13 public plants are exactly
// the 7 in Living room and the 6 in Balcony, so one number serves both pages.
// A collection with is_public = 0 is private: the page shows a lock and hides it from others.
// The counts are her whole garden (18 plants, as on p11 and the Dashboard); $mock_plants holds only a sample of 8.
// So the Balcony collage borrows two placeholder drawings (aloe, snake plant) for Balcony plants that are not in the sample.
$mock_collections = [
    ['id' => 1, 'user_id' => 1, 'name' => 'Living room', 'is_public' => 1, 'plant_count' => 7,
     'cover_photos' => ['mock/monty.svg', 'mock/sergeant.svg', 'mock/lily.svg']],
    ['id' => 2, 'user_id' => 1, 'name' => 'Balcony',     'is_public' => 1, 'plant_count' => 6,
     'cover_photos' => ['mock/tommy.svg', 'mock/vera.svg', 'mock/sergeant.svg']],
    ['id' => 3, 'user_id' => 1, 'name' => 'Succulents',  'is_public' => 0, 'plant_count' => 5,
     'cover_photos' => ['mock/pearl.svg', 'mock/vera.svg', 'mock/pearl.svg']],
];

// Care that is due today or overdue — rows of `care_reminders` (wireframe p10), each joined with:
//   plants → nickname, photo        plant_species → common_name
// Every row keeps the rule from database/README.md: next_due = last_done + interval_days.
$mock_reminders = [
    ['id' => 12, 'plant_id' => 43, 'task' => 'water', 'interval_days' => 5,
     'last_done' => mock_date(-7), 'next_due' => mock_date(-2),
     'nickname' => 'Goldie', 'photo' => 'mock/goldie.svg', 'common_name' => 'Golden pothos'],

    ['id' => 11, 'plant_id' => 42, 'task' => 'water', 'interval_days' => 7,
     'last_done' => mock_date(-7), 'next_due' => mock_date(0),
     'nickname' => 'Monty', 'photo' => 'mock/monty.svg', 'common_name' => 'Swiss cheese plant'],

    ['id' => 13, 'plant_id' => 44, 'task' => 'fertilise', 'interval_days' => 30,
     'last_done' => mock_date(-30), 'next_due' => mock_date(0),
     'nickname' => 'Sergeant', 'photo' => 'mock/sergeant.svg', 'common_name' => 'Snake plant'],
];

// Listings on the marketplace, newest first — rows of `exchange_listings` (wireframes p17, p8), each joined with:
//   users         → username, full_name, avatar of the owner
//   plant_species → species_id, common_name, scientific_name, for the Species filter and the search (P10).
//                   A listing that offers one of the owner's plants takes the species of that plant (plant_id → plants);
//                   seedlings and cuttings listed without a plant (plant_id null) need their own species_id: a proposed
//                   exchange_listings column for DES-07. Stage B: COALESCE(plants.species_id, exchange_listings.species_id)
//                   AS species_id, then LEFT JOIN plant_species on it.
// and four calculated columns: rating_avg and rating_count (from user_ratings), interest_count
// (from listing_interests) and distance_km (between the viewer's town and the listing's town; null for a visitor,
// who has no town: see below the array).
// location is the town where the plant can be picked up, typed on the listing form. It can differ from the owner's home
// town (users.location): Dinesh lives in Negombo but meets people in Kuliyapitiya and Pannala, on the way to Kurunegala.
// Rows with status 'closed' are finished exchanges (exchanged_with is the other member): pages show open rows only.
// exchanged_at is the day the owner pressed "Mark as exchanged" (p20: "Exchanged 12 Sep"): a proposed column for DES-07,
// null while the listing is open.
// Ids are not in date order (the Newest sort uses created_at). Rows 6 to 10 are from p17, with p17's towns, distances,
// ages and interest counts. Echeveria (11) is p17's last card; its owner, the Monstera row (12, the 'either' example),
// the philodendron row (13, the one far away) and every looking_for that p17 cuts off are invented.
// The last two lines of each row hold the columns only the Listing Detail page (P11) prints:
//   description, share_email, share_phone — from the table plan. share_email and share_phone (TINYINT 0/1)
//                    are the owner's choices on the listing form (P12): which contact details an interested member may see.
//                    There is no area choice: a listing names the town, never an address (DES-07 removed approx_area).
//   size, plant_condition — proposed exchange_listings columns for DES-07 (short optional text, p18's details list).
//                    Not "condition": that word is reserved in MySQL.
// Listing 7's are from p18; the others are invented.
// interest_count counts the interests that are not withdrawn. Nimali's own interests in listings 11 and 13 are one of
// their 2 and their 1;
// her preview changes (mock_send_interest() below) are added to or taken from these numbers at the end of this file.
$mock_listings = [
    ['id' => 7, 'user_id' => 1, 'plant_id' => 43, 'title' => "Pothos 'Golden', 3 rooted cuttings",
     'type' => 'swap', 'looking_for' => 'succulents or a snake plant pup', 'location' => 'Kurunegala',
     'status' => 'open', 'exchanged_with' => null, 'exchanged_at' => null, 'photo' => 'mock/goldie.svg', 'created_at' => mock_date(-2) . ' 09:15:00',
     'species_id' => 2, 'common_name' => 'Golden pothos', 'scientific_name' => 'Epipremnum aureum',
     'username' => 'nimali.grows', 'full_name' => 'Nimali Perera', 'avatar' => null,
     'rating_avg' => 4.9, 'rating_count' => 23, 'interest_count' => 4, 'distance_km' => 3,
     'description' => 'Three healthy cuttings from my pothos Goldie, rooted in water for three weeks. Each has four to six leaves and roots about 5 cm long. Ready to pot.',
     'size' => '3 cuttings, 15 to 20 cm', 'plant_condition' => 'Healthy, rooted in water', 'share_email' => 1, 'share_phone' => 1],

    ['id' => 8, 'user_id' => 5, 'plant_id' => 61, 'title' => 'Aloe vera pups (4)',
     'type' => 'free', 'looking_for' => 'nothing, free to a good home', 'location' => 'Kurunegala',
     'status' => 'open', 'exchanged_with' => null, 'exchanged_at' => null, 'photo' => 'mock/vera.svg', 'created_at' => mock_date(-3) . ' 17:40:00',
     'species_id' => 5, 'common_name' => 'Aloe vera', 'scientific_name' => 'Aloe vera',
     'username' => 'ruwan.roots', 'full_name' => 'Ruwan Rathnayake', 'avatar' => null,
     'rating_avg' => 4.6, 'rating_count' => 9, 'interest_count' => 2, 'distance_km' => 5,
     'description' => 'Four pups from my mother aloe, each with its own small roots. Aloe is very easy on a sunny windowsill, so these are perfect for a beginner. Bring a small pot or a bag.',
     'size' => '4 pups, 8 to 12 cm tall', 'plant_condition' => 'Healthy, rooted, ready to pot', 'share_email' => 1, 'share_phone' => 1],

    // Swap or free: the owner takes a plant in return, or gives it to a beginner for nothing. It appears under both
    // the Swap and the Free filter. Nobody is interested yet, so its card has no "interested" count.
    ['id' => 12, 'user_id' => 5, 'plant_id' => 55, 'title' => 'Monstera cutting with a node',
     'type' => 'either', 'looking_for' => 'a pothos or a philodendron, or free to a beginner', 'location' => 'Kurunegala',
     'status' => 'open', 'exchanged_with' => null, 'exchanged_at' => null, 'photo' => 'mock/monty.svg', 'created_at' => mock_date(-4) . ' 12:10:00',
     'species_id' => 1, 'common_name' => 'Swiss cheese plant', 'scientific_name' => 'Monstera deliciosa',
     'username' => 'ruwan.roots', 'full_name' => 'Ruwan Rathnayake', 'avatar' => null,
     'rating_avg' => 4.6, 'rating_count' => 9, 'interest_count' => 0, 'distance_km' => 5,
     'description' => 'A top cutting from Leafy with one leaf, a node and a short aerial root. It roots easily in water or damp moss. Happy to swap for a pothos or a philodendron, or to give it to someone starting out.',
     'size' => '1 cutting with one leaf, about 25 cm', 'plant_condition' => 'Healthy, not rooted yet', 'share_email' => 0, 'share_phone' => 1],

    ['id' => 9, 'user_id' => 4, 'plant_id' => 59, 'title' => "Snake plant 'Laurentii'",
     'type' => 'swap', 'looking_for' => 'any fern', 'location' => 'Kuliyapitiya',
     'status' => 'open', 'exchanged_with' => null, 'exchanged_at' => null, 'photo' => 'mock/sergeant.svg', 'created_at' => mock_date(-5) . ' 08:05:00',
     'species_id' => 3, 'common_name' => 'Snake plant', 'scientific_name' => 'Dracaena trifasciata',
     'username' => 'dinesh.greens', 'full_name' => 'Dinesh Gunasekara', 'avatar' => null,
     'rating_avg' => 4.7, 'rating_count' => 15, 'interest_count' => 1, 'distance_km' => 18,
     'description' => 'A Laurentii pup with yellow edges, separated from Spike with its own roots and potted in a 10 cm pot. Snake plants forgive almost everything, even a missed watering.',
     'size' => '1 pup in a 10 cm pot, about 20 cm tall', 'plant_condition' => 'Healthy, potted in soil', 'share_email' => 1, 'share_phone' => 0],

    // Kandy is 42 km from Kurunegala, beyond the 25 km a member sees first: it proves the distance filter hides far
    // listings, and appears with "50 km" or "Any distance". Visitors see it, as they see every listing.
    ['id' => 13, 'user_id' => 3, 'plant_id' => 57, 'title' => 'Heartleaf philodendron cuttings (4)',
     'type' => 'swap', 'looking_for' => 'any hoya or a small fern', 'location' => 'Kandy',
     'status' => 'open', 'exchanged_with' => null, 'exchanged_at' => null, 'photo' => 'mock/goldie.svg', 'created_at' => mock_date(-6) . ' 19:20:00',
     'species_id' => 12, 'common_name' => 'Heartleaf philodendron', 'scientific_name' => 'Philodendron hederaceum',
     'username' => 'kandy.jungle', 'full_name' => 'Kavindi Jayawardena', 'avatar' => null,
     'rating_avg' => 5.0, 'rating_count' => 11, 'interest_count' => 1, 'distance_km' => 42,
     'description' => 'Four cuttings from my philodendron Hugo, two leaves each, rooting in a jar of water. The first roots are already showing. I can meet in Kandy town.',
     'size' => '4 cuttings, 15 to 20 cm', 'plant_condition' => 'Healthy, roots starting in water', 'share_email' => 1, 'share_phone' => 1],

    // p17: "Wariyapola · 14 km · 1 week ago", 3 interested. Kavindi (Kandy) keeps it: her bio promises seedlings to give away.
    ['id' => 10, 'user_id' => 3, 'plant_id' => null, 'title' => 'Tomato seedlings (6)',
     'type' => 'free', 'looking_for' => 'nothing, free to a good home', 'location' => 'Wariyapola',
     'status' => 'open', 'exchanged_with' => null, 'exchanged_at' => null, 'photo' => 'mock/tommy.svg', 'created_at' => mock_date(-7) . ' 18:30:00',
     'species_id' => 6, 'common_name' => 'Tomato', 'scientific_name' => 'Solanum lycopersicum',
     'username' => 'kandy.jungle', 'full_name' => 'Kavindi Jayawardena', 'avatar' => null,
     'rating_avg' => 5.0, 'rating_count' => 11, 'interest_count' => 3, 'distance_km' => 14,
     'description' => 'Six tomato seedlings grown from saved seed, about three weeks old, each in a small paper pot that can go straight into the ground. Pick-up in Wariyapola, where I spend the weekends.',
     'size' => '6 seedlings, about 10 cm tall', 'plant_condition' => 'Healthy, in paper pots', 'share_email' => 1, 'share_phone' => 0],

    // Nimali's second open listing, from wireframe p17 ("Peace lily division · Kurunegala · 1 km · 1 week ago"),
    // so her profile's "See listings (2)" matches p21. It offers her Lily (plant 48). looking_for is invented
    // (cut off on p17).
    ['id' => 6, 'user_id' => 1, 'plant_id' => 48, 'title' => 'Peace lily division',
     'type' => 'swap', 'looking_for' => 'a fern or a calathea', 'location' => 'Kurunegala',
     'status' => 'open', 'exchanged_with' => null, 'exchanged_at' => null, 'photo' => 'mock/lily.svg', 'created_at' => mock_date(-7) . ' 16:30:00',
     'species_id' => 7, 'common_name' => 'Peace lily', 'scientific_name' => 'Spathiphyllum wallisii',
     'username' => 'nimali.grows', 'full_name' => 'Nimali Perera', 'avatar' => null,
     'rating_avg' => 4.9, 'rating_count' => 23, 'interest_count' => 1, 'distance_km' => 1,
     'description' => 'A division from my peace lily Lily, with its own roots and five leaves. Potted in fresh soil last week, and a new leaf is already coming.',
     'size' => '1 division, about 30 cm tall', 'plant_condition' => 'Healthy, potted in soil', 'share_email' => 1, 'share_phone' => 0],

    // p17: "Echeveria cuttings (5) · Pannala · 22 km", 2 interested. Cuttings, so no plant row: the proposed species_id.
    ['id' => 11, 'user_id' => 4, 'plant_id' => null, 'title' => 'Echeveria cuttings (5)',
     'type' => 'swap', 'looking_for' => 'a string of pearls or any trailing succulent', 'location' => 'Pannala',
     'status' => 'open', 'exchanged_with' => null, 'exchanged_at' => null, 'photo' => 'mock/pearl.svg', 'created_at' => mock_date(-9) . ' 10:45:00',
     'species_id' => 8, 'common_name' => 'Mexican snowball', 'scientific_name' => 'Echeveria elegans',
     'username' => 'dinesh.greens', 'full_name' => 'Dinesh Gunasekara', 'avatar' => null,
     'rating_avg' => 4.7, 'rating_count' => 15, 'interest_count' => 2, 'distance_km' => 22,
     'description' => 'Five rosette cuttings from my echeveria, dried for a week and now growing tiny roots. Keep them dry and in bright light until they settle.',
     'size' => '5 rosettes, 3 to 5 cm across', 'plant_condition' => 'Healthy, roots starting', 'share_email' => 1, 'share_phone' => 0],

    // A finished give-away that is not rated yet, so My exchanges (P13) has an exchange waiting for Nimali's rating
    // (p20, element 6). Sergeant's two pups (its story: "Two new pups at the base") went to Amaya two days ago. A give-away
    // is not a swap, so no swap_count changes. p20 shows "Spider plant babies" with Amaya here, but that listing (3) was
    // rated both ways in July (the reviews below), so this one is invented, like its interests and dates.
    ['id' => 14, 'user_id' => 1, 'plant_id' => 44, 'title' => 'Snake plant pups (2)',
     'type' => 'free', 'looking_for' => 'nothing, free to a good home', 'location' => 'Kurunegala',
     'status' => 'closed', 'exchanged_with' => 2, 'exchanged_at' => mock_date(-2) . ' 18:00:00',
     'photo' => 'mock/sergeant.svg', 'created_at' => mock_date(-11) . ' 08:00:00',
     'species_id' => 3, 'common_name' => 'Snake plant', 'scientific_name' => 'Dracaena trifasciata',
     'username' => 'nimali.grows', 'full_name' => 'Nimali Perera', 'avatar' => null,
     'rating_avg' => 4.9, 'rating_count' => 23, 'interest_count' => 2, 'distance_km' => 1,
     'description' => 'Two pups from my snake plant Sergeant, each with its own roots, in small pots. Free to anyone starting out with plants.',
     'size' => '2 pups, about 15 cm tall', 'plant_condition' => 'Healthy, potted in soil', 'share_email' => 1, 'share_phone' => 1],

    // A finished swap, so the marketplace can prove that closed listings stay hidden (p17, UX notes). It is listing 5 of
    // the reviews below: Nimali swapped these cuttings with Dinesh (exchanged_with 4), and they rated each other on 14 Sep.
    ['id' => 5, 'user_id' => 1, 'plant_id' => null, 'title' => "Pothos 'Marble Queen' cuttings (3)",
     'type' => 'swap', 'looking_for' => 'a snake plant pup', 'location' => 'Kurunegala',
     'status' => 'closed', 'exchanged_with' => 4, 'exchanged_at' => '2026-09-13 17:00:00',
     'photo' => 'mock/goldie.svg', 'created_at' => '2026-09-06 10:00:00',
     'species_id' => 2, 'common_name' => 'Golden pothos', 'scientific_name' => 'Epipremnum aureum',
     'username' => 'nimali.grows', 'full_name' => 'Nimali Perera', 'avatar' => null,
     'rating_avg' => 4.9, 'rating_count' => 23, 'interest_count' => 3, 'distance_km' => 2,
     'description' => 'Three Marble Queen cuttings with cream and green leaves, rooted in water for a month.',
     'size' => '3 cuttings, about 15 cm', 'plant_condition' => 'Healthy, rooted in water', 'share_email' => 1, 'share_phone' => 1],
];

// What each listing is filed under, so swappers can find it with the Exchange filters (Create Listing asks for these).
// Accepted 11 Nov 2026 (database/README.md, stage F close): exchange_listings.light_level ENUM('low','medium','bright') NULL,
// exchange_listings.water_need ENUM('low','moderate','high') NULL, and a table listing_categories (listing_id, category),
// because one listing can be in several categories; stage B reads them back with GROUP_CONCAT as `categories`.
// All values are invented, chosen to match each plant (aloe and peace lily are not pet safe; echeveria is).
$listing_traits = [
    7  => [['indoor', 'air_purifying'],               'low',    'moderate'],   // Pothos 'Golden'
    8  => [['indoor', 'succulents'],                  'bright', 'low'],        // Aloe vera pups
    12 => [['indoor', 'air_purifying'],               'medium', 'moderate'],   // Monstera cutting
    9  => [['indoor', 'air_purifying'],               'low',    'low'],        // Snake plant 'Laurentii'
    13 => [['indoor', 'air_purifying'],               'low',    'moderate'],   // Heartleaf philodendron
    10 => [['outdoor', 'edible'],                     'bright', 'high'],       // Tomato seedlings
    6  => [['indoor', 'flowering', 'air_purifying'], 'low',    'high'],       // Peace lily
    11 => [['succulents', 'outdoor', 'pet_friendly'], 'bright', 'low'],        // Echeveria cuttings
    14 => [['indoor', 'air_purifying'],               'low',    'low'],        // Snake plant pups (closed)
    5  => [['indoor', 'air_purifying'],               'low',    'moderate'],   // Marble Queen (closed)
];
// km_from_town: how far the pick-up place is from its town's centre, 0 = in the town (proposed
// exchange_listings.km_from_town, set with the slider on Create Listing). Listing Detail shows it as "Pick-up: about 3 km
// from Kurunegala"; cards show the town only. The Kurunegala values are p17's printed distances, the others invented.
$listing_km = [7 => 3, 8 => 5, 12 => 5, 9 => 2, 13 => 4, 10 => 0, 6 => 1, 11 => 0, 14 => 1, 5 => 2];
foreach ($mock_listings as $index => $listing) {
    [$categories, $light, $water] = $listing_traits[$listing['id']] ?? [[], null, null];
    $mock_listings[$index] += ['categories' => $categories, 'light_level' => $light, 'water_need' => $water,
                               'km_from_town' => $listing_km[$listing['id']] ?? null];
}

// Towns with coordinates: rows of the `towns` table accepted in DES-07 (id, name, latitude, longitude), keyed by name.
// Sri Lanka's main cities (every district capital and a few large towns) plus the listings' own smaller towns
// (Kuliyapitiya, Pannala, Wariyapola). Coordinates are the town centres, rounded to 4 decimals. The Exchange tab's "Near"
// list shows them A–Z. Stage B: SELECT id, name, latitude, longitude FROM towns ORDER BY name.
$mock_towns = [];
foreach ([
    ['Ampara', 7.2975, 81.6820], ['Anuradhapura', 8.3114, 80.4037], ['Badulla', 6.9934, 81.0550],
    ['Batticaloa', 7.7310, 81.6747], ['Chilaw', 7.5758, 79.7953], ['Colombo', 6.9271, 79.8612],
    ['Dambulla', 7.8742, 80.6511], ['Galle', 6.0535, 80.2210], ['Gampaha', 7.0840, 80.0098],
    ['Hambantota', 6.1241, 81.1185], ['Jaffna', 9.6615, 80.0255], ['Kalutara', 6.5854, 79.9607],
    ['Kandy', 7.2906, 80.6337], ['Kegalle', 7.2513, 80.3464], ['Kilinochchi', 9.3803, 80.3770],
    ['Kuliyapitiya', 7.4688, 80.0401], ['Kurunegala', 7.4863, 80.3647], ['Mannar', 8.9810, 79.9044],
    ['Matale', 7.4675, 80.6234], ['Matara', 5.9549, 80.5550], ['Monaragala', 6.8728, 81.3507],
    ['Mullaitivu', 9.2671, 80.8142], ['Negombo', 7.2008, 79.8737], ['Nuwara Eliya', 6.9497, 80.7891],
    ['Pannala', 7.3297, 80.0181], ['Polonnaruwa', 7.9403, 81.0188], ['Puttalam', 8.0362, 79.8283],
    ['Ratnapura', 6.6828, 80.3992], ['Trincomalee', 8.5874, 81.2152], ['Vavuniya', 8.7514, 80.4971],
    ['Wariyapola', 7.6280, 80.2400],
] as $id => [$name, $latitude, $longitude]) {
    $mock_towns[$name] = ['id' => $id + 1, 'name' => $name, 'latitude' => $latitude, 'longitude' => $longitude];
}

// distance_km: how far each listing's town is from the viewer's town, in a straight line between the town centres
// (town_distance_km() in helpers.php; stage B works it out in the query with the same Haversine formula). Two listings
// in the viewer's own town are 0 km away, and the cards say "in town". A visitor has no town: NULL, and the pages hide
// the distance. (Until 11 Nov these were typed numbers from p17; the Community page now measures from any town.)
foreach ($mock_listings as $index => $listing) {
    $mock_listings[$index]['distance_km'] = $current_user
        ? town_distance_km($mock_towns, $current_user['location'], $listing['location'])
        : null;
}

// ── Listing Detail (P11, COM-08) ────────────────────────

// Extra photos for the gallery — rows of a proposed `listing_photos` table for DES-07 (id, listing_id, path, created_at),
// shaped like the optional plant_photos. The gallery shows the listing's own photo first (exchange_listings.photo, the
// card photo), then these, oldest first. p18 shows three photos of the pothos cuttings. Only placeholder drawings exist,
// so they repeat the card drawing; the aloe's second photo is invented. The other listings have only their card photo.
$mock_listing_photos = [
    ['id' => 301, 'listing_id' => 7, 'path' => 'mock/goldie.svg', 'created_at' => mock_date(-2) . ' 09:15:00'],
    ['id' => 302, 'listing_id' => 7, 'path' => 'mock/goldie.svg', 'created_at' => mock_date(-2) . ' 09:16:00'],
    ['id' => 303, 'listing_id' => 8, 'path' => 'mock/vera.svg',   'created_at' => mock_date(-3) . ' 17:40:00'],
];

// Contact details — the email and phone columns of `users`, keyed by user id. They are kept apart from $mock_users
// (what other people see) because one page reads them, in one state: Listing Detail after "I'm interested", and then
// only the fields the owner chose to share (share_email, share_phone). Stage B selects them in that one query only.
// Nimali's are on p18 and p19 (the same as $current_user); the others are invented, at example.com, a domain kept for
// examples. Dinesh gave no phone number: phone is optional, so a listing can never share a phone its owner does not have.
$mock_user_contacts = [
    1 => ['id' => 1, 'email' => 'nimali.p@example.com',  'phone' => '+94 77 000 1234'],
    2 => ['id' => 2, 'email' => 'amaya.m@example.com',   'phone' => '+94 76 000 2345'],
    3 => ['id' => 3, 'email' => 'kavindi.j@example.com', 'phone' => '+94 71 000 3456'],
    4 => ['id' => 4, 'email' => 'dinesh.g@example.com',  'phone' => null],
    5 => ['id' => 5, 'email' => 'ruwan.r@example.com',   'phone' => '+94 70 000 5678'],
];

// The interests Nimali has sent — rows of `listing_interests` with her user_id: the requester's side, which decides
// state A or B on Listing Detail. status is new (the owner has not opened it yet), seen, or withdrawn (the table plan's
// ➕ column); a withdrawn row no longer counts. Stage B: SELECT … FROM listing_interests WHERE listing_id = ? AND
// user_id = ?, with a proposed UNIQUE (listing_id, user_id) for DES-07, so one member has one row per listing.
// She asked Dinesh for his echeveria cuttings, which suits her own "looking for succulents", and yesterday Kavindi for
// philodendron cuttings (still 'new': Kavindi has not opened it yet). Messages and dates invented.
$mock_listing_interests = [
    ['id' => 16, 'listing_id' => 11, 'user_id' => 1,
     'message' => 'Hello! Could I have two of these for my balcony? I can bring a pothos cutting in return.',
     'status' => 'seen', 'created_at' => mock_date(-6) . ' 20:10:00'],
    ['id' => 22, 'listing_id' => 13, 'user_id' => 1,
     'message' => 'Hi Kavindi! Could I have two cuttings? I can bring a peace lily division in return.',
     'status' => 'new', 'created_at' => mock_date(-1) . ' 21:00:00'],
];

// The listings whose interest_count above already includes one of these rows (listing 11). Kept before any preview
// change, so the end of this file can work out the difference.
$seeded_interest_ids = array_column(
    array_filter($mock_listing_interests, fn ($interest) => $interest['status'] !== 'withdrawn'),
    'listing_id'
);

/**
 * Mock-only: "I'm interested" on Listing Detail (P11). Nothing is saved in stage F, so the new row is kept in the
 * session, like the mock login, and laid over $mock_listing_interests at the end of this file. Every page then agrees:
 * the detail page shows state B, and the listing's card on Exchange counts one more person.
 * Stage B: INSERT INTO listing_interests (listing_id, user_id, message, status) VALUES (?, ?, ?, 'new'), or an UPDATE
 * back to 'new' when the member had withdrawn an earlier interest.
 */
function mock_send_interest($listing_id, $user_id, $message)
{
    $_SESSION[preview_key('interests')][$listing_id] = [
        'id'         => $_SESSION[preview_key('interests')][$listing_id]['id'] ?? 900 + $listing_id,   // made up: stage B's AUTO_INCREMENT
        'listing_id' => $listing_id,
        'user_id'    => $user_id,
        'message'    => $message,
        'status'     => 'new',
        'created_at' => date('Y-m-d H:i:s'),
    ];
}

/** Mock-only: "Withdraw interest". Stage B: UPDATE listing_interests SET status = 'withdrawn' WHERE id = ? AND user_id = ?. */
function mock_withdraw_interest($interest)
{
    $_SESSION[preview_key('interests')][$interest['listing_id']] = array_merge($interest, ['status' => 'withdrawn']);
}

/**
 * Mock-only: "Mark as exchanged" on My exchanges (P13). Kept in the session like an interest, and laid over
 * $mock_listings at the end of this file: the listing closes on every page, and the exchange waits for a rating.
 * Stage B: UPDATE exchange_listings SET status = 'closed', exchanged_with = ?, exchanged_at = NOW() WHERE id = ? AND user_id = ?
 */
function mock_mark_exchanged($listing_id, $user_id)
{
    $_SESSION[preview_key('exchanges')][$listing_id] = ['exchanged_with' => $user_id, 'exchanged_at' => date('Y-m-d H:i:s')];
}

/**
 * Mock-only: "Submit rating" on My exchanges (P13), one user_ratings row kept in the session.
 * Stage B: INSERT INTO user_ratings (rater_id, rated_id, listing_id, score, comment) VALUES (?, ?, ?, ?, ?); the
 * UNIQUE (rater_id, listing_id) key refuses a second rating of the same exchange by the same member.
 */
function mock_rate_exchange($listing_id, $rater_id, $rated_id, $score, $comment)
{
    $_SESSION[preview_key('ratings')][$listing_id] = [
        'id'         => 900 + $listing_id,   // made up: stage B's AUTO_INCREMENT
        'rater_id'   => $rater_id,
        'rated_id'   => $rated_id,
        'listing_id' => $listing_id,
        'score'      => $score,
        'comment'    => $comment,
        'created_at' => date('Y-m-d H:i:s'),
    ];
}

/**
 * Mock-only: "Add reminder" and "Mark done" on the Dashboard (CORE-22, CORE-23). Kept in the session like an interest, and laid over
 * $mock_plant_reminders at the end of this file, so All reminders, Today's care and the plant's page all show it.
 * The key is plant and task: UNIQUE (plant_id, task) allows one reminder per task per plant, so adding the same
 * pair again replaces the earlier one. Returns the row it replaced, or null, so that Undo can put it back.
 * Stage B: INSERT INTO care_reminders (…) VALUES (…) ON DUPLICATE KEY UPDATE …
 */
function mock_add_reminder($reminder)
{
    $key      = $reminder['plant_id'] . '-' . $reminder['task'];
    $previous = $_SESSION[preview_key('reminders')][$key] ?? null;
    $_SESSION[preview_key('reminders')][$key] = $reminder;

    return $previous;
}

/**
 * Mock-only: a Story entry added in the preview (Mark done adds a care line). Kept in the session and added to
 * $mock_health_logs at the end of this file. Returns its made-up id, which Undo needs.
 * Stage B: INSERT INTO health_logs (plant_id, type, care_task, status, source, note, photo, logged_at) VALUES (…).
 */
function mock_add_health_log($row)
{
    $id = 2000 + count($_SESSION[preview_key('health_logs')] ?? []);
    while (isset($_SESSION[preview_key('health_logs')][$id])) {
        $id++;
    }
    $_SESSION[preview_key('health_logs')][$id] = ['id' => $id] + $row;
    return $id;
}

/** Mock-only: Undo of a Mark done also takes back its Story line. Stage B: DELETE FROM health_logs WHERE id = ? */
function mock_remove_health_log($id)
{
    unset($_SESSION[preview_key('health_logs')][$id]);
}

/**
 * Mock-only: Undo in the "Reminder added" toast. Puts back the reminder the new one replaced, or removes the new one;
 * a replaced row of the mock data comes back by itself, because nothing lies over it any more.
 * Stage B: DELETE FROM care_reminders WHERE id = ? (or an UPDATE back to the old values) after checking the owner.
 */
function mock_undo_reminder($key, $previous)
{
    if ($previous) {
        $_SESSION[preview_key('reminders')][$key] = $previous;
    } else {
        unset($_SESSION[preview_key('reminders')][$key]);
    }
}

/**
 * Mock-only: "+ New collection" on My Garden (CORE-13). Kept in the session and added to $mock_collections at the end
 * of this file, so the new tab shows on My Garden, in Garden at a glance and in the Add plant form. A new collection
 * holds the plants in $plant_ids (already checked by the page: her own, and in no collection yet). Returns the row with
 * its made-up id, so the page can open the new tab.
 * Stage B, in one transaction: INSERT INTO collections (user_id, name, is_public) VALUES (?, ?, ?), then
 * UPDATE plants SET collection_id = ? WHERE id IN (…) AND user_id = ? AND collection_id IS NULL.
 */
function mock_add_collection($name, $is_public, array $plant_ids = [])
{
    global $current_user;

    $collection = [
        'id'           => 900 + count($_SESSION[preview_key('collections')] ?? []),   // made up: stage B's AUTO_INCREMENT
        'user_id'      => $current_user['id'],
        'name'         => $name,
        'is_public'    => $is_public ? 1 : 0,
        'plant_count'  => 0,
        'cover_photos' => [],
        // Mock-only: the Public Profile's numbers, public plants only (stage B: its query adds AND plants.is_public = 1).
        // The three mock collections need no such keys: their private plants are all in private Succulents.
        'public_plant_count'  => 0,
        'public_cover_photos' => [],
    ];
    $_SESSION[preview_key('collections')][] = $collection;
    // plant id => its new collection id: the one column the UPDATE above changes
    foreach ($plant_ids as $plant_id) {
        $_SESSION[preview_key('collection_plants')][$plant_id] = $collection['id'];
    }

    return $collection;
}

/**
 * Mock-only: Save plant on Add plant (CORE-16), with "How many?" (prototype, feature/plant-stacks). Keeps the new
 * plants rows in the session; the end of this file adds them to $mock_plants. Several of one species in one
 * collection then show as one stack in My Garden, with nothing else to do. Returns the new ids.
 * Stage B: one INSERT INTO plants per plant inside a transaction, plus each plant's reminders and first health log.
 */
function mock_add_plants(array $rows)
{
    $ids = [];
    foreach ($rows as $row) {
        $row['id'] = 1000 + count($_SESSION[preview_key('plants')] ?? []);   // made up: stage B's AUTO_INCREMENT
        $_SESSION[preview_key('plants')][] = $row;
        $ids[] = $row['id'];
    }

    return $ids;
}

/**
 * Mock-only: Delete on a plant in My Garden (CORE-20), after the confirmation that names the plant. Remembers the id
 * in the session; the end of this file then leaves the plant out everywhere.
 * Stage B: DELETE FROM plants WHERE id = ? AND user_id = ?, which also removes its reminders, health logs, photos and
 * likes (ON DELETE CASCADE), and deletes its photo files from public/uploads/.
 */
function mock_delete_plant($plant_id)
{
    $_SESSION[preview_key('deleted_plants')][$plant_id] = true;
}

/**
 * Mock-only: "Add plants" on an open collection in My Garden (CORE-13). The same session list as New collection uses:
 * plant id => collection id, applied at the end of this file. The page has already checked the ids (her own plants,
 * in no collection yet) and that the collection is hers.
 * Stage B: UPDATE plants SET collection_id = ? WHERE id IN (…) AND user_id = ? AND collection_id IS NULL.
 */
function mock_add_to_collection($collection_id, array $plant_ids)
{
    foreach ($plant_ids as $plant_id) {
        $_SESSION[preview_key('collection_plants')][$plant_id] = $collection_id;
    }
}

/**
 * Mock-only: "Delete collection" on My Garden (CORE-13). Remembers the id in the session; the end of this file then
 * leaves the collection out and puts its plants in no collection. The plants themselves are kept.
 * Stage B: DELETE FROM collections WHERE id = ? AND user_id = ?. The foreign key plants.collection_id is
 * ON DELETE SET NULL, so MySQL itself moves the plants to "No collection".
 */
function mock_delete_collection($collection_id)
{
    $_SESSION[preview_key('deleted_collections')][$collection_id] = true;
}

// ── Landing page (P01, CORE-27) ─────────────────────────

// Site-wide counts for the Landing page. The wireframe says they are read live, never typed into the page.
// Stage B: SELECT COUNT(*) FROM users · SELECT COUNT(*) FROM exchange_listings WHERE status = 'open'
// The listing count is counted from $mock_listings, so "See all N listings" leads to exactly N cards on the Exchange page.
$mock_site_stats = [
    'member_count'       => 1248,   // shown rounded down: "1,200+"
    'open_listing_count' => count(array_filter($mock_listings, fn ($listing) => $listing['status'] === 'open')),
];

// The newest members, for the avatar row in the hero — users rows, newest first.
// Stage B: SELECT id, username, full_name, avatar FROM users ORDER BY created_at DESC LIMIT 4
$mock_recent_members = [
    ['id' => 2, 'username' => 'aroid.amaya',   'full_name' => 'Amaya Madushani',     'avatar' => null],
    ['id' => 4, 'username' => 'dinesh.greens', 'full_name' => 'Dinesh Gunasekara',   'avatar' => null],
    ['id' => 5, 'username' => 'ruwan.roots',   'full_name' => 'Ruwan Rathnayake',    'avatar' => null],
    ['id' => 3, 'username' => 'kandy.jungle',  'full_name' => 'Kavindi Jayawardena', 'avatar' => null],
];

// A public plant from another member, for the hero collage — a plants row joined with
// plant_species (scientific_name) and users (username, full_name, avatar), plus like_count,
// a COUNT() on plant_likes (the optional COM-15 table).
$mock_featured_plant = [
    'id' => 51, 'user_id' => 2, 'nickname' => 'Pip', 'photo' => 'mock/pip.svg',
    'health_status' => 'thriving', 'is_public' => 1,
    'scientific_name' => 'Pilea peperomioides',
    'username' => 'aroid.amaya', 'full_name' => 'Amaya Madushani', 'avatar' => null,
    'like_count' => 48,
];

// Results from the ML service — rows of `ml_predictions`, one per type (wireframes p14, p15).
// For a species, predicted_label is the scientific name and common_name is joined from plant_species on it.
// For a disease, predicted_label is the model's class name, turned into words by prediction_name().
// The Landing page uses them for the collage chip and the smart tools teaser.
$mock_predictions = [
    ['id' => 3, 'user_id' => 1, 'plant_id' => 44, 'type' => 'species',
     'predicted_label' => 'Dracaena trifasciata', 'confidence' => 0.96,
     'image_path' => 'mock/sergeant.svg', 'created_at' => mock_date(-40) . ' 10:20:00',
     'common_name' => 'Snake plant'],

    ['id' => 4, 'user_id' => 1, 'plant_id' => 47, 'type' => 'disease',
     'predicted_label' => 'Tomato___Early_blight', 'confidence' => 0.92,
     'image_path' => 'mock/tommy.svg', 'created_at' => mock_date(-1) . ' 07:45:00',
     'common_name' => null],
];

// ── Sign up and Log in (P02, CORE-07 and CORE-09) ───────

// The member quoted in the community panel (wireframe p9) — a users row plus plant_count, a COUNT() on plants.
// The quote itself is page text, not data: there is no testimonials table.
$mock_quote_member = [
    'id' => 3, 'username' => 'kandy.jungle', 'full_name' => 'Kavindi Jayawardena', 'avatar' => null,
    'location' => 'Kandy',
    'plant_count' => 64,
];

// ── Dashboard (P03, CORE-24 and CORE-25) ────────────────

// The Dashboard reads the rows above: $mock_reminders (Today's care), $mock_plant_reminders (All reminders),
// $mock_plants (the reminder popup) and $mock_collections (Garden at a glance).

// ── Plant Profile (P05, CORE-18 and CORE-21) ───────────

// The species guide — rows of `plant_species`, keyed by id so a plant finds its row with $mock_species[$species_id].
// light, water, humidity and notes come from the proposal; pet_safe and the two default intervals are the
// DES-07 additions (column names are my proposal until DES-13 writes database/species.csv).
// photo is a reference picture of the species, the "reference photo" beside the Plant Identifier's top match (p14,
// element 4): a proposed column for DES-13, each picture credited in docs/credits.md. Placeholder drawings for now.
// The default intervals fill in a new plant's reminders on the Add Plant form (P06).
$mock_species = [
    1 => ['id' => 1, 'common_name' => 'Swiss cheese plant', 'scientific_name' => 'Monstera deliciosa', 'photo' => 'mock/monty.svg',
          'light' => 'Bright, indirect', 'water' => 'When the top 5 cm of soil are dry', 'humidity' => '60%+ preferred',
          'pet_safe' => 0, 'water_interval_days' => 7, 'fertilise_interval_days' => 30,
          'notes' => 'Give it a moss pole to climb: the leaves grow bigger and split more as it climbs. Wipe the leaves now and then so they can take in light.'],
    2 => ['id' => 2, 'common_name' => 'Golden pothos', 'scientific_name' => 'Epipremnum aureum', 'photo' => 'mock/goldie.svg',
          'light' => 'Low to bright, indirect', 'water' => 'When the top half of the soil is dry', 'humidity' => '40%+',
          'pet_safe' => 0, 'water_interval_days' => 5, 'fertilise_interval_days' => 30,
          'notes' => 'Drooping leaves are its way of asking for water. Cuttings root easily in a glass of water.'],
    3 => ['id' => 3, 'common_name' => 'Snake plant', 'scientific_name' => 'Dracaena trifasciata', 'photo' => 'mock/sergeant.svg',
          'light' => 'Low to bright', 'water' => 'Only when the soil is fully dry', 'humidity' => 'Any',
          'pet_safe' => 0, 'water_interval_days' => 14, 'fertilise_interval_days' => 30,
          'notes' => 'Too much water is the usual way to lose one. Water less in the rainy season.'],
    4 => ['id' => 4, 'common_name' => 'Fiddle-leaf fig', 'scientific_name' => 'Ficus lyrata', 'photo' => 'mock/figgy.svg',
          'light' => 'Bright, indirect, some sun', 'water' => 'When the top 3 cm are dry', 'humidity' => '50%+',
          'pet_safe' => 0, 'water_interval_days' => 7, 'fertilise_interval_days' => 30,
          'notes' => 'Dislikes being moved: expect a dropped leaf or two after a change of place.'],
    5 => ['id' => 5, 'common_name' => 'Aloe vera', 'scientific_name' => 'Aloe vera', 'photo' => 'mock/vera.svg',
          'light' => 'Bright, direct sun', 'water' => 'Only when the soil is fully dry', 'humidity' => 'Low, dry air is fine',
          'pet_safe' => 0, 'water_interval_days' => 14, 'fertilise_interval_days' => 60,
          'notes' => 'Use a gritty, fast-draining mix and a pot with a hole. Pups can be potted up once they have roots.'],
    6 => ['id' => 6, 'common_name' => 'Tomato', 'scientific_name' => 'Solanum lycopersicum', 'photo' => 'mock/tommy.svg',
          'light' => 'Full sun, 6+ hours', 'water' => 'Keep the soil evenly moist', 'humidity' => 'Any',
          'pet_safe' => 0, 'water_interval_days' => 2, 'fertilise_interval_days' => 14,
          'notes' => 'Water the soil, not the leaves: wet leaves invite early blight. Remove the lowest leaves as the plant grows.'],
    7 => ['id' => 7, 'common_name' => 'Peace lily', 'scientific_name' => 'Spathiphyllum wallisii', 'photo' => 'mock/lily.svg',
          'light' => 'Low to medium, indirect', 'water' => 'When the leaves just begin to droop', 'humidity' => '50%+',
          'pet_safe' => 0, 'water_interval_days' => 4, 'fertilise_interval_days' => 45,
          'notes' => 'Brown leaf tips usually mean dry air or tap water with a lot of chlorine.'],
    8 => ['id' => 8, 'common_name' => 'Mexican snowball', 'scientific_name' => 'Echeveria elegans', 'photo' => 'mock/pearl.svg',
          'light' => 'Bright, some direct sun', 'water' => 'Only when the soil is fully dry', 'humidity' => 'Low',
          'pet_safe' => 1, 'water_interval_days' => 10, 'fertilise_interval_days' => 60,
          'notes' => 'Water the soil, never into the rosette. A stretched, leaning stem means it wants more light.'],

    // Species of other members' plants, for Explore (P09). The Thai Constellation is a cultivar of
    // Monstera deliciosa with its own row, because wireframe p16 prints its own scientific name on the card.
    9 => ['id' => 9, 'common_name' => 'Thai Constellation monstera', 'scientific_name' => "Monstera 'Thai Constellation'", 'photo' => 'mock/monty.svg',
          'light' => 'Bright, indirect', 'water' => 'When the top 5 cm of soil are dry', 'humidity' => '60%+ preferred',
          'pet_safe' => 0, 'water_interval_days' => 7, 'fertilise_interval_days' => 30,
          'notes' => 'The cream patches cannot make food, so it grows slower than a green monstera and needs more light.'],
    10 => ['id' => 10, 'common_name' => 'Swiss cheese vine', 'scientific_name' => 'Monstera adansonii', 'photo' => 'mock/monty.svg',
          'light' => 'Bright, indirect', 'water' => 'When the top 3 cm of soil are dry', 'humidity' => '60%+ preferred',
          'pet_safe' => 0, 'water_interval_days' => 6, 'fertilise_interval_days' => 30,
          'notes' => 'A climber or a trailer: give it a pole or let it hang. The holes appear as the leaves mature.'],
    11 => ['id' => 11, 'common_name' => 'Chinese money plant', 'scientific_name' => 'Pilea peperomioides', 'photo' => 'mock/pip.svg',
          'light' => 'Bright, indirect', 'water' => 'When the top half of the soil is dry', 'humidity' => '40%+',
          'pet_safe' => 1, 'water_interval_days' => 7, 'fertilise_interval_days' => 30,
          'notes' => 'Turn the pot a quarter each week so it grows straight. Its baby plants are easy to share.'],
    12 => ['id' => 12, 'common_name' => 'Heartleaf philodendron', 'scientific_name' => 'Philodendron hederaceum', 'photo' => 'mock/goldie.svg',
          'light' => 'Low to bright, indirect', 'water' => 'When the top 3 cm of soil are dry', 'humidity' => '40%+',
          'pet_safe' => 0, 'water_interval_days' => 6, 'fertilise_interval_days' => 30,
          'notes' => 'Pale new leaves mean it wants more light. Pinch the tips to keep it bushy.'],

    // The two "Other possibilities" of the Plant Identifier (P07, p14, element 7). Nobody owns one yet, so they only
    // appear there and in the species lists of the forms. Their care values are from general care guides; the
    // drawings are borrowed placeholders.
    13 => ['id' => 13, 'common_name' => 'Flamingo flower', 'scientific_name' => 'Anthurium andraeanum', 'photo' => 'mock/lily.svg',
          'light' => 'Bright, indirect', 'water' => 'When the top 3 cm of soil are dry', 'humidity' => '60%+ preferred',
          'pet_safe' => 0, 'water_interval_days' => 7, 'fertilise_interval_days' => 30,
          'notes' => 'The red "flowers" are waxy leaves that last for weeks. Wipe dust off the leaves to keep them shiny.'],
    14 => ['id' => 14, 'common_name' => 'Chinese evergreen', 'scientific_name' => 'Aglaonema commutatum', 'photo' => 'mock/goldie.svg',
          'light' => 'Low to medium, indirect', 'water' => 'When the top half of the soil is dry', 'humidity' => '40%+',
          'pet_safe' => 0, 'water_interval_days' => 7, 'fertilise_interval_days' => 45,
          'notes' => 'One of the most forgiving houseplants. Keep it away from cold draughts.'],
];

// Every reminder of Nimali's plants — rows of `care_reminders`. $mock_reminders above holds only today's three;
// these are all of them, with the same ids, and each keeps next_due = last_done + interval_days.
$mock_plant_reminders = [
    ['id' => 11, 'plant_id' => 42, 'task' => 'water',     'interval_days' => 7,  'last_done' => mock_date(-7),  'next_due' => mock_date(0)],
    ['id' => 14, 'plant_id' => 42, 'task' => 'fertilise', 'interval_days' => 30, 'last_done' => mock_date(-18), 'next_due' => mock_date(12)],
    ['id' => 12, 'plant_id' => 43, 'task' => 'water',     'interval_days' => 5,  'last_done' => mock_date(-7),  'next_due' => mock_date(-2)],
    ['id' => 13, 'plant_id' => 44, 'task' => 'fertilise', 'interval_days' => 30, 'last_done' => mock_date(-30), 'next_due' => mock_date(0)],
    ['id' => 15, 'plant_id' => 44, 'task' => 'water',     'interval_days' => 14, 'last_done' => mock_date(-10), 'next_due' => mock_date(4)],
    ['id' => 16, 'plant_id' => 45, 'task' => 'water',     'interval_days' => 7,  'last_done' => mock_date(-4),  'next_due' => mock_date(3)],
    ['id' => 17, 'plant_id' => 45, 'task' => 'fertilise', 'interval_days' => 30, 'last_done' => mock_date(-20), 'next_due' => mock_date(10)],
    ['id' => 18, 'plant_id' => 48, 'task' => 'water',     'interval_days' => 4,  'last_done' => mock_date(-3),  'next_due' => mock_date(1)],
    ['id' => 19, 'plant_id' => 46, 'task' => 'water',     'interval_days' => 14, 'last_done' => mock_date(-5),  'next_due' => mock_date(9)],
    ['id' => 20, 'plant_id' => 47, 'task' => 'water',     'interval_days' => 2,  'last_done' => mock_date(-1),  'next_due' => mock_date(1)],
    ['id' => 21, 'plant_id' => 47, 'task' => 'fertilise', 'interval_days' => 14, 'last_done' => mock_date(-7),  'next_due' => mock_date(7)],
    ['id' => 22, 'plant_id' => 49, 'task' => 'water',     'interval_days' => 10, 'last_done' => mock_date(-4),  'next_due' => mock_date(6)],
];

// The plant story — rows of `health_logs` (wireframe p12, element 6). Pages sort them newest first.
// Columns accepted 11 Nov 2026 (stage F close): type — 'note', 'photo', 'care', 'health_check' or 'milestone',
// which decides how the Story draws the entry; care_task — for a care entry, the task done (water, fertilise, prune,
// repot); status may be NULL (a care entry says nothing about health). An entry written by an AI tool
// has source 'ml' and is joined with its ml_predictions row: prediction_type, predicted_label, confidence.
// A plant's oldest entry is the day it was added to the garden. The newest date of each plant matches its
// last_logged_at in $mock_plants, and Tommy's and Goldie's newest notes are the ones on the Dashboard.
$mock_health_logs = [
    ['id' => 101, 'plant_id' => 42, 'type' => 'photo', 'care_task' => null, 'status' => 'thriving', 'source' => 'manual', 'photo' => 'mock/monty.svg',
     'note' => 'New leaf unfurled, the biggest one yet, with four splits.', 'logged_at' => mock_date(-5) . ' 18:20:00',
     'prediction_type' => null, 'predicted_label' => null, 'confidence' => null],
    ['id' => 95, 'plant_id' => 42, 'type' => 'note', 'care_task' => null, 'status' => 'thriving', 'source' => 'manual', 'photo' => null,
     'note' => 'Repotted into a 25 cm terracotta pot with chunky aroid mix.', 'logged_at' => mock_date(-31) . ' 16:00:00',
     'prediction_type' => null, 'predicted_label' => null, 'confidence' => null],
    ['id' => 61, 'plant_id' => 42, 'type' => 'milestone', 'care_task' => null, 'status' => 'thriving', 'source' => 'ml', 'photo' => 'mock/monty.svg',
     'note' => 'Added to garden.', 'logged_at' => '2025-03-20 10:00:00',
     'prediction_type' => 'species', 'predicted_label' => 'Monstera deliciosa', 'confidence' => 0.91],

    ['id' => 99, 'plant_id' => 43, 'type' => 'note', 'care_task' => null, 'status' => 'needs_attention', 'source' => 'manual', 'photo' => null,
     'note' => 'Leaves may start to droop.', 'logged_at' => mock_date(-3) . ' 18:10:00',
     'prediction_type' => null, 'predicted_label' => null, 'confidence' => null],
    ['id' => 62, 'plant_id' => 43, 'type' => 'milestone', 'care_task' => null, 'status' => 'thriving', 'source' => 'manual', 'photo' => 'mock/goldie.svg',
     'note' => 'Added to garden.', 'logged_at' => '2025-04-02 11:30:00',
     'prediction_type' => null, 'predicted_label' => null, 'confidence' => null],

    ['id' => 93, 'plant_id' => 44, 'type' => 'note', 'care_task' => null, 'status' => 'thriving', 'source' => 'manual', 'photo' => null,
     'note' => 'Two new pups at the base.', 'logged_at' => mock_date(-12) . ' 09:00:00',
     'prediction_type' => null, 'predicted_label' => null, 'confidence' => null],
    ['id' => 88, 'plant_id' => 44, 'type' => 'note', 'care_task' => null, 'status' => 'thriving', 'source' => 'ml', 'photo' => 'mock/sergeant.svg',
     'note' => 'Checked the species with the Plant Identifier.', 'logged_at' => mock_date(-40) . ' 10:20:00',
     'prediction_type' => 'species', 'predicted_label' => 'Dracaena trifasciata', 'confidence' => 0.96],
    ['id' => 63, 'plant_id' => 44, 'type' => 'milestone', 'care_task' => null, 'status' => 'stable', 'source' => 'manual', 'photo' => 'mock/sergeant.svg',
     'note' => 'Added to garden.', 'logged_at' => '2025-05-11 15:00:00',
     'prediction_type' => null, 'predicted_label' => null, 'confidence' => null],

    ['id' => 96, 'plant_id' => 45, 'type' => 'note', 'care_task' => null, 'status' => 'stable', 'source' => 'manual', 'photo' => null,
     'note' => 'Dropped one lower leaf after the move to the window.', 'logged_at' => mock_date(-9) . ' 17:30:00',
     'prediction_type' => null, 'predicted_label' => null, 'confidence' => null],
    ['id' => 64, 'plant_id' => 45, 'type' => 'milestone', 'care_task' => null, 'status' => 'thriving', 'source' => 'manual', 'photo' => 'mock/figgy.svg',
     'note' => 'Added to garden.', 'logged_at' => '2025-06-18 12:00:00',
     'prediction_type' => null, 'predicted_label' => null, 'confidence' => null],

    ['id' => 94, 'plant_id' => 48, 'type' => 'note', 'care_task' => null, 'status' => 'stable', 'source' => 'manual', 'photo' => null,
     'note' => 'Drooped on Sunday, perked up an hour after watering.', 'logged_at' => mock_date(-15) . ' 08:40:00',
     'prediction_type' => null, 'predicted_label' => null, 'confidence' => null],
    ['id' => 70, 'plant_id' => 48, 'type' => 'milestone', 'care_task' => null, 'status' => 'stable', 'source' => 'manual', 'photo' => 'mock/lily.svg',
     'note' => 'Added to garden.', 'logged_at' => '2025-09-02 10:00:00',
     'prediction_type' => null, 'predicted_label' => null, 'confidence' => null],

    ['id' => 91, 'plant_id' => 46, 'type' => 'photo', 'care_task' => null, 'status' => 'thriving', 'source' => 'manual', 'photo' => 'mock/vera.svg',
     'note' => 'Four pups ready to pot up.', 'logged_at' => mock_date(-20) . ' 16:00:00',
     'prediction_type' => null, 'predicted_label' => null, 'confidence' => null],
    ['id' => 65, 'plant_id' => 46, 'type' => 'milestone', 'care_task' => null, 'status' => 'thriving', 'source' => 'manual', 'photo' => 'mock/vera.svg',
     'note' => 'Added to garden.', 'logged_at' => '2025-07-06 09:30:00',
     'prediction_type' => null, 'predicted_label' => null, 'confidence' => null],

    ['id' => 102, 'plant_id' => 47, 'type' => 'health_check', 'care_task' => null, 'status' => 'sick', 'source' => 'ml', 'photo' => 'mock/tommy.svg',
     'note' => 'Brown rings on the lower leaves.', 'logged_at' => mock_date(-1) . ' 07:46:00',
     'prediction_type' => 'disease', 'predicted_label' => 'Tomato___Early_blight', 'confidence' => 0.92],
    ['id' => 98, 'plant_id' => 47, 'type' => 'note', 'care_task' => null, 'status' => 'stable', 'source' => 'manual', 'photo' => null,
     'note' => 'Fruit setting on the first truss.', 'logged_at' => mock_date(-6) . ' 17:00:00',
     'prediction_type' => null, 'predicted_label' => null, 'confidence' => null],
    ['id' => 66, 'plant_id' => 47, 'type' => 'milestone', 'care_task' => null, 'status' => 'stable', 'source' => 'manual', 'photo' => 'mock/tommy.svg',
     'note' => 'Added to garden.', 'logged_at' => '2025-08-23 08:00:00',
     'prediction_type' => null, 'predicted_label' => null, 'confidence' => null],

    ['id' => 90, 'plant_id' => 49, 'type' => 'note', 'care_task' => null, 'status' => 'thriving', 'source' => 'manual', 'photo' => null,
     'note' => 'Moved to the sunniest windowsill.', 'logged_at' => mock_date(-26) . ' 10:15:00',
     'prediction_type' => null, 'predicted_label' => null, 'confidence' => null],
    ['id' => 71, 'plant_id' => 49, 'type' => 'milestone', 'care_task' => null, 'status' => 'thriving', 'source' => 'manual', 'photo' => 'mock/pearl.svg',
     'note' => 'Added to garden.', 'logged_at' => '2025-09-27 11:00:00',
     'prediction_type' => null, 'predicted_label' => null, 'confidence' => null],

    // Care done: one compact line each (type 'care', the care_task that was done, no status, no note needed).
    // Their dates match last_done in $mock_plant_reminders. Added 2026-11-11 for the Story's Care filter and stats.
    ['id' => 103, 'plant_id' => 47, 'type' => 'care', 'care_task' => 'water', 'status' => null, 'source' => 'manual', 'photo' => null,
     'note' => '', 'logged_at' => mock_date(-1) . ' 07:30:00',
     'prediction_type' => null, 'predicted_label' => null, 'confidence' => null],
    ['id' => 104, 'plant_id' => 47, 'type' => 'care', 'care_task' => 'water', 'status' => null, 'source' => 'manual', 'photo' => null,
     'note' => '', 'logged_at' => mock_date(-3) . ' 07:40:00',
     'prediction_type' => null, 'predicted_label' => null, 'confidence' => null],
    ['id' => 105, 'plant_id' => 47, 'type' => 'care', 'care_task' => 'fertilise', 'status' => null, 'source' => 'manual', 'photo' => null,
     'note' => 'Tomato feed, half strength.', 'logged_at' => mock_date(-7) . ' 08:00:00',
     'prediction_type' => null, 'predicted_label' => null, 'confidence' => null],
    ['id' => 106, 'plant_id' => 42, 'type' => 'care', 'care_task' => 'water', 'status' => null, 'source' => 'manual', 'photo' => null,
     'note' => '', 'logged_at' => mock_date(-7) . ' 18:00:00',
     'prediction_type' => null, 'predicted_label' => null, 'confidence' => null],
    ['id' => 107, 'plant_id' => 42, 'type' => 'care', 'care_task' => 'water', 'status' => null, 'source' => 'manual', 'photo' => null,
     'note' => '', 'logged_at' => mock_date(-14) . ' 18:10:00',
     'prediction_type' => null, 'predicted_label' => null, 'confidence' => null],
    ['id' => 108, 'plant_id' => 42, 'type' => 'care', 'care_task' => 'fertilise', 'status' => null, 'source' => 'manual', 'photo' => null,
     'note' => '', 'logged_at' => mock_date(-18) . ' 17:00:00',
     'prediction_type' => null, 'predicted_label' => null, 'confidence' => null],
];

// Extra photos for the gallery — rows of the optional `plant_photos` table, newest first.
// Only placeholder drawings exist, so Monty's four photos are the same drawing; real photos replace them.
$mock_plant_photos = [
    ['id' => 204, 'plant_id' => 42, 'path' => 'mock/monty.svg', 'created_at' => mock_date(-5) . ' 18:20:00'],
    ['id' => 203, 'plant_id' => 42, 'path' => 'mock/monty.svg', 'created_at' => mock_date(-31) . ' 16:00:00'],
    ['id' => 202, 'plant_id' => 42, 'path' => 'mock/monty.svg', 'created_at' => '2026-01-10 09:00:00'],
    ['id' => 201, 'plant_id' => 42, 'path' => 'mock/monty.svg', 'created_at' => '2025-03-20 10:00:00'],
    ['id' => 210, 'plant_id' => 47, 'path' => 'mock/tommy.svg', 'created_at' => mock_date(-1) . ' 07:46:00'],
    ['id' => 211, 'plant_id' => 46, 'path' => 'mock/vera.svg',  'created_at' => mock_date(-20) . ' 16:00:00'],
];

// Members as other people see them — users rows keyed by id, public columns only (never email or phone),
// plus the counts stage B calculates. The Plant Profile joins its owner from here, so the owner card still shows
// Nimali while you preview the page as a visitor. The Public Profile (P14) reads every column.
//   plant_count, collection_count — COUNT() of the member's PUBLIC plants and collections only: these numbers are
//                    shown to other people, and private things must not be counted for them either.
//                    Nimali has 18 plants in 3 collections; others see 13 in 2 (her Succulents are private).
//   swap_count     — completed swaps: closed listings of type swap the member took part in, as owner or as exchanged_with
//   rating_avg     — ROUND(AVG(score), 1) of the ratings the member received; rating_count — COUNT() of them.
//                    Both match the score counts in $mock_rating_counts below. A free give-away can be rated too,
//                    so a member can have more ratings than swaps.
// Towns and the plant counts and ratings of Amaya, Kavindi and Dinesh are from wireframe p16; Nimali's numbers and
// bio from p21. Ruwan's numbers, every swap_count and created_at, and the other bios are invented.
$mock_users = [
    1 => ['id' => 1, 'username' => 'nimali.grows', 'full_name' => 'Nimali Perera', 'avatar' => null,
          'bio' => 'Balcony gardener growing aroids and far too many pothos. Always happy to swap cuttings.',
          'location' => 'Kurunegala', 'created_at' => '2025-03-14 09:00:00',
          'plant_count' => 13, 'collection_count' => 2, 'swap_count' => 12, 'rating_avg' => 4.9, 'rating_count' => 23],
    2 => ['id' => 2, 'username' => 'aroid.amaya', 'full_name' => 'Amaya Madushani', 'avatar' => null,
          'bio' => 'Collecting aroids one cutting at a time in a small Colombo flat. Ask me about pilea babies.',
          'location' => 'Colombo', 'created_at' => '2024-11-02 19:30:00',
          'plant_count' => 42, 'collection_count' => 2, 'swap_count' => 10, 'rating_avg' => 4.8, 'rating_count' => 14],
    3 => ['id' => 3, 'username' => 'kandy.jungle', 'full_name' => 'Kavindi Jayawardena', 'avatar' => null,
          'bio' => 'Hill-country plant hoarder: aroids indoors, succulents on the shelf, tomato seedlings every season to give away.',
          'location' => 'Kandy', 'created_at' => '2024-08-21 07:15:00',
          'plant_count' => 64, 'collection_count' => 2, 'swap_count' => 8, 'rating_avg' => 5.0, 'rating_count' => 11],
    4 => ['id' => 4, 'username' => 'dinesh.greens', 'full_name' => 'Dinesh Gunasekara', 'avatar' => null,
          'bio' => 'Coastal gardener testing which plants can take the sea breeze. Snake plants never let me down.',
          'location' => 'Negombo', 'created_at' => '2025-01-09 12:00:00',
          'plant_count' => 37, 'collection_count' => 1, 'swap_count' => 13, 'rating_avg' => 4.7, 'rating_count' => 15],
    5 => ['id' => 5, 'username' => 'ruwan.roots', 'full_name' => 'Ruwan Rathnayake', 'avatar' => null,
          'bio' => 'Weekend gardener in Kurunegala. My mother aloe keeps making pups, so there are always some to share.',
          'location' => 'Kurunegala', 'created_at' => '2025-05-27 18:45:00',
          'plant_count' => 21, 'collection_count' => 2, 'swap_count' => 5, 'rating_avg' => 4.6, 'rating_count' => 9],
];

// ── Explore (P09, COM-01 to COM-03) ─────────────────────

// Other members' plants — rows of `plants` joined with plant_species (scientific_name, common_name) and
// collections (collection_name), shaped like $mock_plants but without reminders: those are the owner's own business.
// Searching "monstera" finds the six monsteras of wireframe p16 (Thai Con, Big Momma, Swiss, Monty, Leafy, Holey);
// the rest give the filters something to filter. Pip is the Landing page's featured plant. Whose Leafy and Holey are,
// the collections, dates and the plants after Holey are invented. Photos are placeholder drawings.
$mock_community_plants = [
    ['id' => 51, 'user_id' => 2, 'collection_id' => 21, 'species_id' => 11, 'nickname' => 'Pip',
     'photo' => 'mock/pip.svg', 'acquired_on' => '2025-02-14', 'health_status' => 'thriving', 'is_public' => 1,
     'scientific_name' => 'Pilea peperomioides', 'common_name' => 'Chinese money plant',
     'collection_name' => 'Windowsill', 'last_logged_at' => mock_date(-4) . ' 08:30:00'],

    ['id' => 52, 'user_id' => 3, 'collection_id' => 31, 'species_id' => 9, 'nickname' => 'Thai Con',
     'photo' => 'mock/monty.svg', 'acquired_on' => '2025-01-05', 'health_status' => 'thriving', 'is_public' => 1,
     'scientific_name' => "Monstera 'Thai Constellation'", 'common_name' => 'Thai Constellation monstera',
     'collection_name' => 'Aroids', 'last_logged_at' => mock_date(-2) . ' 17:10:00'],

    ['id' => 53, 'user_id' => 2, 'collection_id' => 22, 'species_id' => 1, 'nickname' => 'Big Momma',
     'photo' => 'mock/monty.svg', 'acquired_on' => '2024-11-20', 'health_status' => 'thriving', 'is_public' => 1,
     'scientific_name' => 'Monstera deliciosa', 'common_name' => 'Swiss cheese plant',
     'collection_name' => 'Living room', 'last_logged_at' => mock_date(-6) . ' 19:00:00'],

    ['id' => 54, 'user_id' => 4, 'collection_id' => 41, 'species_id' => 10, 'nickname' => 'Swiss',
     'photo' => 'mock/monty.svg', 'acquired_on' => '2025-03-02', 'health_status' => 'thriving', 'is_public' => 1,
     'scientific_name' => 'Monstera adansonii', 'common_name' => 'Swiss cheese vine',
     'collection_name' => 'Hallway', 'last_logged_at' => mock_date(-8) . ' 07:50:00'],

    ['id' => 55, 'user_id' => 5, 'collection_id' => 51, 'species_id' => 1, 'nickname' => 'Leafy',
     'photo' => 'mock/monty.svg', 'acquired_on' => '2025-06-30', 'health_status' => 'thriving', 'is_public' => 1,
     'scientific_name' => 'Monstera deliciosa', 'common_name' => 'Swiss cheese plant',
     'collection_name' => 'Verandah', 'last_logged_at' => mock_date(-11) . ' 16:20:00'],

    ['id' => 56, 'user_id' => 2, 'collection_id' => 22, 'species_id' => 10, 'nickname' => 'Holey',
     'photo' => 'mock/monty.svg', 'acquired_on' => '2025-08-11', 'health_status' => 'thriving', 'is_public' => 1,
     'scientific_name' => 'Monstera adansonii', 'common_name' => 'Swiss cheese vine',
     'collection_name' => 'Living room', 'last_logged_at' => mock_date(-3) . ' 12:40:00'],

    ['id' => 57, 'user_id' => 3, 'collection_id' => 31, 'species_id' => 12, 'nickname' => 'Hugo',
     'photo' => 'mock/goldie.svg', 'acquired_on' => '2025-04-18', 'health_status' => 'stable', 'is_public' => 1,
     'scientific_name' => 'Philodendron hederaceum', 'common_name' => 'Heartleaf philodendron',
     'collection_name' => 'Aroids', 'last_logged_at' => mock_date(-14) . ' 09:30:00'],

    ['id' => 58, 'user_id' => 5, 'collection_id' => 51, 'species_id' => 2, 'nickname' => 'Marble',
     'photo' => 'mock/goldie.svg', 'acquired_on' => '2025-07-22', 'health_status' => 'needs_attention', 'is_public' => 1,
     'scientific_name' => 'Epipremnum aureum', 'common_name' => 'Golden pothos',
     'collection_name' => 'Verandah', 'last_logged_at' => mock_date(-2) . ' 18:00:00'],

    ['id' => 59, 'user_id' => 4, 'collection_id' => 41, 'species_id' => 3, 'nickname' => 'Spike',
     'photo' => 'mock/sergeant.svg', 'acquired_on' => '2025-02-01', 'health_status' => 'thriving', 'is_public' => 1,
     'scientific_name' => 'Dracaena trifasciata', 'common_name' => 'Snake plant',
     'collection_name' => 'Hallway', 'last_logged_at' => mock_date(-5) . ' 10:10:00'],

    ['id' => 60, 'user_id' => 3, 'collection_id' => 32, 'species_id' => 8, 'nickname' => 'Rosie',
     'photo' => 'mock/pearl.svg', 'acquired_on' => '2025-05-09', 'health_status' => 'stable', 'is_public' => 1,
     'scientific_name' => 'Echeveria elegans', 'common_name' => 'Mexican snowball',
     'collection_name' => 'Succulent shelf', 'last_logged_at' => mock_date(-18) . ' 15:00:00'],

    ['id' => 61, 'user_id' => 5, 'collection_id' => 52, 'species_id' => 5, 'nickname' => 'Mother Aloe',
     'photo' => 'mock/vera.svg', 'acquired_on' => '2024-12-12', 'health_status' => 'thriving', 'is_public' => 1,
     'scientific_name' => 'Aloe vera', 'common_name' => 'Aloe vera',
     'collection_name' => 'Garden', 'last_logged_at' => mock_date(-3) . ' 17:40:00'],
];

// ── Add a plant: the AI suggestion (P06, ML-13) ─────────

// What the Flask service answers for an uploaded photo (POST /predict/species, ml-service/README.md):
// the model version and the top 3 species, most likely first. Stage M: includes/ml-client.php receives this
// from cURL, json_decode()s it into exactly this shape, and stores the top result in ml_predictions.
// upload_name and upload_size describe the photo that was sent; they come from $_FILES, not from Flask.
$mock_species_result = [
    'model_version' => 'species-mobilenetv2-v1',
    'upload_name'   => 'monty.jpg',
    'upload_size'   => 2516582,   // bytes: 2.4 MB
    'image_path'    => 'mock/monty.svg',
    'predictions'   => [
        ['label' => 'Monstera deliciosa',          'confidence' => 0.91],
        ['label' => 'Philodendron bipinnatifidum', 'confidence' => 0.06],
        ['label' => 'Epipremnum pinnatum',         'confidence' => 0.02],
    ],
];

// The same photo when the model is not sure (state S3, wireframe p24): below 60% it is never shown as an answer.
$mock_species_result_unsure = array_merge($mock_species_result, [
    'predictions' => [
        ['label' => 'Philodendron bipinnatifidum', 'confidence' => 0.48],
        ['label' => 'Monstera deliciosa',          'confidence' => 0.31],
        ['label' => 'Epipremnum pinnatum',         'confidence' => 0.12],
    ],
]);

// ── Plant Identifier (P07, ML-12) ───────────────────────

// Results of the Plant Identifier, keyed by id: rows of `ml_predictions` with type 'species' (predicted_label and
// confidence are the top result), plus what the page shows about them:
//   predictions — the whole top 3 Flask answered (POST /predict/species). ml_predictions keeps only the top result, so
//                 the runners-up need a place of their own to be shown again later: a proposed `alternatives` column
//                 (JSON text) for DES-07/DES-10, or the page shows only the top result on a second visit.
//   upload_name, upload_size — the photo as it was sent (from $_FILES, like $mock_species_result above).
// Every prediction is stored, so its accuracy can be measured for the report (p14, UX notes), and each result has its
// own address: identify.php?prediction=5. "Add to my garden" opens plant-form.php?prediction=5 with the same result.
// 5 is p14 as drawn (the peace lily, 88%); 6 is the same kind of photo when the model is not sure (S3, p24: 42%).
// Taken a few minutes ago, so "Uploaded" always reads as just now.
$mock_identify_results = [
    5 => ['id' => 5, 'user_id' => 1, 'plant_id' => null, 'type' => 'species',
          'predicted_label' => 'Spathiphyllum wallisii', 'confidence' => 0.88,
          'image_path' => 'mock/lily.svg', 'model_version' => 'species-mobilenetv2-v1',
          'created_at' => date('Y-m-d H:i:s', strtotime('-3 minutes')),
          'upload_name' => 'lily.jpg', 'upload_size' => 1992294,   // bytes: 1.9 MB
          'predictions' => [
              ['label' => 'Spathiphyllum wallisii', 'confidence' => 0.88],
              ['label' => 'Anthurium andraeanum',   'confidence' => 0.07],
              ['label' => 'Aglaonema commutatum',   'confidence' => 0.03],
          ]],
    6 => ['id' => 6, 'user_id' => 1, 'plant_id' => null, 'type' => 'species',
          'predicted_label' => 'Spathiphyllum wallisii', 'confidence' => 0.42,
          'image_path' => 'mock/lily.svg', 'model_version' => 'species-mobilenetv2-v1',
          'created_at' => date('Y-m-d H:i:s', strtotime('-2 minutes')),
          'upload_name' => 'IMG_2041.jpg', 'upload_size' => 3250586,   // 3.1 MB
          'predictions' => [
              ['label' => 'Spathiphyllum wallisii', 'confidence' => 0.42],
              ['label' => 'Anthurium andraeanum',   'confidence' => 0.31],
              ['label' => 'Aglaonema commutatum',   'confidence' => 0.14],
          ]],
];

// ── Health Check (P08, ML-14) ───────────────────────────

// Results of the Health Check, keyed by id: rows of `ml_predictions` with type 'disease', shaped like the identifier's
// results above (predictions is Flask's top 3 from POST /predict/disease; predicted_label is a class name of the
// PlantVillage model, turned into words by prediction_name()). plant_id is the plant the check is attached to (p15,
// element 1), or null. Each result has its own address: health-check.php?prediction=7.
//   7 — p15 as drawn: a new photo of Tommy's lower leaf, early blight at 92% (yesterday's check is in Tommy's story)
//   8 — the same leaf when the model is not sure (S3): no diagnosis is given
//   9 — a leaf of Monty: the model knows no monstera diseases, so the page says so instead of guessing (S3, p24),
//       whatever Flask answered
$mock_health_results = [
    7 => ['id' => 7, 'user_id' => 1, 'plant_id' => 47, 'type' => 'disease',
          'predicted_label' => 'Tomato___Early_blight', 'confidence' => 0.92,
          'image_path' => 'mock/tomato-leaf.svg', 'model_version' => 'disease-mobilenetv2-v1',
          'created_at' => date('Y-m-d H:i:s', strtotime('-4 minutes')),
          'upload_name' => 'tommy-lower-leaf.jpg', 'upload_size' => 2306867,   // 2.2 MB
          'predictions' => [
              ['label' => 'Tomato___Early_blight',       'confidence' => 0.92],
              ['label' => 'Tomato___Septoria_leaf_spot', 'confidence' => 0.05],
              ['label' => 'Tomato___healthy',            'confidence' => 0.02],
          ]],
    8 => ['id' => 8, 'user_id' => 1, 'plant_id' => 47, 'type' => 'disease',
          'predicted_label' => 'Tomato___Septoria_leaf_spot', 'confidence' => 0.44,
          'image_path' => 'mock/tomato-leaf.svg', 'model_version' => 'disease-mobilenetv2-v1',
          'created_at' => date('Y-m-d H:i:s', strtotime('-3 minutes')),
          'upload_name' => 'IMG_2077.jpg', 'upload_size' => 3565158,   // 3.4 MB
          'predictions' => [
              ['label' => 'Tomato___Septoria_leaf_spot', 'confidence' => 0.44],
              ['label' => 'Tomato___Early_blight',       'confidence' => 0.38],
              ['label' => 'Tomato___Bacterial_spot',     'confidence' => 0.11],
          ]],
    9 => ['id' => 9, 'user_id' => 1, 'plant_id' => 42, 'type' => 'disease',
          'predicted_label' => 'Pepper,_bell___Bacterial_spot', 'confidence' => 0.37,
          'image_path' => 'mock/monty.svg', 'model_version' => 'disease-mobilenetv2-v1',
          'created_at' => date('Y-m-d H:i:s', strtotime('-2 minutes')),
          'upload_name' => 'monty-leaf.jpg', 'upload_size' => 1887437,   // 1.8 MB
          'predictions' => [
              ['label' => 'Pepper,_bell___Bacterial_spot', 'confidence' => 0.37],
              ['label' => 'Tomato___Target_Spot',          'confidence' => 0.21],
              ['label' => 'Grape___Esca_(Black_Measles)',  'confidence' => 0.12],
          ]],
];

// The crops the disease model was trained on: the 14 plants of the PlantVillage dataset (ml-service/README.md).
// Stage M reads them from the model's class list (GET /health); p15's scope statement names six and "8 more".
// A plant is checked only when its species' common name is one of these.
$mock_supported_crops = ['Apple', 'Blueberry', 'Cherry', 'Corn', 'Grape', 'Orange', 'Peach', 'Pepper', 'Potato',
                         'Raspberry', 'Soybean', 'Squash', 'Strawberry', 'Tomato'];

// What the Health Check says about a result, keyed by the model's class name (p15, elements 3 to 5): the cause, what
// the disease looks like in everyday words, and four steps to follow today. Not a table of the proposal: a proposed
// `disease_guides` table, or a PHP or JSON file kept next to the model's class list, to decide in DES-07/DES-10.
// status is the health_status a saved result gives the plant. Only the classes of the mock results have a guide here;
// a class without one still shows its name and confidence. Early blight's words are p15's; the others are written
// from general plant-care advice.
$mock_disease_guide = [
    'Tomato___Early_blight' => [
        'crop'     => 'Tomato',
        'status'   => 'sick',
        'cause'    => 'Caused by the fungus Alternaria solani',
        'symptoms' => 'Dark brown spots with rings, like a target, on older lower leaves. Yellowing around the spots is common.',
        'steps'    => [
            'Remove the spotted lower leaves and bin them. Do not compost them.',
            'Water at the base in the morning and keep the leaves dry.',
            'Give plants more space so air can move between them.',
            'If spots keep spreading, ask a local agriculture officer about a suitable fungicide.',
        ],
    ],
    'Tomato___Septoria_leaf_spot' => [
        'crop'     => 'Tomato',
        'status'   => 'sick',
        'cause'    => 'Caused by the fungus Septoria lycopersici',
        'symptoms' => 'Many small round spots with grey centres and dark edges, starting on the lowest leaves.',
        'steps'    => [
            'Pick off the spotted leaves and bin them.',
            'Water the soil, not the leaves.',
            'Spread mulch under the plant so soil does not splash onto the leaves.',
            'If it spreads to the upper leaves, ask a local agriculture officer for advice.',
        ],
    ],
    'Tomato___Bacterial_spot' => [
        'crop'     => 'Tomato',
        'status'   => 'sick',
        'cause'    => 'Caused by Xanthomonas bacteria',
        'symptoms' => 'Small dark, greasy-looking spots on leaves and fruit, sometimes with a yellow edge.',
        'steps'    => [
            'Remove the worst leaves and wash your hands and tools afterwards.',
            'Keep the leaves dry: water at the base in the morning.',
            'Do not work with the plants while they are wet.',
            'Ask a local agriculture officer before using any spray.',
        ],
    ],
    'Tomato___healthy' => [
        'crop'     => 'Tomato',
        'status'   => 'thriving',
        'cause'    => 'No disease found',
        'symptoms' => 'The leaf shows none of the diseases the model knows.',
        'steps'    => [
            'Keep watering at the base, not over the leaves.',
            'Remove yellowing lower leaves as the plant grows.',
            'Check the lower leaves again every week or two.',
            'Log a photo now and then, so changes are easy to spot.',
        ],
    ],
];

// AI care guides — rows of the `care_guides` table (accepted 11 Nov 2026) (AI care guide, new feature 2026-11-11), keyed by species,
// the normalised name normalise_species() makes (includes/care-guide.php). guide_json is a JSON string, as the
// database stores it, so the page decodes it like it will in stage B. Written by me in the style the prompt asks for;
// stage B fills the table from the local LLM (Ollama) instead. Pilea and Philodendron have no row on purpose, so
// Penny (62) and Heidi (63) show the Generating state.
$mock_care_guides = [
    'monstera deliciosa' => ['id' => 1, 'species' => 'monstera deliciosa', 'model_used' => 'ollama:llama3.2',
     'created_at' => mock_date(-9) . ' 09:00:00',
     'guide_json' => json_encode([
        'light' => 'Bright, indirect light near a window. Direct afternoon sun can scorch the leaves.',
        'soil_fertilizer' => 'A chunky, well-draining aroid mix with bark and perlite. Feed with a balanced liquid fertiliser once a month while it is growing.',
        'watering' => 'Water when the top 5 cm of soil are dry and let the extra drain away. Never leave the pot standing in water.',
        'disease_control' => 'Soggy soil causes root rot, so watering less is the best defence. Check under the leaves for spider mites and wipe them off.',
        'structure_pruning' => 'Give it a moss pole to climb so it grows upright. Cut yellow or damaged leaves off at the base with clean scissors.',
     ])],
    'epipremnum aureum' => ['id' => 2, 'species' => 'epipremnum aureum', 'model_used' => 'ollama:llama3.2',
     'created_at' => mock_date(-8) . ' 09:00:00',
     'guide_json' => json_encode([
        'light' => 'Copes with low light, but keeps its golden streaks best in bright, indirect light.',
        'soil_fertilizer' => 'Ordinary potting mix with some perlite for drainage. Feed lightly once a month in the growing season.',
        'watering' => 'Water when the top half of the soil is dry. Drooping leaves usually mean it is thirsty.',
        'disease_control' => 'Yellow, soft stems point to overwatering and root rot. Mealybugs look like white fluff: wipe them off with a cotton bud.',
        'structure_pruning' => 'Pinch back long vines to make it bushier. The cut pieces root easily in a glass of water.',
     ])],
    'dracaena trifasciata' => ['id' => 3, 'species' => 'dracaena trifasciata', 'model_used' => 'ollama:llama3.2',
     'created_at' => mock_date(-12) . ' 09:00:00',
     'guide_json' => json_encode([
        'light' => 'Happy in low light or bright, indirect light. A few hours of gentle sun is fine.',
        'soil_fertilizer' => 'A free-draining cactus or succulent mix. Feed only two or three times a year, in the growing season.',
        'watering' => 'Water only when the soil is completely dry, about every two weeks. Water even less in the rainy season.',
        'disease_control' => 'Too much water makes the base of the leaves soft and mushy. Remove those leaves and let the soil dry out.',
        'structure_pruning' => 'Cut damaged leaves off at soil level. When the pot gets crowded, divide the plant and pot the pups on their own.',
     ])],
    'ficus lyrata' => ['id' => 4, 'species' => 'ficus lyrata', 'model_used' => 'ollama:llama3.2',
     'created_at' => mock_date(-15) . ' 09:00:00',
     'guide_json' => json_encode([
        'light' => 'Bright light near a window with some gentle morning sun. Turn the pot now and then so it grows evenly.',
        'soil_fertilizer' => 'Well-draining potting mix with bark or perlite. Feed with a liquid fertiliser once a month while it is growing.',
        'watering' => 'Water well when the top 3 cm are dry, then let it drain. Brown patches on the leaves often mean too much water.',
        'disease_control' => 'Cut off leaves with spreading brown patches and water less. Wipe the leaves so dust and pests do not settle.',
        'structure_pruning' => 'Cut just above a leaf to make it branch. It dislikes being moved, so pick a spot and keep it there.',
     ])],
    'aloe vera' => ['id' => 5, 'species' => 'aloe vera', 'model_used' => 'ollama:llama3.2',
     'created_at' => mock_date(-20) . ' 09:00:00',
     'guide_json' => json_encode([
        'light' => 'Plenty of bright light, including some direct sun. Too little light makes it stretch and lean.',
        'soil_fertilizer' => 'Sandy cactus mix in a pot with a drainage hole. Feed once or twice a year at most.',
        'watering' => 'Water deeply, then wait until the soil is completely dry. Keep it out of constant rain in the rainy season.',
        'disease_control' => 'Mushy brown leaves mean rot from too much water. Scale insects look like small bumps: scrape them off.',
        'structure_pruning' => 'Cut dry outer leaves off at the base. Pot up the pups around it once they have a few leaves.',
     ])],
    'solanum lycopersicum' => ['id' => 6, 'species' => 'solanum lycopersicum', 'model_used' => 'ollama:llama3.2',
     'created_at' => mock_date(-3) . ' 09:00:00',
     'guide_json' => json_encode([
        'light' => 'Full sun, at least 6 to 8 hours a day. Less sun means fewer flowers and fruit.',
        'soil_fertilizer' => 'Rich, well-draining soil with compost mixed in. Once flowers appear, feed every two weeks with a fertiliser high in potassium.',
        'watering' => 'Water deeply at the base in the morning, keeping the soil evenly moist. Uneven watering can crack the fruit.',
        'disease_control' => 'Keep the leaves dry and remove spotted lower leaves to slow early blight. Leave space between plants so air can move.',
        'structure_pruning' => 'Tie the stem to a stake as it grows. Pinch out the side shoots so the plant puts its energy into fruit.',
     ])],
    'spathiphyllum wallisii' => ['id' => 7, 'species' => 'spathiphyllum wallisii', 'model_used' => 'ollama:llama3.2',
     'created_at' => mock_date(-15) . ' 09:00:00',
     'guide_json' => json_encode([
        'light' => 'Medium to bright, indirect light. Direct sun burns the leaves.',
        'soil_fertilizer' => 'Potting mix that holds some moisture, with a little perlite. Feed with a diluted fertiliser every six to eight weeks.',
        'watering' => 'Keep the soil lightly moist. It droops when thirsty and perks up soon after watering.',
        'disease_control' => 'Yellow leaves in soggy soil point to root rot, so let the top dry a little. Wipe the leaves to keep spider mites away.',
        'structure_pruning' => 'Cut faded flower stalks off at the base. Remove yellow leaves where they meet the soil.',
     ])],
    'echeveria elegans' => ['id' => 8, 'species' => 'echeveria elegans', 'model_used' => 'ollama:llama3.2',
     'created_at' => mock_date(-26) . ' 09:00:00',
     'guide_json' => json_encode([
        'light' => 'Bright light with a few hours of direct sun keeps the rosette tight and colourful.',
        'soil_fertilizer' => 'Gritty cactus mix in a pot with a drainage hole. Feed with a diluted cactus fertiliser two or three times a year.',
        'watering' => 'Soak the soil, then wait until it is completely dry. Water the soil, not into the rosette.',
        'disease_control' => 'Rot starts where water sits in the rosette, so keep the centre dry. Look for mealybugs between the leaves.',
        'structure_pruning' => 'Pull off dry lower leaves. A stretched, leaning plant can be cut and its top replanted.',
     ])],
];

// Likes per public plant: COUNT(*) on the optional plant_likes table (COM-15), keyed by plant id.
// Private plants (Vera, Pearl) cannot be seen by others, so they have none.
// Thai Con 87, Big Momma 48, Swiss 31, Monty 12, Leafy 9, Holey 7 are from wireframe p16; Pip's 48 from the Landing page.
$mock_like_counts = [
    42 => 12, 43 => 3, 44 => 7, 45 => 2, 48 => 4, 47 => 5,
    51 => 48, 52 => 87, 53 => 48, 54 => 31, 55 => 9, 56 => 7, 57 => 22, 58 => 5, 59 => 14, 60 => 11, 61 => 6,
];

// ── Public Profile (P14, COM-05 and COM-13) ─────────────

// Other members' collections — rows of `collections` with the same two calculated columns as $mock_collections
// (plant_count, cover_photos), using the ids $mock_community_plants already points at. plant_count counts public plants,
// and each member's public collections add up to their plant_count in $mock_users (Amaya 12 + 30 = 42).
// Every public collection holds at least one plant of the sample, so opening it on a profile never shows an empty list.
// Names, counts and the two private collections are invented. The collages borrow placeholder drawings for the
// plants that are not in the sample.
$mock_community_collections = [
    ['id' => 21, 'user_id' => 2, 'name' => 'Windowsill',       'is_public' => 1, 'plant_count' => 12,
     'cover_photos' => ['mock/pip.svg', 'mock/pearl.svg', 'mock/vera.svg']],
    ['id' => 22, 'user_id' => 2, 'name' => 'Living room',      'is_public' => 1, 'plant_count' => 30,
     'cover_photos' => ['mock/monty.svg', 'mock/monty.svg', 'mock/lily.svg']],   // Big Momma, Holey, then a borrowed drawing
    ['id' => 23, 'user_id' => 2, 'name' => 'Propagation box',  'is_public' => 0, 'plant_count' => 6,
     'cover_photos' => ['mock/goldie.svg', 'mock/pip.svg', 'mock/monty.svg']],
    ['id' => 31, 'user_id' => 3, 'name' => 'Aroids',           'is_public' => 1, 'plant_count' => 40,
     'cover_photos' => ['mock/monty.svg', 'mock/goldie.svg', 'mock/figgy.svg']],
    ['id' => 32, 'user_id' => 3, 'name' => 'Succulent shelf',  'is_public' => 1, 'plant_count' => 24,
     'cover_photos' => ['mock/pearl.svg', 'mock/vera.svg', 'mock/pearl.svg']],
    ['id' => 41, 'user_id' => 4, 'name' => 'Hallway',          'is_public' => 1, 'plant_count' => 37,
     'cover_photos' => ['mock/monty.svg', 'mock/sergeant.svg', 'mock/lily.svg']],
    ['id' => 42, 'user_id' => 4, 'name' => 'Propagation jars', 'is_public' => 0, 'plant_count' => 2,
     'cover_photos' => ['mock/goldie.svg', 'mock/sergeant.svg']],
    ['id' => 51, 'user_id' => 5, 'name' => 'Verandah',         'is_public' => 1, 'plant_count' => 14,
     'cover_photos' => ['mock/monty.svg', 'mock/goldie.svg', 'mock/figgy.svg']],
    ['id' => 52, 'user_id' => 5, 'name' => 'Garden',           'is_public' => 1, 'plant_count' => 7,
     'cover_photos' => ['mock/vera.svg', 'mock/tommy.svg', 'mock/sergeant.svg']],
];

// Written reviews — rows of `user_ratings` that have a comment, newest first, each joined with:
//   users             → rater_username, rater_full_name, rater_avatar (who wrote it)
//   exchange_listings → listing_title (what the two members exchanged)
// created_at is not in the table plan yet: a proposed user_ratings column for DES-07 (p21 dates the latest review).
// Stage B: … WHERE rated_id = ? AND comment IS NOT NULL ORDER BY created_at DESC.
// A rating belongs to one finished exchange (listing_id), and the two members may rate each other once each, so every
// listing appears twice. Listings 1 to 5 are Nimali's closed listings; $mock_listings holds the newest of them (5).
// Ratings without a comment are not rows here; they are counted in $mock_rating_counts.
// The newest rating of Nimali, from @dinesh.greens on 14 Sep, is the latest review on p21; the rest are invented.
$mock_user_ratings = [
    ['id' => 58, 'rater_id' => 1, 'rated_id' => 4, 'listing_id' => 5, 'score' => 5,
     'comment' => 'Friendly and on time, and the plant in return was exactly as described.',
     'created_at' => '2026-09-14 18:05:00',
     'rater_username' => 'nimali.grows', 'rater_full_name' => 'Nimali Perera', 'rater_avatar' => null,
     'listing_title' => "Pothos 'Marble Queen' cuttings (3)"],
    ['id' => 57, 'rater_id' => 4, 'rated_id' => 1, 'listing_id' => 5, 'score' => 5,
     'comment' => 'Healthy cuttings, well packed. Easy and friendly swap!',
     'created_at' => '2026-09-14 16:20:00',
     'rater_username' => 'dinesh.greens', 'rater_full_name' => 'Dinesh Gunasekara', 'rater_avatar' => null,
     'listing_title' => "Pothos 'Marble Queen' cuttings (3)"],

    ['id' => 51, 'rater_id' => 1, 'rated_id' => 3, 'listing_id' => 4, 'score' => 5,
     'comment' => 'Brought a beautiful echeveria in return and shared great tips for it. A real plant person!',
     'created_at' => '2026-08-30 12:40:00',
     'rater_username' => 'nimali.grows', 'rater_full_name' => 'Nimali Perera', 'rater_avatar' => null,
     'listing_title' => 'Monstera cutting with an aerial root'],
    ['id' => 50, 'rater_id' => 3, 'rated_id' => 1, 'listing_id' => 4, 'score' => 5,
     'comment' => 'Big, healthy cutting with a strong aerial root. It rooted in two weeks.',
     'created_at' => '2026-08-30 11:05:00',
     'rater_username' => 'kandy.jungle', 'rater_full_name' => 'Kavindi Jayawardena', 'rater_avatar' => null,
     'listing_title' => 'Monstera cutting with an aerial root'],

    ['id' => 44, 'rater_id' => 1, 'rated_id' => 2, 'listing_id' => 3, 'score' => 5,
     'comment' => 'Brought a lovely pilea baby in return, wrapped in damp paper for the bus ride.',
     'created_at' => '2026-07-19 17:30:00',
     'rater_username' => 'nimali.grows', 'rater_full_name' => 'Nimali Perera', 'rater_avatar' => null,
     'listing_title' => 'Spider plant babies (4)'],
    ['id' => 43, 'rater_id' => 2, 'rated_id' => 1, 'listing_id' => 3, 'score' => 4,
     'comment' => 'Nice plants and easy to arrange. One baby had a yellow leaf, but it settled in fast.',
     'created_at' => '2026-07-19 15:10:00',
     'rater_username' => 'aroid.amaya', 'rater_full_name' => 'Amaya Madushani', 'rater_avatar' => null,
     'listing_title' => 'Spider plant babies (4)'],

    ['id' => 37, 'rater_id' => 1, 'rated_id' => 5, 'listing_id' => 2, 'score' => 5,
     'comment' => 'Kind and patient, and even brought a pot for the cuttings.',
     'created_at' => '2026-06-02 19:00:00',
     'rater_username' => 'nimali.grows', 'rater_full_name' => 'Nimali Perera', 'rater_avatar' => null,
     'listing_title' => "Pothos 'Golden' cuttings (2)"],
    ['id' => 36, 'rater_id' => 5, 'rated_id' => 1, 'listing_id' => 2, 'score' => 3,
     'comment' => 'The cuttings were smaller than in the photo, but they all rooted in the end.',
     'created_at' => '2026-06-02 18:15:00',
     'rater_username' => 'ruwan.roots', 'rater_full_name' => 'Ruwan Rathnayake', 'rater_avatar' => null,
     'listing_title' => "Pothos 'Golden' cuttings (2)"],

    ['id' => 24, 'rater_id' => 1, 'rated_id' => 4, 'listing_id' => 1, 'score' => 5,
     'comment' => 'Quick replies and a healthy plant in return. Would swap again.',
     'created_at' => '2026-03-08 13:00:00',
     'rater_username' => 'nimali.grows', 'rater_full_name' => 'Nimali Perera', 'rater_avatar' => null,
     'listing_title' => 'Snake plant pup'],
    ['id' => 23, 'rater_id' => 4, 'rated_id' => 1, 'listing_id' => 1, 'score' => 5,
     'comment' => 'Strong little pup with its own roots. Smooth swap from start to finish.',
     'created_at' => '2026-03-08 11:45:00',
     'rater_username' => 'dinesh.greens', 'rater_full_name' => 'Dinesh Gunasekara', 'rater_avatar' => null,
     'listing_title' => 'Snake plant pup'],
];

// How many ratings of each score every member received: the result of
//   SELECT rated_id, score, COUNT(*) AS rating_count FROM user_ratings GROUP BY rated_id, score
// (the profile asks for one member: WHERE rated_id = ? GROUP BY score). A score nobody gave has no row; the page adds 0.
// Each member's rows add up to rating_count in $mock_users, and their average rounds to rating_avg.
// Nimali: (21×5 + 1×4 + 1×3) / 23 = 112 / 23 = 4.87, printed 4.9. Wireframe p21 shows 20 / 2 / 1, which averages 4.83
// and would print 4.8, so one 4★ became a 5★ to keep the 4.9 that p16, p17, p18 and p21 all print.
$mock_rating_counts = [
    ['rated_id' => 1, 'score' => 5, 'rating_count' => 21],
    ['rated_id' => 1, 'score' => 4, 'rating_count' => 1],
    ['rated_id' => 1, 'score' => 3, 'rating_count' => 1],
    ['rated_id' => 2, 'score' => 5, 'rating_count' => 11],   // Amaya: 67 / 14 = 4.79, printed 4.8
    ['rated_id' => 2, 'score' => 4, 'rating_count' => 3],
    ['rated_id' => 3, 'score' => 5, 'rating_count' => 11],   // Kavindi: 55 / 11 = 5.0
    ['rated_id' => 4, 'score' => 5, 'rating_count' => 11],   // Dinesh: 70 / 15 = 4.67, printed 4.7
    ['rated_id' => 4, 'score' => 4, 'rating_count' => 3],
    ['rated_id' => 4, 'score' => 3, 'rating_count' => 1],
    ['rated_id' => 5, 'score' => 5, 'rating_count' => 6],    // Ruwan: 41 / 9 = 4.56, printed 4.6
    ['rated_id' => 5, 'score' => 4, 'rating_count' => 2],
    ['rated_id' => 5, 'score' => 3, 'rating_count' => 1],
];

// ── My Exchanges (P13, COM-10) ──────────────────────────

// Interest in Nimali's own listings, newest first — rows of `listing_interests`, each joined with:
//   users             → username, full_name, avatar, rating_avg, rating_count of the person who is interested
//                       (p20, element 4: every row shows the requester's rating before the owner replies)
//   exchange_listings → title
// Stage B: … JOIN exchange_listings ON exchange_listings.id = listing_interests.listing_id
//          WHERE exchange_listings.user_id = ? AND listing_interests.status <> 'withdrawn' ORDER BY created_at DESC
// Each listing's rows add up to its interest_count in $mock_listings. Listing 7's four rows have the notes of p20 and
// all stay 'new' (the header bell's four): stage B marks rows seen when the owner opens them (p20, UX notes), so p20's
// mix of New and Seen comes after a first visit. The other rows are invented.
// The ratings are those of $mock_users (p20 prints 5.0 (4) and 4.8 (31), which disagree with p16 and p21).
$mock_received_interests = [
    ['id' => 21, 'listing_id' => 7, 'user_id' => 4, 'message' => 'Would love to swap for a snake plant pup!',
     'status' => 'new', 'created_at' => mock_date(0) . ' 08:20:00',
     'username' => 'dinesh.greens', 'full_name' => 'Dinesh Gunasekara', 'avatar' => null, 'rating_avg' => 4.7, 'rating_count' => 15,
     'title' => "Pothos 'Golden', 3 rooted cuttings"],
    ['id' => 20, 'listing_id' => 7, 'user_id' => 2, 'message' => 'I can offer an Echeveria cutting.',
     'status' => 'new', 'created_at' => mock_date(-1) . ' 19:05:00',
     'username' => 'aroid.amaya', 'full_name' => 'Amaya Madushani', 'avatar' => null, 'rating_avg' => 4.8, 'rating_count' => 14,
     'title' => "Pothos 'Golden', 3 rooted cuttings"],
    ['id' => 19, 'listing_id' => 7, 'user_id' => 5, 'message' => null,
     'status' => 'new', 'created_at' => mock_date(-1) . ' 11:30:00',
     'username' => 'ruwan.roots', 'full_name' => 'Ruwan Rathnayake', 'avatar' => null, 'rating_avg' => 4.6, 'rating_count' => 9,
     'title' => "Pothos 'Golden', 3 rooted cuttings"],
    ['id' => 18, 'listing_id' => 7, 'user_id' => 3, 'message' => 'Is one cutting still available?',
     'status' => 'new', 'created_at' => mock_date(-2) . ' 16:45:00',
     'username' => 'kandy.jungle', 'full_name' => 'Kavindi Jayawardena', 'avatar' => null, 'rating_avg' => 5.0, 'rating_count' => 11,
     'title' => "Pothos 'Golden', 3 rooted cuttings"],

    ['id' => 17, 'listing_id' => 6, 'user_id' => 3, 'message' => "I have a small bird's nest fern for you. Could we meet in Kurunegala on Saturday?",
     'status' => 'seen', 'created_at' => mock_date(-5) . ' 10:30:00',
     'username' => 'kandy.jungle', 'full_name' => 'Kavindi Jayawardena', 'avatar' => null, 'rating_avg' => 5.0, 'rating_count' => 11,
     'title' => 'Peace lily division'],

    ['id' => 15, 'listing_id' => 14, 'user_id' => 2, 'message' => 'Could I have both pups for my new shelf? I can pick them up this week.',
     'status' => 'seen', 'created_at' => mock_date(-9) . ' 09:40:00',
     'username' => 'aroid.amaya', 'full_name' => 'Amaya Madushani', 'avatar' => null, 'rating_avg' => 4.8, 'rating_count' => 14,
     'title' => 'Snake plant pups (2)'],
    ['id' => 14, 'listing_id' => 14, 'user_id' => 4, 'message' => 'One pup would be perfect for my hallway.',
     'status' => 'seen', 'created_at' => mock_date(-10) . ' 20:15:00',
     'username' => 'dinesh.greens', 'full_name' => 'Dinesh Gunasekara', 'avatar' => null, 'rating_avg' => 4.7, 'rating_count' => 15,
     'title' => 'Snake plant pups (2)'],

    ['id' => 12, 'listing_id' => 5, 'user_id' => 4, 'message' => 'I have a snake plant pup ready for you.',
     'status' => 'seen', 'created_at' => '2026-09-07 08:30:00',
     'username' => 'dinesh.greens', 'full_name' => 'Dinesh Gunasekara', 'avatar' => null, 'rating_avg' => 4.7, 'rating_count' => 15,
     'title' => "Pothos 'Marble Queen' cuttings (3)"],
    ['id' => 11, 'listing_id' => 5, 'user_id' => 3, 'message' => 'Lovely! Would one cutting be possible?',
     'status' => 'seen', 'created_at' => '2026-09-06 19:00:00',
     'username' => 'kandy.jungle', 'full_name' => 'Kavindi Jayawardena', 'avatar' => null, 'rating_avg' => 5.0, 'rating_count' => 11,
     'title' => "Pothos 'Marble Queen' cuttings (3)"],
    ['id' => 10, 'listing_id' => 5, 'user_id' => 5, 'message' => null,
     'status' => 'seen', 'created_at' => '2026-09-06 12:15:00',
     'username' => 'ruwan.roots', 'full_name' => 'Ruwan Rathnayake', 'avatar' => null, 'rating_avg' => 4.6, 'rating_count' => 9,
     'title' => "Pothos 'Marble Queen' cuttings (3)"],
];


// The new-member preview ($preview_empty, set near the top from ?empty=1): every page agrees, because every link of
// such a page carries empty=1. It empties only her own rows. The Landing page ignores it: its collage borrows Monty
// as a public sample.
// A real new member (the bridge near the top) needs a public row and contact details like the sample members have,
// so their Public Profile and the pages that join the owner can find them.
if ($real_new_member) {
    $mock_users[$current_user['id']] = [
        'id' => $current_user['id'], 'username' => $current_user['username'], 'full_name' => $current_user['full_name'],
        'avatar' => $current_user['avatar'], 'bio' => $current_user['bio'], 'location' => $current_user['location'],
        'created_at' => $current_user['created_at'],
        'plant_count' => 0, 'collection_count' => 0, 'swap_count' => 0, 'rating_avg' => 0, 'rating_count' => 0,
    ];
    $mock_user_contacts[$current_user['id']] = ['id' => $current_user['id'], 'email' => $current_user['email'], 'phone' => $current_user['phone']];
}

if (($preview_empty || $real_new_member) && $current_user && current_page() !== 'index.php') {
    $current_user['plant_count']        = 0;
    $current_user['collection_count']   = 0;
    $current_user['new_interest_count'] = 0;
    $current_user['swap_count']         = 0;
    $current_user['rating_avg']         = 0;
    $current_user['rating_count']       = 0;

    // Only her plants' likes go; other members' plants keep theirs. This line must run before $mock_plants is emptied.
    $mock_like_counts   = array_diff_key($mock_like_counts, array_flip(array_column($mock_plants, 'id')));
    $mock_plants        = [];
    $mock_collections   = [];
    $mock_plant_reminders = [];
    $mock_health_logs   = [];
    $mock_plant_photos  = [];
    $mock_reminders     = [];
    $mock_received_interests = [];

    // A new account has no listings yet, and nothing to count on its public profile
    $mock_listings = array_values(array_filter($mock_listings, fn ($listing) => $listing['user_id'] !== $current_user['id']));
    $mock_users[$current_user['id']] = array_merge($mock_users[$current_user['id']], [
        'plant_count' => 0, 'collection_count' => 0, 'swap_count' => 0, 'rating_avg' => 0, 'rating_count' => 0,
    ]);
    // No ratings received and no reviews written: a brand-new member has finished no exchange yet. The other members
    // keep their counts and averages (those rows are theirs, not hers), so on their profiles the ratings behind her
    // reviews count as ratings without a comment, and every number still adds up.
    $mock_user_ratings  = array_values(array_filter(
        $mock_user_ratings,
        fn ($rating) => $rating['rated_id'] !== $current_user['id'] && $rating['rater_id'] !== $current_user['id']
    ));
    $mock_rating_counts = array_values(array_filter($mock_rating_counts, fn ($row) => $row['rated_id'] !== $current_user['id']));

    // The interests she sent are hers too. Interests she sends after ?empty come from the session, below.
    $mock_listing_interests = [];
}

// Collections Nimali created in the preview (mock_add_collection()). Built after the ?empty switch, so a brand-new
// Nimali keeps the ones she makes. The counts follow, as COUNT() on collections would: all of them on her own pages,
// public ones only on her Public Profile. Like the interests below, a visitor sees her new public collections too.
foreach ($_SESSION[preview_key('collections')] ?? [] as $preview_row) {
    $mock_collections[] = $preview_row;
    if ($current_user) {
        $current_user['collection_count']++;
    }
    if ($preview_row['is_public']) {
        $mock_users[$preview_row['user_id']]['collection_count']++;
    }
}

// Collections deleted in the preview (mock_delete_collection()), as ON DELETE SET NULL leaves them: the row is gone,
// its plants stay with collection_id NULL, and the counts drop by one. This runs before the plant moves below, so a
// plant freed here can be picked for a new collection, and a plant moved into a collection deleted later stays free.
$deleted_collections = $_SESSION[preview_key('deleted_collections')] ?? [];
foreach ($mock_collections as $index => $collection) {
    if (!isset($deleted_collections[$collection['id']])) {
        continue;
    }
    unset($mock_collections[$index]);
    if ($current_user) {
        $current_user['collection_count']--;
    }
    if ($collection['is_public']) {
        $mock_users[$collection['user_id']]['collection_count']--;
    }
}
$mock_collections = array_values($mock_collections);   // renumber 0, 1, 2 … after unset()
foreach ($mock_plants as $index => $plant) {
    if ($plant['collection_id'] !== null && isset($deleted_collections[$plant['collection_id']])) {
        $mock_plants[$index]['collection_id']   = null;
        $mock_plants[$index]['collection_name'] = null;
    }
}

// Plants added in the preview with Save plant (mock_add_plants()). Each joins its collection as COUNT() and
// GROUP_CONCAT() would show it; a collection deleted since then leaves the plant in no collection (ON DELETE SET NULL).
// Runs before the plant moves below, so a new plant in no collection can still be chosen for a collection.
$collection_index = array_flip(array_column($mock_collections, 'id'));
foreach ($_SESSION[preview_key('plants')] ?? [] as $new_plant) {
    if ($new_plant['collection_id'] !== null && !isset($collection_index[$new_plant['collection_id']])) {
        $new_plant['collection_id'] = null;
    }
    $new_plant['collection_name'] = null;
    if ($new_plant['collection_id'] !== null) {
        $row = &$mock_collections[$collection_index[$new_plant['collection_id']]];
        $row['public_plant_count']  ??= $row['is_public'] ? $row['plant_count'] : 0;
        $row['public_cover_photos'] ??= $row['is_public'] ? $row['cover_photos'] : [];
        $new_plant['collection_name'] = $row['name'];
        $row['plant_count']++;
        if (count($row['cover_photos']) < 3) {
            $row['cover_photos'][] = $new_plant['photo'];
        }
        if ($new_plant['is_public']) {
            $row['public_plant_count']++;
            if (count($row['public_cover_photos']) < 3) {
                $row['public_cover_photos'][] = $new_plant['photo'];
            }
        }
        unset($row);   // break the reference, so later code cannot change the collection by accident
    }
    $mock_plants[] = $new_plant;
    if ($current_user) {
        $current_user['plant_count']++;
    }
    if ($new_plant['is_public']) {
        $mock_users[$new_plant['user_id']]['plant_count']++;
    }
}

// Plants put into a new collection: collection_id and the joined collection_name change, and the collection's
// plant_count and cover_photos follow, as COUNT() and GROUP_CONCAT() would. Only a plant still in no collection
// can move, so an old row in the session can never pull Monty out of Living room.
$collection_index = array_flip(array_column($mock_collections, 'id'));
foreach ($_SESSION[preview_key('collection_plants')] ?? [] as $plant_id => $new_collection_id) {
    foreach ($mock_plants as $index => $plant) {
        if ($plant['id'] !== $plant_id || $plant['collection_id'] !== null || !isset($collection_index[$new_collection_id])) {
            continue;
        }
        $row = &$mock_collections[$collection_index[$new_collection_id]];
        // The three mock collections have no public-only numbers yet: until now theirs were the same as the totals
        $row['public_plant_count']  ??= $row['is_public'] ? $row['plant_count'] : 0;
        $row['public_cover_photos'] ??= $row['is_public'] ? $row['cover_photos'] : [];
        $mock_plants[$index]['collection_id']   = $new_collection_id;
        $mock_plants[$index]['collection_name'] = $row['name'];
        $row['plant_count']++;
        if (count($row['cover_photos']) < 3) {
            $row['cover_photos'][] = $plant['photo'];
        }
        // A private plant never reaches the Public Profile, even inside a public collection
        if ($plant['is_public']) {
            $row['public_plant_count']++;
            if (count($row['public_cover_photos']) < 3) {
                $row['public_cover_photos'][] = $plant['photo'];
            }
        }
        unset($row);   // a reference stays linked after the loop; unset() breaks the link so later code cannot change the row by accident
    }
}

// Plants deleted in the preview (mock_delete_plant()): gone from every list, as DELETE FROM plants with its
// ON DELETE CASCADE foreign keys leaves things: no card, no reminders in Today's care, not in Explore, and every count
// one lower. Runs after the plants were added and moved above, so it also removes a plant added in the preview.
$deleted_plants = $_SESSION[preview_key('deleted_plants')] ?? [];
if ($deleted_plants) {
    $collection_index = array_flip(array_column($mock_collections, 'id'));
    foreach ($mock_plants as $index => $plant) {
        if (!isset($deleted_plants[$plant['id']])) {
            continue;
        }
        if ($plant['collection_id'] !== null && isset($collection_index[$plant['collection_id']])) {
            $row = &$mock_collections[$collection_index[$plant['collection_id']]];
            $row['public_plant_count'] ??= $row['is_public'] ? $row['plant_count'] : 0;
            $row['plant_count'] = max(0, $row['plant_count'] - 1);
            if ($plant['is_public']) {
                $row['public_plant_count'] = max(0, $row['public_plant_count'] - 1);
            }
            unset($row);
        }
        if ($current_user) {
            $current_user['plant_count'] = max(0, $current_user['plant_count'] - 1);
        }
        if ($plant['is_public']) {
            $mock_users[$plant['user_id']]['plant_count'] = max(0, $mock_users[$plant['user_id']]['plant_count'] - 1);
        }
        unset($mock_plants[$index]);
    }
    $mock_plants = array_values($mock_plants);
    // Its reminders go with it (care_reminders.plant_id is ON DELETE CASCADE)
    $kept = fn ($row) => !isset($deleted_plants[$row['plant_id']]);
    $mock_reminders       = array_values(array_filter($mock_reminders, $kept));
    $mock_plant_reminders = array_values(array_filter($mock_plant_reminders, $kept));
}

// Nimali's interests as the preview changed them (mock_send_interest(), mock_withdraw_interest()): a row kept in the
// session replaces the mock row of the same listing. Built here, after the ?empty switch, so a brand-new Nimali starts
// with none but keeps the ones she sends. A visitor's pages count them too: they are Nimali's rows, whoever looks.
foreach ($_SESSION[preview_key('interests')] ?? [] as $preview_row) {
    $mock_listing_interests = array_values(array_filter(
        $mock_listing_interests,
        fn ($interest) => $interest['listing_id'] !== $preview_row['listing_id']
    ));
    $mock_listing_interests[] = $preview_row;
}

// interest_count then follows, as a COUNT() on listing_interests would: one more where she is interested now and was
// not in the mock data, one less where she was (listing 11) and is not any more. So the card on Exchange and the
// detail page always show the same number. Stage B: COUNT(*) … WHERE status <> 'withdrawn' does this by itself.
$active_interest_ids = array_column(
    array_filter($mock_listing_interests, fn ($interest) => $interest['status'] !== 'withdrawn'),
    'listing_id'
);
foreach ($mock_listings as $index => $listing) {
    $mock_listings[$index]['interest_count'] += (int) in_array($listing['id'], $active_interest_ids, true)
                                              - (int) in_array($listing['id'], $seeded_interest_ids, true);
}

// Listings Nimali marked as exchanged in the preview (mock_mark_exchanged()): closed, with the member and the date, as
// stage B's UPDATE leaves them. Only an open listing can change, so an old row in the session can do no harm.
// Like the interests above, they count for every viewer: a visitor no longer finds the listing on the Exchange page.
foreach ($_SESSION[preview_key('exchanges')] ?? [] as $listing_id => $exchange) {
    foreach ($mock_listings as $index => $listing) {
        if ($listing['id'] === $listing_id && $listing['status'] === 'open') {
            $mock_listings[$index] = array_merge($listing, ['status' => 'closed'], $exchange);
        }
    }
}
// The Landing page's "N open listings" counts again after that
$mock_site_stats['open_listing_count'] = count(array_filter($mock_listings, fn ($listing) => $listing['status'] === 'open'));

// Ratings Nimali gave in the preview (mock_rate_exchange()). Only My exchanges reads them: the exchange moves from
// "Waiting for your rating" to "Ratings you gave". The rated member's average and reviews follow in stage B, where the
// INSERT makes every COUNT() and AVG() on user_ratings include the new row.
$mock_preview_ratings = array_values($_SESSION[preview_key('ratings')] ?? []);

// Story entries added in the preview (mock_add_health_log(): a Mark done's care line), for Nimali's own plants only.
// The plant's "Updated …" (last_logged_at) follows its newest entry.
if (current_page() !== 'index.php') {
    $own_ids = array_column($mock_plants, 'id');
    foreach ($_SESSION[preview_key('health_logs')] ?? [] as $preview_log) {
        if (!in_array($preview_log['plant_id'], $own_ids, true)) {
            continue;
        }
        $mock_health_logs[] = $preview_log;
        foreach ($mock_plants as $index => $plant) {
            if ($plant['id'] === $preview_log['plant_id'] && $preview_log['logged_at'] > $plant['last_logged_at']) {
                $mock_plants[$index]['last_logged_at'] = $preview_log['logged_at'];
            }
        }
    }
}

// Reminders Nimali added or marked done in the preview (mock_add_reminder()). Each replaces the mock row for the same
// plant and task, as stage B's UNIQUE (plant_id, task) key does, and joins Today's care ($mock_reminders) when it is due
// today or earlier. A row marked 'deleted' (a one-off reminder that was done) removes the pair from every list.
// Built after the ?empty switch, so a brand-new Nimali (no plants) gets none. The Landing page's collage keeps the
// original mock rows: it shows Monty as a public sample, not Nimali's preview.
if (current_page() !== 'index.php') {
    $own_plants     = array_column($mock_plants, null, 'id');
    $touched_plants = [];
    foreach ($_SESSION[preview_key('reminders')] ?? [] as $preview_row) {
        $plant = $own_plants[$preview_row['plant_id']] ?? null;
        if (!$plant) {
            continue;
        }
        $touched_plants[$plant['id']] = true;
        $other_task = fn ($row) => !($row['plant_id'] === $preview_row['plant_id'] && $row['task'] === $preview_row['task']);
        $mock_plant_reminders   = array_values(array_filter($mock_plant_reminders, $other_task));
        $mock_reminders         = array_values(array_filter($mock_reminders, $other_task));
        if (!empty($preview_row['deleted'])) {
            continue;
        }
        $mock_plant_reminders[] = $preview_row;
        if ($preview_row['next_due'] <= date('Y-m-d')) {
            $mock_reminders[] = $preview_row + [
                'nickname' => $plant['nickname'], 'photo' => $plant['photo'], 'common_name' => $plant['common_name'],
            ];
        }
    }
    // Overdue first, then A to Z within a day, as the mock rows were
    usort($mock_reminders, fn ($a, $b) => [$a['next_due'], $a['nickname']] <=> [$b['next_due'], $b['nickname']]);

    // A plant card shows the plant's soonest reminder (task, next_due on each plants row), so a changed plant gets
    // its soonest one again. Stage B finds it with a subquery on care_reminders.
    foreach ($mock_plants as $index => $plant) {
        if (empty($touched_plants[$plant['id']])) {
            continue;
        }
        $soonest = null;
        foreach ($mock_plant_reminders as $row) {
            if ($row['plant_id'] === $plant['id'] && (!$soonest || $row['next_due'] < $soonest['next_due'])) {
                $soonest = $row;
            }
        }
        $mock_plants[$index]['task']          = $soonest['task'] ?? null;
        $mock_plants[$index]['interval_days'] = $soonest['interval_days'] ?? null;
        $mock_plants[$index]['next_due']      = $soonest['next_due'] ?? null;
    }
}

// Every public plant in the community, as Explore (P09) searches them: Nimali's public plants and everyone else's,
// each joined with its owner (users: username, full_name, avatar, location), plus two calculated columns:
//   like_count  — COUNT(*) on plant_likes
//   on_exchange — 1 when an open exchange listing offers this plant (EXISTS on exchange_listings)
//   listing_id, listing_type — that open listing's id and type (swap, free or either), null when there is none,
//                  so the Community card's "Swap"/"Free" badge can link to it. Stage B: LEFT JOIN exchange_listings
//                  ON exchange_listings.plant_id = plants.id AND exchange_listings.status = 'open'.
// Built here, after the ?empty switch, so a brand-new Nimali has no plants in it. Stage B: one query with
// WHERE plants.is_public = 1, so a private plant can never reach the page.
$open_listing_by_plant = [];
foreach ($mock_listings as $listing) {
    if ($listing['status'] === 'open' && $listing['plant_id'] !== null) {
        $open_listing_by_plant[$listing['plant_id']] = $listing;
    }
}
$listed_plant_ids = array_keys($open_listing_by_plant);

$mock_public_plants = [];
foreach (array_merge($mock_plants, $mock_community_plants) as $plant) {
    if (!$plant['is_public']) {
        continue;
    }
    $owner = $mock_users[$plant['user_id']];
    $mock_public_plants[] = array_merge($plant, [
        'username'     => $owner['username'],
        'full_name'    => $owner['full_name'],
        'avatar'       => $owner['avatar'],
        'location'     => $owner['location'],
        'like_count'   => $mock_like_counts[$plant['id']] ?? 0,
        'on_exchange'  => in_array($plant['id'], $listed_plant_ids, true) ? 1 : 0,
        'listing_id'   => $open_listing_by_plant[$plant['id']]['id'] ?? null,
        'listing_type' => $open_listing_by_plant[$plant['id']]['type'] ?? null,
    ]);
}
