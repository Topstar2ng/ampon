<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

$faqs = [
    ['Is AMPON a registered organisation?', 'Yes. AMPON was registered with the Corporate Affairs Commission (CAC) in ' . ORG['registered'] . ' and is governed by a written constitution, a Board of Trustees and a National Executive Committee.'],
    ['How will our contribution be reported?', 'Every partnership comes with agreed deliverables and reporting. We provide regular updates and impact reports on the projects you support, suitable for your CSR and ESG disclosures.'],
    ['Can we support a specific state or community?', 'Yes. With members in all six geopolitical zones, we can deliver programmes such as ProCYM school visits, ProWAM campaigns and Green Earth planting where they matter most to you.'],
    ['Do you accept in-kind support?', 'Yes — weather instruments, technology, training, venues, media and expertise are all valuable. Tell us what you can offer and we will find the best fit.'],
];

$page = [
    'title'       => 'Partner & Invest — Sponsor Climate Resilience in Nigeria',
    'description' => 'Partner with AMPON to fund early warnings, climate education, Green Earth restoration and professional excellence in Nigerian meteorology. Sponsorship, CSR, research and in-kind partnerships.',
    'path'        => '/partner',
    'image'       => '/assets/img/photos/green-savanna-1600.webp',
    'crumbs'      => ['Partner & Invest' => '/partner'],
    'schema'      => [[
        '@type' => 'FAQPage',
        'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs),
    ]],
];
require __DIR__ . '/includes/header.php';

echo page_hero([
    'photo'   => 'green-savanna',
    'eyebrow' => 'Partner & invest',
    'title'   => 'Invest in the people who <span class="accent">forecast Nigeria’s future</span>',
    'lead'    => 'Partner with AMPON to fund climate resilience, inspire young scientists and strengthen the profession that keeps aviation, agriculture, energy and communities safe.',
    'actions' => '<a class="btn btn--amber btn--lg" href="#enquire">Start a partnership' . icon('arrow-right', 'icon icon--sm') . '</a><a class="btn btn--outline-light btn--lg" href="#avenues">See the options</a>',
]);
?>

<section class="section">
  <div class="container">
    <div class="section-head section-head--split reveal">
      <div>
        <p class="eyebrow">Why partner with AMPON</p>
        <h2>Reach, credibility and <span class="accent">real impact</span></h2>
      </div>
      <p>We are the only professional association dedicated to Nigeria’s meteorologists. When you partner with us, you work directly with the experts behind the country’s weather and climate services.</p>
    </div>
    <div class="grid grid-4 reveal-stagger">
      <article class="card"><span class="icon-badge"><?= icon('users') ?></span><h3><?= STATS['members'] ?>+ experts</h3><p>Professionals across aviation, agriculture, marine, energy, defence and research.</p></article>
      <article class="card"><span class="icon-badge icon-badge--sky"><?= icon('globe') ?></span><h3>Nationwide reach</h3><p>Members in all six geopolitical zones, from Kano to Lagos to the Niger Delta.</p></article>
      <article class="card"><span class="icon-badge icon-badge--amber"><?= icon('shield') ?></span><h3>Accountable</h3><p>CAC-registered and governed by a constitution, a Board of Trustees and an elected executive.</p></article>
      <article class="card"><span class="icon-badge icon-badge--navy"><?= icon('trend') ?></span><h3>High return</h3><p>Early warning systems return up to nine times their cost in avoided losses.</p></article>
    </div>
  </div>
</section>

<section class="section section--dark on-dark" id="avenues">
  <div class="container">
    <div class="section-head section-head--center reveal">
      <p class="eyebrow eyebrow--light">Partnership avenues</p>
      <h2>Six ways to make a <span class="accent">lasting difference</span></h2>
      <p>Every partnership is tailored. Choose a starting point and we will design the programme, deliverables and reporting with you.</p>
    </div>
    <div class="grid grid-3 reveal-stagger">
      <article class="card avenue">
        <span class="icon-badge"><?= icon('cloud-rain') ?></span>
        <h3>Climate resilience projects</h3>
        <p>Fund practical adaptation where it counts most.</p>
        <ul><li>School and community weather stations</li><li>Early-warning outreach in local languages</li><li>Flood and drought preparedness campaigns</li></ul>
      </article>
      <article class="card avenue">
        <span class="icon-badge"><?= icon('cap') ?></span>
        <h3>Programme sponsorship</h3>
        <p>Name and scale one of our flagship programmes.</p>
        <ul><li>ProCYM school mentoring visits</li><li>ProWAM public awareness campaigns</li><li>Scholarships and student prizes</li></ul>
      </article>
      <article class="card avenue">
        <span class="icon-badge"><?= icon('leaf') ?></span>
        <h3>Green Earth</h3>
        <p>Restore land and engage your people.</p>
        <ul><li>Tree planting with schools and communities</li><li>Staff volunteering days</li><li>Clean-energy awareness</li></ul>
      </article>
      <article class="card avenue">
        <span class="icon-badge"><?= icon('calendar') ?></span>
        <h3>Events &amp; convention</h3>
        <p>Meet the profession and showcase your work.</p>
        <ul><li>National convention and exhibition</li><li>Summits, awards and workshops</li><li>Speaking and exhibition opportunities</li></ul>
      </article>
      <article class="card avenue">
        <span class="icon-badge"><?= icon('database') ?></span>
        <h3>Research &amp; expertise</h3>
        <p>Put meteorological knowledge to work for your sector.</p>
        <ul><li>Climate-risk and sector studies</li><li>Expert advisory and training</li><li>Data and technology collaborations</li></ul>
      </article>
      <article class="card avenue">
        <span class="icon-badge"><?= icon('building') ?></span>
        <h3>Corporate membership &amp; in-kind</h3>
        <p>Join as a corporate member or give what you do best.</p>
        <ul><li>Corporate (CMPN) membership</li><li>Instruments, equipment and software</li><li>Venues, media and professional services</li></ul>
      </article>
    </div>
  </div>
