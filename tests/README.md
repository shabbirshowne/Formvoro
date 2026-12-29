# Release checks

Use an isolated WordPress installation, a disposable database, a separate cache namespace and a mail sink. Several scripts write or delete data. Never run them against a live site. Some older tests assume the legacy plugin folder or a specific PHP setup. Inspect the prerequisites before choosing a script.

## Static checks from the repository root

```sh
find formvoro tests -name '*.php' -exec php -l {} \;
for file in formvoro/*.js; do node --check "$file" || exit 1; done
python3 scripts/package-formvoro.py formvoro-check.zip
unzip -t formvoro-check.zip
```

## Isolated WordPress tests

Create a fresh WordPress root matching /tmp/formvoro-dash.XXXXXXXX using mktemp. Use a unique database prefix, record that prefix in stage-prefix.txt in the test root and create a disposable administrator named formvoro_test. Install the packaged plugin under formvoro. Install and activate Plugin Check. Set STAGE to this isolated WordPress root. Keep the repository outside the web root.

```sh
wp --path="$STAGE" plugin check formvoro
wp --path="$STAGE" eval-file tests/formvoro-inbox-stage.php
wp --path="$STAGE" eval-file tests/formvoro-optional-subject-stage.php
FORMVORO_TEST_PLUGIN_DIR=formvoro wp --path="$STAGE" eval-file tests/formvoro-message-sender-stage.php
```

Use fresh fixtures for each scenario. Check output as well as exit status. For the export permissions test ensure the allowed synthetic row appears and the denied row does not. Run spam fallback tests with the indicated multibyte functions unavailable. The bootstrap barrier is a test-only must-use fixture for concurrent workers. Never bundle it in a release.

## Browser and upgrade checklist

- Submit with and without a file from a signed-out browser. Verify the stored text, downloaded bytes and captured mail headers. Check rejected types and oversized files.
- Verify unauthorized users cannot import forms, see submissions or download attachments.
- Test draft preview, conditional fields, disabling, duplication, JSON transfer, inbox filters, notes, CSV and JSON exports.
- Check desktop, tablet, mobile and keyboard navigation.
- Compare synthetic records before and after migration. Test concurrent submissions, database failures, object-cache restarts and rollback. Remove only disposable fixtures.
