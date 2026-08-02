# CalMate — Personal Calendar Management System

A full-stack personal calendar and event manager built with **PHP 8 (MVC-style) + MySQL 8 + Bootstrap 5 + FullCalendar.js**, running on XAMPP.

---

## 1. Installation (XAMPP)

1. Copy the entire `CalMate` folder into your XAMPP `htdocs` directory, e.g. `C:\xampp\htdocs\CalMate`.
2. Start **Apache** and **MySQL** in the XAMPP control panel.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`) and import `database/calmate.sql`.
   This creates the `calmate` database, all tables, and two sample accounts.
4. Check `config/database.php` — the defaults (`localhost` / `root` / no password) match a
   stock XAMPP install. Edit if your MySQL credentials differ.
5. Visit `http://localhost/CalMate/` in your browser.

### Demo accounts (from the sample data)
| Role  | Email               | Password      |
|-------|---------------------|---------------|
| Admin | admin@calmate.test  | Password123!  |
| User  | demo@calmate.test   | Password123!  |

**Change these passwords (or delete the sample users) before deploying anywhere public.**

---

## 2. What's fully implemented

- **Auth** — register, login, logout, forgot/reset password, change password, "remember me"
  (30-day cookie), idle session timeout (30 min), login rate limiting (5 attempts / 15 min).
- **Dashboard** — live stat cards, mini calendar, today's/upcoming events, quick-add modal,
  recent activity feed.
- **Calendar** — FullCalendar month/week/day/list views, click-to-create, click-to-edit,
  double-click edit, right-click context menu (edit / complete / cancel / favorite / pin /
  delete), drag-and-drop, resize.
- **Events** — full CRUD with title, description, date, start/end time, category, priority,
  location, color, status, repeat (daily/weekly/monthly/yearly with on-the-fly recurrence
  expansion), reminders, notes, favorites, pins.
- **Reminders** — background AJAX polling (every 60s) surfaces due reminders as toast
  notifications and logs them to the notification bell.
- **Search & filter** — by title/category/location (search) and category/priority/status
  (filters), both live against the calendar feed.
- **Profile** — name, email, phone, photo upload, timezone, password change.
- **Settings** — light/dark theme (persisted per-user), notification toggles (UI-ready).
- **Admin panel** — separate section: view/block/delete users, view/delete any event,
  system-wide stats.
- **Backup & Restore** — one-click `.sql` export and restore, implemented in pure PHP/PDO
  (no dependency on the `mysqldump` binary being on the server's PATH).
- **CSV import/export** for events.
- **Reports** — monthly/weekly/summary/completed/missed reports as a printable HTML page;
  use the browser's "Print → Save as PDF" to export a PDF.
- **Security** — PDO prepared statements everywhere (no inline/raw SQL), CSRF tokens on every
  state-changing request, `password_hash()`/`password_verify()`, output escaping via `e()`,
  server-side validation, `.htaccess` hardening (blocks direct access to `config/`,
  `models/`, `controllers/`, etc.).
- **UI** — Bootstrap 5 + custom design system (glassmorphism cards, soft shadows, rounded
  corners), dark mode, responsive sidebar, toast notifications (SweetAlert2), empty states,
  loading skeleton CSS, keyboard-friendly forms.
- **Holidays** — a static holiday set is merged into the calendar feed automatically.
- **PWA-ready** — `manifest.json` + a minimal `sw.js` service worker caching the static shell.

---

## 3. Honest scope notes — what needs an extra step

A handful of "extra features" from the original wishlist need a piece of infrastructure this
offline build can't include for you. Nothing is faked — each is either a working simplified
version or is clearly stubbed with instructions:

| Feature | Status | To make it "full" |
|---|---|---|
| **PDF export** | Works as a print-friendly HTML report (`views/report.php`) — use your browser's Print → Save as PDF. | For native PDF generation, `composer require dompdf/dompdf` (or mpdf) and swap the report template into it. |
| **Excel export** | CSV export (`api/export_csv.php`), opens fine in Excel/Sheets. | For true `.xlsx` with formatting, `composer require phpoffice/phpspreadsheet`. |
| **Forgot password email** | Fully functional token flow — the reset link is shown on-screen and logged to `uploads/reset_links.log` since no SMTP server is configured. | Wire up `mail()` or PHPMailer/SMTP in `AuthController::forgotPassword()`. |
| **Weather widget** | Not included (needs a third-party API key, e.g. OpenWeatherMap). | Sign up for a free API key and add a small fetch call to the dashboard. |
| **Multi-language** | UI stub only (English is the only active option in Settings). | Add a translation layer / `.po` files as needed. |
| **Recurring events** | Implemented as on-the-fly expansion (daily/weekly/monthly/yearly) capped at 1 year ahead — not pre-materialized rows. | Fine for most use; convert to stored occurrences if you need per-occurrence editing later. |

---

## 4. Folder structure

```
CalMate/
├── assets/            css, js, images, fonts, icons
├── config/             database.php, config.php
├── controllers/        AuthController.php, EventController.php
├── models/              User.php, Event.php, Notification.php
├── views/                login.php, register.php, dashboard.php, calendar.php,
│                         profile.php, settings.php, report.php, admin/, partials/
├── api/                  events.php, dashboard_stats.php, notifications.php,
│                         export_csv.php, import_csv.php, admin_backup.php,
│                         admin_restore.php, logout.php
├── middleware/         auth_check.php, admin_check.php
├── helpers/             functions.php
├── uploads/             profile photos land here
├── database/           calmate.sql
├── index.php
├── manifest.json / sw.js
└── README.md
```

---

## 5. Security checklist before going live

- Change `APP_DEBUG` to `false` in `config/config.php`.
- Delete or repassword the sample accounts in `database/calmate.sql`.
- Serve over HTTPS and uncomment `session.cookie_secure` in `config/config.php`.
- Move `config/database.php` credentials to environment variables if deploying to shared hosting.
