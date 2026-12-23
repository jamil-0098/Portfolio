<?php /* START NAVBAR */
$navItems = [['home', setting('nav_home', 'Home')]];
if (section_visible('projects')) { $navItems[] = ['projects', setting('nav_projects', 'Projects')]; }
if (section_visible('skills'))   { $navItems[] = ['skills',   setting('nav_skills', 'Skills')]; }
if (section_visible('contact'))  { $navItems[] = ['contact',  setting('nav_contact', 'Contact')]; }
?>
  <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top shadow-sm" id="mainNavbar">
    <div class="container">
      <a class="navbar-brand fw-bold" href="#home"><?= e(setting('brand_text', setting('site_name'))) ?></a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
        aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ms-auto">
<?php foreach ($navItems as $i => [$id, $label]): ?>
          <li class="nav-item">
            <a class="nav-link<?= $i === 0 ? ' active' : '' ?>" href="#<?= e($id) ?>"><?= e($label) ?></a>
          </li>
<?php endforeach; ?>
        </ul>
      </div>
    </div>
  </nav>
<?php /* END NAVBAR */ ?>
