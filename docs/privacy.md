# Privacy and tools

## What is stored

A submission creates a private WordPress post. The subject and message use the post title and body. Metadata holds sender details, form association, attachment data and workflow information. Database backups can contain all of these. Treat backups as confidential.

The optional file field accepts one PDF, PNG or JPEG up to 1 MB. The server checks the upload, size, extension and file contents. The file is stored in post metadata and downloaded through an administrator action. File checks do not provide antivirus scanning.

The mail transport may process submission contents. Rate limiting and duplicate checks use keyed hashes with short lifetimes. Hidden field defaults can be inspected by visitors. Never use them to carry passwords or authorization decisions.

## Retention and privacy requests

Retention is off by default. With a valid 30–3650 day setting, a scheduled job moves up to 100 eligible messages per run to Trash. The job depends on WordPress cron and an enabled Trash. Check the queue if you have a backlog.

WordPress personal data tools look up messages by email, including Trash. Export covers name, email, subject, body and date. Review attachments and notes separately. Erasure permanently deletes matching posts in batches. Review reported failures and consider separate copies in mailboxes, downloaded files and backups.

## Choose the correct export

| Operation | Contents | Effect of import |
| --- | --- | --- |
| Tools → Download configuration | Main form fields and notification settings, including the recipient | Replaces the relevant settings after confirmation |
| Forms → Export form | One additional form's title and field definitions | Creates a new disabled draft |
| Dashboard → Export messages | Filtered submission records in CSV or JSON | No inbox restore workflow |
| Diagnostics → Download diagnostic report | Environment and configuration status | Read-only report |

Configuration excludes submissions, attachments, blocklists and retention settings. Use JSON files up to 128 KB for the Tools imports. Keep a separate database backup. Do not commit exports, diagnostic reports or mailbox screenshots to version control.
