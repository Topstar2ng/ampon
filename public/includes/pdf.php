<?php
/**
 * Membership certificate (A4 landscape PDF, FPDF).
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/fpdf/fpdf.php';

/** FPDF core fonts are Windows-1252. */
function pdfText(string $s): string
{
    $s = str_replace(['’', '‘', '“', '”', '—', '–', '₦'], ["'", "'", '"', '"', '-', '-', 'N'], $s);
    return (string)iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $s);
}

function leaderByRole(string $needle): string
{
    foreach (getLeaders() as $l) {
        if (stripos($l['role'], $needle) !== false && stripos($l['role'], 'deputy') === false) return $l['name'];
    }
    return '';
}

/** Returns the PDF as a string. */
function certificatePdf(array $m): string
{
    ensureCertCode($m);
    $cat     = MEMBER_CATEGORIES[$m['category']];
    $navy    = [11, 42, 63];
    $green   = [23, 138, 85];
    $amber   = [217, 139, 11];
    $grey    = [98, 114, 128];
    $since   = niceDate($m['approved_at'] ?: $m['created_at'], 'j F Y');
    $valid   = niceDate(certificateValidUntil($m), 'j F Y');
    $verify  = parse_url(SITE_URL, PHP_URL_HOST) . '/verify';

    $pdf = new FPDF('L', 'mm', 'A4');
    $pdf->SetTitle(pdfText('AMPON Membership Certificate - ' . memberPlainName($m)));
    $pdf->SetAuthor('Association of Meteorological Professionals of Nigeria');
    $pdf->SetAutoPageBreak(false);
    $pdf->AddPage();

    // Frame
    $pdf->SetFillColor(241, 248, 243);
    $pdf->Rect(0, 0, 297, 210, 'F');
    $pdf->SetFillColor(255, 255, 255);
    $pdf->Rect(10, 10, 277, 190, 'F');
    $pdf->SetDrawColor(...$navy);
    $pdf->SetLineWidth(1.6);
    $pdf->Rect(10, 10, 277, 190);
    $pdf->SetDrawColor(...$amber);
    $pdf->SetLineWidth(0.5);
    $pdf->Rect(14, 14, 269, 182);
    $pdf->SetFillColor(...$green);
    $pdf->Rect(14, 14, 269, 3, 'F');

    // Emblem and heading
    $pdf->Image(dirname(__DIR__) . '/assets/img/brand/icon-512.png', 136.5, 22, 24, 24);
    $pdf->SetTextColor(...$navy);
    $pdf->SetFont('Helvetica', 'B', 11);
    $pdf->SetXY(14, 49);
    $pdf->Cell(269, 6, pdfText('ASSOCIATION OF METEOROLOGICAL PROFESSIONALS OF NIGERIA'), 0, 1, 'C');
    $pdf->SetFont('Helvetica', 'I', 9);
    $pdf->SetTextColor(...$green);
    $pdf->SetX(14);
    $pdf->Cell(269, 5, pdfText('Standards & Humanity  ·  Registered with the Corporate Affairs Commission'), 0, 1, 'C');

    $pdf->SetFont('Helvetica', 'B', 28);
    $pdf->SetTextColor(...$navy);
    $pdf->SetXY(14, 64);
    $pdf->Cell(269, 12, pdfText('CERTIFICATE OF MEMBERSHIP'), 0, 1, 'C');

    $pdf->SetFont('Helvetica', '', 12);
    $pdf->SetTextColor(...$grey);
    $pdf->SetXY(14, 82);
    $pdf->Cell(269, 6, pdfText('This is to certify that'), 0, 1, 'C');

    $pdf->SetFont('Helvetica', 'B', 26);
    $pdf->SetTextColor(...$green);
    $pdf->SetXY(14, 91);
    $pdf->Cell(269, 12, pdfText(certificateName($m)), 0, 1, 'C');
    $pdf->SetDrawColor(...$amber);
    $pdf->SetLineWidth(0.4);
    $pdf->Line(78, 105, 219, 105);

    $pdf->SetFont('Helvetica', '', 12);
    $pdf->SetTextColor(58, 74, 87);
    $pdf->SetXY(48, 110);
    $article = in_array(strtolower($cat['label'])[0], ['a', 'e', 'i', 'o', 'u'], true) ? 'an' : 'a';
    $pdf->MultiCell(201, 6.5, pdfText("has been admitted as $article {$cat['label']} Member of the Association of Meteorological Professionals of Nigeria in accordance with its Constitution, and is entitled to use the designation"), 0, 'C');

    $pdf->SetFont('Helvetica', 'B', 15);
    $pdf->SetTextColor(...$amber);
    $pdf->SetX(14);
    $pdf->Cell(269, 9, pdfText($cat['code'] . '  -  ' . $cat['title']), 0, 1, 'C');

    // Passport photo (top right) when available
    if (!empty($m['photo'])) {
        $file = realpath(DATA_DIR . '/private/' . $m['photo']);
        if ($file && preg_match('/\.(jpe?g|png)$/i', $file)) {
            try {
                $pdf->SetDrawColor(...$navy);
                $pdf->SetLineWidth(0.3);
                $pdf->Rect(247, 24, 26, 32);
                $pdf->Image($file, 247.5, 24.5, 25, 31);
            } catch (Throwable) { /* skip an unreadable photo */ }
        }
    }

    // Details row
    $pdf->SetFont('Helvetica', '', 8.5);
    $pdf->SetTextColor(...$grey);
    $cols = [['MEMBERSHIP NUMBER', $m['membership_no'] ?: '-'], ['MEMBER SINCE', $since], ['VALID UNTIL', $valid], ['VERIFICATION CODE', $m['cert_code']]];
    $x = 38;
    foreach ($cols as [$label, $value]) {
        $pdf->SetXY($x, 143);
        $pdf->SetFont('Helvetica', '', 7.5);
        $pdf->SetTextColor(...$grey);
        $pdf->Cell(55, 4, pdfText($label), 0, 2, 'C');
        $pdf->SetFont('Helvetica', 'B', 10.5);
        $pdf->SetTextColor(...$navy);
        $pdf->Cell(55, 6, pdfText((string)$value), 0, 0, 'C');
        $x += 55;
    }

    // Signatures
    $sigs = [[leaderByRole('President'), 'National President'], [leaderByRole('Secretary General'), 'Secretary General']];
    foreach ([[40, $sigs[0]], [177, $sigs[1]]] as [$sx, [$name, $role]]) {
        $pdf->SetDrawColor(...$navy);
        $pdf->SetLineWidth(0.3);
        $pdf->Line($sx, 176, $sx + 80, 176);
        $pdf->SetXY($sx, 177);
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->SetTextColor(...$navy);
        $pdf->Cell(80, 5, pdfText($name ?: ' '), 0, 2, 'C');
        $pdf->SetFont('Helvetica', '', 8.5);
        $pdf->SetTextColor(...$grey);
        $pdf->Cell(80, 4, pdfText($role), 0, 0, 'C');
    }

    $pdf->SetFont('Helvetica', '', 7.5);
    $pdf->SetTextColor(...$grey);
    $pdf->SetXY(14, 188);
    $pdf->Cell(269, 4, pdfText('Verify this certificate at ' . $verify . ' using the verification code above.'), 0, 0, 'C');

    return $pdf->Output('S');
}
