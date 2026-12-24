# Putting GreenSphere online

Any host with PHP 8.1+, MySQL 5.7+ or MariaDB 10.4+ and Apache works.

1. Create an empty database and a database user limited to it.
2. If the host does not allow `CREATE DATABASE`, remove the `CREATE DATABASE` and `USE` lines from `greensphere_db.sql`, select your database in phpMyAdmin, then import it. **Do not import `sample-data.sql`.**
3. Upload the project, without `tests/` and `docs/`.
4. Copy `includes/config.local.example.php` to `includes/config.local.php` and set the database details, `APP_ORIGIN` to your real address (for example `https://example.org`), `MAIL_MODE` and `MAIL_FROM`.
5. Turn on HTTPS. If the host ends HTTPS at a proxy, set `FORCE_HTTPS` to `1`.
6. Make `uploads/` and `storage/logs/` writable by the web server.
7. Create the administrator from the command line: `php database/create-admin.php "Full Name" you@example.org`. Then delete `setup-admin.php`.
8. Check that `/includes/config.php`, `/database/greensphere_db.sql` and `/storage/logs/mail.log` all return 403. On Nginx the `.htaccess` files have no effect, so add equivalent `deny` rules.
9. Schedule daily backups of the database and `uploads/`.

## Before a real launch

- Have a lawyer review the privacy policy and terms for the countries you serve.
- OpenStreetMap's public tile and search servers are for light use. Choose a commercial provider if traffic grows.
- Behind a proxy, all visitors may share one address for rate limiting. Configure the web server to restore the real client address.

## GitHub

`config.local.php`, logs and uploaded images are excluded by `.gitignore`.

```powershell
cd C:\xampp\htdocs\GreenSphere
git init
git add .
git commit -m "GreenSphere"
git branch -M main
git remote add origin https://github.com/YOUR-NAME/greensphere.git
git push -u origin main
```
