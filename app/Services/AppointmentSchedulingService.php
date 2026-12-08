<?php

namespace App\Services;

use App\Models\Appointment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AppointmentSchedulingService
{
    public function __construct(
        private readonly InvoiceNumberService $invoiceNumberService
    ) {}

    /**
     * Create an appointment inside a DB transaction with row-level locks to prevent double booking
     * of staff, rooms, and chairs.
     */
    public function schedule(array $data): Appointment
    {
        $start = Carbon::parse($data['appointment_date']);
        $end = isset($data['end_time'])
            ? Carbon::parse($data['end_time'])
            : (clone $start)->addMinutes((int) ($data['duration_minutes'] ?? 30));

        if ($end->lessThanOrEqualTo($start)) {
            throw ValidationException::withMessages([
                'end_time' => 'End time must be after appointment start time.',
            ]);
        }

        return DB::transaction(function () use ($data, $start, $end) {
            $this->assertNoResourceConflict(
                start: $start,
                end: $end,
                staffId: $data['staff_id'] ?? null,
                roomId: $data['room_id'] ?? null,
                chairId: $data['chair_id'] ?? null,
            );

            $appointmentNumber = $data['appointment_number'] ?? null;
            if (!$appointmentNumber && !empty($data['company_id'])) {
                $appointmentNumber = $this->invoiceNumberService->generateNextNumber(
                    (int) $data['company_id'],
                    isset($data['branch_id']) ? (int) $data['branch_id'] : null,
                    'appointment',
                    null,
                    'APT'
                );
            }

            return Appointment::create([
                'appointment_number' => $appointmentNumber ?? ('APT-' . strtoupper(uniqid())),
                'company_id' => $data['company_id'] ?? null,
                'store_id' => $data['store_id'] ?? null,
                'branch_id' => $data['branch_id'] ?? null,
                'customer_id' => $data['customer_id'],
                'staff_id' => $data['staff_id'] ?? null,
                'room_id' => $data['room_id'] ?? null,
                'chair_id' => $data['chair_id'] ?? null,
                'service_id' => $data['service_id'] ?? null,
                'appointment_date' => $start,
                'end_time' => $end,
                'status' => $data['status'] ?? 'confirmed',
                'booking_source' => $data['booking_source'] ?? 'admin',
                'notes' => $data['notes'] ?? null,
                'total_amount' => $data['total_amount'] ?? 0,
                'discount' => $data['discount'] ?? 0,
                'final_amount' => $data['final_amount'] ?? ($data['total_amount'] ?? 0),
                'payment_status' => $data['payment_status'] ?? 'pending',
            ]);
        });
    }

    /**
     * Reschedule an existing appointment while preventing double booking.
     */
    public function reschedule(Appointment $appointment, Carbon $newStart, Carbon $newEnd, array $resources = []): Appointment
    {
        if ($newEnd->lessThanOrEqualTo($newStart)) {
            throw ValidationException::withMessages([
                'end_time' => 'End time must be after appointment start time.',
            ]);
        }

        return DB::transaction(function () use ($appointment, $newStart, $newEnd, $resources) {
            $staffId = $resources['staff_id'] ?? $appointment->staff_id;
            $roomId = $resources['room_id'] ?? $appointment->room_id;
            $chairId = $resources['chair_id'] ?? $appointment->chair_id;

            $this->assertNoResourceConflict(
                start: $newStart,
                end: $newEnd,
                staffId: $staffId,
                roomId: $roomId,
                chairId: $chairId,
                ignoreAppointmentId: $appointment->id
            );

            $appointment->update([
                'staff_id' => $staffId,
                'room_id' => $roomId,
                'chair_id' => $chairId,
                'appointment_date' => $newStart,
                'end_time' => $newEnd,
            ]);

            return $appointment->fresh();
        });
    }

    public function checkIn(Appointment $appointment): Appointment
    {
        $appointment->update([
            'status' => 'checked_in',
            'check_in_time' => now(),
        ]);

        return $appointment->fresh();
    }

    public function markNoShow(Appointment $appointment, ?string $reason = null): Appointment
    {
        $appointment->update([
            'status' => 'no_show',
            'no_show_reason' => $reason,
        ]);

        return $appointment->fresh();
    }

    public function cancel(Appointment $appointment, ?string $reason = null): Appointment
    {
        $appointment->update([
            'status' => 'cancelled',
            'notes' => trim(($appointment->notes ? $appointment->notes . "\n" : '') . ($reason ? "Cancelled: {$reason}" : 'Cancelled')),
        ]);

        return $appointment->fresh();
    }

    /**
     * Lock overlapping active appointments and reject if staff, room, or chair is already booked.
     */
    private function assertNoResourceConflict(
        Carbon $start,
        Carbon $end,
        ?int $staffId = null,
        ?int $roomId = null,
        ?int $chairId = null,
        ?int $ignoreAppointmentId = null
    ): void {
        if (!$staffId && !$roomId && !$chairId) {
            return;
        }

        $overlapBase = Appointment::query()
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->when($ignoreAppointmentId, fn ($q) => $q->where('id', '!=', $ignoreAppointmentId))
            ->where('appointment_date', '<', $end)
            ->where('end_time', '>', $start)
            ->lockForUpdate();

        if ($staffId && (clone $overlapBase)->where('staff_id', $staffId)->exists()) {
            throw ValidationException::withMessages([
                'staff_id' => 'Selected staff member is already booked for this time slot.',
            ]);
        }

        if ($roomId && (clone $overlapBase)->where('room_id', $roomId)->exists()) {
            throw ValidationException::withMessages([
                'room_id' => 'Selected room is already booked for this time slot.',
            ]);
        }

        if ($chairId && (clone $overlapBase)->where('chair_id', $chairId)->exists()) {
            throw ValidationException::withMessages([
                'chair_id' => 'Selected chair is already booked for this time slot.',
            ]);
        }
    }
}
