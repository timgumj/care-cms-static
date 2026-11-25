# Security

Report suspected vulnerabilities privately to the repository owner; do not publish client data or credentials in issues.

The application includes CSRF checks, role restrictions, safe uploads, bounded login attempts, signed draft previews, authenticator sign-in, encrypted recovery backups and private-directory guards. These require correct hosting configuration and ongoing maintenance. Two-factor sign-in is enabled by each user after setup; save recovery codes outside the website.

Use the latest patch release of a supported PHP branch. Run dependency audits regularly. GitHub tests cannot verify a customer's filesystem permissions, TLS configuration, document root, mail service or hosting patches.

Only the deployment's `public/` directory may be web-accessible. `app/` and `data/` must be outside the document root. Apache deny rules are a second layer; Nginx or another server needs equivalent configuration. Use HTTPS and appropriately restricted write permissions. Do not use permissions 777.

Back up client content, private settings, accounts and keys offsite. The AES-encrypted recovery download excludes vendor dependencies; keep the matching deployment package and a separate backup password. Rehearse restoration. A downloadable backup is not an automatic offsite backup service.

The source distribution checker excludes generated installation data and rejects known credential patterns. It is an additional check, not a comprehensive secret scanner. Workflow credentials are read-only; no hosting secrets are needed for CI. Never grant untrusted pull requests access to deployment credentials.
