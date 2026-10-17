<?php
/** Streams a member's private upload (passport photo or document) to an authorised admin. */
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
requireAdmin();

$m = dbOne("SELECT photo, document FROM am_members WHERE id = ?", [(int)($_GET['id'] ?? 0)]);
$f = ($_GET['f'] ?? '') === 'document' ? 'document' : 'photo';
sendPrivateFile($m[$f] ?? null);
