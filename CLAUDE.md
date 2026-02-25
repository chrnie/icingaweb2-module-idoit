# CLAUDE.md – icingaweb2-module-idoit

Developer context for AI-assisted work on this repository.

## What this module does

Reads objects from an i-doit CMDB (JSON-RPC API v1) and provides them as an
`ImportSource` for Icinga Director. Connection settings live in the module-wide
Icinga Web 2 config; the Director ImportSource only exposes filter parameters.

## File structure

```
module.info                                  Module metadata (Name, Version, Depends, Description)
run.php                                      Registers the director/ImportSource hook
configuration.php                            Registers the config tab in Icinga Web 2

application/
  controllers/ConfigController.php           ModuleController – renders/handles ConfigForm
  forms/ConfigForm.php                       Icinga\Web\Form – connection settings
  views/scripts/config/index.phtml           Minimal view: <?php $this->form->render($this) ?>

library/Idoit/
  Api/Client.php                             JSON-RPC v2.0 HTTP client (cURL, paginated)
  ProvidedHook/Director/ImportSource.php     ImportSourceHook implementation
```

## Key conventions

- **PHP namespace**: `Icinga\Module\Idoit\...`
  The module name in `module.info` is `iDoit`; Icinga Web 2 lowercases the directory name
  (`idoit`) but uses `Idoit` as the namespace segment.
- **Config file**: `/etc/icingaweb2/modules/idoit/config.ini`, section `[idoit]`.
  Read via `Config::module('idoit')->getSection('idoit')`.
- **API endpoint**: `{url}/src/jsonrpc.php` (trailing slash stripped in Client constructor).
- **Pagination**: `Client::PAGE_LIMIT = 1000`; loop increments offset until result is empty
  or shorter than PAGE_LIMIT.
- **Auth**: `apikey` is always sent in request params; `username`/`password` are added only
  when username is non-empty.

## Icinga Web 2 patterns used

| Class | Usage |
|-------|-------|
| `Icinga\Web\Controller\ModuleController` | Base for ConfigController |
| `Icinga\Web\Form` | Base for ConfigForm; `onRequest()` populates, `onSuccess()` saves |
| `$this->Config()` / `saveIni()` | Read/write INI config in controller and form |
| `ImportSourceHook` | Base for ImportSource; `fetchData()`, `listColumns()`, `addSettingsFormFields()` |
| `QuickForm` | Passed to `addSettingsFormFields()` by Director |

## Adding new ImportSource filter fields

1. Add an element in `ImportSource::addSettingsFormFields()`.
2. Read it in `fetchData()` via `$this->getSetting('field_name')`.
3. Pass it to `$filter` before calling `$client->fetchObjects($filter)`.

## Adding new columns to imported data

1. Add the column name to the array returned by `ImportSource::listColumns()`.
2. Ensure the i-doit API actually returns that field in `cmdb.objects.read` results.
   (Check i-doit API docs for available fields per object type.)

## Extending the API client

`Client::request(string $method, array $params): array` is the generic entry point.
Add new convenience methods alongside `fetchObjects()` and `fetchObjectTypes()`.

## Verification checklist

1. Symlink/copy module to `/usr/share/icingaweb2/modules/idoit`.
2. `icingacli module enable idoit`
3. Icinga Web 2 → Configuration → Modules → iDoit → enter URL + API key → Save.
4. Director → Import Sources → Add → Provider "iDoit" → set object type filter → Test.
5. Trigger Import Run → check import table for objects.
