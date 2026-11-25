# Deployment

Install and test locally before packaging. Run `npm ci && npm run build:assets` to include the self-hosted visual editor in the hosting package. The demo is fictional and stays noindex. Replace it with a reviewed client frontend package separately.

```sh
php file-mode/bin/prepare-hosting.php --origin=https://example.com --output=/path/to/new-package --content=/path/to/private/data --theme=/path/to/client/theme --admin=owner@example.com --password-stdin --staging
```

The command reads a newly chosen administrator password from standard input. The generated package contains installation credentials and keys: never commit or publish it. `--retain-accounts` is an explicit option for a private migration rehearsal, not a source-distribution option.

The resulting layout is `app/`, `data/`, `public/`. Set the domain's document root to `public/`; verify the hosting instructions inside the package. Preserve remote `data/` and private configuration when updating code. Never replace client content with the demo. No GitHub workflow in this repository uploads anything to hosting.

GitHub Actions verifies new installation packaging in temporary storage. It does not yet implement a signed remote update channel, automatic rollout, customer subscriptions or production rollback orchestration. Those require separate design and tests.
