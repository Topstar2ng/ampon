<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/functions.php';
require dirname(__DIR__) . '/includes/pdf.php';

$m = requireMember();
if (!certificateDownloadable($m)) {
    flash('error', certificateIssued($m) ? 'Your soft copy can be downloaded once your outstanding dues are settled.' : 'Request your membership certificate first; the soft copy is available once it is issued.');
    redirect('/portal#certificate');
}
logActivity('member', (int)$m['id'], memberName($m), 'member.certificate_downloaded', 'member', (int)$m['id']);
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="AMPON-membership-certificate.pdf"');
header('Cache-Control: private, no-store');
echo certificatePdf($m);
