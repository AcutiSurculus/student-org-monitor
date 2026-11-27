# MCC Org Monitor - Student Organizations Monitoring System

SIA101 (Systems Integration and Architecture) group project, Mandaue City College.

A mobile-responsive web application that tracks student organization participation with a point system
and shows each student's progress toward graduation awards (Leadership and Service).

## Group Espay

| Role | Name |
|---|---|
| Project Manager | Mike C. Bentoy |
| Member | Roselyn L. Baybay |
| Member | Shella A. Bangcale |
| Member | Glex Zion E. Añosa |
| Member | Brent Laurence M. Ramos |

## Technology stack

- **Frontend:** HTML5, CSS3 (Flexbox and Grid), JavaScript, Chart.js 4.4.1 (third-party charting component)
- **Backend:** PHP (REST API using PDO)
- **Database:** MySQL / MariaDB (`mcc_org_monitor`, 11 tables, logical deletion with `deleted_at`)
- **Planned:** Python machine learning service for award qualification (REST)
- **Local server:** XAMPP (Apache, PHP, MySQL)

## Project structure

```
index.html, register.html     Login and registration pages
dashboards/                   Student, officer, admin, organization, tasks and awards pages
css/style.css                 Shared styles
assets/js/                    api.js (API client), nav.js, chart-component.js
api/                          REST endpoints (session, users, organizations, tasks, submissions, ...)
database/                     mcc_org_monitor.sql, migration_soft_delete.sql
uploads/                      Student uploads (not tracked by Git)
```

## How to run locally

1. Install XAMPP and start **Apache** and **MySQL**.
2. Copy this folder to `C:\xampp\htdocs\student-org-monitor`.
3. In phpMyAdmin, import `database/mcc_org_monitor.sql`.
4. Create demo accounts by opening `http://localhost/student-org-monitor/database/seed_demo.php` once. It only works from your own computer and is for demo data only; remove it before any real deployment.
5. Open `http://localhost/student-org-monitor/index.html`.
6. Check the backend at `http://localhost/student-org-monitor/api/health.php`.

## REST API (summary)

| Resource | Methods |
|---|---|
| `api/session.php` | GET, POST (login), DELETE (logout) |
| `api/users.php` | POST (register), GET, PUT, DELETE |
| `api/organizations.php` | GET, POST, PUT, DELETE |
| `api/tasks.php` | GET, POST, PUT, DELETE |
| `api/submissions.php` | GET, POST, PUT, DELETE |
| `api/announcements.php` | GET, POST, PUT, DELETE |
| `api/awards.php` | GET, POST, PUT, DELETE |
| `api/recycle.php` | GET, PUT (restore deleted items) |
| `api/stats.php`, `api/members.php`, `api/notifications.php` | GET (notifications also PUT, DELETE) |

Deleting is **logical**: rows get a `deleted_at` date, disappear from the system, and stay in the database.

## Git workflow for the group

- `main` always holds working code. Do not commit directly to `main` for new features.
- Create one branch per task, for example `feature/tasks-page` or `fix/login-error`.
- Commit small and often, with clear messages (`Add task edit form`, not `update`).
- Open a **Pull Request** on GitHub and ask a teammate to review before merging.
- Pull the latest `main` before starting new work: `git pull origin main`.

## Points formula

`Task Points = (Estimated Hours x 10) x Skill Multiplier x Impact Multiplier`, rounded up to the next multiple of 5.
