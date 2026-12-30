<div align="center">

![HireSwipe Animated Banner](assets/img/readme-banner.svg)

<br/>

[![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL / MariaDB](https://img.shields.io/badge/MySQL-MariaDB-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Responsive Mobile-First](https://img.shields.io/badge/Mobile--First-360px%2B-F97316?style=for-the-badge&logo=googlechrome&logoColor=white)](#)
[![Jitsi Meet](https://img.shields.io/badge/Video_Links-Jitsi_Meet-1D76BA?style=for-the-badge&logo=jitsi&logoColor=white)](#)
[![Security](https://img.shields.io/badge/Security-PDO_%2B_CSRF_%2B_BCrypt-10B981?style=for-the-badge&logo=shield&logoColor=white)](#security--architecture)

<br/>

> **“Efficient recruitment processes”** — A swipe-style job matching platform connecting employers and job seekers with dual-role accounts, step-by-step onboarding wizards, and instant video-call interviews.

</div>

---

## ✨ Key Highlights

| Feature | Description |
| :--- | :--- |
| 🔄 **Single-Account Dual Roles** | One account can hold both an **Employer** and **Job Seeker** profile, with instant **Switch User** from Profile. |
| 🧭 **Responsive Setup Forms** | **One full form on desktop** & step-by-step wizard on mobile, with **Leaflet map pin** (`City, State` + nationality auto-fill), **typeable nationality/country search**, **16 preset avatars** (with Gen-Z styles), **Tickets** (up to 5 + PDFs), and PDF-only CV. |
| 🃏 **Swipe-Style Matching** | Drag-to-swipe & Accept/Reject buttons for both job cards and candidate cards; rejected items never reappear. |
| 🎥 **Auto-Match & Jitsi Interviews** | Mutual right-swipes or accepted invitations automatically create an interview with a unique `https://meet.jit.si/...` video link. |
| 🔎 **Employer 4-Tab Search & Soft Delete** | Search **People** (paginated), manage **Jobs** (with soft-delete confirmation), track **Invited** statuses, and **Show Interest** in **Applied** candidates. |
| 🔔 **In-App Notifications & Plans** | Persistent Notification Center toggles per role plus 14-day free trial and Monthly / Quarterly / Yearly plan selection. |

---

## 📸 Screenshots

<table>
  <tr>
    <td align="center" width="50%">
      <img src="assets/img/screenshots/signin.png" alt="Sign In" width="100%"/><br/>
      <sub><b>Sign In (Email &amp; Demo OTP)</b></sub>
    </td>
    <td align="center" width="50%">
      <img src="assets/img/screenshots/seeker-home.png" alt="Job Seeker Home" width="100%"/><br/>
      <sub><b>Job Seeker Home (Swipe Cards)</b></sub>
    </td>
  </tr>
  <tr>
    <td align="center" width="50%">
      <img src="assets/img/screenshots/seeker-apply.png" alt="Job Seeker Apply" width="100%"/><br/>
      <sub><b>Job Seeker Apply &amp; More Jobs</b></sub>
    </td>
    <td align="center" width="50%">
      <img src="assets/img/screenshots/employer-home.png" alt="Employer Home" width="100%"/><br/>
      <sub><b>Employer Home (Candidate Cards)</b></sub>
    </td>
  </tr>
  <tr>
    <td align="center" colspan="2">
      <img src="assets/img/screenshots/employer-search.png" alt="Employer Search" width="75%"/><br/>
      <sub><b>Employer 4-Tab Search (People / Job / Invited / Applied)</b></sub>
    </td>
  </tr>
</table>

---

## 🗺️ User Flow

```mermaid
flowchart LR
    A[Sign Up / Sign In] --> B{Has Profiles?}
    B -- None --> C[Choose Role]
    C -- Looking for Employee --> D[8-Step Employer Wizard]
    C -- Looking for Work --> E[12-Step Seeker Wizard]
    D --> F[Employer Home · Candidate Cards]
    E --> G[Seeker Home · Job Cards]
    F <-- Switch User --> G
    F -- Mutual Interest / Accepted Invite --> H[Auto-Created Interview + Jitsi Link]
    G -- Mutual Interest / Accept Invite --> H
```

---

## 📁 Project Folder Structure

```text
HireSwipe/
├── account/
│   ├── plans.php             # 14-day trial & Monthly / Quarterly / Yearly plans
│   └── resume-download.php   # Authenticated CV PDF download endpoint
├── admin/
│   └── dashboard.php         # Admin moderation & overview
├── assets/
│   ├── css/                  # style.css, employer.css, home.css
│   ├── js/                   # app.js, wizard.js, seeker.js, employer.js, ...
│   └── img/                  # SVGs, avatars, icons & animated readme-banner.svg
├── auth/
│   ├── forgot-password.php   # Password reset request
│   ├── logout.php            # Session termination
│   ├── reset-password.php    # One-time token reset
│   ├── signup.php            # Registration (starts 14-day free trial)
│   └── switch-role.php       # Instant Employer ↔ Job Seeker switcher
├── config/
│   ├── db.php                # Central PDO MySQL config & env overrides
│   └── database.php          # Legacy config shim
├── database/
│   └── hireswipe.sql         # Full schema, 18 industries, subscriptions & sample data
├── docs/
│   ├── DEMO_DATA.txt         # Seeded sample logins & dataset summary
│   └── TESTING.txt           # Smoke-test checklist & verification notes
├── employer/
│   ├── applicants.php        # Applicant management & status updates
│   ├── create-job.php        # Post Job & Edit Job Details
│   ├── edit-profile.php      # Edit company details & logo
│   ├── home.php              # Candidate swipe deck
│   ├── interviews.php        # Schedule, reschedule & Join/Open video links
│   ├── jobs.php              # Posted jobs (Edit / Close / Soft Delete)
│   ├── notifications.php     # Employer notification feed
│   ├── profile.php           # Company profile & account menu
│   ├── report.php            # Recruitment CSV export
│   ├── search.php            # 4-tab Search (People / Job / Invited / Applied)
│   └── settings.php          # Employer Notification Center toggles
├── includes/
│   ├── bnav.php              # Role-aware bottom navigation bar
│   ├── bootstrap.php         # Auth guards, HS_REL/hs_url helpers, DB queries
│   ├── data.php              # Reference/fallback data
│   ├── head.php              # Shared HTML head & CSS loader
│   ├── icons.php             # Inline SVG icons
│   ├── security.php          # CSRF, rate limiting, uploads, Jitsi link generator
│   └── validation.php        # Reference lists & input validation rules
├── onboarding/
│   ├── index.php             # Role selection (Employer / Job Seeker)
│   ├── employer.php          # 8-step Employer setup wizard
│   └── seeker.php            # 12-step Job Seeker setup wizard
├── seeker/
│   ├── apply.php             # Apply route alias
│   ├── edit-profile.php      # Edit seeker details, photo & CV
│   ├── home.php              # Job swipe deck
│   ├── interviews.php        # Scheduled interviews & Join/Open video links
│   ├── jobs.php              # Apply tab (Invitations / Applied / More Jobs)
│   ├── notifications.php     # Seeker notification feed
│   ├── profile.php           # Seeker profile, CV download & account menu
│   ├── saved.php             # Saved jobs list
│   └── settings.php          # Seeker Notification Center toggles
├── uploads/
│   ├── logos/                # Employer company logos (JPG/PNG ≤ 1 MB)
│   ├── profiles/             # Seeker profile photos (square-cropped ≤ 1 MB)
│   ├── resumes/              # Seeker CVs (PDF ≤ 5 MB)
│   └── tickets/              # Licence/certificate PDFs (PDF ≤ 5 MB)
├── .htaccess                 # Apache security rules
├── home.php                  # Role-based home router
├── index.php                 # Sign In (Email + Local Demo OTP)
└── README.md                 # Project documentation
```

---

## 🚀 Quick Setup (XAMPP / Local PHP)

1. **Copy Project:** Place `HireSwipe/` inside `C:\xampp\htdocs\HireSwipe` (or `/Applications/XAMPP/htdocs/HireSwipe`).
2. **Start Services:** Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. **Import Database:** Open `http://localhost/phpmyadmin`, click **Import**, and select `database/hireswipe.sql` (creates `hireswipe_demo` with all reference lists and sample data).
4. **Launch App:** Visit `http://localhost/HireSwipe/` (or run `php -S 127.0.0.1:8000` in the project root).

<details>
<summary><b>⚙️ Default Database Configuration (<code>config/db.php</code>)</b></summary>

| Setting | Default Value | Env Override |
| :--- | :--- | :--- |
| Host | `127.0.0.1` | `HS_DB_HOST` |
| Port | `3306` | `HS_DB_PORT` |
| Database | `hireswipe_demo` | `HS_DB_NAME` |
| Username | `root` | `HS_DB_USER` |
| Password | *(blank)* | `HS_DB_PASS` |

</details>

---

## 🔑 Sample Demo Logins

All demo accounts use password: **`Password@123`**

| Role | Email | Notes |
| :--- | :--- | :--- |
| **Employer** | `pooja@acme.com` | Acme Technologies Ltd. (10 jobs, applicants, interviews) |
| **Employer** | `anjali@novacrest.example` | NovaCrest Digital |
| **Job Seeker** | `pooja@example.com` | Applications, invitations, saved jobs & sample PDF CV |
| **Job Seeker** | `aarav@example.com` | Aarav Mehta (with sample PDF CV) |
| **Demo OTP** | `9876543210` / `9876543211` | Fixed local dev OTP: **`123456`** (localhost only) |

> See [`docs/DEMO_DATA.txt`](docs/DEMO_DATA.txt) for all 20 seeded accounts.

---

## 🛡️ Security & Architecture

- **SQL Injection Protection:** PDO with `ATTR_EMULATE_PREPARES => false` and prepared statements on every query.
- **CSRF Protection:** Synchronizer token (`hs_csrf_field()` / `hs_check_csrf()`) enforced on all `POST` requests.
- **XSS Protection:** Output escaped via `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` (`e()`).
- **Safe File Uploads:** Server-side `finfo` MIME checks, `getimagesize()` verification, randomized filenames, `.htaccess` restrictions, and authenticated resume downloads (`resume-download.php`).
- **Passwords:** Hashed with `password_hash(..., PASSWORD_DEFAULT)`.

---

<div align="center">
  <sub>Built with PHP 8, MySQL, HTML5, CSS3 &amp; Vanilla JavaScript · Phase 1 Delivery</sub>
</div>
