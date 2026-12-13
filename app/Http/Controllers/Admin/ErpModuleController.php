<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\ChartOfAccount;
use App\Models\CommissionRule;
use App\Models\Company;
use App\Models\Coupon;
use App\Models\CustomerComplaint;
use App\Models\CustomerWallet;
use App\Models\Equipment;
use App\Models\GiftCard;
use App\Models\GstConfig;
use App\Models\Invoice;
use App\Models\Membership;
use App\Models\OnlineBookingRequest;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\SpaRoom;
use App\Models\SpaSession;
use App\Models\StaffCommission;
use App\Models\StockBatch;
use App\Models\Supplier;
use App\Models\Voucher;
use Illuminate\Http\Request;

class ErpModuleController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:view companies')->only(['companies']);
        $this->middleware('permission:view pos')->only(['posInvoices']);
        $this->middleware('permission:view inventory')->only(['inventory']);
        $this->middleware('permission:view purchase')->only(['purchase']);
        $this->middleware('permission:view commissions')->only(['commissions']);
        $this->middleware('permission:view memberships')->only(['memberships']);
        $this->middleware('permission:view coupons')->only(['coupons']);
        $this->middleware('permission:view loyalty wallet')->only(['loyaltyWallet']);
        $this->middleware('permission:view gift cards')->only(['giftCards']);
        $this->middleware('permission:view accounts')->only(['accounts']);
        $this->middleware('permission:view gst')->only(['gst']);
        $this->middleware('permission:view marketing')->only(['marketing']);
        $this->middleware('permission:view online bookings')->only(['onlineBookings']);
        $this->middleware('permission:view spa')->only(['spa']);
        $this->middleware('permission:view equipments')->only(['equipments']);
        $this->middleware('permission:view complaints')->only(['complaints']);
    }

    public function companies()
    {
        $rows = Company::latest('id')->paginate(20);
        return view('admin.erp.module-index', [
            'title' => 'Companies Master',
            'subtitle' => 'Multi-company tenants, GSTIN, currency & theme configurations',
            'columns' => ['Code', 'Company Name', 'Business Type', 'GSTIN', 'Currency', 'Status'],
            'records' => $rows->map(fn ($c) => [
                $c->code,
                $c->name,
                strtoupper(str_replace('_', ' ', $c->business_type)),
                $c->gstin ?? '-',
                $c->currency,
                $c->is_active ? 'Active' : 'Inactive',
            ]),
            'paginator' => $rows,
            'stats' => [
                ['label' => 'Total Companies', 'value' => Company::count(), 'icon' => 'bi-building'],
                ['label' => 'Active Companies', 'value' => Company::where('is_active', true)->count(), 'icon' => 'bi-check-circle'],
            ],
        ]);
    }

    public function posInvoices()
    {
        $rows = Invoice::with(['customer', 'branch'])->latest('id')->paginate(20);
        return view('admin.erp.module-index', [
            'title' => 'POS & Billing — Invoices',
            'subtitle' => 'GST invoices, split payments, credit notes & PDF downloads',
            'columns' => ['Invoice #', 'Date', 'Customer', 'Branch', 'Grand Total', 'Paid', 'Status'],
            'records' => $rows->map(fn ($i) => [
                $i->invoice_number,
                optional($i->invoice_date)->format('d-m-Y'),
                $i->customer->name ?? 'Walk-in',
                $i->branch->name ?? '-',
                number_format((float) $i->grand_total, 2),
                number_format((float) $i->paid_amount, 2),
                strtoupper($i->payment_status),
            ]),
            'paginator' => $rows,
            'stats' => [
                ['label' => 'Total Invoices', 'value' => Invoice::count(), 'icon' => 'bi-receipt'],
                ['label' => 'Total Billed', 'value' => number_format((float) Invoice::sum('grand_total'), 2), 'icon' => 'bi-currency-rupee'],
            ],
        ]);
    }

    public function inventory()
    {
        $rows = Product::withSum('stockBatches as total_stock', 'remaining_qty')->latest('id')->paginate(20);
        return view('admin.erp.module-index', [
            'title' => 'Inventory & FIFO Stock',
            'subtitle' => 'Products, SKUs, batch-wise FIFO stock & reorder alerts',
            'columns' => ['SKU', 'Product Name', 'Type', 'Cost Price', 'Selling Price', 'Stock On Hand'],
            'records' => $rows->map(fn ($p) => [
                $p->sku ?? '-',
                $p->name,
                ucfirst($p->product_type),
                number_format((float) $p->cost_price, 2),
                number_format((float) $p->selling_price, 2),
                number_format((float) ($p->total_stock ?? 0), 2),
            ]),
            'paginator' => $rows,
            'stats' => [
                ['label' => 'Total Products', 'value' => Product::count(), 'icon' => 'bi-box-seam'],
                ['label' => 'Active Batches', 'value' => StockBatch::where('remaining_qty', '>', 0)->count(), 'icon' => 'bi-layers'],
            ],
        ]);
    }

    public function purchase()
    {
        $rows = PurchaseOrder::latest('id')->paginate(20);
        return view('admin.erp.module-index', [
            'title' => 'Purchase & Suppliers',
            'subtitle' => 'Suppliers, Purchase Orders, GRNs & Supplier Ledgers',
            'columns' => ['PO Number', 'PO Date', 'Total Amount', 'Status'],
            'records' => $rows->map(fn ($po) => [
                $po->po_number,
                optional($po->po_date)->format('d-m-Y'),
                number_format((float) $po->total_amount, 2),
                strtoupper($po->status),
            ]),
            'paginator' => $rows,
            'stats' => [
                ['label' => 'Suppliers', 'value' => Supplier::count(), 'icon' => 'bi-truck'],
                ['label' => 'Purchase Orders', 'value' => PurchaseOrder::count(), 'icon' => 'bi-file-earmark-text'],
            ],
        ]);
    }

    public function commissions()
    {
        $rows = StaffCommission::with('staff')->latest('id')->paginate(20);
        return view('admin.erp.module-index', [
            'title' => 'Commissions & Incentives',
            'subtitle' => 'Service/product commission rules, staff splits & settlements',
            'columns' => ['Staff', 'Role', 'Base Amount', 'Commission', 'Status'],
            'records' => $rows->map(fn ($c) => [
                trim(($c->staff->first_name ?? '') . ' ' . ($c->staff->last_name ?? '')),
                ucfirst($c->role_type),
                number_format((float) $c->base_amount, 2),
                number_format((float) $c->commission_amount, 2),
                strtoupper($c->status),
            ]),
            'paginator' => $rows,
            'stats' => [
                ['label' => 'Commission Rules', 'value' => CommissionRule::count(), 'icon' => 'bi-percent'],
                ['label' => 'Total Accrued', 'value' => number_format((float) StaffCommission::sum('commission_amount'), 2), 'icon' => 'bi-cash-stack'],
            ],
        ]);
    }

    public function memberships()
    {
        $rows = Membership::with('plan')->latest('id')->paginate(20);
        return view('admin.erp.module-index', [
            'title' => 'Memberships & Family Plans',
            'subtitle' => 'Active memberships, family plans, renewals & benefit usage',
            'columns' => ['Membership #', 'Plan', 'Discount %', 'Start Date', 'End Date', 'Status'],
            'records' => $rows->map(fn ($m) => [
                $m->membership_number,
                $m->plan->name ?? '-',
                $m->discount_percentage . '%',
                optional($m->start_date)->format('d-m-Y'),
                optional($m->end_date)->format('d-m-Y'),
                strtoupper($m->status),
            ]),
            'paginator' => $rows,
            'stats' => [
                ['label' => 'Total Memberships', 'value' => Membership::count(), 'icon' => 'bi-award'],
                ['label' => 'Active', 'value' => Membership::where('status', 'active')->count(), 'icon' => 'bi-patch-check'],
            ],
        ]);
    }

    public function coupons()
    {
        $rows = Coupon::latest('id')->paginate(20);
        return view('admin.erp.module-index', [
            'title' => 'Coupons & Promotional Offers',
            'subtitle' => 'Discount coupons, usage limits & validity windows',
            'columns' => ['Code', 'Name', 'Type', 'Value', 'Used / Limit', 'Status'],
            'records' => $rows->map(fn ($c) => [
                $c->code,
                $c->name,
                ucfirst($c->discount_type),
                $c->discount_value,
                $c->used_count . ' / ' . ($c->usage_limit ?? '∞'),
                $c->is_active ? 'Active' : 'Inactive',
            ]),
            'paginator' => $rows,
            'stats' => [
                ['label' => 'Total Coupons', 'value' => Coupon::count(), 'icon' => 'bi-ticket-perforated'],
            ],
        ]);
    }

    public function loyaltyWallet()
    {
        $rows = CustomerWallet::latest('id')->paginate(20);
        return view('admin.erp.module-index', [
            'title' => 'Loyalty & Customer Wallets',
            'subtitle' => 'Prepaid customer wallets, loyalty points & referral rewards',
            'columns' => ['Wallet ID', 'Customer ID', 'Balance', 'Updated At'],
            'records' => $rows->map(fn ($w) => [
                '#' . $w->id,
                'CUST-' . $w->customer_id,
                number_format((float) $w->balance, 2),
                optional($w->updated_at)->format('d-m-Y H:i'),
            ]),
            'paginator' => $rows,
            'stats' => [
                ['label' => 'Active Wallets', 'value' => CustomerWallet::count(), 'icon' => 'bi-wallet2'],
                ['label' => 'Total Wallet Float', 'value' => number_format((float) CustomerWallet::sum('balance'), 2), 'icon' => 'bi-safe'],
            ],
        ]);
    }

    public function giftCards()
    {
        $rows = GiftCard::latest('id')->paginate(20);
        return view('admin.erp.module-index', [
            'title' => 'Gift Cards & Vouchers',
            'subtitle' => 'Prepaid gift cards, balances & redemptions',
            'columns' => ['Card Number', 'Initial Balance', 'Current Balance', 'Expiry', 'Status'],
            'records' => $rows->map(fn ($g) => [
                $g->card_number,
                number_format((float) $g->initial_balance, 2),
                number_format((float) $g->current_balance, 2),
                optional($g->expiry_date)->format('d-m-Y') ?? 'No Expiry',
                strtoupper($g->status),
            ]),
            'paginator' => $rows,
            'stats' => [
                ['label' => 'Issued Cards', 'value' => GiftCard::count(), 'icon' => 'bi-gift'],
            ],
        ]);
    }

    public function accounts()
    {
        $rows = Voucher::latest('id')->paginate(20);
        return view('admin.erp.module-index', [
            'title' => 'Accounts & Double-Entry Finance',
            'subtitle' => 'Chart of Accounts, Vouchers, Trial Balance, P&L & Balance Sheet',
            'columns' => ['Voucher #', 'Type', 'Date', 'Total Debit', 'Total Credit', 'Status'],
            'records' => $rows->map(fn ($v) => [
                $v->voucher_number,
                strtoupper($v->voucher_type),
                optional($v->voucher_date)->format('d-m-Y'),
                number_format((float) $v->total_debit, 2),
                number_format((float) $v->total_credit, 2),
                strtoupper($v->status),
            ]),
            'paginator' => $rows,
            'stats' => [
                ['label' => 'Ledger Accounts', 'value' => ChartOfAccount::count(), 'icon' => 'bi-journal-bookmark'],
                ['label' => 'Posted Vouchers', 'value' => Voucher::count(), 'icon' => 'bi-journal-check'],
            ],
        ]);
    }

    public function gst()
    {
        $rows = GstConfig::with('branch')->latest('id')->paginate(20);
        return view('admin.erp.module-index', [
            'title' => 'GST & Tax Configuration',
            'subtitle' => 'GSTINs, HSN/SAC masters, GSTR-1 & GSTR-3B registers',
            'columns' => ['GSTIN', 'Legal Name', 'Branch', 'State Code', 'Tax Inclusive', 'Status'],
            'records' => $rows->map(fn ($g) => [
                $g->gstin,
                $g->legal_name ?? '-',
                $g->branch->name ?? 'Company Default',
                $g->state_code,
                $g->tax_inclusive ? 'Yes' : 'No',
                $g->is_active ? 'Active' : 'Inactive',
            ]),
            'paginator' => $rows,
            'stats' => [
                ['label' => 'GST Profiles', 'value' => GstConfig::count(), 'icon' => 'bi-file-earmark-ruled'],
            ],
        ]);
    }

    public function marketing()
    {
        $rows = Campaign::latest('id')->paginate(20);
        return view('admin.erp.module-index', [
            'title' => 'Marketing Campaigns',
            'subtitle' => 'WhatsApp, SMS, Email, Birthday & Re-engagement campaigns',
            'columns' => ['Campaign', 'Type', 'Channel', 'Recipients', 'Sent', 'Status'],
            'records' => $rows->map(fn ($c) => [
                $c->name,
                ucfirst($c->campaign_type),
                strtoupper($c->channel),
                $c->total_recipients,
                $c->sent_count,
                strtoupper($c->status),
            ]),
            'paginator' => $rows,
            'stats' => [
                ['label' => 'Total Campaigns', 'value' => Campaign::count(), 'icon' => 'bi-megaphone'],
            ],
        ]);
    }

    public function onlineBookings()
    {
        $rows = OnlineBookingRequest::latest('id')->paginate(20);
        return view('admin.erp.module-index', [
            'title' => 'Online Booking Portal Requests',
            'subtitle' => 'Public portal bookings, advance payments & slot confirmations',
            'columns' => ['Reference', 'Slot', 'Advance Paid', 'Payment Status', 'Status'],
            'records' => $rows->map(fn ($b) => [
                $b->booking_reference,
                optional($b->requested_slot)->format('d-m-Y H:i'),
                number_format((float) $b->advance_amount, 2),
                strtoupper($b->payment_status),
                strtoupper($b->status),
            ]),
            'paginator' => $rows,
            'stats' => [
                ['label' => 'Online Bookings', 'value' => OnlineBookingRequest::count(), 'icon' => 'bi-globe'],
            ],
        ]);
    }

    public function spa()
    {
        $rows = SpaSession::with('room')->latest('id')->paginate(20);
        return view('admin.erp.module-index', [
            'title' => 'Spa & Wellness Management',
            'subtitle' => 'Spa rooms, cleaning status, couple spa & consultations',
            'columns' => ['Session Type', 'Room', 'Start Time', 'End Time', 'Status'],
            'records' => $rows->map(fn ($s) => [
                strtoupper(str_replace('_', ' ', $s->session_type)),
                $s->room->name ?? '-',
                optional($s->start_time)->format('d-m-Y H:i'),
                optional($s->end_time)->format('d-m-Y H:i'),
                strtoupper($s->status),
            ]),
            'paginator' => $rows,
            'stats' => [
                ['label' => 'Spa Rooms', 'value' => SpaRoom::count(), 'icon' => 'bi-door-open'],
                ['label' => 'Spa Sessions', 'value' => SpaSession::count(), 'icon' => 'bi-flower1'],
            ],
        ]);
    }

    public function equipments()
    {
        $rows = Equipment::latest('id')->paginate(20);
        return view('admin.erp.module-index', [
            'title' => 'Equipment & Asset Management',
            'subtitle' => 'Assets, warranties, maintenance schedules & depreciation',
            'columns' => ['Asset Code', 'Equipment Name', 'Purchase Date', 'Purchase Cost', 'Depreciation %', 'Status'],
            'records' => $rows->map(fn ($e) => [
                $e->asset_code,
                $e->name,
                optional($e->purchase_date)->format('d-m-Y'),
                number_format((float) $e->purchase_cost, 2),
                $e->depreciation_rate . '%',
                strtoupper($e->status),
            ]),
            'paginator' => $rows,
            'stats' => [
                ['label' => 'Total Assets', 'value' => Equipment::count(), 'icon' => 'bi-tools'],
            ],
        ]);
    }

    public function complaints()
    {
        $rows = CustomerComplaint::latest('id')->paginate(20);
        return view('admin.erp.module-index', [
            'title' => 'Customer Complaints & Resolution',
            'subtitle' => 'Complaint tracking, severity & resolution logs',
            'columns' => ['Complaint #', 'Subject', 'Severity', 'Status', 'Created'],
            'records' => $rows->map(fn ($c) => [
                $c->complaint_number,
                $c->subject,
                strtoupper($c->severity),
                strtoupper($c->status),
                optional($c->created_at)->format('d-m-Y'),
            ]),
            'paginator' => $rows,
            'stats' => [
                ['label' => 'Total Complaints', 'value' => CustomerComplaint::count(), 'icon' => 'bi-exclamation-triangle'],
                ['label' => 'Open', 'value' => CustomerComplaint::where('status', 'open')->count(), 'icon' => 'bi-hourglass-split'],
            ],
        ]);
    }
}
