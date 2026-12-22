# Benter Beauty Shop

Beauty-salon booking system with Client, Saloonist and Admin dashboards, deposit payments,
email OTP login, profiles, password reset, bot protection and an AI chatbot.

**Stack:** PHP 8.3+ · MySQL · Tailwind (CDN) · Vanilla JS · PHPMailer ·
Daraja M-Pesa · Paystack · Cloudflare Turnstile · Groq (chatbot)

## Features
**Public:** home page (shop history, owner photo + remarks), services catalogue (no account needed to browse), chatbot (English + Swahili chips).
**Client:** register, OTP email verification on *every* login, book (saloonist → services → date → time), pay a deposit via M-Pesa or Paystack before the booking is submitted, booking emails, profile.
**Saloonist:** created by admin, confirm/decline appointments, client details, email alerts, profile.
**Admin:** add saloonists + speciality, manage availability, view clients, profile.
**All users:** profile section (edit details, optional photo, change password), forgot password by email (verification email, then confirmation email), show/hide eye on all password fields.
**Security:** PHP sessions, password hashing, prepared statements, CSRF tokens, role-based access, validation, Turnstile + honeypot on register/login/forgot-password, rate limiting on password resets and chatbot, image re-encoding for uploads.

## Folder structure
```
Benter-beauty-shop/
├── .env / .env.example / .gitignore / .htaccess / composer.json / README.md
├── index.php  services.php  register.php  login.php  verify_otp.php  logout.php
├── forgot_password.php  reset_password.php
├── config/bootstrap.php
├── lib/            mail.php otp.php payment.php booking.php account.php
├── includes/       header.php footer.php dash_start.php dash_end.php
├── extras/boot.php                    Turnstile/honeypot guard + script injector
├── account/        section.php update.php password.php photo.php photo_remove.php
├── api/            section services slots book_pay payment_status paystack_callback
│                   mpesa_callback appointment_action admin_add_saloonist
│                   admin_toggle_saloonist admin_availability (.php)
├── sections/       client/{overview,book,appointments}.php
│                   saloonist/{overview,appointments,clients}.php
│                   admin/{overview,saloonists,availability,clients}.php
├── chatbot/        inject.php chat.php chatbot.js
├── assets/js/      app.js booking.js extras.js profile.js password-toggle.js
├── uploads/avatars/  .htaccess .gitignore
└── database/       schema.sql migration_002.sql create_admin.php
```

## Setup (XAMPP / Windows)
1. Install PHP 8.3+, MySQL (XAMPP) and Composer. Place the project in `C:\xampp\htdocs\Benter-beauty-shop`.
2. `composer install` (installs PHPMailer into `vendor/`).
3. Copy `.env.example` to `.env` and fill it in (see below).
4. In phpMyAdmin, import `database/schema.sql`, then `database/migration_002.sql`.
5. Create the admin: `C:\xampp\php\php.exe database\create_admin.php`
6. Enable in `C:\xampp\php\php.ini` (remove the leading `;`): `extension=curl`, `extension=openssl`, `extension=pdo_mysql`, `extension=mbstring`, `extension=gd`, `extension=fileinfo`. Restart Apache.
7. Fix local HTTPS errors: download https://curl.se/ca/cacert.pem to `C:\xampp\php\extras\ssl\` and set
   `curl.cainfo="C:\xampp\php\extras\ssl\cacert.pem"` and `openssl.cafile="C:\xampp\php\extras\ssl\cacert.pem"` in `php.ini`.
8. The repository includes `.htaccess`. Adjust the paths in it to your project folder:
```apache
<IfModule mod_php.c>
  php_value auto_append_file  "C:/xampp/htdocs/Benter-beauty-shop/chatbot/inject.php"
  php_value auto_prepend_file "C:/xampp/htdocs/Benter-beauty-shop/extras/boot.php"
</IfModule>
<IfModule mod_php8.c>
  php_value auto_append_file  "C:/xampp/htdocs/Benter-beauty-shop/chatbot/inject.php"
  php_value auto_prepend_file "C:/xampp/htdocs/Benter-beauty-shop/extras/boot.php"
</IfModule>
```
   Apache needs `AllowOverride All` for `htdocs` (XAMPP default).
9. Add `assets/img/owner.jpg` and edit the shop story/remarks in `index.php`.
10. Open `http://localhost/Benter-beauty-shop/`.

