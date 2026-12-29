# Developer guide

## Source map

| Files | Responsibility |
| --- | --- |
| showne-contact.php | Bootstrap, message post type, main submission route, validation, concurrency and persistence |
| builder.php, builder-admin.php, builder-admin.js | Main schema, public configuration, field editor and preview |
| forms.php, forms.js, forms.css, forms-admin.js | Additional form records, shortcode, browser submit flow, form actions and clipboard |
| admin.php, admin.css | Navigation, inbox workflow, settings, analytics, diagnostics and About |
| notifications.php, attachments.php | Mail templates, sender settings, file validation and protected download |
| export.php, settings-transfer.php | Message exports and configuration transfer |
| privacy.php, retention.php | Personal data requests and scheduled cleanup |
| languages/formvoro.pot | Translation template for the formvoro text domain |

## Integrate a custom contact page

Use WordPress rest_url() to obtain the REST base. The following paths are relative to that base.

| Method | Route | Purpose |
| --- | --- | --- |
| GET | `showne-contact/v1/config` | Public main form fields, submit label and success message |
| POST | `showne-contact/v1/submit` | Main form |
| POST | `showne-contact/v1/forms/{id}/submit` | Published additional form |

Render the saved schema with associated labels. Treat remote text as text. Use field IDs as keys and leave the website honeypot empty. Match required and conditional fields to the server schema. For file uploads use FormData and let the browser set the multipart boundary. Use attachment as the file key, consent as "1" and repeated array entries for checkbox groups.

Example JSON for a default schema on a disposable site with mail captured

```json
{
  "name": "Example Visitor",
  "email": "visitor@example.invalid",
  "subject": "Workshop question",
  "message": "When does registration open?",
  "consent": true,
  "website": ""
}
```

Keep input on failure. Clear only after a successful response with saved equal to true. The email_sent and notification properties concern mail handoff. A stored submission can have a failed notification. Avoid automatically retrying an ambiguous network timeout.

## Storage and concurrency

The legacy showne_message post type, showne_contact_ options and REST namespace remain in use. Additional forms use formvoro_form posts with _formvoro_schema metadata. The formvoro_option_value filter receives the value, key and default. A host adapter may use it to resolve cached options. Keep site-specific loaders separate from the plugin.

The server validates input and spam rules, takes database advisory locks and checks transient markers. The rate key covers IP and email. The duplicate key covers form, email, subject and message. Different attachments alone do not distinguish duplicate submissions. Failed database writes trigger cleanup paths. Notifications run after storage. Test interruption and persistent-cache behavior on the target stack.

## Maintain the plugin

Keep capability and nonce checks for administrative writes and downloads. Public routes must validate input independently of JavaScript. Escape output at rendering time. Keep visible strings translatable. Regenerate the POT with WP-CLI after string changes. Review the diff for machine-local paths before commit.

Preserve the entry filename showne-contact.php. Never activate the legacy and replacement plugins together. Use the repository installation guide for migration and rollback.
