<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
require __DIR__ . '/partials/layout.php';

/**
 * Every editable setting. Format: [key, label, type, help, required]
 * Types: text | textarea | email | color | checkbox
 */
$groups = [
    'General' => [
        ['site_name',        'Your name / site name', 'text',     'Used for image descriptions and as a fallback title.', true],
        ['site_title',       'Browser tab title',     'text',     'Shown in the browser tab and in search results.', true],
        ['meta_description', 'Search-engine description', 'textarea', 'About 150 characters. Shown under your site title in Google.'],
        ['brand_text',       'Navbar brand text',     'text',     'The name shown at the top-left of the menu bar.'],
        ['footer_text',      'Footer text',           'text',     'Use {year} to insert the current year automatically.'],
    ],
    'Theme' => [
        ['primary_color',    'Theme colour',          'color',    'Buttons, links, skill bars, icons and timeline accents.'],
    ],
    'Hero (top of the page)' => [
        ['hero_greeting',      'Greeting line',        'text',     'The small line above your name, e.g. "Hello, I\'m". Leave empty to hide.'],
        ['hero_name',          'Name headline',        'text'],
        ['hero_text',          'Intro paragraph',      'textarea'],
        ['hero_btn_primary',   'Main button text',     'text',     'Scrolls to Projects. Leave empty to hide.'],
        ['hero_btn_secondary', 'Second button text',   'text',     'Scrolls to Contact. Leave empty to hide.'],
    ],
    'Menu labels' => [
        ['nav_home',     'Home link',     'text'],
        ['nav_projects', 'Projects link', 'text'],
        ['nav_skills',   'Skills link',   'text'],
        ['nav_contact',  'Contact link',  'text'],
    ],
    'Projects section' => [
        ['show_projects',     'Show the Projects section', 'checkbox'],
        ['projects_title',    'Section title',             'text'],
        ['projects_subtitle', 'Section subtitle',          'textarea'],
    ],
    'Skills & timeline section' => [
        ['show_skills',    'Show skill bars',                    'checkbox'],
        ['show_timeline',  'Show the education/experience timeline', 'checkbox'],
        ['skills_title',   'Section title',                      'text'],
        ['skills_subtitle','Section subtitle',                   'textarea'],
        ['timeline_title', 'Timeline heading',                   'text'],
    ],
    'Contact section' => [
        ['show_contact',         'Show the Contact section',   'checkbox'],
        ['contact_title',        'Section title',              'text'],
        ['contact_subtitle',     'Section subtitle',           'textarea'],
        ['contact_info_title',   'Info card heading',          'text'],
        ['contact_email',        'Public email address',       'email',    'Shown on the page. Also receives notifications if enabled below.'],
        ['contact_location',     'Location line',              'text',     'Leave empty to hide.'],
        ['contact_education',    'Education line',             'text',     'Leave empty to hide.'],
        ['social_title',         'Social links heading',       'text'],
        ['form_success_message', 'Message shown after sending','text'],
        ['notify_by_email',      'Email me when someone sends a message', 'checkbox', 'Uses the server\'s mail() function, which some hosts disable. Messages are always saved in the Messages inbox either way.'],
    ],
];

// Flat lookup: key => [label, type, required]
$spec = [];
foreach ($groups as $fields) {
    foreach ($fields as $f) {
        $spec[$f[0]] = ['label' => $f[1], 'type' => $f[2], 'required' => $f[4] ?? false];
    }
}

$errors = [];

if (is_post()) {
    require_csrf();

    $new = [];
    foreach ($spec as $key => $def) {
        $type = $def['type'];
        if ($type === 'checkbox') {
            $new[$key] = post_bool($key) ? '1' : '0';
            continue;
        }
        $val = post($key);
        $max = $type === 'textarea' ? 2000 : 255;

        if ($def['required'] && $val === '') {
            $errors[] = $def['label'] . ' cannot be empty.';
        }
        if (str_len($val) > $max) {
            $errors[] = $def['label'] . " is too long (max $max characters).";
        }
        if ($type === 'email' && $val !== '' && !filter_var($val, FILTER_VALIDATE_EMAIL)) {
            $errors[] = $def['label'] . ' is not a valid email address.';
        }
        if ($type === 'color' && !valid_hex_color($val)) {
            $errors[] = 'Theme colour must look like #0d6efd.';
        }
        $new[$key] = $val;
    }

    // Profile photo: upload, or paste a URL
    $oldProfile = setting('profile_image');
    $newProfile = $oldProfile;
    try {
        $newProfile = resolve_image_input($oldProfile, 'profile_file', 'profile_url', 'remove_profile') ?? '';
    } catch (RuntimeException $ex) {
        $errors[] = $ex->getMessage();
    }

    if (!$errors) {
        db()->beginTransaction();
        try {
            foreach ($new as $k => $v) {
                save_setting($k, $v);
            }
            save_setting('profile_image', $newProfile);
            db()->commit();
        } catch (Throwable $ex) {
            db()->rollBack();
            error_log('Settings save failed: ' . $ex->getMessage());
            delete_upload($newProfile !== $oldProfile ? $newProfile : null);
            $errors[] = 'Could not save settings. Please try again.';
        }
        if (!$errors) {
            if ($newProfile !== $oldProfile) {
                delete_upload($oldProfile);
            }
            flash('success', 'Settings saved.');
            redirect(url('admin/settings.php'));
        }
    } elseif ($newProfile !== $oldProfile) {
        delete_upload($newProfile); // validation failed after a successful upload: don't keep the orphan
    }
}

