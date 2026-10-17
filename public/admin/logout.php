<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
startSecureSession();
if (!empty($_SESSION['admin_id'])) logAdmin('admin.logout', 'admin', (int)$_SESSION['admin_id']);
unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['last_activity'], $_SESSION['admin_2fa_pending']);
session_regenerate_id(true);
redirect('/admin/?msg=' . rawurlencode('You have signed out.'));
