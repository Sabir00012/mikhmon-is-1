# MikhMon Agent Database Installation Guide

This guide ensures that a new installation has all tables, columns, and initial data
including Digiflazz features. Follow the steps in order.

## 1. Preparation

1. Create an empty MySQL/MariaDB database (example name: `mikhmon_agents`).
2. Update credentials in `include/db_config.php` according to your new server.
3. Ensure the DB account has `CREATE`, `ALTER`, and `INSERT` permissions.

## 2. Run the Unified Fix Script (Recommended)

1. Upload `fix_all_modules.php` to the server.
2. Access once via browser/CLI with `?key=fix-all-2024`, for example `https://domain/fix_all_modules.php?key=fix-all-2024`.
3. Ensure the log displays success messages and row count summaries for tables like `agents`, `billing_settings`, `billing_portal_otps`, `payment_methods`, and `digiflazz_transactions`.
4. Delete the file after successful execution for security.

This script ensures all core structures are available:

- Agent & Public Sales modules (`agents`, `agent_settings`, `agent_prices`, `agent_profile_pricing`, `public_sales`, `payment_methods`, `site_pages`, `voucher_settings`).
- Billing & OTP portal modules (`billing_profiles`, `billing_customers`, `billing_invoices`, `billing_payments`, `billing_logs`, `billing_settings`, `billing_portal_otps`, `agent_billing_payments`).
- Digiflazz integration (`digiflazz_transactions`) and default seed data (Tripay, portal packages, OTP settings).

Important reference URLs (adjust to your installation domain):

- Customer portal (OTP login): `https://domain/public/billing_login.php`
- Public voucher catalog: `https://domain/public/index.php?agent=AG001`
- Agent panel: `https://domain/agent/index.php`

## 3. Alternative: PHP Installer

- `install_database_ultimate.php`
  - Suitable for new installations from scratch (includes full seed data and interactive verification).
  - After installation, still run `fix_all_modules.php` to ensure the latest configuration.
- `install_database.php`
  - Lightweight version to ensure basic agent & payment tables only.

Installers are safe to run repeatedly if needed, but `fix_all_modules.php` is the only script you need to bring to new deployments for structure fixes.

## 4. Billing Automation Cron (Optional)

Add cron jobs if you want invoice/reminder automation:

```bash
# Generate monthly invoices, WA reminders, MikroTik profile isolation/revert
* * * * * php /path/to/project/process/billing_cron.php
```

Set frequency according to your needs (recommended at least once daily).

## 5. Digiflazz Configuration

After tables are ready, update the following `agent_settings` values:

| Setting key                      | Description                    |
|----------------------------------|--------------------------------|
| `digiflazz_enabled`              | Set `1` to enable              |
| `digiflazz_username`             | Digiflazz username             |
| `digiflazz_api_key`              | Digiflazz API key              |
| `digiflazz_allow_test`           | `1` if you want testing mode   |
| `digiflazz_default_markup_nominal` | Default markup (rupiah)      |
| `digiflazz_last_sync`            | Filled automatically when syncing prices |

> Use SQL `UPDATE agent_settings SET setting_value = '...' WHERE setting_key = '...'`.

## 6. Agent Billing Payments Configuration

Agents can pay customer bills directly from their balance. After tables are ready, update `agent_settings` for specific agents:

| Setting key                      | Description                    |
|----------------------------------|--------------------------------|
| `billing_payment_fee_enabled`    | Set `1` to enable fees         |
| `billing_payment_fee_percent`    | Fee in percentage (e.g., `2.5`) |
| `billing_payment_broadcast_template` | Broadcast message template to customers |

> Agents can access this feature via `https://domain/agent/billing_payments.php` after login.

## 7. Verification

After all scripts are executed:

1. Check for important tables:
   ```sql
   SHOW TABLES LIKE 'billing_portal_otps';
   SHOW TABLES LIKE 'agent_billing_payments';
   SHOW TABLES LIKE 'digiflazz_transactions';
   SHOW TABLES LIKE 'payment_methods';
   ```

2. Check basic contents:
   ```sql
   SELECT COUNT(*) FROM agents;
   SELECT setting_key, setting_value FROM agent_settings WHERE setting_key LIKE 'digiflazz_%';
   SELECT COUNT(*) FROM payment_methods;
   SELECT setting_key, setting_value FROM billing_settings WHERE setting_key LIKE 'billing_portal_%';
   ```

3. To ensure no missing columns, run `DESCRIBE <table_name>`.

## 8. Troubleshooting

- **Access rights error**: Ensure DB user has `CREATE/ALTER` permissions.
- **Missing columns after old restore**: Run the latest `fix_all_modules.php`. This script is idempotent and safe to repeat.
- **Digiflazz integration not active**: Ensure `digiflazz_enabled = 1` and credentials are correct.
- **Curl/OpenSSL**: Server must have PHP cURL and OpenSSL extensions active for Digiflazz API calls.

## 9. Migration Notes

- If restoring from an old backup, run the scripts above after restore to add new columns/tables.
- The `install_database_ultimate.php` script can be run anytime to ensure structure is up-to-date without deleting data.

---
This document is located at `docs/DATABASE_SETUP.md`. Update when there are new structure changes.
