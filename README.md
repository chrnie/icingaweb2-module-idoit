# icingaweb2-module-idoit

Icinga Web 2 module that reads objects from an [i-doit](https://www.i-doit.com/) CMDB via its
JSON-RPC API and exposes them as an **ImportSource** for the
[Icinga Director](https://github.com/Icinga/icingaweb2-module-director).

## Requirements

| Component | Version |
|-----------|---------|
| Icinga Web 2 | >= 2.9 |
| Icinga Director | >= 1.10 |
| PHP | >= 7.4 |
| PHP extension `curl` | any |
| i-doit | >= 1.17 (JSON-RPC API v1) |

## Installation

```bash
# Clone into the Icinga Web 2 modules directory
git clone https://github.com/your-org/icingaweb2-module-idoit \
    /usr/share/icingaweb2/modules/idoit

# Enable the module
icingacli module enable idoit
```

Alternatively, symlink the repository checkout:

```bash
ln -s /path/to/icingaweb2-module-idoit /usr/share/icingaweb2/modules/idoit
icingacli module enable idoit
```

## Configuration

### Module-wide connection settings

Open **Icinga Web 2 → Configuration → Modules → iDoit** and fill in:

| Field | Description |
|-------|-------------|
| **i-doit URL** | Base URL of your i-doit instance, e.g. `https://idoit.example.com` |
| **API Key** | i-doit API key (Administration → Interfaces → JSON-RPC API) |
| **Username** | i-doit username (optional, in addition to the API key) |
| **Password** | i-doit password (optional) |
| **Verify SSL Certificate** | Uncheck only for self-signed certificates in test environments |

Settings are stored in `/etc/icingaweb2/modules/idoit/config.ini`:

```ini
[idoit]
url        = "https://idoit.example.com"
api_key    = "your-api-key"
username   = ""
password   = ""
verify_ssl = "1"
```

### Director Import Source

1. In Icinga Director go to **Import Sources → Add**.
2. Select **Provider: iDoit**.
3. Configure the filter parameters:

| Setting | Description |
|---------|-------------|
| **Object Type** | i-doit object type constant, e.g. `C__OBJTYPE__SERVER` (leave empty for all types) |
| **Object Status** | Filter by CMDB status: All / Normal (2) / Archived (3) / Deleted (4) |
| **Language** | Language for API responses: English (`en`) or German (`de`) |

4. Click **Test** — matching objects should appear.
5. Click **Trigger Import Run** to populate the import table.
6. Set up a **Sync Rule** to map imported data to Director host objects.

## Imported columns

Each imported object provides the following columns:

| Column | Description |
|--------|-------------|
| `id` | i-doit internal object ID (default key column) |
| `title` | Object title / display name |
| `sysid` | System ID (unique human-readable identifier) |
| `type` | Numeric object type ID |
| `type_title` | Human-readable object type name |
| `status` | Object status value |
| `cmdb_status` | Numeric CMDB status |
| `cmdb_status_title` | Human-readable CMDB status |

## Architecture

```
Icinga Web 2 Config UI
    └─ ConfigController / ConfigForm
           └─ /etc/icingaweb2/modules/idoit/config.ini

Icinga Director ImportSource
    └─ ImportSource (ProvidedHook)
           └─ Api\Client  ──HTTP/JSON-RPC──>  i-doit /src/jsonrpc.php
```

The `Api\Client` paginates automatically (1 000 objects per request) and handles
authentication by injecting `apikey` (and optionally `username`/`password`) into
every JSON-RPC request.

## License

Apache License 2.0
