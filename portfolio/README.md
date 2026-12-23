# Portfolio CMS (PHP + MySQL)

Your static portfolio, turned into a fully editable site: **public frontend**, **admin backend**, **MySQL database**. The design and content are exactly your current ones; everything is now editable from `/admin`.

## Requirements
PHP 8.1+ (with PDO MySQL, fileinfo, mbstring) and MySQL 5.7+ / MariaDB 10.3+. Works on XAMPP/WAMP/MAMP, shared hosting (cPanel) and VPS (Apache; Nginx see below).

## Install (2 minutes)
1. Copy this folder into your web root (e.g. `htdocs/portfolio`). Sub-folders work.
2. Make sure `config/` and `uploads/` are writable by the web server.
3. Open `http://localhost/portfolio/` : you are sent to the installer.
4. Enter your MySQL details (the database is created if your user may) and choose an admin username + password.
5. **Delete `install.php`.** Log in at `/admin/login.php`.

Manual alternative: import `database/schema.sql` then `database/seed.sql`, edit `config/config.php`, create an admin row with a hash from `php -r "echo password_hash('your-password', PASSWORD_DEFAULT);"`, and create an empty `config/installed.lock`.

## What you can edit in /admin
| Page | Controls |
|---|---|
| Site settings | Profile photo, name, hero text and buttons, menu labels, section titles, show/hide sections, contact info, footer text, **theme colour**, email notifications |
| Projects | Add/edit/delete, image upload or URL, technology badges (`Name\|colour` per line), demo/GitHub links (button hidden if empty), reorder, show/hide |
| Skills | Categories (icon + bar colour) and skills with 0-100% sliders, reorder |
| Education & experience | Timeline entries with optional date labels |
| Social links | 16 platforms, shown in contact card and/or footer |
| Messages | Inbox for the contact form, unread badge, reply by email, delete |
| My account | Change username/password |

## Structure
```
index.php               landing page (includes the partials below)
partials/               head, navbar, hero, projects, skills, contact, footer, scripts
contact-process.php     contact form handler (AJAX + no-JS fallback)
install.php             one-time installer (delete afterwards)
admin/                  login + management pages
includes/               bootstrap, db, auth, helpers
database/               schema.sql, seed.sql (your current content)
assets/ uploads/ config/
```

## Security built in
Prepared statements everywhere; output escaping; CSRF tokens on every form; bcrypt/argon2 password hashes; session cookie HttpOnly + SameSite, ID regenerated at login, 2 h idle timeout; login lockout (5 failures / 15 min / IP); uploads validated by real MIME type, random file names, scripts blocked in `uploads/`; contact form honeypot + rate limit (3 per 10 min); CSP and security headers; whitelists for every value that becomes a CSS class; only http(s)/mailto/tel links accepted.

## Notes
* **Nginx:** `.htaccess` is ignored. Deny `config/`, `includes/`, `database/`, `partials/` and `*.sql`, and don't execute `.php` under `uploads/`.
* **HTTPS:** use it in production; the session cookie becomes `Secure` automatically.
* Placeholder items from your original file (generic GitHub/LinkedIn/Twitter URLs, the first project's description, empty Live Demo/GitHub links, third project's `picsum.photos` image) were kept as-is. Update them in the admin.
* Email notifications use PHP `mail()`; many hosts disable it. Messages are always saved in the inbox.
