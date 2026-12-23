<?php
/**
 * Public landing page. Each section lives in partials/ so it can be edited,
 * reordered or reused independently.
 */
require __DIR__ . '/includes/bootstrap.php';

require __DIR__ . '/partials/head.php';
require __DIR__ . '/partials/navbar.php';
?>

  <main>
<?php
require __DIR__ . '/partials/hero.php';
require __DIR__ . '/partials/projects.php';
require __DIR__ . '/partials/skills.php';
require __DIR__ . '/partials/contact.php';
?>
  </main>

<?php
require __DIR__ . '/partials/footer.php';
require __DIR__ . '/partials/scripts.php';
