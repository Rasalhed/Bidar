# Working on Bidar

Use GitHub as the shared source of truth for Codex and Claude. Start from the latest `main`, keep changes focused, and preserve other contributors' work. If `main` moves, reconcile the changes before publishing. Never force push.

For routine updates, run the focused local checks relevant to the change. Publish authorized changes through GitHub. A push to `main` triggers the existing CI workflow, which tests the revision and automatically releases it to Krystal on success. Let GitHub run the full suite once. Check the result in GitHub Actions and report failures there. Keep the deployment guards and rollback workflow intact.

Skip routine cPanel, SSH and live-site inspections. Investigate the live site only when the owner requests it. Never put keys, server configuration, private garden files or member records in Git, test fixtures or CI logs. Use synthetic fixtures and private local data for import trials.
