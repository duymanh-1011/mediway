<?php

namespace Tests\Feature\Portal;

use App\Models\Appointment;
use App\Models\Payable;
use App\Models\PaymentStatus;
use App\Models\User;
use Tests\Fixtures\Seeders\WorkflowFixtureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PatientNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_notifications_only_include_current_patients_appointments_and_support_category_filter(): void
    {
        $this->seed(WorkflowFixtureSeeder::class);
        $this->withoutVite();
        $patient = User::where('business_code', 'BN000001')->firstOrFail();
        $other = User::where('business_code', 'BN000002')->firstOrFail();
        $own = Appointment::where('patient_id', $patient->patient->id)->orderByDesc('updated_at')->firstOrFail();
        $others = Appointment::where('patient_id', $other->patient->id)->orderByDesc('updated_at')->firstOrFail();

        $this->actingAs($patient)->get(route('patient.notifications', ['danh-muc' => 'lich-hen']))
            ->assertOk()->assertSee($own->appointment_code)->assertDontSee($others->appointment_code);
        $this->get(route('patient.notifications', ['danh-muc' => 'he-thong']))
            ->assertOk()->assertDontSee($own->appointment_code);
        $this->actingAs($other)->get(route('patient.notifications', ['danh-muc' => 'lich-hen']))
            ->assertOk()->assertSee($others->appointment_code)->assertDontSee($own->appointment_code);
    }

    public function test_inbox_prioritizes_unread_notifications_and_sorts_each_group_newest_first(): void
    {
        $this->seed(WorkflowFixtureSeeder::class);
        $this->withoutVite();
        $patient = User::where('business_code', 'BN000001')->firstOrFail();
        $entries = [
            ['Tin chưa đọc cũ', '2090-02-01 08:00:00', null],
            ['Tin đã đọc mới', '2090-02-04 08:00:00', '2090-02-04 08:01:00'],
            ['Tin chưa đọc cùng giờ A', '2090-02-02 08:00:00', null],
            ['Tin đã đọc cũ', '2090-02-03 08:00:00', '2090-02-05 08:01:00'],
            ['Tin chưa đọc cùng giờ B', '2090-02-02 08:00:00', null],
        ];
        foreach ($entries as [$title, $occurredAt, $readAt]) {
            DB::table('patient_notification_inbox')->insert([
                'patient_id' => $patient->patient->id, 'event_key' => substr(hash('sha256', $title), 0, 60),
                'title' => $title, 'category' => 'Hệ thống', 'description' => '',
                'target_path' => '/thong-bao', 'occurred_at' => $occurredAt, 'read_at' => $readAt,
            ]);
        }
        $expected = [
            'Tin chưa đọc cùng giờ B', 'Tin chưa đọc cùng giờ A', 'Tin chưa đọc cũ',
            'Tin đã đọc mới', 'Tin đã đọc cũ',
        ];

        $this->actingAs($patient);
        foreach (['tat-ca', 'he-thong'] as $category) {
            $this->get(route('patient.notifications', ['danh-muc' => $category]))
                ->assertOk()->assertSeeTextInOrder($expected);
        }
    }

    public function test_unread_popup_opens_an_outstanding_charge_and_marks_it_read(): void
    {
        $this->seed(WorkflowFixtureSeeder::class);
        $this->withoutVite();
        $patient = User::where('business_code', 'BN000001')->firstOrFail();
        $other = User::where('business_code', 'BN000002')->firstOrFail();
        $payable = Payable::whereHas('medicalVisit', fn ($visit) => $visit->where('patient_id', $patient->patient->id))->firstOrFail();
        $payable->transactions()->delete();
        $payable->update(['payment_status_id' => PaymentStatus::where('name', 'UNPAID')->value('id')]);

        $response = $this->actingAs($patient)->getJson(route('patient.notifications'))->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $alert = collect($response->json('unread'))->firstWhere('category', 'Thanh toán');
        $this->assertNotNull($alert);
        $this->assertArrayNotHasKey('description', $alert);
        $this->post(route('patient.notifications.open'), ['notification_key' => $alert['key']])
            ->assertRedirect(route('patient.payments.index').'#khoan-thu-'.$payable->id);
        $this->getJson(route('patient.notifications'))->assertOk()->assertJsonMissing(['key' => $alert['key']]);
        $this->actingAs($other)->post(route('patient.notifications.open'), ['notification_key' => $alert['key']])->assertNotFound();
        $this->delete(route('patient.notifications.destroy'), ['notification_key' => $alert['key']])->assertNotFound();
        $this->actingAs($patient)->get(route('patient.notifications'))->assertOk()->assertSee($alert['key'])->assertSeeText('Đã đọc');
        $this->post(route('patient.notifications.open'), ['notification_key' => $alert['key']])->assertRedirect();
        $this->assertSame(1, \App\Models\AuditLog::where('action', 'PATIENT_NOTIFICATION_READ')->where('entity_business_code', $alert['key'])->count());
        $this->delete(route('patient.notifications.destroy'), ['notification_key' => $alert['key']])->assertRedirect();
        $this->get(route('patient.notifications'))->assertOk()->assertDontSee($alert['key']);
        $this->post(route('patient.notifications.open'), ['notification_key' => $alert['key']])->assertNotFound();
    }
}
