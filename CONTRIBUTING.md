# Development and pull requests

Contributions are welcome. By participating, preserve the existing MIT licence and third-party notices, and avoid submitting private client information.

1. Create a focused branch from current `main`.
2. Keep content/editor behaviour in shared services rather than patching individual starter pages.
3. Add targeted regression coverage for behaviour changes; run the checks relevant to the change.
4. Open a pull request using the repository template and describe the final behaviour and actual validation.
5. Review the diff, licensing and CI results before merging. Do not bypass a failing check to make a pull request appear green.

Never commit `data/`, `.env` files, accounts, keys, private hosting configuration, client exports or installer ZIPs. Published installer artifacts belong in GitHub releases. Keep dependency and inherited source notices intact.

GitHub repository rules can require pull requests and passing checks. Those settings are configured separately in GitHub and depend on the account plan. Do not require an external approving review for a sole-maintainer repository unless an independent reviewer is available; authors cannot approve their own pull requests.

Runtime secrets and deployment credentials belong in the hosting environment. No workflow in this repository should deploy to a client website without an explicit deployment decision.
