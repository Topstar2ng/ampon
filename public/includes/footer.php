</main>

<footer class="site-footer">
  <div class="container">
    <div class="footer-newsletter">
      <div>
        <h2 class="footer-newsletter__title">Get the AMPON briefing</h2>
        <p>Climate insight, programme news and partnership opportunities — a few times a year, never spam.</p>
      </div>
      <form class="newsletter-form" action="/submit" method="post" data-ajax-form>
        <?= form_guard('newsletter') ?>
        <label class="sr-only" for="nl-email">Email address</label>
        <input id="nl-email" type="email" name="email" placeholder="you@organisation.com" autocomplete="email" required>
        <button class="btn btn--amber" type="submit">Subscribe<?= icon('arrow-right', 'icon icon--sm') ?></button>
        <?= form_status('newsletter') ?>
      </form>
    </div>

    <div class="footer-grid">
      <div class="footer-about">
        <a class="brand brand--footer" href="/" aria-label="AMPON — home">
          <img src="/assets/img/brand/ampon-logo-160.png" width="56" height="56" alt="" loading="lazy">
          <span class="brand-text"><strong>AMPON</strong><small>Meteorological Professionals<br>of Nigeria</small></span>
        </a>
        <p>Founded in <?= ORG['founded'] ?> and registered with the Corporate Affairs Commission in <?= ORG['registered'] ?>, AMPON is the professional home of Nigeria’s meteorologists — advancing weather and climate science for a safer, greener nation.</p>
        <div class="social">
          <?php if (org('x')): ?><a href="<?= e(org('x')) ?>" aria-label="AMPON on X" rel="noopener" target="_blank"><?= icon('x') ?></a><?php endif; ?>
          <a href="<?= e(org('facebook')) ?>" aria-label="AMPON on Facebook" rel="noopener" target="_blank"><?= icon('facebook') ?></a>
        </div>
      </div>

      <nav class="footer-col" aria-label="Association">
        <h2>Association</h2>
        <ul>
          <li><a href="/about">About AMPON</a></li>
          <li><a href="/about#history">Our history</a></li>
          <li><a href="/about#leadership">Leadership</a></li>
          <li><a href="/constitution">Constitution</a></li>
          <li><a href="/events">Events</a></li>
        </ul>
      </nav>

      <nav class="footer-col" aria-label="Get involved">
        <h2>Get involved</h2>
        <ul>
          <li><a href="/climate-action">Climate action</a></li>
          <li><a href="/programmes">Programmes</a></li>
          <li><a href="/partner">Partner &amp; invest</a></li>
          <li><a href="/donate">Donate</a></li>
          <li><a href="/membership">Become a member</a></li>
        </ul>
      </nav>

      <nav class="footer-col" aria-label="Member portal">
        <h2>Members</h2>
        <ul>
          <li><a href="/portal/login">Member sign in</a></li>
          <li><a href="/portal/register">Apply for membership</a></li>
          <li><a href="/portal">Dues &amp; certificates</a></li>
          <li><a href="/certificate">Request a certificate</a></li>
          <li><a href="/verify">Verify a certificate</a></li>
          <li><a href="/news">News</a></li>
        </ul>
      </nav>

      <div class="footer-col footer-contact">
        <h2>Contact</h2>
        <address>
          <p><?= icon('pin', 'icon icon--sm') ?><span><?= e(org('address')) ?>, Nigeria</span></p>
          <?php foreach (orgPhones() as $ph): ?>
            <p><?= icon('phone', 'icon icon--sm') ?><a href="<?= e(tel($ph)) ?>"><?= e($ph) ?></a></p>
          <?php endforeach; ?>
          <p><?= icon('mail', 'icon icon--sm') ?><a href="mailto:<?= e(org('email')) ?>"><?= e(org('email')) ?></a></p>
        </address>
      </div>
    </div>

    <div class="footer-legal">
      <p>© <?= date('Y') ?> <?= e(ORG['name']) ?>. All rights reserved.</p>
      <p class="footer-credit">Designed by <a href="https://tecspectratechnologies.com/" target="_blank" rel="noopener">Tecspectra Technologies Ltd</a></p>
      <ul>
        <li><a href="/privacy">Privacy &amp; cookies</a></li>
        <li><a href="/credits">Photo credits</a></li>
        <li><a href="/sitemap.xml">Sitemap</a></li>
      </ul>
    </div>
  </div>
</footer>
<!--/email_off-->
</body>
</html>
