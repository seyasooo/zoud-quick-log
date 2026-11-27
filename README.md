# Zoud Quick Log — Independent

Independent frontend derived from the source supplied by the project owner.

## Current status

Frontend preparation only. Database connection, server-side authentication, authorization, workflow automation, and end-to-end validation remain unfinished. Do not enter real operational data until those are completed.

- index.html: main Quick Log
- session-log.html: Session Log
- family-feedback.html: parent survey
- config.js: public HTTPS API endpoint only
- connection.js: fails closed when no endpoint is configured

No original Airtable token, base IDs, default manager credential, or operational records are included.

## Required backend

GitHub Pages hosts static files only. A separate authenticated backend must keep the NEW Airtable token server-side and map the logical table names to the independent Airtable base. Never place a token in config.js, JavaScript, build output, or GitHub Pages.

The adapter expects a credentialed HTTPS endpoint that supports the app's Airtable-shaped GET/POST/PATCH/DELETE requests and JSON responses. It must enforce authenticated user permissions server-side; the legacy UI code gates alone are not authorization. Parent-survey access must be scoped to the specific invitation, not the entire database.

Dates are currently ISO strings in text fields. Numerical/checkbox/linked-record fields follow the reconstructed app schema. The original hidden formulas, reporting jobs, notification rules and Airtable-only settings were not supplied and are not duplicated here.

## Deployment

Publish the root of main through GitHub Pages after reviewing the sanitized files. An unconfigured site displays a setup notice and performs no database requests.
