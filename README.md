# EU Compliance for WooCommerce — validation test (2026-12-22)

Research: `~/workspace/research_notes/elengedhetetlen-20261222/report.md`

## What this is
A validation test, not a full launch. Free wp.org plugin (withdrawal button,
legal-guarantee badge, Omnibus 30-day lowest price, GPSR fields) + priced
Pro waitlist landing (€59/year: PPWR DoC/dossier generator, EPR export,
evidence log, agency licence). Pro is built ONLY if the gate passes.

## Validation gate (from the report)
- ≥5 payment-intent signals (waitlist signups at the shown €59/year price)
  within 3 weeks of inbound exposure → build Pro.
- <5 signals in 3 weeks, or <200 free installs + 0 Pro sales in 90 days → stop.

## State 2026-12-22
- `plugin/` free plugin v1.0.0, slug/text domain `eu-compliance-for-woocommerce`.
  Guideline 5 clean: no locked code, no licence checks, no
  load_plugin_textdomain; one short Pro mention + waitlist link in settings.
- `dist/eu-compliance-for-woocommerce.zip` (15,311 bytes) built and verified
  by unzip + grep.
- Tests: `php tests/run-tests.php` 41/41; `php tests/audit-free-package.php` PASS.
- `site/` landing page ready (index.html, llms.txt, robots.txt, sitemap.xml).
  Waitlist capture = prefilled mailto to mukedlii.project@gmail.com (no free
  form endpoint without an account; signups land in that mailbox, subject
  "Pro waitlist — EU Compliance for WooCommerce (€59/year)").
- NOT deployed yet: the Vercel connector here only sees the autovadasz1 team
  (wrong account). Deploy `site/` as project `eu-compliance-woo` on the
  personal lovi5 team via the cloud browser (mukedlii.project@gmail.com),
  deployment protection off, then verify
  https://eu-compliance-woo.vercel.app/ is public — the plugin's waitlist
  link already points there, so deploy BEFORE wp.org submission (or update
  the link in plugin/includes/class-eucw-admin.php + readme if the URL differs).
- NOT submitted to wordpress.org (main chat + Mark). Contributors: mukedlii.
  Screenshots/banner/icon still needed for SVN assets after approval
  (readme lists 3 screenshots).