## Environment variables (`.env`)
```ini
APP_URL=http://localhost/Benter-beauty-shop
DB_HOST=127.0.0.1
DB_NAME=benter_beauty
DB_USER=root
DB_PASS=

MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USER=your-email@gmail.com
MAIL_PASS=your-app-password
MAIL_FROM=your-email@gmail.com
MAIL_FROM_NAME="Benter Beauty Shop"

OTP_TTL_MINUTES=10
RESET_TTL_MINUTES=30
DEPOSIT_PERCENT=30

PAYSTACK_SECRET_KEY=sk_test_xxx
PAYSTACK_CURRENCY=KES

DARAJA_ENV=sandbox
DARAJA_CONSUMER_KEY=
DARAJA_CONSUMER_SECRET=
DARAJA_SHORTCODE=174379
DARAJA_PASSKEY=
DARAJA_CALLBACK_URL=https://your-public-url/Benter-beauty-shop/api/mpesa_callback.php

TURNSTILE_SITE_KEY=1x00000000000000000000AA
TURNSTILE_SECRET_KEY=1x0000000000000000000000000000000AA

GROQ_API_KEY=your-groq-key
GROQ_MODEL=openai/gpt-oss-safeguard-20b

ADMIN_NAME="Benter Admin"
ADMIN_EMAIL=admin@example.com
ADMIN_PHONE=0700000000
ADMIN_PASSWORD=ChangeMe123
```
Never commit `.env`. Rotate any key that has ever been shared publicly.

## Roles
| Role | Created by | Login |
|---|---|---|
| Client | Self-registration (Turnstile protected) | Password + email OTP every login |
| Saloonist | Admin | Password |
| Admin | `create_admin.php` | Password |

## Email (OTP, bookings, password reset)
Any SMTP provider works. For Gmail enable 2FA and use an **App Password** for `MAIL_PASS`.
Password reset: user enters email → receives a verification link (valid `RESET_TTL_MINUTES`, single use, max 3/hour) → sets a new password → receives a confirmation email.

## Payments
- **Paystack:** set the secret key (account must support KES).
- **Daraja M-Pesa:** create an app at developer.safaricom.co.ke. `DARAJA_CALLBACK_URL` must be public HTTPS. Locally use ngrok: `ngrok http 80`.
- Flow: the client pays `DEPOSIT_PERCENT` of the total; the booking stays `awaiting_payment` (hidden from saloonists) until the payment is verified, then becomes `pending`.

## Human verification (Cloudflare Turnstile)
Cloudflare dashboard → Turnstile → Add widget (Managed mode), add your domain (and `localhost` for testing), then paste the site and secret keys into `.env`. The test keys above always pass. Leave the keys blank to disable.
The token is verified server-side in `extras/boot.php` *before* `register.php`, `login.php` or `forgot_password.php` run, so direct POSTs from bots are rejected. A hidden honeypot field adds a second layer.

## Chatbot (Groq)
Floating assistant on every page. The key stays on the server (`chatbot/chat.php`); the bot answers from live services/saloonist data. Swahili quick-reply chips are added by `assets/js/extras.js`; the bot replies in the language the user writes in.

## Profiles
Every dashboard has **My Profile** in the sidebar and an avatar card on top: edit name, phone and email (email changes need the current password and notify the old address), upload or remove an optional photo (JPG/PNG/WebP, max 2 MB, re-encoded to 400×400), change password (confirmation email sent).

## Troubleshooting
| Problem | Fix |
|---|---|
| `vendor/autoload.php` not found | Run `composer install` |
| Chatbot / Turnstile / payments fail with SSL errors | Configure `cacert.pem` (setup step 7) |
| No chat button, no eye icons, no profile link | `.htaccess` not active: check path and `AllowOverride All`, restart Apache |
| Turnstile widget missing | `TURNSTILE_SITE_KEY` empty, or the domain isn't allowed for the widget |
| "Unknown column avatar" | Run `database/migration_002.sql` |
| Photo upload says GD missing | Enable `extension=gd` in `php.ini` |
| #1451 foreign key error when deleting users | Delete their bookings first, or deactivate the user instead |

## Production checklist
- Serve over HTTPS; use real Turnstile, Paystack, Daraja and SMTP credentials.
- Block web access to `config/`, `lib/`, `includes/`, `sections/` and `vendor/` (or move them above the web root).
- Restrict `api/mpesa_callback.php` to Safaricom IPs; add a Paystack webhook for reliability.
- Back up the database; refunds for declined bookings are manual (check logs for `REFUND NEEDED`).