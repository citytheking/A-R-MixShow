# Credential rotation plan

Credentials are still embedded in application and legacy files. No credentials
have been rotated, revoked, or migrated to environment variables by these
repository changes. Treat the existing database and Mailgun credentials as
compromised; avoid committing or distributing the current files or their history.

Coordinate the following with the database administrator, Mailgun account owner,
and deployment operator:

1. Inventory all deployed database and Mailgun consumers, including legacy
   routes, scheduled jobs and other applications sharing the credentials.
   Restrict direct access to unused legacy code where possible.
2. Create new least-privilege database credentials and a separate Mailgun API
   key. Store them in the hosting platform's secret manager, not in the web
   root, a committed file, shell history, logs, or this document.
3. Migrate **every active consumer** to read the new secrets from the running
   PHP SAPI's environment or an equivalent protected configuration source.
   Avoid a hardcoded fallback. This application does not currently have a
   centralized secret loader; setting environment variables alone changes
   nothing. Verify FPM pool environment filtering and permissions.
4. Deploy and test database reads/writes, authentication, admin flows and mail
   in staging, then deploy production using a coordinated cutover. Monitor logs
   without logging secrets; retain a time-limited rollback plan.
5. Revoke the old database credentials and Mailgun keys at their providers,
   verify they no longer work, and audit account activity. Rotate any other
   discovered secrets and coordinate remediation of backups and source history.

Rewriting repository history does not revoke a credential or remove copies
already distributed. Provider access is required for actual rotation.