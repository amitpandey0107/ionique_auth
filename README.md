# Access Page (PHP + MySQL + PHPMailer)

A landing page that asks visitors to verify themselves before they can see the website.

**Flow**
1. **Get access:** the visitor enters their name, email and mobile, and a 6-digit OTP is emailed to them.
2. **Verify:** they enter the OTP (6 boxes, paste and autofill work) and access is granted.
3. **Optional password:** the first time someone is verified, they're offered a password step. They can skip it.
4. **Sign in next time:** email **or** mobile, plus **password** or **email OTP**.
5. Every successful entry is saved as a **visit**. The admin dashboard at `/admin` shows visitors, how often each one visits and total visits, and can export a CSV.

## Files

| Path | Purpose |
|---|---|
| `config.php` | **All settings**: DB, SMTP, OTP rules, admin login |
| `database.sql` | Tables: `users`, `otp_codes`, `visits` |
| `index.php` | Landing page (Get access / Sign in) |
| `verify.php` | OTP screen |
| `set-password.php` | Optional password, also used later to change it |
| `home.php` | Protected website (put your content here) |
| `logout.php` | Sign out |
| `admin/index.php` | Visitor dashboard and CSV export |
| `includes/` | Bootstrap, DB connection, mailer, auth logic, layout |
| `assets/` | CSS and JS |
| `storage/mail.log` | OTP emails when `mail.log_only = true` (local testing) |

## Local setup (XAMPP)

1. Copy the folder into `C:\xampp\htdocs\access-page`, or point a virtual host at it.
2. In phpMyAdmin, create a database called `access_page` (collation `utf8mb4_unicode_ci`), open it, then **Import**, choose `database.sql` and click **Go**.
3. Check `config.php` → `db` (XAMPP defaults: user `root`, empty password).
4. Run `composer install` in the folder. This installs PHPMailer into `vendor/`.
5. Open `http://localhost/access-page/`.

With `mail.log_only = true`, no email is sent. The OTP is written to `storage/mail.log` instead.

## Sending real emails

Set these in `config.php` → `mail`:

```php
'log_only'   => false,
'host'       => 'smtp.gmail.com',   // or your host's SMTP server
'port'       => 587,                // 465 if encryption = 'ssl'
'encryption' => 'tls',
'username'   => 'you@yourdomain.com',
'password'   => 'SMTP password / Gmail App Password',
'from_email' => 'you@yourdomain.com', // usually must match username
'from_name'  => 'Your Brand',
```

* **Gmail:** turn on 2-Step Verification, then create an **App Password** and use it. Your normal Gmail password won't work.
* **cPanel / Hostinger, etc.:** use the mailbox you created on the host, e.g. `mail.yourdomain.com`.
* If emails don't arrive, set `'debug' => 2` for one attempt to see the SMTP conversation.

## Going live

1. Create the DB on the server and import `database.sql`.
2. Upload the files, **including `vendor/`** (or run `composer install --no-dev` on the server).
3. Edit `config.php`:
   * `app.env` → `'production'` (hides error details)
   * `app.url` → your domain
   * `db.*` → your server's DB credentials
   * `mail.*` → real SMTP and `log_only => false`
   * `admin.password` → **change it**
4. Use HTTPS. The session cookie is marked `secure` automatically on HTTPS.
5. The included `.htaccess` files block web access to `config.php`, `includes/`, `storage/`, `vendor/` and `database.sql` on Apache. On Nginx, add equivalent `deny` rules.

## Protecting more pages

Put these two lines at the top of any PHP page you add:

```php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();
```

## Security built in

* OTPs are stored **hashed**, expire after 10 minutes, allow 5 wrong tries, have a 60-second resend cooldown and a limit of 5 per hour.
* Passwords use `password_hash()` (bcrypt). After 5 wrong passwords the account is locked for 15 minutes.
* CSRF tokens on every form, prepared statements everywhere, a new session ID on login.
* All of these limits can be changed in `config.php`.
