# ZATMIHA web and mobile showcase

## Purpose

Provide a recruiter-friendly browser experience that demonstrates two separately presented interfaces without asking visitors to install an application.

## Project structure

- `showcase.php` is the recruiter-facing entry point. It switches between the web application and the mobile interface preview.
- Root PHP application files form the web version. Its desktop and responsive layouts remain separate from the mobile showcase styling.
- `zatmiha_app/` is the mobile-first browser interface. It has its own view routes and `assets/css/mobile-showcase.css`.
- `zatmiha_app/includes/` adapts the shared root authentication, configuration, database, helper, and calculation layers.
- Both interfaces use the root database configuration and the shared profile-upload location.

## Stage 2 mobile presentation

The mobile interface now has an app-style top bar, mobile dashboard introduction, focused weekly contribution panel, compact financial tiles, mobile member cards, ranking rows, stacked recent activity, a fixed bottom navigation bar, mobile member profile styling, a touch-scrollable contribution matrix, and a compact admin drawer.

The web application files at the project root were not redesigned as part of this stage.

## Important deployment requirements

1. Create a separate demonstration database populated with fictional names and contribution records. Do not connect the public recruiter showcase to real member or financial data.
2. On the host, create `includes/secrets.php` from `includes/secrets.php.example`, add credentials privately, and keep the secrets file out of version control.
3. Confirm FTP credentials exist as GitHub Actions secrets `FTP_USERNAME` and `FTP_PASSWORD` before using the deployment workflow.
4. Deploy the project root and use `showcase.php` as the recruiter-facing entry page.
5. Test the web preview, mobile preview, directory filters, member profiles, payment-information dialog, contribution matrix, and admin routes against the demonstration database.

## Architecture note

The mobile interface is a dedicated mobile-first PHP/CSS presentation and browser preview. It is not a native Android application. The existing shared PHP/MySQL services remain responsible for authentication, data access, and business rules. The duplicated page controllers can be refactored further in a later stage to reduce view-level duplication.
