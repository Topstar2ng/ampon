<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
startSecureSession();
unset($_SESSION['member_id'], $_SESSION['member_last']);
session_regenerate_id(true);
redirect('/portal/login?msg=' . rawurlencode('You have signed out.'));
