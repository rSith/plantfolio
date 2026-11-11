<?php
// Log out (P02, CORE-09): ends the member's visit and returns to the Landing page.
// log_out() (includes/auth.php) empties the session, deletes its cookie and destroys it on the server,
// so a new browser session starts as a visitor (for the stage F preview too).

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

log_out();

header('Location: ' . url('index.php'));
exit;
