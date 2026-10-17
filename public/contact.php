<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

$page = [
    'title'       => 'Contact AMPON — Secretariat in Kano, Nigeria',
    'description' => 'Contact the Association of Meteorological Professionals of Nigeria at the NiMet Complex, Mallam Aminu Kano International Airport, Kano. Phone, email and enquiry form.',
    'path'        => '/contact',
    'crumbs'      => ['Contact' => '/contact'],
    'schema'      => [['@type' => 'ContactPage', 'url' => abs_url('/contact'), 'name' => 'Contact AMPON', 'about' => ['@id' => 'https://ampon.org/#organization']]],
];
require __DIR__ . '/includes/header.php';

echo page_hero([
    'photo'   => 'kogi-river',
    'eyebrow' => 'Contact',
    'title'   => 'Let’s <span class="accent">talk</span>',
    'lead'    => 'Whether you have a question, need assistance or want to learn more about AMPON, our team is here to help.',
]);
?>

<section class="section">
  <div class="container split split--top">
    <div class="reveal">
      <p class="eyebrow">Get in touch</p>
      <h2>Reach the <span class="accent">secretariat</span></h2>
      <div class="info-list mt-m">
        <div class="info-item"><span class="icon-badge"><?= icon('pin') ?></span><div><h3>Our address</h3><p><?= e(ORG['address']['street']) ?>, <?= e(ORG['address']['locality']) ?>, <?= e(ORG['address']['region']) ?>, Nigeria</p></div></div>
        <div class="info-item"><span class="icon-badge icon-badge--sky"><?= icon('phone') ?></span><div><h3>Call us</h3><?php foreach (ORG['phones'] as $ph): ?><a href="<?= e(tel($ph)) ?>"><?= e($ph) ?></a><?php endforeach; ?></div></div>
        <div class="info-item"><span class="icon-badge icon-badge--amber"><?= icon('mail') ?></span><div><h3>Email us</h3><?php foreach (ORG['emails'] as $em): ?><a href="mailto:<?= e($em) ?>"><?= e($em) ?></a><?php endforeach; ?></div></div>
        <div class="info-item"><span class="icon-badge icon-badge--navy"><?= icon('login') ?></span><div><h3>Members</h3><a href="<?= e(PORTAL_URL) ?>/signin.php">Sign in to the member portal</a><a href="<?= e(PORTAL_URL) ?>/applycertificate.html">Apply for your certificate</a></div></div>
      </div>
    </div>
    <div class="reveal">
      <form class="form-card" action="/submit" method="post" data-ajax-form>
        <?= form_guard('contact') ?>
        <h3>Send us a message</h3>
        <div class="form-grid form-grid--2 mt-m">
          <div class="field"><label for="c-name">Full name</label><input id="c-name" name="name" autocomplete="name" required></div>
          <div class="field"><label for="c-email">Email</label><input id="c-email" type="email" name="email" autocomplete="email" required></div>
          <div class="field span-2"><label for="c-topic">Topic</label>
            <select id="c-topic" name="topic">
              <option>General enquiry</option>
              <option>Membership</option>
              <option>Certification</option>
              <option>Partnership or sponsorship</option>
              <option>Media &amp; press</option>
              <option>Programmes &amp; outreach</option>
            </select>
          </div>
          <div class="field span-2"><label for="c-subject">Subject</label><input id="c-subject" name="subject" required></div>
          <div class="field span-2"><label for="c-msg">Message</label><textarea id="c-msg" name="message" required></textarea></div>
        </div>
        <div class="form-foot">
          <p>We reply by email. See our <a href="/privacy">privacy policy</a>.</p>
          <button class="btn btn--green btn--lg" type="submit">Send message<?= icon('send', 'icon icon--sm') ?></button>
        </div>
        <?= form_status('contact') ?>
      </form>
    </div>
  </div>
</section>

<section class="section section--tight section--tint">
  <div class="container reveal">
    <div class="map">
      <iframe title="Map showing Mallam Aminu Kano International Airport, Kano" src="https://www.google.com/maps?q=Mallam+Aminu+Kano+International+Airport,+Kano,+Nigeria&amp;output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
