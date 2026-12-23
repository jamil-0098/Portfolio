-- ============================================================================
-- Portfolio CMS — starter content (taken from the original static portfolio)
-- Run once, after schema.sql. The web installer does this automatically.
-- NOTE: no statement in this file ends a line with a semicolon inside a string.
-- ============================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------------
-- Settings
-- ---------------------------------------------------------------------------
INSERT INTO settings (setting_key, setting_value) VALUES
  ('site_name',            'Jamil Ahmad'),
  ('site_title',           'Jamil Ahmad | Portfolio'),
  ('meta_description',     'Jamil Ahmad — Software Engineer portfolio showcasing projects, skills, and contact information.'),
  ('brand_text',           'Jamil Ahmad'),
  ('primary_color',        '#0d6efd'),
  ('footer_text',          '© {year} Jamil Ahmad. All rights reserved.'),

  ('nav_home',             'Home'),
  ('nav_projects',         'Projects'),
  ('nav_skills',           'Skills'),
  ('nav_contact',          'Contact'),

  ('hero_greeting',        'Hello, I''m'),
  ('hero_name',            'Jamil Ahmad'),
  ('hero_text',            'Computer Science & Engineering graduate interested in web development, data analysis, SEO, and machine learning. I enjoy building practical projects with modern web technologies.'),
  ('hero_btn_primary',     'View My Work'),
  ('hero_btn_secondary',   'Get In Touch'),
  ('profile_image',        'uploads/me.jpg'),

  ('show_projects',        '1'),
  ('projects_title',       'Featured Projects'),
  ('projects_subtitle',    'Selected academic and personal projects demonstrating my interests in web and application development.'),

  ('show_skills',          '1'),
  ('skills_title',         'Skills & Experience'),
  ('skills_subtitle',      'Technical proficiencies and academic background in computer science and engineering.'),

  ('show_timeline',        '1'),
  ('timeline_title',       'Education & Experience'),

  ('show_contact',         '1'),
  ('contact_title',        'Get In Touch'),
  ('contact_subtitle',     'Have a project in mind or want to connect? Send a message and I''ll get back to you.'),
  ('contact_info_title',   'Contact Information'),
  ('social_title',         'Connect With Me'),
  ('contact_email',        'jamil1100010@gmail.com'),
  ('contact_location',     'Available for remote & on-site opportunities'),
  ('contact_education',    'BSc Engineering in CSE'),
  ('notify_by_email',      '0'),
  ('form_success_message', 'Thanks! Your message has been sent. I''ll get back to you soon.');

-- ---------------------------------------------------------------------------
-- Projects
-- ---------------------------------------------------------------------------
INSERT INTO projects (title, description, image, tags, live_url, github_url, sort_order, is_active) VALUES
  ('Task Management',
   'A task management application project. Add a concise description of its core features and your specific contribution here.',
   'uploads/task_home_page_img.png',
   CONCAT('FlutterFlow|primary', CHAR(10), 'Firebase|secondary'),
   NULL, NULL, 10, 1),
  ('Cholo',
   'Cholo is a ride-sharing web application developed using React.js, Next.js, JavaScript, and Firebase. The platform allows users to book rides, offer rides, manage profiles, and track ride requests in a secure and user-friendly environment.',
   'uploads/Uber.jpeg',
   CONCAT('React.js|success', CHAR(10), 'Next.js|info', CHAR(10), 'JavaScript|warning', CHAR(10), 'Firebase|warning'),
   NULL, NULL, 20, 1),
  ('Social Media App',
   'A social media application built with React.js and Node.js, featuring user profiles, posts, comments, and real-time messaging.',
   'https://picsum.photos/seed/project3/600/340',
   CONCAT('React.js|dark', CHAR(10), 'Node.js|secondary', CHAR(10), 'JavaScript|primary', CHAR(10), 'MySQL|warning'),
   NULL, NULL, 30, 1);

-- ---------------------------------------------------------------------------
-- Skills
-- ---------------------------------------------------------------------------
INSERT INTO skill_categories (id, name, icon, bar_color, sort_order, is_active) VALUES
  (1, 'Frontend & Mobile',   'bi-phone',  'primary', 10, 1),
  (2, 'Backend & Languages', 'bi-server', 'success', 20, 1);

INSERT INTO skills (category_id, name, percent, sort_order) VALUES
  (1, 'FlutterFlow', 90, 10),
  (1, 'Firebase',    85, 20),
  (2, 'Python',      85, 10),
  (2, 'MySQL',       80, 20),
  (2, 'Java',        75, 30),
  (2, 'C / C++',     80, 40);

-- ---------------------------------------------------------------------------
-- Education & experience timeline
-- ---------------------------------------------------------------------------
INSERT INTO timeline_items (title, description, date_label, sort_order, is_active) VALUES
  ('BSc Engineering in Computer Science & Engineering',
   'Completed in 2024 at North East University Bangladesh, with a foundation in software development, data structures, algorithms, and computer science.',
   NULL, 10, 1),
  ('Personal & Academic Projects',
   'Developing practical applications to strengthen frontend, backend, database, and problem-solving skills.',
   NULL, 20, 1),
  ('Learning & Technical Development',
   'Continuing to develop skills in Python, JavaScript, databases, data analysis, and machine learning.',
   NULL, 30, 1);

-- ---------------------------------------------------------------------------
-- Social links (update the URLs from the admin panel)
-- ---------------------------------------------------------------------------
INSERT INTO social_links (platform, label, url, icon, show_in_contact, show_in_footer, sort_order, is_active) VALUES
  ('github',   'GitHub',   'https://github.com/',               'bi-github',     1, 1, 10, 1),
  ('linkedin', 'LinkedIn', 'https://linkedin.com/',             'bi-linkedin',   1, 1, 20, 1),
  ('email',    'Email',    'mailto:jamil1100010@gmail.com',     'bi-envelope',   1, 1, 30, 1),
  ('twitter',  'X / Twitter', 'https://twitter.com/',           'bi-twitter-x',  1, 1, 40, 1);
