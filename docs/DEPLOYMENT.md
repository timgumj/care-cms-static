# Deployment

## Browser installer

[Download the latest hosting installer](https://github.com/timgumj/care-cms-static/releases/latest). Its [installation guide](../INSTALLATION.txt) explains the requirements, setup, backups and troubleshooting. The reusable installer ZIP contains no administrator credentials or client content. Release maintainers build it once after installing dependencies and running `npm run build:assets` and `npm run build:studio`:

```sh
php file-mode/bin/build-installer.php --output=care-cms-installer.zip
```

Before distributing a rebuilt ZIP, run `composer test` and `php tests/installer.php` after building the assets. The installer check verifies that the package contains the current category, field-validation and publishing code, then installs both clean and VITA sites and checks sign-in and the visual builder. GitHub Actions also runs this check after building the editor.
To test the exact ZIP you plan to distribute, set `CARE_INSTALLER_ZIP` to its absolute path before running `php tests/installer.php`.

In the hosting File Manager, upload and extract the ZIP into a new directory. Point the domain document root to its `public/` folder, enable HTTPS, and make `data/` writable by PHP. Keep `app/` and `data/` outside **every** publicly accessible document root. Remove the uploaded ZIP from the server after extraction.

Open the domain in a browser. The installer checks PHP and its extensions and creates a one-time code in `data/installation-code.txt`; retrieve this code using File Manager. Enter it along with the site name, administrator email and password, and choose a clean site or VITA. The code expires after 24 hours and is replaced after 10 wrong attempts; reload the page and read the new code. The installer refuses nonempty data folders and locks itself after installation. If installation is interrupted, do not overwrite existing data: inspect the private folder and server error log before retrying.

The supplied routing configuration targets Apache with rewrite support. Other servers require equivalent rules. The site starts with indexing discouraged; review site settings before launch. The AI editing API works only over HTTPS (except the local PHP development server).

Unmatched public page URLs use the site's 404 page and return HTTP 404. Static exports include `404.html` and an Apache `ErrorDocument` directive. For another static host, select `404.html` as its custom error document.

## Contact form email

The installer publishes a contact form on the clean starter's home page and on each VITA contact page. Open **Plugins → Contact forms** to see submissions, save the recipient address, and send a test email to check delivery.

The form uses the hosting provider's PHP mail service by default, with a sender based on the website domain. If the host requires authenticated SMTP or a specific sender, configure `CARE_ACCOUNT_MAILER_DSN` and `LOGIN_MAIL_FROM` privately in `app/file-mode/config.php`. Submissions are saved in the inbox even if the mail server rejects the notification.

## Preparing a website package

Install and test locally before packaging. Run `npm ci && npm run build:assets` to include the self-hosted visual editor in the hosting package. The demo is fictional and stays noindex. Replace it with a reviewed client frontend package separately.

```sh
php file-mode/bin/prepare-hosting.php --origin=https://example.com --output=/path/to/new-package --content=/path/to/private/data --theme=/path/to/client/theme --admin=owner@example.com --password-stdin --staging
```

The command reads a newly chosen administrator password from standard input. The generated package contains installation credentials and keys: never commit or publish it. `--retain-accounts` is an explicit option for a private migration rehearsal, not a source-distribution option.

The resulting layout is `app/`, `data/`, `public/`. Set the domain's document root to `public/`; verify the hosting instructions inside the package. Preserve remote `data/` and private configuration when updating code. Never replace client content with the demo. No GitHub workflow in this repository uploads anything to hosting.

GitHub Actions verifies new installation packaging in temporary storage. It does not yet implement a signed remote update channel, automatic rollout, customer subscriptions or production rollback orchestration. Those require separate design and tests.

The installer includes the bundled Events and Announcements plugins and offers optional activation checkboxes. Keep both off for a basic content website, or activate them later under Plugins. Application updates must include the `app/plugins/` directory and preserve the installation’s `data/` and uploaded media. See [Plugins](PLUGINS.md).
