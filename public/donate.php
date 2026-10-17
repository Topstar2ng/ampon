<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

$page = [
    'title'       => 'Donate to Climate & Weather Resilience',
    'description' => 'Support climate outreach, early-warning awareness, school mentoring and Green Earth action across Nigeria. Bank details and donation form.',
    'path'        => '/donate',
    'image'       => '/assets/img/photos/community-planting-1600.webp',
    'crumbs'      => ['Donate' => '/donate'],
];
require __DIR__ . '/includes/header.php';

echo page_hero([
    'photo'   => 'tree-planting',
    'eyebrow' => 'Donate',
    'title'   => 'Your gift helps Nigeria <span class="accent">weather the future</span>',
    'lead'    => 'Your support is more than a donation — it is an investment in Nigeria’s meteorological capability and environmental resilience, safeguarding lives, property and the land.',
    'actions' => '<a class="btn btn--amber btn--lg" href="' . (paystackEnabled() ? '#give-online' : '#give') . '">Give now' . icon('arrow-right', 'icon icon--sm') . '</a>',
]);
?>

<section class="section">
  <div class="container">
    <div class="section-head section-head--center reveal">
      <p class="eyebrow">How your donation works</p>
      <h2>Where your support <span class="accent">goes</span></h2>
    </div>
    <div class="grid grid-3 reveal-stagger">
      <article class="card"><span class="icon-badge icon-badge--sky"><?= icon('cloud-rain') ?></span><h3>Better forecasting &amp; research</h3><p>Research and modern forecasting tools among members, so Nigeria can better prepare for and reduce the impact of extreme weather.</p></article>
      <article class="card"><span class="icon-badge"><?= icon('cap') ?></span><h3>Education &amp; training</h3><p>Scholarships, workshops and training programmes that equip students and professionals for weather-related challenges.</p></article>
      <article class="card"><span class="icon-badge icon-badge--amber"><?= icon('megaphone') ?></span><h3>Community outreach</h3><p>Seminars and campaigns on weather safety, climate change and environmental stewardship.</p></article>
      <article class="card"><span class="icon-badge icon-badge--navy"><?= icon('broadcast') ?></span><h3>Technology &amp; equipment</h3><p>Weather stations and tools for accurate data collection and analysis, especially in schools and communities.</p></article>
      <article class="card"><span class="icon-badge"><?= icon('bell') ?></span><h3>Disaster preparedness</h3><p>Working with emergency management agencies on strategies that save lives and property when disaster strikes.</p></article>
      <article class="card"><span class="icon-badge icon-badge--sky"><?= icon('scale') ?></span><h3>Policy &amp; advocacy</h3><p>Evidence-based advocacy for environmental protection and climate resilience at national and local level.</p></article>
    </div>
  </div>
</section>

