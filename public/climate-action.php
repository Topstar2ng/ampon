<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

$page = [
    'title'       => 'Climate Action & Green Earth — Climate Resilience in Nigeria',
    'description' => 'How Nigeria’s meteorologists are fighting climate change: early warnings, climate literacy, Green Earth restoration and evidence for net-zero policy. Support climate resilience with AMPON.',
    'path'        => '/climate-action',
    'image'       => '/assets/img/photos/tree-planting-1600.webp',
    'crumbs'      => ['Climate Action' => '/climate-action'],
];
require __DIR__ . '/includes/header.php';

echo page_hero([
    'photo'   => 'storm-clouds',
    'eyebrow' => 'Climate action & Green Earth',
    'title'   => 'Climate action, <span class="accent">grounded in science</span>',
    'lead'    => 'Nigeria’s meteorologists measure the changing climate every day. AMPON turns that knowledge into early warnings, education and green action — so communities can adapt and the land can recover.',
    'actions' => '<a class="btn btn--amber btn--lg" href="/partner">Fund climate resilience' . icon('arrow-right', 'icon icon--sm') . '</a><a class="btn btn--outline-light btn--lg" href="#agenda">Our climate agenda</a>',
]);
?>

<section class="section">
  <div class="container">
    <div class="section-head section-head--split reveal">
      <div>
        <p class="eyebrow">Nigeria’s climate reality</p>
        <h2>A changing climate, felt <span class="accent">in every zone</span></h2>
      </div>
      <p>From the Sahel to the Niger Delta, Nigeria faces almost every climate hazard on the continent. Each one is, first and foremost, a weather problem — and each one can be managed better with good science and timely warnings.</p>
    </div>
    <div class="grid grid-4 reveal-stagger">
      <article class="card">
        <span class="icon-badge icon-badge--sky"><?= icon('droplets') ?></span>
        <h3>Floods &amp; extreme rain</h3>
        <p>Heavier downpours and river flooding destroy homes, farmland and roads. The 2022 floods alone claimed over 600 lives.</p>
      </article>
      <article class="card">
        <span class="icon-badge icon-badge--amber"><?= icon('sun') ?></span>
        <h3>Drought &amp; desertification</h3>
        <p>Erratic rainfall and advancing desert threaten food security and livelihoods across the northern states.</p>
      </article>
      <article class="card">
        <span class="icon-badge"><?= icon('thermometer') ?></span>
        <h3>Rising heat</h3>
        <p>Hotter days and nights strain health, energy and productivity — especially in fast-growing cities.</p>
      </article>
      <article class="card">
        <span class="icon-badge icon-badge--navy"><?= icon('waves') ?></span>
        <h3>Coastal change</h3>
        <p>Sea-level rise, storm surges and erosion put coastal communities and infrastructure at risk.</p>
      </article>
    </div>
  </div>
</section>

<section class="section section--tint">
  <div class="container split">
    <div class="media-frame media-frame--wide reveal"><?= photo('flood-azare', 'Floodwater covering farmland and homes in Azare, Bauchi State, during the 2024 floods', ['sizes' => '(min-width: 960px) 50vw, 100vw']) ?></div>
    <div class="reveal">
      <p class="eyebrow">The case for early warning</p>
      <h2>Warnings work — when they <span class="accent">reach people</span></h2>
      <p class="lead mt-s">Just 24 hours’ warning of a coming storm or heatwave can cut the resulting damage by 30%. Yet too many Nigerian communities still hear about extreme weather only when it arrives.</p>
      <p class="mt-s">AMPON members produce and interpret the forecasts. Our job is to make sure they are understood and acted on — by farmers, fishers, schools, local governments and emergency responders.</p>
      <p class="source-note">Source: Global Commission on Adaptation, <em>Adapt Now</em> (2019); 2024 flood photo from Azare, Bauchi State.</p>
    </div>
  </div>
</section>

