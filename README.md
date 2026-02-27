# AcmeErpExport (Shopware 6 Plugin)

Exports orders to an ERP endpoint on a schedule.

## Features
- Scheduled task (hourly) exports orders that haven't been exported yet
- Export modes:
  - API (HTTP POST JSON)
  - SFTP (writes JSON file; SFTP implementation is stubbed for safety/portability)
- Idempotency marker stored on the Order in `customFields`:
  - `customFields.acmeErpExported` (bool)
  - `customFields.acmeErpExportedAt` (ISO8601 string)
  - `customFields.acmeErpExportStatus` (string)

## Install
Copy to `custom/plugins/AcmeErpExport`, then:

```bash
bin/console plugin:refresh
bin/console plugin:install --activate AcmeErpExport
bin/console cache:clear
```

## Register & run scheduled task
```bash
bin/console scheduled-task:register
# run worker (dev)
bin/console messenger:consume -vv
```

## Configuration
Admin → Settings → System → Plugins → "Acme ERP Export"

- Mode: `api` or `sftp`
- API URL / token (for API mode)
- SFTP host/user/pass/remotePath (for SFTP mode)

### Notes on SFTP
SFTP is intentionally implemented as a safe placeholder that writes export payloads to `var/acme-erp-export/`.
In real projects you implement SFTP using:
- phpseclib (recommended, composer dependency), or
- ext-ssh2 (system extension), or
- a platform integration service.

## Mapping
See `src/Service/OrderMapper.php` for the export payload shape.