</section>

<section class="section">
  <div class="container split">
    <div class="reveal">
      <p class="eyebrow">What partners receive</p>
      <h2>Value for your organisation, <span class="accent">impact for Nigeria</span></h2>
      <ul class="check-list">
        <li><span class="tick"><?= icon('check') ?></span><span><strong>Visibility</strong> with a nationwide community of professionals, at our events and across our channels.</span></li>
        <li><span class="tick"><?= icon('check') ?></span><span><strong>Impact reporting</strong> you can use for CSR, ESG and sustainability disclosures.</span></li>
        <li><span class="tick"><?= icon('check') ?></span><span><strong>Access to expertise</strong> — practising meteorologists who understand your sector’s weather risks.</span></li>
        <li><span class="tick"><?= icon('check') ?></span><span><strong>Recognition</strong> as a champion of climate resilience and scientific excellence in Nigeria.</span></li>
        <li><span class="tick"><?= icon('check') ?></span><span><strong>Engagement</strong> opportunities for your staff through volunteering and Green Earth days.</span></li>
      </ul>
    </div>
    <div class="reveal">
      <div class="card card--flat card--roomy">
        <span class="icon-badge icon-badge--amber"><?= icon('eye') ?></span>
        <h3>Our commitment to transparency</h3>
        <p>We are committed to transparency and accountability. Every naira is used effectively for the projects and initiatives it was given for, and partners receive regular reports and updates on progress and results.</p>
        <ul class="check-list">
          <li><span class="tick"><?= icon('check') ?></span><span>Funds received into the Association’s official, registered account</span></li>
          <li><span class="tick"><?= icon('check') ?></span><span>Agreed deliverables and timelines for every partnership</span></li>
          <li><span class="tick"><?= icon('check') ?></span><span>Governance by the Board of Trustees under our Constitution</span></li>
        </ul>
      </div>
    </div>
  </div>
</section>

<section class="section section--tint" id="enquire">
  <div class="container split split--wide-text split--top">
    <div class="reveal">
      <p class="eyebrow">Start a conversation</p>
      <h2>Tell us about the impact <span class="accent">you want to make</span></h2>
      <p class="lead mt-s">Share a few details and the AMPON secretariat will get back to you with ideas, options and a tailored proposal.</p>
      <form class="form-card mt-m" action="/submit" method="post" data-ajax-form>
        <?= form_guard('partner') ?>
        <div class="form-grid form-grid--2">
          <div class="field"><label for="p-org">Organisation</label><input id="p-org" name="organisation" autocomplete="organization" required></div>
          <div class="field"><label for="p-name">Your name</label><input id="p-name" name="name" autocomplete="name" required></div>
          <div class="field"><label for="p-email">Email</label><input id="p-email" type="email" name="email" autocomplete="email" required></div>
          <div class="field"><label for="p-phone">Phone <span class="opt">(optional)</span></label><input id="p-phone" type="tel" name="phone" autocomplete="tel"></div>
          <div class="field"><label for="p-interest">Area of interest</label>
            <select id="p-interest" name="interest" required>
              <option value="">Choose one…</option>
              <option>Climate resilience projects</option>
              <option>Programme sponsorship (ProCYM / ProWAM)</option>
              <option>Green Earth</option>
              <option>Events &amp; convention</option>
              <option>Research &amp; expertise</option>
              <option>Corporate membership</option>
              <option>In-kind support</option>
              <option>Not sure yet</option>
            </select>
          </div>
          <div class="field"><label for="p-budget">Indicative budget <span class="opt">(optional)</span></label>
            <select id="p-budget" name="budget">
              <option value="">Prefer to discuss</option>
              <option>Under ₦1 million</option>
              <option>₦1 – 5 million</option>
              <option>₦5 – 20 million</option>
              <option>Above ₦20 million</option>
              <option>In-kind</option>
            </select>
          </div>
          <div class="field span-2"><label for="p-msg">How would you like to work with us?</label><textarea id="p-msg" name="message" required></textarea></div>
        </div>
        <div class="form-foot">
          <p>By submitting, you agree to our <a href="/privacy">privacy policy</a>. We never share your details.</p>
          <button class="btn btn--green btn--lg" type="submit">Send enquiry<?= icon('send', 'icon icon--sm') ?></button>
        </div>
        <?= form_status('partner') ?>
      </form>
    </div>
    <div class="reveal">
      <div class="faq">
        <?php foreach ($faqs as [$q, $a]): ?>
          <details><summary><?= e($q) ?><?= icon('chevron-down') ?></summary><p><?= e($a) ?></p></details>
        <?php endforeach; ?>
      </div>
      <div class="info-list mt-m">
        <div class="info-item"><span class="icon-badge"><?= icon('phone') ?></span><div><h3>Prefer to talk?</h3><?php foreach (ORG['phones'] as $ph): ?><a href="<?= e(tel($ph)) ?>"><?= e($ph) ?></a><?php endforeach; ?></div></div>
        <div class="info-item"><span class="icon-badge icon-badge--sky"><?= icon('mail') ?></span><div><h3>Email the secretariat</h3><?php foreach (ORG['emails'] as $em): ?><a href="mailto:<?= e($em) ?>"><?= e($em) ?></a><?php endforeach; ?></div></div>
      </div>
    </div>
  </div>
</section>

<?= cta_band('Prefer to give <span class="accent">directly?</span>', 'Donations of any size support our programmes, climate outreach and members’ professional development.', ['Make a donation', '/donate']) ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