<section class="section" id="agenda">
  <div class="container">
    <div class="section-head section-head--center reveal">
      <p class="eyebrow">Our climate agenda</p>
      <h2>Five commitments for a <span class="accent">greener, safer Nigeria</span></h2>
      <p>What we champion as the professional body for Nigeria’s meteorologists — and where your support makes the biggest difference.</p>
    </div>
    <div class="grid grid-3 reveal-stagger">
      <article class="card">
        <span class="card-num">01</span>
        <span class="icon-badge icon-badge--sky"><?= icon('bell') ?></span>
        <h3>Early warnings for all</h3>
        <p>Supporting the UN Early Warnings for All initiative by helping weather and climate warnings reach the last mile in local languages.</p>
      </article>
      <article class="card">
        <span class="card-num">02</span>
        <span class="icon-badge"><?= icon('cap') ?></span>
        <h3>Climate literacy</h3>
        <p>Bringing climate science into secondary schools through ProCYM, and into homes and markets through ProWAM.</p>
      </article>
      <article class="card">
        <span class="card-num">03</span>
        <span class="icon-badge"><?= icon('leaf') ?></span>
        <h3>Green Earth action</h3>
        <p>Tree planting, land restoration and green-campus advocacy with schools and communities — because healthy land shapes healthier weather.</p>
      </article>
      <article class="card">
        <span class="card-num">04</span>
        <span class="icon-badge icon-badge--amber"><?= icon('sprout') ?></span>
        <h3>Climate-smart farming</h3>
        <p>Helping farmers understand seasonal climate predictions so they can plan planting, protect harvests and reduce losses.</p>
      </article>
      <article class="card">
        <span class="card-num">05</span>
        <span class="icon-badge icon-badge--navy"><?= icon('scale') ?></span>
        <h3>Science for net zero</h3>
        <p>Offering expert input to policy-makers on adaptation, clean energy siting and Nigeria’s path to net-zero emissions by 2060.</p>
      </article>
      <article class="card card--navy">
        <span class="icon-badge"><?= icon('handshake') ?></span>
        <h3>Partner on a commitment</h3>
        <p>Each commitment can be sponsored, co-designed or scaled with you. Let’s talk about the impact you want to see.</p>
        <a class="link-arrow" href="/partner#enquire">Start a conversation<?= icon('arrow-right', 'icon icon--sm') ?></a>
      </article>
    </div>
  </div>
</section>

<section class="section section--dark on-dark">
  <div class="container split split--reverse">
    <div class="media-stack reveal">
      <div class="media-frame media-frame--tall"><?= photo('community-planting', 'Young volunteers planting a mango tree together in Nigeria', ['sizes' => '(min-width: 960px) 40vw, 80vw']) ?></div>
      <div class="media-frame media-frame--inset"><?= photo('kogi-river', 'Green riverbanks along a river in Kogi State, Nigeria', ['sizes' => '(min-width: 960px) 26vw, 50vw']) ?></div>
    </div>
    <div class="reveal">
      <p class="eyebrow eyebrow--light">Green Earth</p>
      <h2>Restoring the land that <span class="accent">shapes our weather</span></h2>
      <p class="lead mt-s">Trees cool our cities, hold soil against floods and slow the advance of the desert. Our Green Earth advocacy brings meteorologists, students and communities together to plant, protect and restore.</p>
      <ul class="check-list">
        <li><span class="tick"><?= icon('check') ?></span><span><strong>Tree planting with schools</strong> alongside ProCYM visits.</span></li>
        <li><span class="tick"><?= icon('check') ?></span><span><strong>Community restoration days</strong> led by members in every zone.</span></li>
        <li><span class="tick"><?= icon('check') ?></span><span><strong>Clean-energy advocacy</strong> — solar and wind expertise from those who measure the resource.</span></li>
      </ul>
      <div class="btn-row mt-m"><a class="btn btn--amber" href="/donate">Support Green Earth<?= icon('arrow-right', 'icon icon--sm') ?></a></div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head section-head--center reveal">
      <p class="eyebrow">How you can help</p>
      <h2>Turn concern into <span class="accent">measurable action</span></h2>
    </div>
    <div class="steps reveal-stagger">
      <div class="step"><h3>Fund a school weather station</h3><p>Give a school its own instruments, lessons and a mentor — science students can see and touch.</p></div>
      <div class="step"><h3>Sponsor an outreach</h3><p>Support a ProWAM or climate-literacy campaign in a community or state that matters to you.</p></div>
      <div class="step"><h3>Plant with us</h3><p>Join or sponsor a Green Earth planting day with your staff, students or community.</p></div>
      <div class="step"><h3>Share data &amp; expertise</h3><p>Collaborate on climate-risk research and sector advisories with practising meteorologists.</p></div>
    </div>
    <p class="source-note text-center">Climate facts: Federal Ministry of Humanitarian Affairs and UNICEF (2022 floods); Global Commission on Adaptation (2019); Nigeria’s Long-Term Low Emission Development Strategy (net zero by 2060).</p>
  </div>
</section>

<?= cta_band('Climate resilience starts with <span class="accent">people who read the sky</span>', 'Partner with AMPON to fund early warnings, climate education and Green Earth restoration across Nigeria.', ['Partner with AMPON', '/partner'], ['Donate', '/donate']) ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
