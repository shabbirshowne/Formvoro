# Formvoro

**Development build. Not yet approved for public release.**

Formvoro is a WordPress contact-form and submission manager. It stores messages as private WordPress posts, uses WordPress mail for notifications, and provides a dashboard, a basic form builder, CSV/JSON exports, privacy tools and diagnostics. Email acceptance by WordPress does not confirm inbox delivery.

## Try it on a test site

1. Install and activate the development ZIP on an isolated WordPress site.
2. Under Formvoro settings, confirm the notification recipient and other settings.
3. Under Forms, create and publish an additional form; copy its shortcode into a page.
4. Submit a test message and check the submission and notification mailbox.

The form needs JavaScript. Additional forms currently require name, email, message and privacy consent. Subject can be made optional. Optional attachments are limited to one PDF, PNG or JPEG up to 1 MB; attachment malware scanning is not provided.

## Data and privacy

Messages, sender information and optional attachments are stored in the WordPress database. WordPress mail sends notification content through the site's configured mail transport. Rate limiting uses a short-lived keyed hash derived from the sender IP and email; duplicate detection uses another keyed hash. Retention is disabled by default. WordPress personal-data export and erasure integrations are provided. Deleting the plugin does not automatically delete its stored data.

## Compatibility and migration

The current candidate uses MySQL/MariaDB advisory locks and WordPress transients for duplicate protection; if either cannot be used, it returns an error rather than falsely confirming a submission. More database, persistent-cache, accessibility and security testing is required.

Do not activate the old `showne-contact` and new `formvoro` installations together. Existing sites need a backup and a tested migration, including the site's cache-safe loader and preservation of the configured recipient, messages and metadata. The `showne_message` post type and existing REST routes remain in use.

See [user guide](docs/user-guide.md), [developer guide](docs/developer-guide.md) and [security reporting](SECURITY.md).

## License

Copyright 2026 Shabbir Showne. GPL-2.0-or-later; see LICENSE.
