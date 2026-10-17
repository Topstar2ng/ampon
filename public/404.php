<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
http_response_code(404);

$page = [
    'title'       => 'Page not found',
    'description' => 'The page you are looking for could not be found.',
    'path'        => '/404',
    'noindex'     => true,
    'ads'         => false, // AdSense: no ads on pages without publisher content
];
require __DIR__ . '/includes/header.php';
?>

<section class="hero hero--short">
  <div class="hero__media"><?= photo('storm-clouds', '', ['eager' => true]) ?></div>
  <div class="container">
    <div class="hero__content">
      <p class="eyebrow eyebrow--light">Error 404</p>
      <h1>Looks like this page <span class="accent">blew away.</span></h1>
      <p class="hero__lead">The page you were looking for may have moved. Try one of these instead:</p>
      <div class="btn-row">
        <a class="btn btn--amber btn--lg" href="/">Back to home<?= icon('arrow-right', 'icon icon--sm') ?></a>
        <a class="btn btn--outline-light btn--lg" href="/climate-action">Climate action</a>
        <a class="btn btn--outline-light btn--lg" href="/contact">Contact us</a>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
