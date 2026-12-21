# ILL System — WordPress Plugin

**Version:** 3.20.3  
**Author:** SENYLRC Systems Department  
**Source:** https://github.com/SENYLRC/SEAL-4 (successor to [SEAL-3](https://github.com/SENYLRC/SEAL-3))  

---

## Overview

This plugin converts the standalone SEAL (Southeastern Access to Libraries) PHP codebase into a **secure, fully integrated WordPress plugin**. Every page is now served through WordPress's routing system, theme, authentication, and escaping APIs.

---

## Screenshots

Made with test data for a made-up "Town Library Council". The full tour, with what every button does, is in
**[docs/USER-GUIDE.md](docs/USER-GUIDE.md)**. Setting up the request page's matching rules is explained step by step in
**[docs/ORG-RULES-WALKTHROUGH.md](docs/ORG-RULES-WALKTHROUGH.md)**.

### Requesting an item

The request page lists every library that holds the item and can lend it, worked out from the catalog holdings and the
Org Rules. Libraries that can't be asked right now are listed with the reason:

![The request form](docs/screenshots/request-form.png)

Administrators can add `&ill_debug=1` to see how every holding was matched to a library, and why it was offered,
greyed out or hidden:

![How each holding was handled](docs/screenshots/request-holdings-check.png)

### Managing requests

**Requests Sent** (what your library borrowed) and **Requests Received** (what others asked you to lend), with the
next step for each request as a button:

![Requests Sent](docs/screenshots/requests-sent.png)

![Requests Received](docs/screenshots/requests-received.png)

The lender's answer, from the email link or the Yes / No buttons:

![Respond to a request](docs/screenshots/respond-to-request.png)

ILL administrators see and search every request in the consortium, and can resend or delete one:

![All Requests](docs/screenshots/all-requests.png)

### Statistics

![Borrowing statistics for one library](docs/screenshots/library-statistics.png)

![Statistics for the whole consortium](docs/screenshots/system-statistics.png)

### Library management

![Manage Libraries](docs/screenshots/manage-libraries.png)

![Library Profile](docs/screenshots/library-profile.png)

**Directory of participating libraries** (public page; phone numbers and ILL emails only for signed-in staff):

![Directory of participating libraries](docs/screenshots/ill-directory.png)

### Settings

**Org Rules**: library systems, couriers and how catalog holdings are matched to libraries:

![Org Rules: systems and couriers](docs/screenshots/org-rules-systems.png)

![Org Rules: catalogs and matching rules](docs/screenshots/org-rules-matching.png)

**Settings → Database**: after Save, the screen says whether the plugin can reach the ILL database…

![Database settings, connected](docs/screenshots/database-settings.png)

…and if not, why (MySQL's own message, a password that can't be decrypted, a missing certificate file):

![Database settings, connection error](docs/screenshots/database-connection-error.png)

**Database check**: compares the server and the ILL database with what this version needs, with the SQL for each fix:

![Database check](docs/screenshots/database-check.png)

---

## Installation

1. Upload the `seal-ill-system/` folder to `/wp-content/plugins/`.
2. Activate the plugin in **Plugins → Installed Plugins**.
3. Go to the **ILL → Settings** menu (labeled with your configured System Name) and configure your database connection.
4. Visit **Settings → Permalinks** and click **Save** to flush rewrite rules.
5. The SEAL routes are now live (see `/seal-ill/pages-routes` in the admin).

---

## Configuration

All settings live in the **ILL → Settings** menu. Nothing is stored in flat `.inc` files.

| Setting | Description | Default |
|---------|-------------|---------|
| DB Host | MySQL host | `localhost` |
| DB User | Database username | — |
| DB Password | Stored encrypted (libsodium secretbox, or AES-256-GCM, keyed from the WordPress secret keys) | — |
| DB Name | Database name | — |
| Stats Table | ILL stats table | `STATS` |
| Library Table | Library profile table | `Library-Data` |
| ILLiad Mapping | ILLiad address mapping table | `ILLIAD-ADD-MAPPING` |
| Z39.50 Gateway URL | Base URL for catalog search service | `https://catalog.library.org/service-proxy/` |
| Admin Email | Alert address for DB/API failures | — |
| From Address | Outbound email `From:` | `donotreply@library.org` |
| From Name | Outbound email `From:` name | *(System Short Name)* |

---

## User Roles

The plugin creates three custom WordPress roles on activation:

| Role | Display Name | Description |
|------|-------------|-------------|
| `libstaff` | Library Staff | Submit/manage own ILL requests, respond as lender |
| `libsys` | Library System Staff | All libstaff capabilities + system-wide views + edit libraries in own system |
| `illadmin` | ILL Administrator | Every ILL Admin page and user-account management, without WordPress site administration |

Administrators inherit all capabilities automatically. The user who activates the plugin is also given the ILL
Administrator role (as an extra role; they stay an Administrator).

---

## URL Routes

The plugin registers these virtual WordPress URLs:

| URL | Access | Description |
|-----|--------|-------------|
| `/request` | libstaff+ | Submit an ILL request |
| `/respond` | libstaff+ | Lender fill/no-fill response |
| `/status` | libstaff+ | Mark item received/returned |
| `/status-confirmation` | libstaff+ | Status action confirmation |
| `/renew` | libstaff+ | Renewal requests |
| `/requesthistory` | libstaff+ | Own request history |
| `/lender-history` | libstaff+ | Lender history |
| `/illdir` | libstaff+ | ILL directory |
| `/illuser` | libstaff+ | ILL user lookup |
| `/libprofile` | libstaff+ | Library profile |
| `/libstats` | libstaff+ | Borrower stats |
| `/liblenderstat` | libstaff+ | Lender stats |
| `/libstaffaccounts` | libstaff+ | Staff account list |
| `/bulkaction` | libstaff+ | Bulk status actions |
| `/allrequests-ls` | libsys+ | All requests (system scope) |
| `/adminlib-ls` | libsys+ | Library editor (system scope) |
| `/stats-ls` | libsys+ | Stats (system scope) |
| `/allrequests` | admin | All system requests |
| `/adminlib` | admin | Library directory admin |
| `/adminlib-accounts` | admin | User account admin |
| `/stats` | admin | System-wide statistics |
| `/systemstats` | admin | System statistics |
| `/export` | admin | CSV export |
| `/email-harvest` | admin | Staff email export |

---

## Security Improvements Over Original

| Area | Original | This Plugin |
|------|----------|-------------|
| **Authentication** | Custom `die()` checks; required `wp-load.php` manually | WP `current_user_can()` + `SEAL_Roles::require_cap()` |
| **CSRF** | No CSRF protection | `wp_nonce_field()` on every form, verified on POST |
| **DB Credentials** | Flat `/var/www/seal_wp_script/seal_db.inc` file on disk | Stored encrypted in `wp_options` |
| **DB Queries** | `mysqli_real_escape_string()` concatenation | `SEAL_DB::query()` with parameterised `%s/%d/%t` |
| **HTTP Calls** | `shell_exec("curl ...")` | `wp_remote_get()` with SSL verify enabled |
| **Output** | Mixed `echo` with unescaped vars | All output via `esc_html()` / `esc_attr()` / `wp_kses_post()` |
| **ILLiad API** | `curl_exec()` with hardcoded `define()` inside script | `wp_remote_post()` with key from `wp_options` |
| **Email** | `mail()` with manual header injection | `wp_mail()` with WordPress's sanitized headers |
| **Routing** | Direct PHP file access (bypasses WP auth) | WordPress rewrite rules → `template_redirect` |
| **Hardcoded paths** | `/var/www/wpSEAL/wp-load.php`, `/var/www/seal_wp_script/` | All via `SEAL_ILL_PLUGIN_DIR` constant |
| **Error disclosure** | DB errors echoed to page | Errors logged; generic message shown to user |

---

## File Structure

```
seal-ill-system/
├── seal-ill-system.php          # Plugin bootstrap & hooks
├── admin/
│   └── class-seal-admin.php     # WP admin menu, settings pages
├── assets/
│   └── seal-style.css           # Frontend CSS
└── includes/
    ├── class-seal-db.php         # DB connection singleton + parameterised query helper
    ├── class-seal-roles.php      # Role creation & capability checks
    ├── class-seal-functions.php  # Shared utility functions
    ├── class-seal-router.php     # URL routing via WP rewrite rules
    ├── class-seal-shortcodes.php # [seal_ill] shortcode support
    └── pages/
        ├── class-seal-page-base.php           # Abstract base page
        ├── class-seal-page-request.php        # ILL request form (full implementation)
        ├── class-seal-page-respond.php        # Lender response (full implementation)
        ├── class-seal-page-status.php         # Status actions
        ├── class-seal-page-status-confirmation.php
        ├── class-seal-page-renew.php          # Renewals
        ├── class-seal-page-requesthistory.php # Borrower history
        ├── class-seal-page-allrequests.php    # Admin: all requests
        ├── class-seal-page-allrequests-ls.php # LibSys: system requests
        ├── class-seal-page-bulkaction.php     # Bulk actions
        ├── class-seal-page-lenderhistory.php  # Lender history
        ├── class-seal-page-adminlib.php       # Admin: library directory
        ├── class-seal-page-adminlib-ls.php    # LibSys: library editor
        ├── class-seal-page-adminaccounts.php  # Admin: user accounts
        ├── class-seal-page-libprofile.php     # Library profile
        ├── class-seal-page-libstaffaccounts.php
        ├── class-seal-page-libstats.php
        ├── class-seal-page-liblenderstat.php
        ├── class-seal-page-illdir.php
        ├── class-seal-page-illuser.php
        ├── class-seal-page-sealstats.php
        ├── class-seal-page-sealstats-ls.php
        ├── class-seal-page-systemstats.php
        ├── class-seal-page-export.php
        └── class-seal-page-email-harvest.php
```

