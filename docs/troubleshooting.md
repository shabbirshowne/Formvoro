# Troubleshooting

| Symptom | What to check |
| --- | --- |
| Form unavailable | Check the shortcode ID, publication status and saved field configuration. Enabling a draft requires a valid schema. |
| Submit button does nothing | Check JavaScript, browser errors and whether REST requests reach WordPress. Test without a page cache on staging. |
| Required field rejected | Verify consent, allowed choices and visibility conditions. A field default must still exist in the saved options. |
| File rejected | Check the permitted type and size, PHP upload settings, temporary storage and Fileinfo. Try a newly created small PNG. |
| Message stored but email missing | Check Settings, notification history, spam folder and the host mail logs. Retry only after checking the existing submission. |
| Repeat request rejected | Check Submissions first. A rate limit lasts one minute and the duplicate marker lasts ten minutes. |
| Submission unavailable | Check database connectivity, advisory locks, transient writes and object cache consistency. Verify the inbox before resubmitting. |
| Empty inbox | Clear date, category, status, form and starred filters. Inspect Trash and confirm you have administrator access. |
| Old fields after migration | Verify the active plugin path, any must-use loader, the REST configuration response and cache invalidation. |
| Imported form missing on the page | Find the new draft under Forms, review and publish it, then use its new shortcode. |

For a reproducible report, include plugin, WordPress and PHP versions, exact steps and a synthetic example. Remove personal information. Follow the [private disclosure process](../SECURITY.md) for security concerns.
