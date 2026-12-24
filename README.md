# GreenSphere

**Protect Nature. Empower Communities. Build a Sustainable Future.**

A platform where people report environmental problems, join campaigns, find recycling centers and see what gets fixed. It covers all provinces and regions of Pakistan, with 165 cities built in, and accepts reports from any country.

Built with PHP 8 (PDO), MySQL/MariaDB, Bootstrap 5, jQuery, GSAP, AOS, Chart.js, Leaflet, SweetAlert2 and Swiper. No framework and no build step. Libraries are stored in `assets/vendor`, so the site runs without a CDN. Only map tiles, place search and article videos need the internet.

## Run on Windows with XAMPP

You need XAMPP with PHP 8.1 or newer.

1. Copy the project to `C:\xampp\htdocs\GreenSphere`. In PowerShell, from the folder that contains `GreenSphere`:

   ```powershell
   Copy-Item -Recurse -Force .\GreenSphere C:\xampp\htdocs\GreenSphere
   ```

2. Start Apache and MySQL in the XAMPP Control Panel, or:

   ```powershell
   Start-Process C:\xampp\apache_start.bat
   Start-Process C:\xampp\mysql_start.bat
   ```

3. Import the database using one of these methods.

   **phpMyAdmin**
   1. Open <http://localhost/phpmyadmin>.
   2. Select **Import**. Do not select a database first; the script creates it.
   3. Choose `database/greensphere_db.sql` and select **Import** (or **Go**).
   4. Repeat with `database/sample-data.sql` for the demonstration data.

   **PowerShell**
   ```powershell
   cd C:\xampp\htdocs\GreenSphere
   cmd /c "C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < database\greensphere_db.sql"
   cmd /c "C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < database\sample-data.sql"
   ```

   Importing `greensphere_db.sql` again **erases all existing GreenSphere data**.

   **Already imported an earlier version?** Import `database/upgrade-pakistan.sql` once instead. It adds the Pakistan locations and keeps your data. New installations do not need it.

4. Create the administrator at <http://localhost/GreenSphere/setup-admin.php>. The page works only from the same computer, and only until an administrator exists.

5. Open the site:

   ```powershell
   Start-Process http://localhost/GreenSphere/
   ```

If MySQL has a password or another port, copy `includes/config.local.example.php` to `includes/config.local.php` and edit it.

## Demonstration accounts

Every account in `sample-data.sql` uses the password `Demo@12345`. **Never import that file on a public site.**

| Role | Email |
|---|---|
| Moderator | moderator@greensphere.example |
| Organization | org@greensphere.example |
| Organization | coast@greensphere.example |
| Organization (Pakistan) | pakistan@greensphere.example |
| Regular user | user@greensphere.example |
| Administrator | you create it in step 4 |

## Password reset emails

XAMPP does not send email, so messages are written to `storage/logs/mail.log`. Open that file to find the reset link. To send real email, set `MAIL_MODE` to `smtp` in `includes/config.local.php` and fill in the `SMTP_` settings from your email provider. For Gmail, create an app password in your Google account and use that.

## Structure

| Folder | Purpose |
|---|---|
| root, `auth/`, `user/`, `admin/` | Pages |
| `actions/` | Every write. POST only, with CSRF and permission checks |
| `api/` | Read-only JSON for lists, charts, map and notifications |
| `includes/` | Configuration, database, authentication, business rules, components |
| `includes/views/` | Page sections shared by several roles |
| `assets/`, `uploads/` | Static files and user images |
| `database/` | Schema, demonstration data, command-line administrator script |
| `docs/` | Report outline, testing, deployment, architecture |

## If something goes wrong

| What you see | What to do |
|---|---|
| "We could not load this page" | Start MySQL and import the database. Details are in `storage/logs/php-error.log` |
| Missing pages show the Apache error page | Enable `mod_rewrite` and set `AllowOverride All` in `httpd.conf`. XAMPP does this by default |
| Maps are grey | Check the internet connection |
| Upload is rejected as too large | Set `upload_max_filesize` to 6M or more and `post_max_size` to 8M or more in `php.ini` |

Photos are from [Unsplash](https://unsplash.com/license). Map data © OpenStreetMap contributors.
