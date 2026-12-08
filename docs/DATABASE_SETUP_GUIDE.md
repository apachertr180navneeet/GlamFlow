# GlamFlow — Database Setup Guide

## Primary & Test Databases
Create the main MySQL database and dedicated PHPUnit test database:
```sql
CREATE DATABASE IF NOT EXISTS glamflow CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS glamflow_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

## Migration Execution
Run all migrations cleanly:
```bash
php artisan migrate --force
```

## Schema Reference
See [DATABASE_SCHEMA.md](../DATABASE_SCHEMA.md) for the complete table inventory across all 26 ERP modules.

## Critical Integrity Rules
- **Immutable Ledgers**: `stock_ledgers`, `voucher_entries`, and finalized `invoices` must never be hard-deleted.
- **Concurrency Locks**: Appointment scheduling, FIFO batch deductions, package redemptions, wallet debits, and invoice numbering use `DB::transaction` + `lockForUpdate()`.
