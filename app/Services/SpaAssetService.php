<?php

namespace App\Services;

use App\Models\CustomerComplaint;
use App\Models\Equipment;
use App\Models\SpaRoom;
use App\Models\SpaSession;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SpaAssetService
{
    /**
     * Book a spa session preventing room and therapist double booking.
     */
    public function bookSpaSession(array $data): SpaSession
    {
        $start = Carbon::parse($data['start_time']);
        $end = Carbon::parse($data['end_time']);

        if ($end->lessThanOrEqualTo($start)) {
            throw ValidationException::withMessages(['end_time' => 'End time must be after start time.']);
        }

        return DB::transaction(function () use ($data, $start, $end) {
            $overlap = SpaSession::whereNotIn('status', ['cancelled'])
                ->where('start_time', '<', $end)
                ->where('end_time', '>', $start)
                ->lockForUpdate();

            if ((clone $overlap)->where('spa_room_id', $data['spa_room_id'])->exists()) {
                throw ValidationException::withMessages(['spa_room_id' => 'Spa room is already booked for this slot.']);
            }

            if ((clone $overlap)->where('therapist_id', $data['therapist_id'])->exists()) {
                throw ValidationException::withMessages(['therapist_id' => 'Therapist is already booked for this slot.']);
            }

            return SpaSession::create([
                'company_id' => $data['company_id'],
                'branch_id' => $data['branch_id'],
                'customer_id' => $data['customer_id'],
                'partner_customer_id' => $data['partner_customer_id'] ?? null,
                'spa_room_id' => $data['spa_room_id'],
                'therapist_id' => $data['therapist_id'],
                'service_id' => $data['service_id'] ?? null,
                'appointment_id' => $data['appointment_id'] ?? null,
                'session_type' => $data['session_type'] ?? 'massage',
                'start_time' => $start,
                'end_time' => $end,
                'status' => 'scheduled',
                'notes' => $data['notes'] ?? null,
            ]);
        });
    }

    public function completeSpaSession(SpaSession $session): SpaSession
    {
        return DB::transaction(function () use ($session) {
            $session->update(['status' => 'completed']);
            SpaRoom::whereKey($session->spa_room_id)->update(['cleaning_status' => 'cleaning_required']);
            return $session->fresh('room');
        });
    }

    public function calculateStraightLineBookValue(Equipment $equipment, ?Carbon $asOf = null): float
    {
        $asOfDate = $asOf ?? now();
        $days = (int) floor($equipment->purchase_date->diffInDays($asOfDate));
        $years = max(0, $days / 365.0);
        $depreciation = (float) $equipment->purchase_cost * ((float) $equipment->depreciation_rate / 100) * $years;

        return round(max(0.0, (float) $equipment->purchase_cost - $depreciation), 2);
    }

    public function resolveComplaint(CustomerComplaint $complaint, string $resolutionNotes, ?int $resolvedBy = null): CustomerComplaint
    {
        $complaint->update([
            'status' => 'resolved',
            'resolution_notes' => $resolutionNotes,
            'resolved_by' => $resolvedBy,
            'resolved_at' => now(),
        ]);

        return $complaint->fresh();
    }
}
