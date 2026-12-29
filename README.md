<img src="formvoro/assets/formvoro-logo-transparent.png" width="72" alt="Formvoro logo">

# Formvoro

**One inbox for all your WordPress forms.**

Formvoro stores messages in WordPress so you can still read a submission if its notification email fails. Build forms, review attachments, assign categories and track replies from your dashboard.

**Version** 1.0.0 · **Maintainer** [Shabbir Showne](https://shabbirshowne.com/) · [GPL-2.0-or-later](LICENSE)

## [Start here · Illustrated tutorial](docs/tutorial.md)

Follow a workshop inquiry from the first field to the saved submission. The guide includes 15 annotated screenshots, a conditional field example and separate checks for storage and mail.

[![Formvoro dashboard with numbered controls](docs/screenshots/dashboard.png)](docs/tutorial.md)

## First submission

1. [Build the plugin ZIP and install it](docs/installation.md) on a test site.
2. Open **Formvoro → Settings**. Choose the inbox that should receive notifications.
3. Open **Forms**, create a form, publish it and copy its shortcode into a Shortcode block.
4. Visit the page while signed out. Submit a test using a mailbox you control.
5. Check **Submissions** for the message and your mailbox for the notification. Check both separately.

## Documentation

| Task | Guide |
| --- | --- |
| Install, upgrade or roll back | [Installation](docs/installation.md) |
| Build a form, set defaults and control field visibility | [Form builder](formvoro/docs/user-guide.md) |
| Find messages, track replies, export data and read analytics | [Inbox and dashboard](docs/inbox.md) |
| Set up notifications, confirmations and templates | [Email](docs/email.md) |
| Back up settings, transfer forms and manage personal data | [Privacy and tools](docs/privacy.md) |
| Investigate a failed submission or missing email | [Troubleshooting](docs/troubleshooting.md) |
| Connect a custom front end or maintain the code | [Developer guide](formvoro/docs/developer-guide.md) |
| Test a change and prepare a release | [Contributing](CONTRIBUTING.md) · [Test guide](tests/README.md) |
| Review changes and future work | [Changelog](formvoro/CHANGELOG.md) · [Roadmap](docs/roadmap.md) |
| Report a security concern privately | [Security](SECURITY.md) |

## Repository layout

The installable code lives in [formvoro/](formvoro/). The repository also contains the packaging script, isolated WordPress tests and operating guides. Site themes, hosting configuration, production data and credentials are outside the product. The GitHub source archive includes development files. Use the packaging script for WordPress installation.

## Downloads

[Get the installation ZIP on GitHub](https://github.com/shabbirshowne/Formvoro/releases/latest) · [Check the WordPress.org directory for Formvoro](https://wordpress.org/plugins/search/formvoro/)

Formvoro 1.0.0 passed the WordPress.org automated scan and is awaiting manual review. [Download the submitted ZIP](https://github.com/shabbirshowne/Formvoro/releases/download/v1.0.0/formvoro-1.0.0-wporg.zip). It differs from the original release only in the Plugin URI header.
