# Recruitment Information System (SI Rekrutmen Karyawan)

A web-based recruitment system with two sides: an **admin panel** for HR to manage vacancies, applicants, interviews, and selection results, and an **applicant portal** where candidates register, apply, upload documents, and track their application status. Built as a course project for *Management Application Computing* (Komputer Aplikasi Manajemen V), Management Study Program, Universitas Komputer Indonesia (UNIKOM).

## Features

### Admin panel (HR)
- **Login and dashboard** with summary cards and an applications-per-stage breakdown.
- **Master data (CRUD + search):** departments, positions, selection stages, applicants, and vacancies, with relation dropdowns and foreign-key protection against deleting data that is still in use.
- **Application management:** create and edit applications, and a **detail page** that brings together the applicant's documents, interviews, and final decision (accepted / rejected).
- **Applicant documents:** browse, search, filter by type, view, download, and delete uploaded files.
- **Interviews and recommendations:** record date, interviewer, interview type, four 1–5 ratings (communication, competence, experience, attitude), and notes. The total score is the average rating × 20, and a score of **70 or higher** is flagged as *Recommended*. The recommendation is advisory only; the final decision is made by the admin.
- **Reports:** applications per vacancy, selection stage recap, and selection results.
- **Result emails:** send acceptance or rejection emails per applicant, with a sending history log.

### Applicant portal
- **Register and log in** with email and password (stored as hashes, separate from admin accounts).
- **Browse vacancies publicly;** the application form appears after login, with identity pre-filled from the account.
- **Document upload:** CV (required), portfolio (file and/or link), diploma/transcript, ID, certificates, and other documents (PDF, DOC, DOCX, JPG, PNG, ZIP, max 5 MB each). File contents are checked, not just extensions, and files are stored under random names in a folder that browsers cannot open directly.
- **My Applications:** each application shows the current selection stage, uploaded documents, and the final result once it is released. Applicants can only see their own data, and **scores, recommendations, and interview notes are never shown to applicants.**
- **Password change** from the portal, and admin-assisted account creation or password reset for older applicants.

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | PHP (native) with `mysqli` and prepared statements |
| Database | MySQL (managed with phpMyAdmin) |
| Frontend | HTML, CSS, Bootstrap 5 (loaded via CDN) |
| Email | Simulated by default (`.eml` files); optional SMTP |
| Local server | XAMPP |

## Database Design

Database `db_rekrutmen` has **11 tables** with primary and foreign keys:

| Table | Type | Relationships |
|---|---|---|
| `departemen` | Master | - |
| `jabatan` | Master | `id_departemen` → `departemen` |
| `tahapan_seleksi` | Master | - |
| `pelamar` | Master | - |
| `lowongan` | Master | `id_jabatan` → `jabatan` |
| `lamaran` | Transaction | → `lowongan`, `pelamar`, `tahapan_seleksi` |
| `dokumen_pelamar` | Transaction | → `lamaran` |
| `wawancara` | Transaction | → `lamaran` (cascade) |
| `log_email` | Log | → `lamaran` (cascade) |
| `akun_pelamar` | Account | → `pelamar` (cascade) |
| `users` | Admin login | - |

All sample data in `database/db_rekrutmen.sql` is **dummy data** (fictional names, `@example.com` emails).

## Screenshots
Interface Screenshot

<img src="screenshot/ss1.png" width="400" />
<img src="screenshot/ss2.png" width="400" />
<img src="screenshot/ss3.png" width="400" />
<img src="screenshot/ss4.png" width="400" />
<img src="screenshot/ss5.png" width="400" />
<img src="screenshot/ss6.png" width="400" />
<img src="screenshot/ss7.png" width="400" />
<img src="screenshot/ss8.png" width="400" />

<!--
![Admin dashboard](screenshots/dashboard.png)
![Application detail](screenshots/detail-lamaran.png)
![Interview scoring](screenshots/wawancara.png)
![Applicant portal](screenshots/portal-pelamar.png)
-->

## Getting Started (XAMPP)

1. Download or clone this repository, then **rename the folder to `rekrutmen`** and copy it into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open phpMyAdmin → **Import** tab → select `database/db_rekrutmen.sql` → **Go**.
4. Open `http://localhost/rekrutmen/buat_admin.php` **once** to create the admin account, then **delete `buat_admin.php`**.
5. Open `http://localhost/rekrutmen/` and log in.

**Demo accounts**

| Role | Login | Password |
|---|---|---|
| Admin | `admin` | `admin123` |
| Applicant (portal, `akun/masuk.php`) | `andini.pratiwi@example.com` | `pelamar123` |

Notes:
- If the folder has a different name, update `BASE_URL` in `config/app.php`.
- If MySQL uses a password, update it in `config/koneksi.php` (default XAMPP uses user `root` with an empty password).
- An internet connection is needed because Bootstrap is loaded from a CDN.
- XAMPP's default PHP upload limits (2 MB per file, 8 MB per request) are lower than the app's 5 MB limit. Raise `upload_max_filesize` and `post_max_size` in `php.ini` to test larger files.
- Keep the `.htaccess` files inside `storage/`; they block direct access to uploaded documents and email logs.
- **Upgrading an older database?** Run `database/migrasi_akun_pelamar.sql` and `database/migrasi_fitur_dokumen_wawancara_email.sql` in phpMyAdmin. A fresh install only needs `db_rekrutmen.sql`.

### Email settings (`config/mail.php`)

| Driver | Behavior |
|---|---|
| `log` (default) | Simulation: emails are not sent, only saved as `.eml` files in `storage/email_log/` |
| `smtp` | Real sending. For Gmail: host `smtp.gmail.com`, port `587`, encryption `tls`, username = Gmail address, password = an App Password |
| `mail` | PHP `mail()` (needs sendmail configured) |

**Never commit real SMTP credentials to a public repository.**

## Project Structure

```
rekrutmen/
├── dashboard.php, login.php, proses_login.php, logout.php, buat_admin.php
├── lamar.php, proses_lamar.php      public vacancies + application form
├── akun/          applicant portal: register, login, My Applications, downloads, change password
├── config/        app, koneksi, helpers, auth, akun_helper, dokumen_helper,
│                  wawancara_helper, lamaran_helper, email_helper, mail, anggota
├── layout/        header.php, sidebar.php, footer.php
├── departemen/ jabatan/ lowongan/ pelamar/ tahapan/    master data CRUD
├── transaksi/lamaran/    application list, detail, CRUD, account reset
├── dokumen/       applicant document management
├── wawancara/     interviews, scoring, final decision
├── laporan/       lamaran_per_lowongan, rekap_tahapan, hasil_seleksi, kirim_email
├── email/         email test page
├── storage/       dokumen/ (uploads), email_log/ (simulated emails)
├── assets/css/style.css
└── database/      db_rekrutmen.sql + migration scripts
```

## Security Notes and Limitations

Implemented: password hashing, prepared statements, session-protected admin pages, separate admin and applicant sessions, account lockout after repeated failed applicant logins, upload validation with random file names and a non-public storage folder, and CSRF tokens on the applicant portal, document, interview, and email modules.

Known gaps (this is a learning project, not production software): CSRF tokens are not yet applied to the five master-data CRUD modules, there is no role-based permission beyond admin versus applicant, the admin account is created by a helper script with a fixed demo password, and there are no automated tests. It is designed for local XAMPP use and has not been hardened for public hosting.

## Authors

- Muhammad Rizqi Ramadhani
- Ailsha Azka Sahda Nabilla

## License

Created for academic purposes. Feel free to use it as a learning reference.
