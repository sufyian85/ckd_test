# CKD Patient Diary

A self-tracking diary for patients living with Chronic Kidney Disease (CKD). Built with plain **HTML, CSS, JavaScript, PHP, and MySQL** — no frameworks, no build step.

This is a **patient-facing tool only**: there is no clinician/doctor login or role. Patients log their own vitals, lab results, diet, medications, and symptoms, and can generate a printable summary for their next appointment.

The feature set (what to track and why) was based on guidance from reputable sources: KDIGO, the National Kidney Foundation (kidney.org), NIDDK/NIH, NHS UK, Kidney Care UK, and the American Kidney Fund. **This app does not provide medical advice, diagnosis, or treatment** — it's a tracking tool. Patients should always follow their own care team's guidance for their targets and allowances.

## Features

- **Vitals** — blood pressure, weight, fluid intake (vs. a daily allowance), optional urine output, with trend charts
- **Labs** — manual entry of eGFR, creatinine, urine ACR, potassium, phosphorus, hemoglobin, albumin, with per-lab trend charts and reference-range notes
- **Diet** — meal-level logging of sodium/potassium/phosphorus/protein/fluid, with daily totals vs. clinician-set targets
- **Medications** — medication list with adherence logging (taken/missed/skipped), and a caution flag for drugs to discuss carefully with a care team (e.g. NSAIDs)
- **Symptoms** — a checklist-based symptom diary (swelling, fatigue, nausea, itching, shortness of breath, etc.) with severity and timeline view
- **Learn** — static, non-diagnostic education content: CKD stage table, lab explainers, diet basics, medication safety notes
- **Reports** — date-range summary of vitals/labs/meds/symptoms, printable to PDF via the browser, for doctor visits

## Tech stack

- Frontend: plain HTML, CSS, vanilla JavaScript (a small dependency-free `<canvas>` line-chart renderer for trends — no charting library)
- Backend: plain PHP (PDO/MySQL), session-based auth, no framework
- Database: MySQL / MariaDB

## Project structure

```
ckd_test/
├── api/                 JSON endpoints that power the trend charts
├── assets/css/          Stylesheet
├── assets/js/           app.js (shared behaviour), charts.js (chart renderer)
├── config/              config.sample.php — copy to config.php with your DB credentials
├── includes/            bootstrap, db, auth, shared helpers, header/footer partials
├── sql/schema.sql       Full database schema
├── dashboard.php, vitals.php, labs.php, diet.php, medications.php,
│   symptoms.php, education.php, reports.php, profile.php   Application pages
├── login.php, register.php, logout.php                     Auth pages
└── index.php            Redirects to dashboard or login
```

## Setup

1. **Create the database**
   ```bash
   mysql -u root -p < sql/schema.sql
   ```
2. **Configure the app**
   ```bash
   cp config/config.sample.php config/config.php
   ```
   Edit `config/config.php` with your MySQL host/user/password.
3. **Run locally** with PHP's built-in server:
   ```bash
   php -S localhost:8000
   ```
   Visit `http://localhost:8000`, create an account, and start logging.

For production, point your web server (Apache/Nginx) document root at this folder. `.htaccess` files under `config/`, `includes/`, and `sql/` block direct web access to those folders on Apache; if you use Nginx, add equivalent `location` blocks denying those paths.

## Security notes

- Passwords are hashed with `password_hash()` / verified with `password_verify()`.
- All forms are protected with CSRF tokens.
- All database queries use PDO prepared statements.
- Sessions are `httponly` + `SameSite=Lax`.
- `config/config.php` (real DB credentials) is git-ignored — only `config.sample.php` is committed.

## Disclaimer

This project is a self-management tracking tool for CKD patients. It is **not** a medical device, does not diagnose or treat any condition, and should not replace professional medical advice. Always consult a qualified healthcare provider about your kidney health, medications, and dietary needs.
