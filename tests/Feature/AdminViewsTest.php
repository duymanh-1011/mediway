<?php

namespace Tests\Feature;

use App\Models\AdminDisplay;
use App\Models\MedicalVisit;
use App\Models\Payable;
use App\Models\ServiceResult;
use App\Models\User;
use App\Models\VisitStatus;
use Tests\Fixtures\Seeders\WorkflowFixtureSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminViewsTest extends TestCase
{
    use RefreshDatabase;

    private const UNTRANSLATED_UI_PATTERN = '/\b(ACTIVE|INACTIVE|PENDING|PROCESSING|COMPLETED|CANCELLED|PAID|UNPAID|WAITING|CALLED|IN_SERVICE|RETURN_AFTER_SERVICE|Dashboard|Administration System|KIOSK|Kiosk|SUCCESS|Slot|slot|Check-in|check-in|IP Address|User Agent|FILE|file)\b/';

    public function test_admin_sidebar_uses_parent_pages_and_one_status_settings_entry(): void
    {
        $this->seed(WorkflowFixtureSeeder::class);
        $this->withoutVite();
        $this->actingAs(User::where('business_code', 'QT000001')->firstOrFail());
        $groups = [
            'appointment' => 'lịch hẹn', 'visit' => 'lượt khám', 'queue' => 'hàng đợi',
            'service' => 'dịch vụ', 'payment' => 'thanh toán',
        ];
        $settings = route('admin.status-settings.index');

        $response = $this->get(route('admin.dashboard'))->assertOk();
        preg_match('/<aside\b.*?<\/aside>/s', $response->getContent(), $sidebar);
        $this->assertStringContainsString('Nhóm dịch vụ y tế', $sidebar[0]);
        $this->assertStringContainsString('href="'.$settings.'"', $sidebar[0]);
        $this->assertSame(1, substr_count($sidebar[0], 'Cấu hình trạng thái'));
        foreach (['patient-medical-history', 'personal-health-records', 'medical-services', 'diseases',
            'clinical-notes', 'diagnoses', 'conclusions', 'service-results', 'prescriptions',
            ...array_map(fn ($group) => $group.'-statuses', array_keys($groups))] as $removed) {
            $this->assertStringNotContainsString('href="'.route('admin.'.$removed.'.index').'"', $sidebar[0]);
        }

        foreach ($groups as $group => $label) {
            $sectionUrl = route('admin.status-settings.index', ['group' => $group]);
            $page = $this->get($sectionUrl)->assertOk()->assertSeeText('Danh sách trạng thái '.$label);
            $status = $page->viewData('statuses')->first();
            $detail = route('admin.'.$group.'-statuses.show', $status);
            $edit = route('admin.'.$group.'-statuses.edit', $status);
            $page->assertSee('href="'.$detail.'"', false)->assertSee('href="'.$edit.'"', false);
            $this->get($detail)->assertOk()->assertSee('href="'.$sectionUrl.'"', false);
            $this->get($edit)->assertOk()->assertSee('href="'.$sectionUrl.'"', false);
        }

        $this->get(route('admin.status-settings.index', ['group' => 'payment', 'is_active' => '1', 'permission' => '1']))
            ->assertOk()->assertViewHas('statuses', fn ($statuses) => $statuses->isNotEmpty()
                && $statuses->every(fn ($status) => $status->is_active && $status->allows_service_execution));

        $status = VisitStatus::firstOrFail();
        $this->put(route('admin.visit-statuses.update', $status), [
            'description' => 'Mô tả cập nhật từ trang cấu hình',
            'is_active' => (int) $status->is_active,
            'allows_transition' => (int) $status->allows_transition,
            'process_order' => $status->process_order,
        ])->assertRedirect(route('admin.visit-statuses.show', $status));
        $this->get(route('admin.status-settings.index', ['group' => 'visit', 'q' => 'Mô tả cập nhật từ trang cấu hình']))
            ->assertOk()->assertViewHas('statuses', fn ($statuses) => $statuses->total() === 1 && $statuses->first()->is($status));
    }

    public function test_admin_get_routes_render_without_server_errors(): void
    {
        $this->seed(WorkflowFixtureSeeder::class);
        $this->withoutVite();
        $this->get(route('admin.login'))->assertOk();
        $this->actingAs(User::where('business_code', 'QT000001')->firstOrFail());
        $tables = [
            'users' => 'users', 'administrators' => 'administrators', 'roles' => 'roles', 'patients' => 'patients',
            'personal-health-records' => 'personal_health_records', 'doctors' => 'doctors', 'employees' => 'employees',
            'specialties' => 'specialties', 'examination-rooms' => 'examination_rooms', 'service-groups' => 'service_groups',
            'medical-services' => 'medical_services', 'disease-groups' => 'disease_groups', 'diseases' => 'diseases', 'medicines' => 'medicines',
            'appointment-statuses' => 'appointment_statuses', 'doctor-schedules' => 'doctor_schedules', 'appointment-time-slots' => 'appointment_time_slots',
            'service-result-templates' => 'service_result_templates',
            'appointments' => 'appointments', 'visit-statuses' => 'visit_statuses', 'queue-statuses' => 'queue_statuses',
            'visits' => 'medical_visits', 'queues' => 'examination_room_queues', 'clinical-notes' => 'visit_clinical_notes',
            'diagnoses' => 'visit_diagnoses', 'conclusions' => 'visit_conclusions', 'service-statuses' => 'service_statuses',
            'payment-statuses' => 'payment_statuses', 'service-orders' => 'service_orders', 'service-results' => 'service_results',
            'prescriptions' => 'prescriptions', 'payables' => 'payables', 'payment-transactions' => 'payment_transactions', 'audit-logs' => 'audit_logs',
        ];
        $fee = Payable::where('payable_code', 'PT000012')->sole();
        $qr = \App\Models\QrPayment::create(['medical_visit_id' => $fee->medical_visit_id,
            'created_by_employee_id' => \App\Models\Employee::where('employee_code', 'NV000004')->sole()->id,
            'provider' => 'demo', 'order_code' => 1234567890, 'status' => 'PENDING', 'amount' => (int) $fee->amount, 'expires_at' => now()->addMinutes(10)]);
        $qr->items()->create(['payable_id' => $fee->id, 'description' => 'Dịch vụ', 'amount' => (int) $fee->amount]);
        $checked = 0;
        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            if (! $name || ! str_starts_with($name, 'admin.') || ! in_array('GET', $route->methods(), true) || str_contains($name, 'document')) {
                continue;
            }
            if ($name === 'admin.doctor-schedules.month.template' && ! extension_loaded('zip')) {
                continue;
            }
            $module = explode('.', $name)[1];
            $parameters = [];
            foreach ($route->parameterNames() as $parameter) {
                $table = match ($parameter) {
                    'payment' => 'qr_payments',
                    'visit', 'medicalVisit' => 'medical_visits',
                    'doctorSchedule' => 'doctor_schedules', 'appointmentTimeSlot' => 'appointment_time_slots',
                    'serviceOrderItem' => 'service_order_items', 'payable' => 'payables',
                    default => $tables[$module] ?? null,
                };
                $this->assertNotNull($table, 'Thiếu fixture cho route '.$name);
                $parameters[$parameter] = DB::table($table)->value('id');
            }
            $response = $this->get(route($name, $parameters));
            if ($response->getStatusCode() >= 500) {
                $this->withoutExceptionHandling()->get(route($name, $parameters));
            }
            $this->assertLessThan(500, $response->getStatusCode(), $name.': '.substr(strip_tags($response->getContent()), 0, 300));
            if ($response->getStatusCode() === 200 && str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
                $text = $this->interfaceText($response->getContent());
                preg_match_all(self::UNTRANSLATED_UI_PATTERN, $text, $matches);
                $this->assertSame([], array_values(array_unique($matches[0])), 'Nhãn chưa Việt hóa: '.$name);
            }
            $checked++;
        }
        $this->assertGreaterThan(100, $checked);
    }

    public function test_schedule_import_template_route_is_available_when_zip_extension_is_installed(): void
    {
        if (! extension_loaded('zip')) {
            $this->markTestSkipped('Môi trường PHP hiện tại thiếu ext-zip; kiểm thử tải mẫu Excel cần được chạy trên staging có ext-zip.');
        }

        $this->seed(WorkflowFixtureSeeder::class);
        $this->withoutVite();
        $this->actingAs(User::where('business_code', 'QT000001')->firstOrFail());
        $this->get(route('admin.doctor-schedules.month.template'))->assertOk();
    }

    public function test_catalog_and_status_pages_display_vietnamese_labels(): void
    {
        $this->seed(WorkflowFixtureSeeder::class);
        $this->withoutVite();
        $this->actingAs(User::where('business_code', 'QT000001')->firstOrFail());
        $untranslated = [];
        foreach (['dashboard', 'medical-services.index', 'service-groups.index', 'appointments.index', 'visits.index', 'queues.index', 'service-orders.index', 'payables.index', 'payment-transactions.index', 'appointment-statuses.index', 'visit-statuses.index', 'queue-statuses.index', 'payment-statuses.index', 'service-statuses.index'] as $route) {
            $response = $this->get(route('admin.'.$route))->assertOk();
            $visibleText = $this->interfaceText($response->getContent());
            preg_match_all(self::UNTRANSLATED_UI_PATTERN, $visibleText, $matches);
            if ($matches[0]) {
                $untranslated[$route] = array_values(array_unique($matches[0]));
            }
        }
        $this->assertSame([], $untranslated);
    }

    public function test_localization_covers_the_unpaid_payment_confirmation_form(): void
    {
        $this->seed(WorkflowFixtureSeeder::class);
        $this->withoutVite();
        $this->actingAs(User::where('business_code', 'QT000001')->firstOrFail());
        $payable = Payable::where('payable_code', 'PT000004')->firstOrFail();
        $this->travelTo($payable->medicalVisit->appointment->appointment_date->copy()->setTime(10, 0));

        $response = $this->get(route('admin.payables.payment-transactions.create', $payable))->assertOk();
        $text = $this->interfaceText($response->getContent());
        $this->assertStringContainsString('giao dịch thành công', preg_replace('/\s+/', ' ', $text));
        $this->assertStringNotContainsString('SUCCESS', $text);
        $this->assertStringNotContainsString('PAID', $text);
        $this->assertSame('UNPAID', $payable->fresh()->paymentStatus->name);
    }

    public function test_localization_covers_employee_validation_messages_and_field_names(): void
    {
        $this->seed(WorkflowFixtureSeeder::class);
        $this->withoutVite();
        $this->actingAs(User::where('business_code', 'QT000001')->firstOrFail());

        $this->from(route('admin.employees.create'))->post(route('admin.employees.store'), [
            'full_name' => 'Nhân viên kiểm thử', 'status' => 'ACTIVE', 'employee_type' => 'CASHIER', 'department' => 'Thu ngân',
        ])->assertRedirect(route('admin.employees.create'))->assertSessionHasErrors([
            'phone' => 'Vui lòng chọn tài khoản nhân viên có sẵn hoặc nhập số điện thoại mới.',
            'department' => 'Phòng ban không còn là thông tin phân loại hồ sơ nhân viên.',
            'employee_type' => 'Loại nhân viên đã được gỡ bỏ; mọi nhân viên được phép làm việc ở quầy tiếp đón và thu ngân.',
        ]);

        $html = $this->get(route('admin.employees.create'))->assertOk()->getContent();
        $this->assertStringNotContainsString('name="department"', $html);
        $this->assertStringNotContainsString('name="employee_type"', $html);
    }

    public function test_localization_translates_reception_sources_and_historical_descriptions_without_rewriting_data(): void
    {
        $this->seed(WorkflowFixtureSeeder::class);
        $this->withoutVite();
        $this->actingAs(User::where('business_code', 'QT000001')->firstOrFail());
        $visit = MedicalVisit::where('reception_source', 'KIOSK')->firstOrFail();
        $log = DB::table('audit_logs')->where('description', 'Kiosk xác nhận check-in')->first();
        $this->assertNotNull($log);

        $this->get(route('admin.visits.index'))->assertOk()
            ->assertSee('Máy tự phục vụ')->assertSee('value="KIOSK"', false);
        $this->get(route('admin.visits.show', $visit))->assertOk()->assertSee('Máy tự phục vụ');
        $this->get(route('admin.audit-logs.show', $log->id))->assertOk()
            ->assertSee('Máy tự phục vụ xác nhận tiếp nhận')->assertSee('Địa chỉ IP')->assertSee('Thông tin trình duyệt');

        $this->assertSame('KIOSK', $visit->fresh()->reception_source);
        $this->assertDatabaseHas('audit_logs', ['id' => $log->id, 'description' => 'Kiosk xác nhận check-in']);
        $this->assertSame('Chưa có vai trò Nhân viên.', AdminDisplay::text('Chưa có vai trò Employee.'));
    }

    public function test_service_result_actions_use_shared_buttons_and_edit_has_a_header_back_link(): void
    {
        $this->seed(WorkflowFixtureSeeder::class);
        $this->withoutVite();
        $this->actingAs(User::where('business_code', 'QT000001')->firstOrFail());
        $result = ServiceResult::query()->firstOrFail();
        // This presentation fixture must remain editable; closed visits are tested separately.
        $result->serviceOrderItem->serviceOrder->medicalVisit->update([
            'visit_status_id' => VisitStatus::where('name', 'IN_EXAMINATION')->value('id'),
        ]);
        $pages = [];
        foreach (['show', 'edit'] as $page) {
            $response = $this->get(route('admin.service-results.'.$page, $result->id))->assertOk();
            $document = new DOMDocument;
            $previous = libxml_use_internal_errors(true);
            $document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NONET);
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
            $pages[$page] = new DOMXPath($document);
        }
        $editLink = $pages['show']->query('//main//a[@href="'.route('admin.service-results.edit', $result->id).'" and contains(@class,"admin-btn-secondary")]');
        $this->assertCount(1, $editLink);
        $this->assertSame('Sửa', trim($editLink->item(0)->textContent));
        $orderUrl = route('admin.service-orders.show', $result->serviceOrderItem->serviceOrder);
        $this->assertCount(1, $pages['show']->query('//main//a[@href="'.$orderUrl.'" and contains(@class,"admin-btn-secondary")]'));
        $backLink = $pages['edit']->query('//main//div[contains(@class,"result-header")]//a[@href="'.route('admin.service-results.show', $result->id).'" and contains(@class,"admin-btn-secondary") and not(ancestor::form)]');
        $this->assertCount(1, $backLink);
        $this->assertSame('← Quay lại', trim($backLink->item(0)->textContent));
        $this->assertCount(1, $pages['edit']->query('//main//form[@action="'.route('admin.service-results.update', $result->id).'"]//button[@type="submit" and contains(@class,"admin-btn-primary")]'));
        $this->assertCount(0, $pages['edit']->query('//nav[contains(@class,"admin-breadcrumb")]//a[contains(@class,"admin-btn")]'));
    }

    public function test_shared_admin_confirmation_dialog_is_centered(): void
    {
        $this->seed(WorkflowFixtureSeeder::class);
        $this->withoutVite();
        $this->actingAs(User::where('business_code', 'QT000001')->firstOrFail())
            ->get(route('admin.medicines.index'))->assertOk()
            ->assertSee('<dialog id="admin-confirm-dialog" class="admin-confirm-dialog"', false);

        $styles = file_get_contents(resource_path('css/admin-presentation.css'));
        $this->assertMatchesRegularExpression('/\.admin-confirm-dialog\s*\{[^}]*position:\s*fixed;[^}]*inset:\s*0;[^}]*margin:\s*auto;/s', $styles);
    }

    private function interfaceText(string $html): string
    {
        $html = preg_replace('/<(script|style)\b[^>]*>[\s\S]*?<\/\1>/i', '', $html);
        preg_match_all('/\b(?:placeholder|title|aria-label|alt)\s*=\s*["\']([^"\']*)["\']/u', $html, $attributes);

        return html_entity_decode(strip_tags($html).' '.implode(' ', $attributes[1]));
    }
}
