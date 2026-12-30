# Changelog

All notable changes to `padosoft/laravel-pii-redactor-admin` are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project adheres to [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.2.0] - 2026-12-30

### Added

- Compatibility with `padosoft/laravel-pii-redactor` `^2.0` while keeping `^1.2`.
- Status API now reports the installed core package name and version.
- Settings API exposes the core 2.0 `address_it`, `phone_it`, and `placeholders` tuning when those config blocks exist. Secrets stay omitted.
- PHPUnit coverage for core 1.5 and 2.0: advertised strategies, numbered placeholders, Italian address/phone defaults, settings projection, and tenant-scoped token maps.
- CI runs the package gates against core `1.5.0` and `2.0.0`.

### Changed

- Composer constraint for the core package is now `^1.2 || ^2.0`. Core 1.2 remains the minimum because that release introduced the admin-ready inspector, strategy factory, report formatter, token resolution, and custom-rule inspector APIs.
- Playground strategy buttons follow `RedactionStrategyFactory::names()`, so core 2.0 automatically offers `numbered`.
- PHP stays `^8.3` and Laravel stays `^13.0`, matching the admin package's Laravel 13 console while remaining inside the core 2.0 support window (PHP `^8.3`, Laravel 12/13).
- Settings fall back to the default placeholder format `[%s-%d]` when `pii-redactor.placeholders.format` is missing, empty, or not a string, matching `RedactionStrategyFactory::placeholderFormat()`.

### Security

- Token-map listing is scoped to the active tenant when the core vault has a `tenant_id` column (core 1.4+ / 2.0). The listing still selects only `token`, `detector`, and `created_at`. Multi-tenant operators no longer see tokens that belong to another tenant.
- If the bound core `TenantResolver` returns an empty tenant id, token-map listing fails with HTTP 500 instead of falling back to the default tenant.

### Notes

- `/audit-events` still lists admin audit metadata across tenants. The shipped `pii_redactor_admin_audit_events` table has no tenant column, and the core package records audit as a counts-only event rather than a table. Tenant-scoped admin audit listing is a planned follow-up.
- Dual compatibility with core 1.x and 2.0 did not require a major bump.

## [1.1.0] - 2026-05-06

Runtime admin console for `padosoft/laravel-pii-redactor` 1.x.

## [1.0.2] - 2026-05-06

Docs and Packagist packaging ledger after `v1.0.1`.

## [1.0.1] - 2026-05-06

Frontend toolchain modernization and CI updates.

## [1.0.0] - 2026-05-06

First stable admin console release.
