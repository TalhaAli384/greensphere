# Testing

## Automated tests

`tests/run.php` drives the real site over HTTP with separate accounts for each role, then removes everything it created. Run it on a local copy only:

```powershell
cd C:\xampp\htdocs\GreenSphere
C:\xampp\php\php.exe tests\run.php http://localhost/GreenSphere
```

The demonstration data and an administrator must exist. The suite clears stored rate limits.

**Last result: 366 passed, 0 failed** on 25 December 2026, with PHP 8.2.32, Apache 2.4.67 and MySQL 8.4 on macOS.

| Area | What is checked |
|---|---|
| Pages | Every public, user and admin page loads without PHP errors; every internal link works; 404 pages |
| Access | Each role against each page and action; private files return 403 |
| Accounts | Registration, sign in, limit after five failures, password reset link works once, sessions end after a password change or suspension |
| Requests | Missing CSRF token, wrong method, redirects to other sites |
| Reports | Validation, workflow order, ownership, assignment, history, notifications |
| Privacy | Address, exact position and unreviewed photos are hidden from the public |
| Uploads | A script renamed to .jpg is refused; GPS data is removed; rotation is kept |
| Campaigns | Approval, capacity when four people join at once, duplicates, attendance, completion |
| Points | Awarded once, removed when an activity is rejected |
| Recycling, articles, comments | Create, review, publish, delete |
| Pakistan | Each province filter matches the database; map points stay inside Pakistan; province is required and checked |
| Injection | SQL injection in each search; scripts in titles and articles are escaped |
| Analytics | Chart totals equal the database totals |

## Browser checks

Pages were loaded in Chrome at 320, 360, 390, 768, 820, 844 (landscape phone), 1024, 1440 and 1920 pixels wide, not every page at every width, and checked for sideways scrolling and console errors. These interactions were performed in the browser: list filters and paging, map filtering, placing a map marker, submitting a report with a photo, deleting with confirmation, joining a campaign, editing in a window, assigning a report, the notification menu, the phone menus and chart filters.

Typing was checked with real key presses in all 158 visible text fields, including pop-up forms, and by signing in with the keyboard only. This found and fixed a fault that blocked every key: a jQuery `keydown` handler returned `false`.

## Not tested

- XAMPP on Windows, and MariaDB, which XAMPP includes. The SQL uses features common to both databases.
- Firefox, Safari and physical phones.
- SMTP with a login and TLS (for example Gmail); only a local test mailbox was used. Screen readers.

## Manual checklist for your own computer

| # | Step | Expected | Result |
|---|---|---|---|
| 1 | Import both SQL files | No errors, 23 tables | |
| 2 | Create the administrator | Staff dashboard opens | |
| 3 | Submit a report with a phone photo | Tracking ID is shown | |
| 4 | Assign it as moderator | Reporter gains 20 points | |
| 5 | Resolve it as the organization | Full status history is visible | |
| 6 | Join a campaign twice | The second attempt is refused | |
| 7 | Open the site on a phone | No sideways scrolling | |
| 8 | Run the automated tests | 0 failed | |
