<?php
/** Image upload for the rich-text editor. */
declare(strict_types=1);
require dirname(__DIR__, 2) . '/includes/functions.php';
requireAdmin();

$up = uploadImage($_FILES['image'] ?? [], 'content');
if (isset($up['error'])) jsonReply(false, $up['error']);
logAdmin('image.uploaded', null, null, $up['path']);
jsonReply(true, 'Uploaded', ['url' => $up['path']]);
