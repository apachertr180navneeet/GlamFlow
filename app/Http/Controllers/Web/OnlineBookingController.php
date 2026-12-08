<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\OnlineBookingService;
use Illuminate\Http\Request;

class OnlineBookingController extends Controller
{
    public function __construct(
        private readonly OnlineBookingService $onlineBookingService
    ) {}

    public function catalog(Request $request)
    {
        $companyId = (int) $request->query('company_id', 1);
        return response()->json($this->onlineBookingService->getPublicCatalog($companyId));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|integer|exists:companies,id',
            'branch_id' => 'required|integer|exists:branches,id',
            'service_id' => 'required|integer|exists:services,id',
            'staff_id' => 'nullable|integer|exists:staffs,id',
            'customer_name' => 'required|string|max:255',
            'customer_mobile' => 'required|string|max:20',
            'customer_email' => 'nullable|email',
            'requested_slot' => 'required|date',
            'advance_amount' => 'nullable|numeric|min:0',
            'payment_gateway' => 'nullable|string|max:32',
            'gateway_reference' => 'nullable|string|max:100',
        ]);

        $booking = $this->onlineBookingService->bookOnline($validated);
        return response()->json($booking->load('appointment'), 201);
    }
}
