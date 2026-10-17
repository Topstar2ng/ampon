<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
require dirname(__DIR__) . '/includes/pdf.php';

$m = requireMember();
if (!memberInGoodStanding($m)) {
    flash('error', 'Your certificate is available once your membership is approved and this year’s dues are settled.');
    redirect('/portal');
}
logActivity('member', (int)$m['id'], memberName($m), 'member.certificate_downloaded', 'member', (int)$m['id']);
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="AMPON-membership-certificate.pdf"');
header('Cache-Control: private, no-store');
echo certificatePdf($m);
