# Samora ERP · 钐合ERP

[简体中文](README.md) | English

Samora ERP is an independent development project (0.1.1-dev) targeting small and medium-sized trading and e-commerce businesses. It inherits the reviewed baseline of the upstream project but has its own application identity, future releases, and isolated settings and data. The independent GitHub repository is public.

- [v0.1.1-dev pre-release](https://github.com/damaomao8fox/Samora-ERP/releases/tag/v0.1.1-dev)
- [Windows x64 installer](https://github.com/damaomao8fox/Samora-ERP/releases/download/v0.1.1-dev/Samora-ERP-0.1.1-dev-Windows-x86_64-Setup.exe)
- Release source: verified revision identified by the release tag and source-manifest.json; uninstall the prior version with data retention before installing an upgrade. No GitHub login is required to download.

### Core-first configuration

Sales, purchasing, products, inventory, customers, suppliers, Chinese accounting and tax, permissions, reports and e-commerce remain accessible. Optional modules start disabled. Administrators manage them in Module Management; disabling them hides their entry points and blocks their dedicated routes without deleting historical records. Existing role restrictions continue to apply.

## Current capabilities

- Products, customers, suppliers, purchases, sales, expenses and inventory.
- Multiple warehouses, receipts, issues, transfers, stocktakes and source-linked returns.
- Standard registration, invited administrators, position-based menu, operation and warehouse/owner scope controls.
- Separate CNY accounting books, double-entry vouchers, independent review, posting, reversal, monthly closing, internal financial reports and VAT registers for small-scale and general taxpayers.
- Synthetic local interview and finance fixtures only; no real user records are included.

The Laravel 11 / PHP / Blade / Livewire / Bootstrap application uses SQLite for the Windows desktop and supports separately configured source deployments. Match dependencies to the committed lock files, make a new environment file and application key, and use a separate database. See [desktop Windows build sources](desktop/windows/README.md).

This is a demonstration and development foundation, not certified production accounting or tax software. Business-to-ledger automation, statutory reports, cash flow, tax filing and complete security auditing are not yet implemented.

## Regression testing

The module state, navigation, and route HTTP regression scripts use synthetic, isolated SQLite databases. Run them with SAMORA_TEST_PHP pointing at a dependency-matched PHP runtime and PYTHONDONTWRITEBYTECODE=1. The Windows production payload does not include PHPUnit. Legacy PHPUnit cases require Composer dev dependencies, migration of old class aliases, an explicitly isolated test database, and explicit optional-module opt-in where relevant. Never point tests at an installed ERP database.

## Upstream and license

Based on Samarium v1.0.0 (b194341), preserving the original MIT license, authorship and Git history. See [UPSTREAM.md](UPSTREAM.md). The old upstream version and any historical screenshots are not releases of Samora ERP.
