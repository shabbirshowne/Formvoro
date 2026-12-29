# Installation and upgrades

Use a disposable WordPress site first. The site needs JavaScript, accessible WordPress REST routes, working transients and MySQL or MariaDB advisory locks. Enable PHP Fileinfo for attachments. Configure the site's mail transport for notifications. The development site used WordPress 7.2 and PHP 8.3. This is a test reference, not a minimum version guarantee.

## Build and install

From the repository root with Python 3 installed, run

```sh
python3 scripts/package-formvoro.py formvoro-1.0.0.zip
unzip -t formvoro-1.0.0.zip
```

The script requires a new output filename. It packages the plugin under a single formvoro directory and excludes the unused background icon. In WordPress, choose **Plugins → Add Plugin → Upload Plugin**, select the ZIP, install and activate. Open **Formvoro → Diagnostics** to check the environment.

The main contact form is for an existing front end using the REST API. On a new site use **Forms** and publish a separate form. For example, if WordPress assigns ID 42, add `[formvoro id="42"]` to a Shortcode block. Always use the actual ID shown by your site. Verify your privacy policy link before collecting messages.

## Upgrade and rollback

1. Back up the entire database, plugin files and activation state outside the web root. Verify the backup can be restored. Tools exports do not cover the whole database.
2. Rehearse on a private clone with outgoing mail captured. Compare form IDs, message counts, attachment downloads, settings and recipients before and after.
3. For a legacy installation, review any custom must-use loader and object cache. Pause new submissions during the switch and let active requests finish. Deactivate the old showne-contact plugin before activating Formvoro. Never enable both paths together. Keep legacy storage keys intact.
4. Verify a fresh web request loads the correct version. Test the actual contact page, inbox and email before resuming traffic.
5. On failure, stop new submissions, deactivate the replacement, restore the previous code and loader, reactivate the prior plugin and verify the same records. Reconcile new messages before any database restoration.

Removing the plugin leaves saved records in WordPress. Plan deletion separately.
