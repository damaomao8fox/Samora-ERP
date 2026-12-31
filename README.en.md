# Samora ERP · 钐合ERP

[简体中文](README.md) | English

Samora ERP is an independent development project targeting small and medium-sized trading and e-commerce businesses. It inherits the reviewed baseline of the upstream project but has its own application identity, future releases, and isolated settings and data. The independent GitHub repository is public.

## Downloads · v1.0.0

Windows and Linux use [one release tag and source revision](https://github.com/damaomao8fox/Samora-ERP/releases/tag/v1.0.0). Choose the package for your operating system.

| Platform | Download | First run |
| --- | --- | --- |
| Windows x64 | [EXE installer](https://github.com/damaomao8fox/Samora-ERP/releases/download/v1.0.0/Samora-ERP-1.0.0-Windows-x86_64-Setup.exe) | Create your own administrator account. The local SQLite database includes fictional interview data. |
| Linux x86_64 (amd64) | [Offline Docker bundle](https://github.com/damaomao8fox/Samora-ERP/releases/download/v1.0.0/Samora-ERP-1.0.0-Linux-amd64-Docker.tar.gz) · [SHA-256](https://github.com/damaomao8fox/Samora-ERP/releases/download/v1.0.0/Samora-ERP-1.0.0-Linux-amd64-Docker.tar.gz.sha256) | Follow the [installation guide](docker/START-HERE.md) to verify and load the app and MySQL 8 images, then create an administrator. Only core records are seeded, not the Windows interview data. |

**Upgrading:** On Windows, close the app and back up your data, uninstall the previous version with data retention selected, then install the new EXE. On Linux, make sure you can restore your database, uploads and original `.env.docker`. Keep the same Compose project name, credentials and volumes; do not use `down -v`. Business data is not transferred or synchronized between platforms.

**Release policy:** Both platforms take the product version from the root [VERSION](VERSION) file and share one source commit and `v<version>` tag. Publish both downloads in one GitHub Release only after both builds and their verification pass. This policy does not auto-update existing installations.

Before publishing a draft release, maintainers run `python scripts/verify-platform-release.py --version 1.0.0` to check the tag, source commit and hashes of both builds. Substitute the new version on future releases. Git and an authenticated GitHub CLI are required; use `--gh` to specify the CLI path.

Historical development builds: [Windows v0.1.1-dev](https://github.com/damaomao8fox/Samora-ERP/releases/tag/v0.1.1-dev) and [Linux v0.1.2-dev](https://github.com/damaomao8fox/Samora-ERP/releases/tag/v0.1.2-dev). See the [change log](CHANGELOG.md).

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

## Build from source on Linux x86_64

A source build needs network access for build dependencies. For offline installation from the release assets use the [bundle guide](docker/START-HERE.md) instead.

```sh
sh docker/init-env.sh .env.docker
docker compose -p samora-erp-source --env-file .env.docker up -d --build --wait --wait-timeout 300
docker compose -p samora-erp-source --env-file .env.docker exec app php docker/create-admin.php
```

Sign in at <http://127.0.0.1:8010/login>. Docker initializes core records only, not the Windows interview dataset. The database has no published host port. Keep your environment file, Compose project name and volumes; never use `down -v` if you need to retain data.

## Regression testing

The module state, navigation, and route HTTP regression scripts use synthetic, isolated SQLite databases. Run them with SAMORA_TEST_PHP pointing at a dependency-matched PHP runtime and PYTHONDONTWRITEBYTECODE=1. The Windows production payload does not include PHPUnit. Legacy PHPUnit cases require Composer dev dependencies, migration of old class aliases, an explicitly isolated test database, and explicit optional-module opt-in where relevant. Never point tests at an installed ERP database.

## Upstream and license

Based on Samarium v1.0.0 (b194341), preserving the original MIT license, authorship and Git history. See [UPSTREAM.md](UPSTREAM.md). The old upstream version and any historical screenshots are not releases of Samora ERP.