---

## Built-in modules (replace the old separate plugins)

What used to be separate plugins in SEAL-3's `Word_Press_Plugins/` folder is now built in, under **ILL → Modules**
(user fields, login redirect, terms of service, catalog search, user export, dashboard, user approval, last login,
public book requests)
and **ILL → Security** (login screen, login URL, login protection, password rules, two-factor, file monitor).
**Deactivate and delete the old plugins** (`senylrc-custom-user-fields`, `senylrc-login-redirect`, `senylrc-tos`,
`senylrc-seal-search`, `ill_mkws`, `senylrc-export-users`, `senylrc_dashboard_tweak`) so the same hooks don't run twice.

## Scheduled jobs (cron)

The cron scripts are separate from the plugin: see `cron/scripts/README.md`. Copy them to the server's scripts folder
(`/var/www/<code>_script`), not into the plugin folder, and set up the crontab from **ILL → Cron Jobs**. Your
organization's addresses and links go in `cron_local.php` (copy `cron_local.php.example`); database logins in `ill_db.inc`.
Neither file belongs in version control.

## Deploying changes

`deploy/rsync-to-node.sh` copies changed files from this folder to a server: the plugin into one folder and the cron
scripts into another (set both, and the SSH login, in `deploy/deploy.conf`; copy `deploy/deploy.conf.example`). It does
a **dry run** unless given `--go`, copies new and changed files only, **never deletes** on the server, leaves out notes,
docs and tests, and sets folders 755 / files 644.
Bump `SEAL_ILL_VERSION` in `seal-ill-system.php` whenever CSS or JavaScript changes; it is the `?ver=` cache-buster.

---

## License

Apache License 2.0 (see `LICENSE`) — Copyright © Southeastern New York Library Resources Council.
Bundled third-party code keeps its own license; see `NOTICE`.


## Homepage Search Block

The raw PHP/HTML catalog search block from the original home page is now built
by the plugin. Delete that block and put this shortcode in its place:

```
[ill_search]
```

Everything in it comes from **ILL → Search & Catalog**: the search results
page, Advanced Search and Help links, the categories.js URL, and the category
dropdown (one `value|Label` per line; start a line with `*` to pre-select it).
The `aria-label` on the search box uses the configured System Name
("Search {System Name} Union Catalog").


## Public Book Requests ("Request a Book")

A form that anyone can use **without logging in** to ask for a book. Turn on **Public Book Requests** under
**ILL → Modules** (off by default), then put this shortcode on any WordPress page:

```
[ill_book_request]
```

The visitor enters the book title, an email address and/or phone number (at least one), their library card number,
and picks the library to collect the book from. An optional note to the library (up to 256 characters) goes in
the email too. The pickup list holds every participating library (`participant` = 1) that
has an ILL email address, **is not suspended** (it reappears when the suspension ends), **and belongs to a library
system that has opted in**, grouped by library system.

Choose the systems under **ILL → Public Requests**: one checkbox per library system (from Org Rules → Library Systems,
plus any other system code found on a participating library), each showing which of its libraries the form would
offer; suspended libraries are listed greyed out with their end date. **No system is checked at first**, so the form offers no libraries until you opt one in. Libraries with no
system code can't be offered. Changes are recorded in Change History. The request is **emailed to that library's ILL email address**
(with Reply-To set to the patron's email when given); nothing is stored. Email test mode (ILL → Contacts & Email)
applies as for every other plugin email.

Spam guards (no CAPTCHA needed, and they work on cached pages): a hidden honeypot field, a signed "form shown at"
time that refuses submissions made within 3 seconds, and at most 5 requests an hour from one address (the address
comes from the same setting as Login Protection's IP header). With the module off, the shortcode shows nothing.


## Security suite (v3.3.0)

**ILL → Security** adds: branded login screen, custom login URL, login lockout + 404 detection + IP lists, password rules (pwned/strong/force-reset), two-factor authentication, and file change detection. Everything is off until enabled on its tab.

**Two-factor** (since 3.5.0): each person picks their own methods on My Profile, in any mix: **security keys** (YubiKey and other FIDO2 keys,
touch only), **passkeys** (Windows Hello, Touch ID, Android), or **authenticator-app** codes, plus 10 one-time backup codes. Keys are
checked by `includes/class-seal-webauthn.php` with the bundled library `includes/lib/WebAuthn/` (lbuchs/webauthn v2.2.0, MIT; needs
PHP's OpenSSL extension) and are tied to the site's host name: keys registered on a test site don't work on the live one.

Emergency off switches for `wp-config.php`:

```php
define( 'ILL_DISABLE_LOGIN_URL', true );  // custom login URL off (old name SEAL_DISABLE_LOGIN_URL still works)
define( 'ILL_DISABLE_SECURITY',  true );  // all security modules off (old name SEAL_DISABLE_SECURITY still works)
```

Third-party: `assets/js/qrcode.js` is qrcode-generator 1.4.4 (MIT, Kazuhiko Arase).
