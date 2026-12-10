# Deployment notes for the ZATMIHA showcase

1. Set up a **separate demo database** with fictional member names and sample contribution records. Do not point the recruiter-facing showcase at the live members' database.
2. On the host, create `includes/secrets.php` using `includes/secrets.php.example` as the template. Enter the database connection values privately. The file is intentionally not included in this package or version control; the `includes/` directory is protected by `.htaccess`.
3. Confirm the FTP credentials exist in the GitHub repository's Actions secrets as `FTP_USERNAME` and `FTP_PASSWORD` before enabling the root workflow.
4. Deploy the root folder. The recruiter-facing page is `showcase.php`.
5. Test both preview modes, then verify member names, payments, uploads, and admin routes against the demo database only.

The mobile preview is an interactive web-rendered mobile interface inside a phone-sized frame. It does not ask the recruiter to install an application.
