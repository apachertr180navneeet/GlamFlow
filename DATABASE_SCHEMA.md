# GlamFlow — Database Schema Documentation

## Existing Core Tables (Baseline)
- `users`: Admin/Staff/User accounts with `store_id`, `branch_id`, `status`, `role`.
- `stores`: Store/Salon master (`store_name`, `phone`, `email`, `address`, `status`, soft deletes).
- `branches`: Branch master (`store_id`, `name`, `phone`, `email`, `address`, `status`, soft deletes).
- `customers`: Customer master (soft deletes, `has_received_link`).
- `service_categories`, `services`, `durations`: Service catalog.
- `staffs`: Staff master (`store_id`, `branch_id`, shift/hours).
- `appointments`, `appointment_services`: Appointment bookings, check-in/out, split payment columns.
- `packages`: Basic customer/service packages.
- `expenses`, `expense_categories`: Branch-aware expenses.
- `attendances`, `leave_requests`, `holidays`, `payrolls`, `employee_advances`: HR & Payroll.
- `feedbacks`, `sms_logs`, `whatsapp_logs`, `email_logs`, `settings`, `activity_logs`: Logs & settings.
- `items`, `laundry_orders`, `laundry_order_items`: Existing item/laundry tracking.
- Spatie Permission tables: `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`.

## Phase 1 Additions (Multi-Company, Branch Isolation, Auth & Settings)
- `companies`: Multi-company master (`name`, `legal_name`, `code`, `email`, `phone`, `gstin`, `pan`, `currency`, `timezone`, `date_format`, `theme_mode`, `is_active`, soft deletes).
- `branch_configs`: Branch-level configuration (`company_id`, `branch_id`, `tax_inclusive`, `gstin`, `state_code`, `default_tax_rate`, `allow_walk_in`, `allow_online_booking`, `invoice_prefix`, `opening_time`, `closing_time`, `is_franchise`, `franchise_owner_name`, `royalty_percentage`).
- `user_branches`: Pivot (`user_id`, `branch_id`, `is_default`) for granular branch-level access control.
- `invoice_number_series`: Unique invoice numbering per company/branch/financial year (`company_id`, `branch_id`, `document_type`, `prefix`, `next_number`, `padding`, `financial_year`).
- `login_histories`: Security audit (`user_id`, `company_id`, `branch_id`, `ip_address`, `user_agent`, `device_type`, `logged_in_at`, `logged_out_at`, `status`).
- `company_id` foreign columns added to `stores`, `branches`, `users`, `staffs`, `customers`, `services`, `appointments`, `expenses`, `packages`, `settings`.