// On a failed save show what the user typed, otherwise the stored values.
$current = static function (string $key) {
    return is_post() && array_key_exists($key, $_POST) && is_string($_POST[$key])
        ? $_POST[$key] : setting($key);
};
$isOn = static function (string $key): bool {
    return is_post() ? !empty($_POST[$key]) : setting_on($key);
};

$profileImage = setting('profile_image');

admin_header('Site settings', 'settings');
?>

<?php foreach ($errors as $err): ?>
<div class="alert alert-danger"><?= e($err) ?></div>
<?php endforeach; ?>

<form method="POST" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>

  <!-- Profile photo -->
  <div class="card mb-4">
    <div class="card-header bg-white fw-bold">Profile photo</div>
    <div class="card-body">
      <div class="row g-4 align-items-start">
        <div class="col-md-auto">
          <img id="profilePreview" class="preview-img<?= $profileImage === '' ? ' d-none' : '' ?>"
               src="<?= e(media_url($profileImage)) ?>" alt="Current profile photo">
        </div>
        <div class="col">
          <label class="form-label" for="profile_file">Upload a new photo</label>
          <input class="form-control mb-1" type="file" id="profile_file" name="profile_file"
                 accept="image/jpeg,image/png,image/webp,image/gif" data-preview="#profilePreview">
          <div class="form-text mb-3">JPG, PNG, WebP or GIF, up to 3 MB. A square photo (e.g. 600×600) looks best.</div>

          <label class="form-label" for="profile_url">…or use an image from a web address</label>
          <input class="form-control mb-3" type="url" id="profile_url" name="profile_url" placeholder="https://"
                 value="<?= preg_match('#^https?://#i', $profileImage) ? e($profileImage) : '' ?>">

          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="remove_profile" name="remove_profile" value="1">
            <label class="form-check-label" for="remove_profile">Remove the photo (a letter badge is shown instead)</label>
          </div>
        </div>
      </div>
    </div>
  </div>

<?php foreach ($groups as $groupName => $fields): ?>
  <div class="card mb-4"<?= $groupName === 'Theme' ? ' id="theme"' : '' ?>>
    <div class="card-header bg-white fw-bold"><?= e($groupName) ?></div>
    <div class="card-body">
<?php foreach ($fields as $f):
        [$key, $label, $type] = $f;
        $help = $f[3] ?? '';
        $id   = 'f_' . $key;
?>
<?php if ($type === 'checkbox'): ?>
      <div class="form-check form-switch mb-3">
        <input class="form-check-input" type="checkbox" role="switch" id="<?= e($id) ?>" name="<?= e($key) ?>" value="1"<?= $isOn($key) ? ' checked' : '' ?>>
        <label class="form-check-label" for="<?= e($id) ?>"><?= e($label) ?></label>
        <?php if ($help): ?><div class="form-text"><?= e($help) ?></div><?php endif; ?>
      </div>
<?php elseif ($type === 'color'): ?>
      <div class="mb-3">
        <label class="form-label" for="<?= e($id) ?>"><?= e($label) ?></label>
        <div class="d-flex align-items-center gap-2" style="max-width: 280px;">
          <input type="color" class="form-control form-control-color" value="<?= e($current($key)) ?>" data-hex-target="#<?= e($id) ?>" aria-label="Pick a colour">
          <input type="text" class="form-control" id="<?= e($id) ?>" name="<?= e($key) ?>" value="<?= e($current($key)) ?>" maxlength="7" pattern="#[0-9a-fA-F]{6}">
        </div>
        <?php if ($help): ?><div class="form-text"><?= e($help) ?> Default: #0d6efd</div><?php endif; ?>
      </div>
<?php elseif ($type === 'textarea'): ?>
      <div class="mb-3">
        <label class="form-label" for="<?= e($id) ?>"><?= e($label) ?></label>
        <textarea class="form-control" id="<?= e($id) ?>" name="<?= e($key) ?>" rows="3" maxlength="2000"><?= e($current($key)) ?></textarea>
        <?php if ($help): ?><div class="form-text"><?= e($help) ?></div><?php endif; ?>
      </div>
<?php else: ?>
      <div class="mb-3">
        <label class="form-label" for="<?= e($id) ?>"><?= e($label) ?></label>
        <input class="form-control" type="<?= $type === 'email' ? 'email' : 'text' ?>" id="<?= e($id) ?>" name="<?= e($key) ?>" value="<?= e($current($key)) ?>" maxlength="255">
        <?php if ($help): ?><div class="form-text"><?= e($help) ?></div><?php endif; ?>
      </div>
<?php endif; ?>
<?php endforeach; ?>
    </div>
  </div>
<?php endforeach; ?>

  <div class="sticky-actions">
    <button class="btn btn-primary btn-lg" type="submit"><i class="bi bi-check2-circle me-1"></i> Save settings</button>
    <a class="btn btn-outline-secondary btn-lg" href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener">Preview site</a>
  </div>
</form>

<?php admin_footer();
