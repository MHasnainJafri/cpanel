# Changelog

All notable changes to `mhasnainjafri/cpanel` are documented in this file.
This project follows [Semantic Versioning](https://semver.org/).

## 2.0.1 - 2026-12-16

### Changed
- CI: update `actions/checkout` to v5 (removes the Node.js 20 deprecation warning). No change to the package code.

## 2.0.0 - 2026-12-16

A complete rebuild: framework-agnostic, WHM support, 27 feature modules, and up to date with cPanel & WHM 140.
Your v1 code keeps working; see [UPGRADING.md](UPGRADING.md).

### Added
- **WHM API 1 client** (`Whm`): accounts, packages, resellers, DNS, SSL/AutoSSL, server status and
  services, backups and restores, login sessions, API tokens, and `batch()` calls.
- **Act as any cPanel user through WHM**: `$whm->asUser('bob')` gives a full cPanel client (via `uapi_cpanel`),
  and `$whm->loginUrl('bob')` returns a one-click login URL.
- **cPanel feature modules**: `email()`, `mysql()`, `postgres()`, `domains()`, `dns()`, `ssl()`, `ftp()`,
  `files()`, `cron()`, `backups()`, `php()`, `redirects()`, `tokens()`, `stats()`, `git()`, `apps()`,
  `webApps()` and `wordpress()`.
- Newer cPanel APIs: UAPI addon/alias domain and subdomain management (cPanel 138, with automatic fallback to
  API 2 on older servers), `Domain::rename_domain`, Fileman copy/move/rename/trash, DKIM/SPF/DMARC
  (`EmailAuth`), DNS editing through `DNS::mass_edit_zone`, Git Version Control deployments, Web Apps,
  WordPress Toolkit (`WPX`), website backups, read-only API tokens.
- New WHM functions: `eol_php_sites`, default DMARC record, `set_primary_domain_docroot`, `api_token_update`
  with ACLs and IP allow-lists.
- `Response` object for every call: `successful()`, `data('dot.path')`, `first()`, `pluck()`, `errors()`,
  `throw()`, `onError()`, `pagination()`, iteration, array access and JSON serialisation.
- `ListOptions` for server-side filtering, sorting, pagination and column selection (UAPI and WHM syntax).
- `throwOnError()` mode with `ApiException`; `ConfigurationException` for missing settings.
- Raw access to anything: `uapi()`, `api2()`, `Whm::call()`, `Whm::uapiAs()`, `Whm::api2As()`.
- Configuration through an options array, full URLs as host, `CPANEL_*` / `WHM_*` environment variables, or Laravel config.
- Pluggable HTTP `Transport` for custom clients and testing; automatic retries when the server can't be reached.
- Laravel: `Whm` facade, both clients bound as singletons and injectable by class name.
- A PHPUnit test suite and CI on PHP 7.4 to 8.4.

### Changed
- No longer depends on Laravel; works in any PHP 7.4+ project.
- TLS certificate verification is **on** by default (`verify_ssl` option).
- Requests are sent as POST, keeping secrets out of URLs and access logs.
- Clearer error messages for authentication failures, wrong ports and unreachable servers, including
  a hint when a server refuses password authentication (cPanel 134+).

### Security
- The API token is no longer returned in v1-style result arrays, and is hidden from `var_dump()` / `print_r()`.

## 1.0.2

- Support package update.

## 1.0.0

- Initial release.
