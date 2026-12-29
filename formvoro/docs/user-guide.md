# Formvoro user guide (development)

## Create a form

Open **Formvoro → Forms**, add a form, configure its fields and publish it. Copy the displayed shortcode to a WordPress page. Name, email, message and privacy consent are required; the subject field can be made optional. Existing forms keep their current subject setting. Additional fields can be reordered and some choice fields can control whether a later field is shown. Choose full or half width for each field; half-width fields stack when the form is narrow. The builder's visual preview can be switched between desktop, tablet and mobile widths; its controls do not send a message. Conditional fields are displayed with their rules in that preview.

For a custom text or choice field, you can optionally set a server validation message of up to 200 characters. The server returns it if that field fails validation. Browsers may show their own built-in validation message before the form reaches the server. Core contact fields and attachments use their existing validation messages.

The name, email, subject and message fields can each include a short description. The description is associated with its field for assistive technology; existing required fields and their validation limits remain unchanged.

Under **Settings → Submit button**, you can change the button label for the contact form and additional forms. Existing installations keep the “Send message” label until it is changed.

Dropdown and radio fields can optionally have one default choice; checkbox groups can have multiple defaults. Defaults must match available choices. Conditional fields react to dropdown and radio defaults when the form first opens. If an option used as a default is removed, remove that default before saving the form.

Hidden fields hold a fixed public value from the form configuration, useful for a simple label such as a campaign identifier. Visitors can inspect this value, so do not put secrets or credentials in it. The server ignores submitted changes and uses the saved value; hidden fields cannot be required or conditional.

## Notifications and submissions

Under **Settings**, verify the administrator notification address and choose whether to send an automatic sender confirmation. WordPress mail acceptance is not proof of delivery. Test the actual mailbox on the target site.

For automatic confirmations, the optional sender email and sender name can be set separately. Use an email address authorized by your mail provider; the mail plugin or server may override either value. Leaving the name blank keeps the existing mail configuration's display name. Existing settings imports without a sender name leave the current name unchanged.

Open **Submissions** to inspect received messages. Dashboard export supports CSV and JSON filters. Attachment downloads are restricted to authorized administrators.

The Forms list shows each additional form's ID, status, shortcode, last-modified date and number of private submissions. Select a submission count to open the matching inbox filter. Messages in WordPress Trash are not included in that count.

Use **Enable** or **Disable** in a form's row to change whether it accepts submissions. You will be asked to confirm; disabling a form preserves its existing messages. A form must have a valid saved configuration before it can be enabled.

Use **Export form** in an additional form's row to download its name and field configuration as JSON. To reuse it, select **Tools → Import a form**. The import creates a new disabled draft and leaves existing forms, messages and settings unchanged. The form export does not contain submissions or attachments.

## Privacy and retention

Formvoro keeps message contents and optional attachments in the site's database. Optional retention moves older submissions to WordPress Trash; it is off by default. WordPress's personal-data tools can export or erase submissions by email address. Confirm your privacy policy and data-retention obligations for your own site.

## Troubleshooting

The form requires JavaScript. If a message cannot be saved, it reports an error and retains entered text where possible. The development build also requires working database advisory locks and transients. Check the site's database, object cache and mail configuration, and use the direct email fallback provided by your site.
