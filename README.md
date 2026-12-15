# WhatsApp OTP Sender (Android + PHP/MySQL)

This is a starter source project. It does **not** silently send WhatsApp messages.
The admin taps **Open WhatsApp**, reviews the prefilled message, presses WhatsApp's
Send button, returns to the app, and taps **Confirm sent**.

## Contents
- `backend/`: PHP 8+ JSON API and MySQL schema.
- `android/`: Kotlin Android Studio project source.

## 1. Backend setup (Hostinger)
1. Create a MySQL database and database user in hPanel.
2. Import `backend/schema.sql` using phpMyAdmin.
3. Upload the `backend/api` folder to your hosting, e.g. `public_html/otp-api/`.
4. Copy `backend/api/config.example.php` to `config.php` and enter DB settings,
   a long random admin API token, and your public base URL.
5. Set `APP_BASE_URL` to the HTTPS URL of the API folder, e.g.
   `https://example.com/otp-api`.
6. Protect `config.php` from web access (the included `.htaccess` does this on Apache). Generate a 64-character hex encryption key and put it in `OTP_ENCRYPTION_KEY_HEX`.
7. Use HTTPS only.

## 2. Android setup
1. Open `android/` in Android Studio (Giraffe or newer).
2. Open `android/app/src/main/java/com/khansmart/otpsender/ApiConfig.kt`.
3. Set `BASE_URL` to your API URL and `ADMIN_TOKEN` to the same token configured in PHP.
4. Build > Build APK(s). Android Studio will create the debug APK.
5. Install it on the admin Android phone (Android 8+; tested design targets Android 15/16).

The app polls for pending OTP requests while it is open. Keep it open for incoming
requests. Push notifications (FCM) can be added as a later enhancement.

## API flow
- Website calls `POST /create-otp.php` with `{ "phone": "+919876543210" }`.
- Admin app calls `GET /admin-pending.php` with `X-Admin-Token`.
- Admin taps Open WhatsApp. The app opens WhatsApp Business if installed and
  prefills the OTP text using a `wa.me` link.
- Admin manually sends the message, returns to app, and taps Confirm sent.
- Website calls `POST /verify-otp.php` with `{ "phone": "...", "otp": "123456" }`.

## Important security notes
- Never expose the admin token in the public website JavaScript.
- `create-otp.php` is intended for your server-side PHP website only. Call it
  from your own backend after validating the customer's session / form.
- Add CAPTCHA/WAF and stronger per-account/IP throttling before production.
- OTP is stored as a password hash plus AES-256-GCM encrypted value for authenticated admin handoff; it expires after 5 minutes and allows 5 verification attempts. Keep the encryption key and admin token secret.
- Do not log OTP values. Use a unique admin token and rotate it if exposed.
- WhatsApp deep links cannot prove a message was actually sent. Admin confirmation
  is a manual assertion, not delivery confirmation.


## Build the APK using only your Android phone (GitHub Actions)
1. On your phone, create/sign in to a GitHub account at https://github.com.
2. Create a **new public or private repository** (private is preferable).
3. Extract this ZIP on your phone using a file manager that supports ZIP extraction.
4. Upload the extracted project files and folders to the repository. Make sure `.github/workflows/android-apk.yml` is included.
5. In GitHub, open the repository's **Actions** tab. If prompted, enable workflows.
6. Open **Build Android APK** and tap **Run workflow** (or wait for the first push build).
7. When the workflow finishes successfully, open that run and download the artifact named `whatsapp-otp-sender-debug-apk`.
8. Extract the artifact ZIP; install `app-debug.apk` on the admin phone. Android may ask you to allow installs from that browser/file manager.

Do not upload a repository containing real production database passwords, admin tokens, or encryption keys.
Before building for real use, set the API URL and admin token in `android/app/src/main/java/com/khansmart/otpsender/ApiConfig.kt`
and set the matching server secrets in `backend/api/config.php`. For safer production deployment,
use a short-lived app login token rather than a permanent token embedded in the APK.
