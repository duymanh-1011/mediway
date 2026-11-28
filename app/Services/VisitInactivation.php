<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\MedicalVisit;
use App\Models\QueueStatus;
use App\Models\VisitStatus;

class VisitInactivation
{
    /** The caller holds the visit row lock throughout this transition. */
    public function stop(MedicalVisit $visit, string $reason, ?\App\Models\User $actor = null): void
    {
        $old = $visit->status?->name;
        if (! in_array($old, MedicalVisit::OPEN_STATES, true)) {
            return;
        }
        $inactive = VisitStatus::where('name', 'INACTIVE')->firstOrFail();
        $queueStatus = QueueStatus::where('name', 'INACTIVE')->firstOrFail();
        $visit->queues()->whereHas('status', fn ($q) => $q->whereIn('name', ['WAITING', 'CALLED', 'SKIPPED', 'IN_SERVICE']))
            ->update(['queue_status_id' => $queueStatus->id]);
        $visit->update(['visit_status_id' => $inactive->id]);
        if (in_array($visit->appointment?->appointmentStatus?->name, ['BOOKED', 'CHECKED_IN', 'IN_EXAMINATION'], true)) {
            $visit->synchronizeAppointment('CANCELLED');
        }
        AuditLog::create([
            'user_id' => $actor?->id, 'role_name_snapshot' => $actor?->role?->name, 'action' => 'STATUS_CHANGE', 'entity_type' => 'medical_visits',
            'entity_id' => $visit->id, 'entity_business_code' => $visit->visit_code,
            'old_values' => ['status' => $old], 'new_values' => ['status' => 'INACTIVE'],
            'description' => $reason, 'performed_at' => now(),
        ]);
    }
}
