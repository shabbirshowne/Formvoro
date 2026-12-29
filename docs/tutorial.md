# Your first Formvoro form

Build a workshop inquiry form, send yourself a test message and find it again. Each numbered marker matches the list below its screenshot. The examples come from a disposable WordPress installation with fictional submissions. Your IDs, dates and counts will differ.

[Create a form](#create-a-form) · [Fields](#edit-the-fields) · [Conditional questions](#ask-a-follow-up-question) · [Email](#configure-email) · [Inbox](#find-a-submission) · [Privacy](#protect-the-inbox) · [Backups](#back-up-or-transfer) · [Help](#get-help)

## Before you begin

Ask an administrator to [install Formvoro](installation.md). Work on a test page. Use a mailbox you control and avoid real personal data while learning.

- A **form** is the set of questions visitors see.
- A **submission** is one saved response.
- A **shortcode** is a small piece of text WordPress replaces with a form.
- A **notification** tells the team about a message. A **confirmation** acknowledges it to the visitor.

## Create a form

![Forms list with Add form, title, submission count, Copy and status marked](screenshots/forms.png)

1. Under **Formvoro → Forms**, choose **Add form**. Enter *Workshop inquiry*. Save a draft to keep it unavailable while editing.
2. Select its title to edit it. Hover over the row or focus it with the keyboard for more actions. **Duplicate** starts a separate draft. **Preview** opens the visual preview. **Trash** removes the form from normal use. Check where it is embedded first.
3. Select the count to see private submissions from this form. Trashed messages do not count.
4. After publishing, use **Copy**. The example has ID 4. Use the ID WordPress assigned on your site.
5. **Enabled** means the form can accept responses. Confirm **Disable** to pause it while keeping older messages. Check pages using it before disabling.

**Which editor should I use?** Open a named form from Forms to change only that form. The separate **Form builder** tab changes the main contact form used by an integrated website. The following screenshots use that shared field editor. Editing the main form does not change your separate workshop form.

## Edit the fields

![Field editor showing stable field ID, label, movement controls and the next field](screenshots/builder.png)

1. **Field ID** identifies an answer in code. Keep existing IDs stable. System fields have locked IDs.
2. **Label** is the visible question. A placeholder disappears when someone types. Put essential instructions in Description. Full width works well for long answers. Two half-width questions can share a row and stack on a small screen.
3. **Move up** and **Move down** reorder questions. Removing an extra question changes future forms, leaving past submissions in place.
4. Each field has its own settings. Name, email, message and consent stay required. Clear Required on Subject if visitors can leave it blank.

## Ask a follow-up question

Scroll to **Add field**. Set the field ID to `topic` and its label to *Topic*.

![Topic dropdown showing the type, choice list, default and required control](screenshots/choices.png)

1. Pick **Dropdown** for a single selection. Radio buttons show every single-choice option at once. Checkboxes allow several answers.
2. Enter **Workshop** and **Other** on separate lines. Use distinct labels.
3. Leave **No default choice** so visitors make a conscious selection. Changing a default affects what appears on the next form load. Clear any removed choice from defaults and dependent rules.
4. Check **Required** to prevent an empty answer.

Add another field below Topic. Choose Short text and use ID `workshop_name`.

![Follow-up question using Topic and its Workshop answer](screenshots/rules.png)

1. Name the field *Workshop name*. A character limit caps the answer length. A custom server error can explain how to correct invalid input. Browsers may display their own errors first.
2. In **Show this field when**, select Topic. If it is missing, move the dropdown earlier and ensure it has no condition of its own.
3. Choose **Workshop** as the selected answer. **Other** should hide the follow-up. Choosing **Always show** removes the dependency.
4. Select **Required** if the name must be supplied when visible. Test both branches on the page.

Use Paragraph for longer answers, Email for an address, URL for a link and Phone for a contact number. A Hidden field can hold a public campaign label. The server uses the saved value. Anyone can inspect it, so never enter credentials.

## Save and publish

![Add field, screen sizes, visual preview and Save form](screenshots/preview.png)

1. **Add field** appends a question. A form can contain up to 30 fields.
2. Choose Desktop, Tablet or Mobile to check layout.
3. The preview shows conditional questions with their rules. It cannot send mail. Check the actual page to test visibility and validation.
4. **Save form** updates the main schema. In a named form editor, use the WordPress Publish or Update control instead.

For the workshop form, copy its shortcode from Forms. Open **Pages → Add Page**, insert a **Shortcode** block, paste the copied text and publish the test page. Visit it signed out. If the raw shortcode appears, confirm the plugin is active and the block type is correct.

## Configure email

![Settings for recipient, administrator notifications, subject and message template](screenshots/email.png)

1. In **Settings**, replace the demonstration recipient with a mailbox you control.
2. Enable administrator notifications to request an email after saving. Turning this off still allows messages to be saved.
3. Try `[{form_name}] {subject}`. Braced words are replaced with actual values. Include the form name because the subject can be blank.
4. Add `{name}`, `{email}` and `{message}` to the body. Without the message placeholder, the email may omit the visitor's text. See [all template variables](email.md).

![Contact path, on-screen confirmation, button text and visitor mail settings](screenshots/confirmation.png)

1. **Contact page** sets the local path opened by the dashboard shortcut. It does not insert a form.
2. **On-screen confirmation** is the message shown after saving.
3. **Submit button** changes the button wording across forms. Try *Send inquiry*.
4. **Automatic confirmation** sends a separate email to the visitor. Turning it off does not disable team notifications.
5. Set an approved sender email and display name. The mail provider may override them.
6. Write the visitor confirmation, for example, “Hello {name}, we received your inquiry. Your reference is {submission_id}.” Save changes. **Send test email** checks mail handoff. It does not exercise the entire form.

**Try it now.** On the published page, select Other and confirm Workshop name is hidden. Switch to Workshop and leave its name empty to check validation. Complete the form with a controlled address, a harmless sample file if enabled, and consent. Submit once. Verify the on-screen response, saved message, team inbox and visitor inbox independently.

## Find a submission

![Dashboard cards, recent messages, export panel and inbox shortcut](screenshots/dashboard.png)

1. Review new, received today and saved counts. Check the notification recipient before investigating missing mail.
2. Open a recent subject directly.
3. Select dates, status and form. Choose CSV for a spreadsheet or JSON for software. **Download export** reads these dashboard filters. Protect the file as personal data.
4. **View all messages** opens the inbox. **Open contact page** follows the path in Settings.

![Inbox search, status, form, dates and message title](screenshots/inbox.png)

1. Search for the sender or the subject.
2. Narrow results by status.
3. Pick the form that received the message.
4. Set the start and end dates. You can also filter by category or starred items. Apply the filters. Clear them if a message seems missing.
5. Select the subject to read it. For bulk changes, first check only the intended rows, choose an action and apply it.

![Stored message, attachment, status, notes and notification controls](screenshots/message.png)

1. Read the saved message. Use the attachment link for a trusted file. Files stay in WordPress. They are not sent with the notification. One PDF, JPEG or PNG up to 1 MB is supported. Type checks cannot guarantee a file is harmless.
2. Set **New** for unread, **Read** for reviewed or **Replied** after responding through your mail app. **Resolved** closes a task. **Archived** keeps a record. Use **Spam** for unwanted submissions.
3. Add a category, star urgent items and write a private note. Press **Update**. A note is not emailed. Reply by email opens your mail application.
4. Review notification status before retrying. Retry can send another administrator email. It does not send another visitor confirmation.

Use Trash for removal and Restore to recover a message before Trash is emptied. Permanent deletion removes stored attachments with the message.

## Protect the inbox

![Retention switch, days, confirmation, blocklists and save button](screenshots/safety.png)

1. Leave automatic retention off to keep manual control.
2. Choose 30–3650 days only after reviewing your retention policy.
3. Confirm the change. Older messages can move to Trash on a scheduled run. Switching off retention does not restore earlier messages.
4. Block exact sender addresses, one per line.
5. Add specific phrases sparingly. Matching messages are rejected before saving, so a broad phrase can discard genuine inquiries.
6. Save and test with synthetic data. See [privacy requests and deletion](privacy.md).

## Back up or transfer

![Configuration download, import file, replacement consent and form import](screenshots/transfer.png)

1. Under **Tools**, download the current configuration first. It includes the notification address. Keep it private.
2. Choose a configuration JSON file up to 128 KB to replace the main fields and notification configuration.
3. Confirm replacement only after checking the file. **Import configuration** changes settings. It does not restore messages, files, blocklists or retention.
4. For one additional form, use **Forms → Export form**, then choose that JSON under **Import a form**.
5. **Import form as draft** creates a new disabled copy. Review, publish and use its new shortcode. Existing pages still use their old IDs.

## Read analytics

![Analytics time windows, failed notifications and explanatory notes](screenshots/analytics.png)

1. Today, this week and this month overlap. One message can appear in all three. Do not add the counts together.
2. Notification failures concern administrator mail handoff. A zero count does not establish inbox delivery.
3. Check the counting rules and site timezone before comparing results with a separate report.

## Get help

![Diagnostics, report download, Tutorial and private GitHub link](screenshots/diagnostics.png)

1. Open **Diagnostics** for versions, database, notification configuration and timezone.
2. Download and review the diagnostic report before sharing it. Do not send credentials, attachments or personal submissions.
3. **Tutorial** opens the local guide in Tools. **Support & feedback** opens the contact site. **Changelog** expands in place.
4. **GitHub (private)** requires repository access. If GitHub displays a missing page, check your account and invitation. The local guide works independently.

![Tools tutorial with expandable lessons](screenshots/tutorial.png)

1. Open **Tools → Formvoro tutorial**.
2. Select a question or use Tab and Enter to expand it. Press again to collapse it. Opening a lesson changes no settings.
3. The last lesson explains delivery checks. For more cases see [troubleshooting](troubleshooting.md).
