<?php

namespace Tests\Feature\Portal;

use App\Models\Appointment;
use App\Models\AppointmentStatus;
use App\Models\User;
use Tests\Fixtures\Seeders\WorkflowFixtureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AutoCancelNoShowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(
            now()
                ->setDate(2026, 10, 16)
                ->setTime(12, 0, 0)
        );

        $this->seed(WorkflowFixtureSeeder::class);

        config()->set(
            'appointments_auto_cancel.enabled',
            true
        );

    }

    private function bookedFixture(
        string $code = 'LH000006'
    ): Appointment {
        $appointment = Appointment::query()
            ->where('appointment_code', $code)
            ->firstOrFail();

        $appointment->update([
            'appointment_status_id' =>
            AppointmentStatus::query()
                ->where('name', 'BOOKED')
                ->value('id'),

            'cancelled_at' => null,
            'cancellation_reason' => null,
        ]);

        return $appointment->fresh();
    }

    public function test_no_show_expires_exactly_fifteen_minutes_after_the_booked_slot_starts(): void
    {
        $this->withoutVite();
        $appointment = $this->bookedFixture();
        $schedule = $appointment->appointmentTimeSlot->doctorSchedule;
        $this->travelTo($appointment->appointment_date->copy()->setTime(8, 0));
        $schedule->update(['shift_code' => 'MORNING']);
        app(\App\Services\DoctorShiftHours::class)->update([
            'morning_start' => '08:00', 'morning_end' => '11:30',
            'afternoon_start' => '13:30', 'afternoon_end' => '17:00',
        ]);
        $this->assertSame('11:30:00', $schedule->fresh()->end_time);
        $end = $appointment->appointment_date->copy()->setTime(8, 45);
        $this->actingAs($appointment->patient->user);

        $this->travelTo($end->copy()->subSecond());
        $this->artisan('appointments:expire-unattended')->assertExitCode(0);
        $this->assertSame('BOOKED', $appointment->fresh()->appointmentStatus->name);
        $this->assertNull($appointment->fresh()->receptionUnavailableReason());
        $this->get(route('patient.appointments'))->assertOk()->assertSee($appointment->appointment_code);
        $this->get(route('patient.appointments.show', $appointment))->assertOk()->assertSee($appointment->appointment_code);

        $this->travelTo($end);
        $this->actingAs(User::where('business_code', 'QT000001')->firstOrFail());
        $this->post(route('admin.appointments.check-in', $appointment))->assertSessionHasErrors('appointment');
        $this->assertFalse($appointment->medicalVisit()->exists());
        $this->artisan('appointments:expire-unattended')->assertExitCode(0);
        $this->assertSame('CANCELLED', $appointment->fresh()->appointmentStatus->name);
        $this->assertStringContainsString('08:45', $appointment->fresh()->cancellation_reason);
        $this->actingAs($appointment->patient->user);
        $this->get(route('patient.appointments'))->assertOk()->assertDontSee($appointment->appointment_code);
        $this->get(route('patient.appointments.show', $appointment))->assertOk()->assertSee('Đã hủy');
    }

    public function test_expired_booked_appointment_is_cancelled_and_audited(): void
    {
        $appointment = $this->bookedFixture();
        $this->travelTo($appointment->noShowDeadline());

        $this->assertFalse(
            $appointment->medicalVisit()->exists()
        );

        $this->artisan(
            'appointments:expire-unattended'
        )->assertExitCode(0);

        $appointment->refresh();

        $this->assertSame(
            'CANCELLED',
            $appointment->appointmentStatus->name
        );

        $this->assertStringStartsWith(
            '[AUTO_NO_SHOW]',
            (string) $appointment->cancellation_reason
        );

        $this->assertNotNull(
            $appointment->cancelled_at
        );

        $this->assertDatabaseHas(
            'audit_logs',
            [
                'entity_type' => 'Appointment',
                'entity_id' => $appointment->id,
                'action' => 'AUTO_CANCEL_NO_SHOW',
            ]
        );
    }

    public function test_appointment_with_medical_visit_is_not_cancelled(): void
    {
        $appointment = $this->bookedFixture(
            'LH000001'
        );
        $this->travelTo($appointment->appointment_date->copy()->setTime(12, 0));

        $this->assertTrue(
            $appointment->medicalVisit()->exists()
        );

        $this->artisan(
            'appointments:expire-unattended'
        )->assertExitCode(0);

        $this->assertSame(
            'BOOKED',
            $appointment->fresh()
                ->appointmentStatus->name
        );
    }

    public function test_dry_run_does_not_write(): void
    {
        $appointment = $this->bookedFixture();
        $this->travelTo($appointment->noShowDeadline());

        $this->artisan(
            'appointments:expire-unattended',
            ['--dry-run' => true]
        )->assertExitCode(0);

        $this->assertSame(
            'BOOKED',
            $appointment->fresh()
                ->appointmentStatus->name
        );

        $this->assertSame(
            0,
            DB::table('audit_logs')
                ->where(
                    'entity_id',
                    $appointment->id
                )
                ->where(
                    'action',
                    'AUTO_CANCEL_NO_SHOW'
                )
                ->count()
        );
    }

    public function test_an_afternoon_booking_expires_fifteen_minutes_after_its_slot_starts(): void
    {
        $appointment = $this->bookedFixture();
        $slot = $appointment->appointmentTimeSlot;
        $slot->doctorSchedule->update(['start_time' => '13:30:00', 'end_time' => '18:00:00']);
        $slot->update(['start_time' => '14:00:00', 'end_time' => '14:30:00']);
        $deadline = $appointment->appointment_date->copy()->setTime(14, 15);
        $this->travelTo($deadline->copy()->subSecond());
        $this->artisan('appointments:expire-unattended')->assertExitCode(0);
        $this->assertSame('BOOKED', $appointment->fresh()->appointmentStatus->name);

        $this->travelTo($deadline);
        $this->artisan('appointments:expire-unattended')->assertExitCode(0);
        $this->assertSame('CANCELLED', $appointment->fresh()->appointmentStatus->name);
    }

    public function test_running_twice_does_not_duplicate_audit(): void
    {
        $appointment = $this->bookedFixture();
        $this->travelTo($appointment->noShowDeadline());

        $this->artisan(
            'appointments:expire-unattended'
        )->assertExitCode(0);

        $this->artisan(
            'appointments:expire-unattended'
        )->assertExitCode(0);

        $this->assertSame(
            1,
            DB::table('audit_logs')
                ->where(
                    'entity_id',
                    $appointment->id
                )
                ->where(
                    'action',
                    'AUTO_CANCEL_NO_SHOW'
                )
                ->count()
        );
    }
}