<?php if (paystackEnabled()): ?>
<section class="section" id="give-online">
  <div class="container split split--top">
    <div class="reveal">
      <p class="eyebrow">Give online</p>
      <h2>Donate securely <span class="accent">in seconds</span></h2>
      <p class="lead mt-s">Pay by card, bank transfer or USSD through Paystack. You’ll get an emailed receipt straight away.</p>
      <ul class="check-list">
        <li><span class="tick"><?= icon('check') ?></span><span>Secure checkout — AMPON never sees your card details</span></li>
        <li><span class="tick"><?= icon('check') ?></span><span>Choose where your gift goes</span></li>
        <li><span class="tick"><?= icon('check') ?></span><span>Instant receipt for your records</span></li>
      </ul>
      <?php if (paystackTestMode()): ?><p class="callout"><strong>Test mode:</strong> online payments on this site are not live yet; no money will be charged.</p><?php endif; ?>
    </div>
    <div class="reveal">
      <form class="form-card" action="/pay/donate" method="post">
        <?= form_guard('give') ?>
        <?php if (($_GET['form'] ?? '') === 'give' && !empty($_GET['msg'])): ?><div class="form-status is-error"><?= e((string)$_GET['msg']) ?></div><?php endif; ?>
        <fieldset class="amount-picker">
          <legend class="field-legend">Amount</legend>
          <?php foreach ([5000, 10000, 25000, 50000, 100000] as $i => $amt): ?>
            <label><input type="radio" name="amount" value="<?= $amt ?>"<?= $i === 1 ? ' checked' : '' ?>><span>₦<?= number_format($amt) ?></span></label>
          <?php endforeach; ?>
          <label><input type="radio" name="amount" value="other"><span>Other</span></label>
        </fieldset>
        <div class="form-grid form-grid--2 mt-s">
          <div class="field span-2"><label for="g-other">Other amount (₦) <span class="opt">(if “Other”)</span></label><input id="g-other" name="amount_other" inputmode="numeric" placeholder="e.g. 15000"></div>
          <div class="field"><label for="g-name">Full name</label><input id="g-name" name="name" autocomplete="name" required></div>
          <div class="field"><label for="g-email">Email</label><input id="g-email" type="email" name="email" autocomplete="email" required></div>
          <div class="field span-2"><label for="g-purpose">Direct my gift to</label>
            <select id="g-purpose" name="purpose"><?php foreach (DONATION_PURPOSES as $d): ?><option><?= e($d) ?></option><?php endforeach; ?></select></div>
          <div class="field span-2"><label for="g-msg">Message <span class="opt">(optional)</span></label><input id="g-msg" name="message" maxlength="500"></div>
        </div>
        <div class="form-foot"><p>Processed securely by Paystack.</p><button class="btn btn--amber btn--lg" type="submit"><?= icon('heart', 'icon icon--sm') ?>Donate now</button></div>
      </form>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section section--tint" id="give">
  <div class="container split split--top">
    <div class="reveal">
      <p class="eyebrow">Give by bank transfer</p>
      <h2>Make your <span class="accent">donation</span></h2>
      <p class="lead mt-s">Transfer any amount to the Association’s official account. Then let us know about your gift using the form, so we can thank you and keep you updated on its impact.</p>
      <dl class="bank-card mt-m">
        <dt>Bank</dt><dd><?= e(org('bank')) ?></dd>
        <dt>Account name</dt><dd><?= e(org('bank_name')) ?></dd>
        <dt>Account number</dt>
        <dd class="acct"><?= e(org('bank_no')) ?>
          <button class="copy-btn" type="button" data-copy="<?= e(org('bank_no')) ?>"><?= icon('copy', 'icon icon--xs') ?><span>Copy</span></button>
        </dd>
      </dl>
      <div class="callout"><strong>Giving from outside Nigeria, or want to give online?</strong> Contact us at <a href="mailto:<?= e(org('email')) ?>"><?= e(org('email')) ?></a> and we will share the best way to send your gift.</div>
    </div>
    <div class="reveal">
      <form class="form-card" action="/submit" method="post" data-ajax-form>
        <?= form_guard('donation') ?>
        <h3>Tell us about your gift</h3>
        <p class="muted small mt-s">So we can thank you, confirm receipt and report on its impact.</p>
        <div class="form-grid form-grid--2 mt-m">
          <div class="field"><label for="d-name">Full name</label><input id="d-name" name="name" autocomplete="name" required></div>
          <div class="field"><label for="d-email">Email</label><input id="d-email" type="email" name="email" autocomplete="email" required></div>
          <div class="field"><label for="d-phone">Phone <span class="opt">(optional)</span></label><input id="d-phone" type="tel" name="phone" autocomplete="tel"></div>
          <div class="field"><label for="d-amount">Amount (₦)</label><input id="d-amount" name="amount" inputmode="numeric" placeholder="e.g. 50,000" required></div>
          <div class="field span-2"><label for="d-purpose">Direct my gift to</label>
            <select id="d-purpose" name="purpose">
              <option>Where it’s needed most</option>
              <option>Climate action &amp; Green Earth</option>
              <option>ProCYM — young meteorologists</option>
              <option>ProWAM — public awareness</option>
              <option>Training &amp; scholarships</option>
              <option>AMPON Charity</option>
              <option>Event sponsorship</option>
            </select>
          </div>
          <div class="field span-2"><label for="d-msg">Message <span class="opt">(optional)</span></label><textarea id="d-msg" name="message" class="textarea--short"></textarea></div>
        </div>
        <div class="form-foot">
          <p>See our <a href="/privacy">privacy policy</a>.</p>
          <button class="btn btn--green btn--lg" type="submit">Notify AMPON<?= icon('send', 'icon icon--sm') ?></button>
        </div>
        <?= form_status('donation') ?>
      </form>
    </div>
  </div>
</section>

<section class="section">
  <div class="container split">
    <div class="reveal">
      <p class="eyebrow">Transparency &amp; accountability</p>
      <h2>Every naira, <span class="accent">accounted for</span></h2>
      <p class="lead mt-s">We ensure every naira donated is used effectively to support our projects and initiatives, and we provide regular reports and updates so you can see the difference your gift makes.</p>
      <div class="btn-row mt-m"><a class="link-arrow" href="/partner">Larger gift or sponsorship? Partner with us<?= icon('arrow-right', 'icon icon--sm') ?></a></div>
    </div>
    <div class="media-frame media-frame--wide reveal"><?= photo('students-weather-station', 'Students learning about weather instruments with a meteorologist', ['sizes' => '(min-width: 960px) 50vw, 100vw']) ?></div>
  </div>
</section>

<?= cta_band('Thank you for <span class="accent">standing with us</span>', 'If you have any questions about how your donation is used, our secretariat is happy to help.', ['Contact us', '/contact']) ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
