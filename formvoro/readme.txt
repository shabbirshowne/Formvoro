=== Formvoro ===
Tags: contact form, forms, email, submissions
Tested up to: 7.2
Stable tag: 1.0.0-dev
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Create contact forms, manage private submissions, and receive email notifications.

== Description ==

Formvoro is a contact-form and submission manager for WordPress. Create additional forms using the form builder, publish them with a shortcode, and manage the messages received in your dashboard.

The development version includes configurable notification and confirmation emails, CSV and JSON exports, privacy tools, spam controls, and optional attachment support. It is not yet a public release; migration, security and compatibility testing remain in progress.

= Privacy and data =

Submissions, sender details and optional attachments are stored in the site's WordPress database. Attachments are not placed in the public media library. Notifications use the site's configured WordPress mail transport; its mail provider may process message contents. A short-lived, keyed hash derived from the sender's IP address and email is used for rate limiting. A second keyed hash is used to detect repeated messages. Administrators can configure automatic retention; it is disabled by default. Formvoro supports the WordPress personal-data export and erasure tools. Removing the plugin does not automatically remove its saved data.

= Requirements and limitations =

This development build uses MySQL/MariaDB advisory locks to prevent concurrent duplicate submissions. If locks or the cache needed for submission markers are unavailable, the form returns an error rather than reporting a false success. Further compatibility testing is required across database and object-cache configurations. The form requires JavaScript. Additional forms currently require name, email, subject, message and privacy consent fields. Attachments are limited to one PDF, PNG or JPEG file of up to 1 MB; no malware scanning is included. WordPress accepting an email does not guarantee delivery to an inbox.

== Installation ==

1. Install and activate the plugin through the WordPress Plugins screen on a test site.
2. Open Formvoro settings and verify the notification recipient and message settings.
3. Open Forms, add a form, configure its fields and publish it.
4. Copy the form's shortcode into a page and publish the page.
5. Submit a test message and check both the Submissions screen and the notification mailbox.

Existing sites using the earlier showne-contact folder require a backed-up, separately tested migration; do not activate both versions together. This development version is not yet suitable for a public release.

== Frequently Asked Questions ==

= Where are messages stored? =

Messages are stored as private WordPress posts with associated metadata and are visible to authorized administrators.

= Does the plugin send email directly? =

It passes notifications to WordPress mail. Delivery depends on the site's mail transport or SMTP configuration.

= What happens when I delete the plugin? =

Saved submissions and settings are retained. Use the WordPress privacy tools or the submission controls to remove data when appropriate.

== Changelog ==

= Unreleased =
* Development work on forms, submissions, notifications, privacy and compatibility testing.
