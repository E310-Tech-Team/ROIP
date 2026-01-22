# Local Testing & Network Access Guide

This guide will help you expose your Laravel app to your local network (e.g., phones, other computers), configure Email/Social Login for testing, and understand the verification processing.

## 1. Accessing via Local Nework (Wi-Fi)
By default, `php artisan serve` only listens on `localhost` (127.0.0.1). To allow others on your Wi-Fi to access it:

1.  **Find your computer's Local IP**:
    *   **Mac**: Go to System Settings > Wi-Fi > Details. Look for **IP Address** (e.g., `192.168.1.56`).
    *   **Terminal**: Run `ifconfig | grep "inet " | grep -v 127.0.0.1`

2.  **Run Laravel Server on All Interfaces**:
    Stop the current server (Ctrl+C) and run:
    ```bash
    php artisan serve --host 0.0.0.0 --port 8000
    ```

3.  **Update APP_URL**:
    Open `.env` and change:
    ```env
    APP_URL=http://192.168.1.56:8000  <-- Replace with YOUR actual IP
    ```

    *Now anyone connected to your Wi-Fi can visit `http://192.168.1.56:8000`.*

---

## 2. Setting up Email & Verification
We have enabled **MustVerifyEmail** for all new users.
- **Social Login Users**: are **automatically verified** upon login (no email sent).
- **Email/Password Users**: Must click a link sent to their email.

You have two easy ways to "receive" this email locally.

### Option A: The "Log" Driver (Easiest, No Setup)
Emails are written to your log file instead of being sent.
1.  In `.env`, set:
    ```env
    MAIL_MAILER=log
    ```
2.  Register a new user in the browser.
3.  Open `storage/logs/laravel.log`.
4.  Scroll to the bottom. You will see HTML content of an email.
5.  Look for the link starting with `http://192.168.../verify-email/...`.
6.  Copy and paste that link into your browser to verify the account.

### Option B: Mailtrap (Recommended for UI)
To see actual email formatting like a real user:
1.  Sign up for a free account at [Mailtrap.io](https://mailtrap.io).
2.  Go to "Email Testing" > "Inboxes".
3.  Copy the credentials provided and paste them into your `.env`:
    ```env
    MAIL_MAILER=smtp
    MAIL_HOST=sandbox.smtp.mailtrap.io
    MAIL_PORT=2525
    MAIL_USERNAME=your_username
    MAIL_PASSWORD=your_password
    ```
4.  Register a new user. The email will essentially "arrive" in your Mailtrap inbox instantly. Click the link there.

---

## 3. Setting up Social Login (Google/Facebook)
Social login restricts which URLs can be used for logging in.

### The Challenge with Local Network
Google/Facebook generally **do not allow** private IP addresses (like `192.168.x.x`) as valid Redirect URIs. They require public domains (https) or localhost.

### The Solution: Ngrok (Tunneling)
To test Social Login on your phone/network, use **Ngrok** to get a public URL that points to your laptop.

1.  **Install Ngrok** (if not installed):
    ```bash
    brew install ngrok/ngrok/ngrok
    ```
2.  **Start the Tunnel**:
    Keep your laravel server running (`php artisan serve`). In a NEW terminal window, run:
    ```bash
    ngrok http 8000
    ```
    *This will generate a URL like: `https://abcd-123-456.ngrok-free.app`*

3.  **Update Your Project**:
    In `.env`:
    ```env
    APP_URL=https://abcd-123-456.ngrok-free.app
    ```

4.  **Update Google/Facebook Console**:
    *   **Google Cloud Console** > APIs & Services > Credentials > OAuth 2.0 Client.
    *   Add "Authorized Redirect URI":
        `https://abcd-123-456.ngrok-free.app/auth/google/callback`
    
    *   **Meta developers (Facebook)** > Facebook Login > Settings.
    *   Add "Valid OAuth Redirect URIs":
        `https://abcd-123-456.ngrok-free.app/auth/facebook/callback`

### Keys Setup
You need valid keys from the providers:
-   **Google**: Create a project at [console.cloud.google.com](https://console.cloud.google.com). Enable "Google People API" (optional, for avatar) or just standard Auth. Create OAuth Credentials.
-   **Facebook**: Create an app at [developers.facebook.com](https://developers.facebook.com). Add product "Facebook Login".

Paste the keys into your `.env`:
```env
GOOGLE_CLIENT_ID=your_client_id
GOOGLE_CLIENT_SECRET=your_client_secret
GOOGLE_REDIRECT_URL="${APP_URL}/auth/google/callback"

FACEBOOK_CLIENT_ID=your_app_id
FACEBOOK_CLIENT_SECRET=your_client_secret
FACEBOOK_REDIRECT_URL="${APP_URL}/auth/facebook/callback"
```

## 4. Troubleshooting Common Issues

### "CSS/Styles are missing on my phone"
This happens because `npm run dev` (Vite) runs locally on your computer, so your phone can't reach the asset server.

**Fix 1: The Easy Way (Recommended)**
Instead of running `npm run dev`, run the build command once:
```bash
npm run build
```
This compiles the CSS/JS files so they can be served directly by the main Laravel server. You don't need `npm run dev` running anymore. (Note: You must run this again if you change CSS).

**Fix 2: The Developer Way (Live Reloading)**
If you want to code and see live changes on your phone:
1.  Run the dev server with host flag:
    ```bash
    npm run dev -- --host
    ```
2.  Vite will print a network URL (e.g., `http://192.168.1.56:5173`).
3.  Ensure your firewall allows this port.

