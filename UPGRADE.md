# Upgrade guide

## From 1.1.x to 1.2.0

`1.2.0` is a minor release. Host applications can keep `padosoft/laravel-pii-redactor` on `^1.2` or move to `^2.0`.

```diff
  "require": {
-     "padosoft/laravel-pii-redactor-admin": "^1.1",
-     "padosoft/laravel-pii-redactor": "^1.2"
+     "padosoft/laravel-pii-redactor-admin": "^1.2",
+     "padosoft/laravel-pii-redactor": "^1.2 || ^2.0"
  }
```

No admin migration is required. If the host also upgrades the core package to 2.0, follow the core [`UPGRADE.md`](https://github.com/padosoft/laravel-pii-redactor/blob/v2.0.0/UPGRADE.md) for Italian detector defaults, numbered placeholders, and published config blocks.

### What stays the same

- PHP `^8.3`
- Laravel `^13.0`
- Admin routes, gates, audit table, and disabled-by-default switch
- Token-map listing still returns only `token`, `detector`, and `created_at`
- Detokenise still requires ability, token-shaped input, justification, throttling, and audit rows

### What operators will notice on core 2.0

- Playground strategy list includes `numbered`. A numbered preview returns placeholders such as `[email-1]` and does not persist the placeholder map.
- Scan/redact follow core 2.0 Italian defaults: `address_it` needs a civic number unless `pii-redactor.address_it.min_confidence` is lowered, and `phone_it` accepts grouped mobiles while ignoring dates, times, amounts, and CAP values.
- Settings shows the active `address_it.min_confidence`, phone exclusion switches, and placeholder format.

### Token maps on core 1.4+ and 2.0

When `pii_token_maps.tenant_id` exists, the token-map API lists only the active tenant resolved by the core `TenantResolver`. Single-tenant hosts keep seeing the default tenant vault.

**Multi-tenant operators will no longer see tokens that belong to other tenants.** A token minted in tenant B is absent from tenant A's token-map list, search results, and totals. Bind the host `TenantResolver` before enabling the admin console. If that resolver returns an empty tenant id, the token-map API responds with HTTP 500 instead of falling back to the default tenant.

### Admin audit listing

`/pii-redactor-admin/api/audit-events` reads `pii_redactor_admin_audit_events`. That table has no tenant column, and the core package has no audit table (`PiiRedactionPerformed` is a counts-only event). **Known limitation, planned follow-up:** multi-tenant hosts currently see admin audit metadata from every tenant. A later release should add `tenant_id` to admin audit rows and filter the listing the same way as the token map.

### Why this is not 2.0.0 of the admin package

Core 2.0 did not remove the admin-facing APIs introduced in core 1.2 (`RedactorAdminInspector`, `RedactionStrategyFactory`, `DetectionReportFormatter`, `TokenResolutionService`, `CustomRulePackInspector`). The admin package can therefore accept both majors with a widened Composer constraint and additive UI/API behaviour. A major admin release would be required only if 1.x support had to be dropped.
