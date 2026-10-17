<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

$page = [
    'title'       => 'Privacy & Cookie Policy',
    'description' => 'How the Association of Meteorological Professionals of Nigeria (AMPON) collects, uses and protects personal information submitted through this website.',
    'path'        => '/privacy',
    'crumbs'      => ['Privacy policy' => '/privacy'],
];
require __DIR__ . '/includes/header.php';

echo page_hero([
    'photo'   => 'green-savanna',
    'eyebrow' => 'Legal',
    'title'   => 'Privacy <span class="accent">policy</span>',
    'lead'    => 'We respect your privacy and handle your information carefully, in line with the Nigeria Data Protection Act 2023.',
]);
?>

<section class="section">
  <div class="container container--narrow prose">
    <h2>Who we are</h2>
    <p>This website is operated by the <?= e(ORG['name']) ?> (“AMPON”, “we”), <?= e(ORG['address']['street']) ?>, <?= e(ORG['address']['locality']) ?>, Nigeria. You can contact us about privacy at <a href="mailto:<?= e(org('email')) ?>"><?= e(org('email')) ?></a>.</p>

    <h2>What we collect</h2>
    <p>We only collect information you choose to give us through the forms on this website:</p>
    <ul>
      <li><strong>Contact and partnership enquiries:</strong> your name, organisation, email, phone number and message.</li>
      <li><strong>Donation notices:</strong> your name, contact details, the amount and purpose of your gift.</li>
      <li><strong>Newsletter:</strong> your email address.</li>
    </ul>
    <ul>
      <li><strong>Membership applications:</strong> your name, contact details, professional or study details, passport photograph and any supporting documents you upload. Photos and documents are stored privately and are only seen by AMPON’s membership officers; your photo is printed on your membership certificate.</li>
      <li><strong>Payments:</strong> online payments are processed by <a href="https://paystack.com/terms" rel="noopener" target="_blank">Paystack</a>. AMPON receives the payment reference, amount and status — never your card details.</li>
    </ul>
    <p>Certificate verification at <a href="/verify">/verify</a> shows only a member’s name, membership number, category and validity.</p>

    <h2>How we use it</h2>
    <ul>
      <li>To reply to your enquiry, process membership applications, dues and donations, and issue receipts and certificates.</li>
      <li>To send the AMPON briefing if you subscribed — you can unsubscribe at any time by replying “unsubscribe”.</li>
      <li>To keep records required for good governance and accountability.</li>
    </ul>
    <p>We do not sell or rent your information, and we only share it with people who need it to respond to you.</p>

    <h2>Advertising and cookies</h2>
    <p>Advertising helps fund our work. We use <strong>Google AdSense</strong> to show ads on this website.</p>
    <ul>
      <li>Third-party vendors, including Google, use cookies to serve ads based on your prior visits to this website or other websites.</li>
      <li>Google’s use of advertising cookies enables it and its partners to serve ads to you based on your visits to this and/or other sites on the Internet.</li>
      <li>You may opt out of personalised advertising by visiting <a href="https://adssettings.google.com" rel="noopener" target="_blank">Google Ads Settings</a>. You can also opt out of some third-party vendors’ use of cookies for personalised advertising at <a href="https://www.aboutads.info/choices/" rel="noopener" target="_blank">www.aboutads.info</a>.</li>
      <li>Learn more in <a href="https://policies.google.com/technologies/partner-sites" rel="noopener" target="_blank">how Google uses information from sites that use its services</a>.</li>
    </ul>
    <p>Where required by law, we ask for your consent before personalised ads are shown. You can block or delete cookies in your browser settings at any time; the website will still work.</p>

    <h2>Other third-party services</h2>
    <p>Fonts are loaded from Google Fonts and the contact page includes an embedded Google Map; these services may receive your IP address when the page loads. We also keep anonymous visit statistics (pages viewed, device type, country) to improve the site; visitor IP addresses are deleted after a set period. A session cookie keeps you signed in to the member portal.</p>

    <h2>Retention and your rights</h2>
    <p>We keep your information only as long as needed for the purpose it was collected. You may ask to see, correct or delete the personal information we hold about you by emailing us.</p>

    <p class="muted mt-l"><em>Last updated: <?= date('j F Y', filemtime(__FILE__)) ?></em></p>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
