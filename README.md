# Benter Beauty Shop

Beauty-shop booking system with Client, Saloonist and Admin dashboards.
PHP 8.3+ · MySQL · Tailwind (CDN) · Vanilla JS · PHPMailer · Daraja M-Pesa · Paystack

## Features
- Public home page (shop history, owner photo and remarks) and public services catalogue
- Client registration, OTP email verification on **every** login (PHPMailer), booking with deposit payment
- Saloonist dashboard: confirm/decline requests, client details, email alerts
- Admin dashboard: add saloonists + speciality, manage availability, view clients
- Prepared statements, password hashing, CSRF tokens, role-based access, server-side validation

## Setup
1. Install PHP 8.3+, MySQL (XAMPP/Laragon works) and Composer.
2. Place the project in `htdocs/Benter-beauty-shop` (or your web root).
3. `composer install`
4. `cp .env.example .env` and fill in your values.
5. Import the database: `mysql -u root -p < database/schema.sql`
6. Create the admin: `php database/create_admin.php`
7. Add the owner photo at `assets/img/owner.jpg`, then edit the story and remarks in `index.php`.
8. Open `http://localhost/Benter-beauty-shop`.

## Chatbot
Add a Groq API key to `GROQ_API_KEY` in `.env`. The optional `GROQ_MODEL` value defaults to
`openai/gpt-oss-safeguard-20b`. The browser uses a same-origin PHP endpoint, so the key is never exposed.

## Email (OTP + notifications)
Use any SMTP provider. For Gmail, enable 2FA and create an **App Password** for `MAIL_PASS`.
Set `MAIL_CAFILE` to a trusted CA bundle if PHP cannot verify the SMTP certificate. On XAMPP,
use `C:\xampp\php\cacert.pem` when that bundle includes the required root certificates.

## Payments
**Paystack**: put your secret key in `.env`. Your account must support KES. Test with Paystack test cards.

**Daraja M-Pesa**: create an app at developer.safaricom.co.ke and add the consumer key, secret, shortcode and passkey.
`DARAJA_CALLBACK_URL` must be a **public HTTPS** URL. Locally, use ngrok:
`ngrok http 80` → `https://xxxx.ngrok-free.app/Benter-beauty-shop/api/mpesa_callback.php`

Flow: the client picks the saloonist, services, date and time and pays a deposit (`DEPOSIT_PERCENT`).
The booking stays `awaiting_payment` (hidden from saloonists) until a verified payment confirms it, then it becomes `pending`.

## Roles
| Role | Created by | Login |
|---|---|---|
| Client | Self-registration | Password + email OTP every login |
| Saloonist | Admin | Password |
| Admin | `create_admin.php` | Password |

## Security notes
- Block direct web access to `config/`, `lib/`, `includes/`, `sections/` and `vendor/` (add `Require all denied` in an `.htaccess` in each, or move them outside the web root).
- Serve over HTTPS in production (session cookies become `Secure` automatically).
- Never commit `.env`.
- Restrict `api/mpesa_callback.php` to Safaricom IPs in production.
- Add a Paystack webhook for extra reliability if customers close the tab before returning.
- Declined or conflicting bookings need a manual refund. Check the PHP error log for `REFUND NEEDED`.