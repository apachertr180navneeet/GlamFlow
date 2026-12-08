# GlamFlow — ERP API & Endpoint Reference

## Admin POS & Billing (`/admin/pos`)
| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/admin/pos/invoices` | List branch/company-scoped invoices |
| `POST` | `/admin/pos/invoices` | Create & finalize GST invoice with split payments & coupons |
| `GET` | `/admin/pos/invoices/{invoice}` | Get invoice details with items & payments |
| `GET` | `/admin/pos/invoices/{invoice}/pdf` | Download Tax Invoice PDF (DomPDF) |
| `POST` | `/admin/pos/invoices/{invoice}/return` | Process sales return & issue Credit Note |
| `POST` | `/admin/pos/day-closing` | Reconcile daily cash drawer & payment modes |

## Enterprise Reports (`/admin/erp-reports`)
| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/admin/erp-reports/sales-summary` | Sales, discounts, refunds & payment mode breakdown |
| `GET` | `/admin/erp-reports/gstr3b` | GSTR-3B taxable value, CGST, SGST, IGST summary |
| `GET` | `/admin/erp-reports/fifo-valuation/export` | Download FIFO stock valuation Excel (`.xlsx`) |

## Public Online Booking Portal (`/book`)
| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/book/catalog?company_id=1` | List active branches, services, and staff |
| `POST` | `/book/appointment` | Book online appointment (with double-booking lock) |
