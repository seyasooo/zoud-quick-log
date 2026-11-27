# Zoud Quick Log — Independent

Independent frontend derived from the source supplied by the project owner.

## Current status

Administrator testing is in progress. The frontend now signs in through an authenticated PHP backend on Hostinger. Team accounts, public family surveys, scheduled reports, and end-to-end validation remain unfinished. Do not enter real operational data until validation is complete.

- index.html: main Quick Log
- session-log.html: Session Log
- family-feedback.html: parent survey
- config.js: public HTTPS API endpoint only
- connection.js: blocks database requests until server sign-in succeeds
- server.php: authenticated administrator API for Hostinger; no credentials in this repository

No original Airtable token, base IDs, default manager credential, or operational records are included.

## Required backend

GitHub Pages hosts static files only. A separate authenticated backend must keep the NEW Airtable token server-side and map the logical table names to the independent Airtable base. Never place a token in config.js, JavaScript, build output, or GitHub Pages.

The adapter uses an expiring administrator session in the X-QuickLog-Session header. The PHP server stores password hashes and sessions outside public_html. The original browser-only code gates are bypassed only after successful administrator sign-in. Team access is not enabled. Parent surveys display a setup notice until invitation-scoped access is implemented.

Dates are currently ISO strings in text fields. Numerical/checkbox/linked-record fields follow the reconstructed app schema. The original hidden formulas, reporting jobs, notification rules and Airtable-only settings were not supplied and are not duplicated here.

## Deployment

The root of main is published through GitHub Pages. Deploy server.php separately to Hostinger public_html. The server expects ../quicklog-private.php containing airtable_token, base_id, allowed_origin, and an enabled boolean. Keep this private configuration and the quicklog-data directory outside public_html and out of GitHub. Never upload the one-time administrator setup page to the public repository.
