# VITA demonstration deployment

The intended demonstration address is `https://care-demo.zorawebdesign.com/`. Do not describe it as live until installation, HTTPS, restrictions and isolation have been verified there.

GitHub Pages is static hosting and cannot execute the PHP backend. Use it only for a public presentation that links to this PHP deployment. The full source repository remains private; individually invited employers can use the review guide without receiving production credentials.

The public demo must use fictional VITA content and a dedicated private data directory, separate from the installer, the portfolio website and all client installations. Visitors should be able to edit content and try the shared builder, while account management, integrations, secrets, exports, hosting settings and other administration remain server-restricted with an **Admin Only** explanation.

Prefer isolated visitor workspaces with expiry/reset over giving every visitor the same administrator account or letting their edits change another visitor's demonstration. Outgoing mail and live third-party integrations must remain disabled. Demo credentials and runtime data must not be committed.

The Zora demo should launch the same maintained demo implementation rather than maintain another outdated copy of the CMS. Changes to the Zora website are reviewed separately from Care CMS source changes; a source pull request does not deploy the portfolio website.
