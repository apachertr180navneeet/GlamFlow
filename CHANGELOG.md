# GlamFlow — Changelog

## [Unreleased] - Phase 1: Foundation, Multi-Company/Branch & Enterprise Blue UI
### Added
- `DEVELOPMENT_STATUS.md`, `DATABASE_SCHEMA.md`, `CHANGELOG.md` tracking files.
- `spatie/laravel-activitylog` package integration alongside existing `ActivityLog`.
- `companies`, `branch_configs`, `user_branches`, `invoice_number_series`, and `login_histories` tables & models.
- `company_id` scoping across core operational tables (`stores`, `branches`, `users`, `staffs`, `customers`, `services`, `appointments`, `expenses`, `packages`, `settings`).
- `app/Services/` service-oriented architecture (`CompanyScopeService`, `BranchAccessService`, `InvoiceNumberService`).
- `BelongsToCompany` and `BelongsToBranch` Eloquent traits for tenant/branch isolation.
- Enterprise Blue UI theme (`#1E40AF` primary, `#334155` secondary, `#0EA5E9` accent, `#F8FAFC` background) with Light/Dark mode toggle and reusable Blade components.
