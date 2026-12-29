# Email delivery

**Administrator notification** alerts your team. In Settings, enable notifications, enter a recipient and save. The fallback recipient is the WordPress administrator email. Reply-To uses the visitor's address.

**Automatic confirmation** acknowledges receipt to the visitor. Enable it separately. Choose an authorized sender address and optional display name. The host or mail plugin may replace them. Leave the name blank to use the configured mailer name.

## Example templates

Administrator subject

```text
[{form_name}] Submission #{submission_id} — {subject}
```

Visitor confirmation

```text
Hello {name},

We received your message on {submission_date}.
Your reference is #{submission_id}. We'll get back to you soon.

{website_name}
```

Available values include `{name}`, `{email}`, `{subject}`, `{message}`, `{submission_id}`, `{submission_date}`, `{form_name}`, `{website_name}` and `{website_url}`. An optional subject may be empty. Avoid echoing confidential message text in confirmations.

## Verify delivery

Send a test from Settings, then submit a real form with controlled test addresses. Check both mailboxes, From, Reply-To and spam folders. WordPress accepting mail does not guarantee delivery. Attachments stay in the dashboard. Retrying an administrator notification is separate from responding to the visitor.
