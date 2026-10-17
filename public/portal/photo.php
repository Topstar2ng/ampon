<?php
/** The signed-in member's own passport photo. */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
$m = requireMember();
sendPrivateFile($m['photo']);
