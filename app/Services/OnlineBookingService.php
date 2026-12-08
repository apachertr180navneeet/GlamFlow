<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\OnlineBookingRequest;
use App\Models\Service;
use App\Models\Staff;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class OnlineBookingService
{
    public function __construct(
        private readonly AppointmentSchedulingService $schedulingService,
        private readonly InvoiceNumberService $invoiceNumberService
    ) {}

    public function getPublicCatalog(int $companyId): array
    {
        return [
            'branches' => Branch::where('company_id', $companyId)->where('status', 1)->get(),
            'services' => Service::where('company_id', $companyId)->where('status', true)->get(),
            'staff' => Staff::where('company_id', $companyId)->where('status', true)->get(),
        ];
    }

    public function bookOnline(array $payload): OnlineBookingRequest
    {
        return DB::transaction(function () use ($payload) {
            $companyId = (int) $payload['company_id'];
            $branchId = (int) $payload['branch_id'];
            $service = Service::findOrFail($payload['service_id']);

            $customer = Customer::firstOrCreate(
                ['mobile' => $payload['customer_mobile']],
                [
                    'company_id' => $companyId,
                    'branch_id' => $branchId,
                    'name' => $payload['customer_name'],
                    'email' => $payload['customer_email'] ?? null,
                ]
            );

            $start = Carbon::parse($payload['requested_slot']);
            $end = (clone $start)->addMinutes((int) ($service->duration ?? 30));

            $appointment = $this->schedulingService->schedule([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'customer_id' => $customer->id,
                'staff_id' => $payload['staff_id'] ?? null,
                'service_id' => $service->id,
                'appointment_date' => $start,
                'end_time' => $end,
                'status' => 'confirmed',
                'booking_source' => 'online',
                'total_amount' => $service->price,
                'final_amount' => $service->price,
                'paid_amount' => $payload['advance_amount'] ?? 0,
                'payment_status' => ((float) ($payload['advance_amount'] ?? 0)) > 0 ? 'partial' : 'pending',
            ]);

            $ref = $this->invoiceNumberService->generateNextNumber($companyId, $branchId, 'online_booking', null, 'ONL');

            return OnlineBookingRequest::create([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'customer_id' => $customer->id,
                'appointment_id' => $appointment->id,
                'service_id' => $service->id,
                'staff_id' => $payload['staff_id'] ?? null,
                'booking_reference' => $ref,
                'requested_slot' => $start,
                'advance_amount' => $payload['advance_amount'] ?? 0,
                'payment_gateway' => $payload['payment_gateway'] ?? null,
                'gateway_reference' => $payload['gateway_reference'] ?? null,
                'payment_status' => ((float) ($payload['advance_amount'] ?? 0)) > 0 ? 'paid' : 'pending',
                'status' => 'confirmed',
            ]);
        });
    }
}
