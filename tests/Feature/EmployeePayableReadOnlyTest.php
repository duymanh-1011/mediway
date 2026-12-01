<?php

namespace Tests\Feature;

use App\Models\Payable;
use App\Models\PaymentStatus;
use App\Models\PaymentTransaction;
use App\Models\User;
use Tests\Fixtures\Seeders\WorkflowFixtureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeePayableReadOnlyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(WorkflowFixtureSeeder::class);
        $this->withoutVite();
        $this->withSession(['employee_workspace_mode' => 'cashier']);
    }

    private function account(string $code): User
    {
        return User::where('business_code', $code)->firstOrFail();
    }

    private function searchUrl(string $keyword, array $filters = []): string
    {
        $response = $this->post(route('employee.payments.filter'), ['q' => $keyword, ...$filters]);
        $response->assertRedirect();
        $url = $response->headers->get('Location');
        parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $query);
        $this->assertArrayNotHasKey('q', $query);
        $this->assertArrayHasKey('search', $query);

        return $url;
    }

    public function test_detail_combines_payable_and_transaction_without_conflating_status_or_amount(): void
    {
        $payable = Payable::whereHas('transactions')->with('transactions')->firstOrFail();
        $transaction = $payable->transactions->first();
        \Illuminate\Support\Facades\DB::table('payment_transactions')->where('id', $transaction->id)->update([
            'transaction_result' => 'FAILED', 'amount' => 12345, 'collected_by_employee_id' => null,
        ]);
        \Illuminate\Support\Facades\DB::table('payables')->where('id', $payable->id)->update(['amount' => 67890, 'notes' => 'Ghi chú đối chiếu riêng']);
        $this->actingAs($this->account('NV000004'));
        foreach (['UNPAID' => 'Chưa thanh toán', 'PENDING' => 'Chờ xác nhận', 'PAID' => 'Đã thanh toán', 'CANCELLED' => 'Đã hủy'] as $state => $label) {
            $status = PaymentStatus::where('name', $state)->firstOrFail();
            \Illuminate\Support\Facades\DB::table('payables')->where('id', $payable->id)->update(['payment_status_id' => $status->id]);
            $this->get(route('employee.payments.show', ['payable' => $payable, 'q' => 'kiemthu', 'page' => 2]))
                ->assertOk()->assertSee('Thông tin khoản thu và thanh toán')->assertSee($label)
                ->assertSee('Thất bại')->assertSee('67.890')->assertSee('12.345')->assertSee('Không ghi nhận / tự động')
                ->assertSee('Ghi chú đối chiếu riêng')->assertDontSee('q=kiemthu')->assertSee('page=2')
                ->assertDontSee('Thông tin giao dịch gần nhất');
        }
        $cashier = $this->account('NV000002');
        $this->flushSession();
        $this->actingAsEmployeeWorkspace($cashier, 'cashier')->get(route('employee.payments.show', $payable))->assertOk();
        $this->post(route('employee.workspace.select'), ['workspace' => 'reception'])->assertRedirect(route('employee.home'));
        $this->get(route('employee.payments.show', $payable))->assertForbidden();
    }

    public function test_detail_retains_expandable_history_and_restricts_receipt_links(): void
    {
        $transactions = PaymentTransaction::where('payment_method', 'CASH')->whereHas('payable')->take(2)->get();
        $payable = $transactions[0]->payable;
        \Illuminate\Support\Facades\DB::table('payment_transactions')->where('id', $transactions[0]->id)->update(['payable_id' => $payable->id, 'transaction_result' => 'SUCCESS']);
        \Illuminate\Support\Facades\DB::table('payment_transactions')->where('id', $transactions[1]->id)->update(['payable_id' => $payable->id, 'transaction_result' => 'FAILED']);
        $response = $this->actingAs($this->account('NV000004'))->get(route('employee.payments.show', $payable))->assertOk()
            ->assertSee('<details>', false)->assertSee($transactions[0]->transaction_code)->assertSee($transactions[1]->transaction_code)
            ->assertSee('Thất bại')->assertSee('Thành công')->assertSee(route('employee.payments.receipt', $transactions[0]->id), false)
            ->assertDontSee(route('employee.payments.receipt', $transactions[1]->id), false);
    }

    public function test_detail_without_transactions_or_notes_has_no_receipt_or_history(): void
    {
        $payable = Payable::whereDoesntHave('transactions')->firstOrFail();
        \Illuminate\Support\Facades\DB::table('payables')->where('id', $payable->id)->update(['notes' => null]);
        $this->actingAs($this->account('NV000004'))->get(route('employee.payments.show', $payable))->assertOk()
            ->assertSee('Thông tin khoản thu và thanh toán')->assertDontSee('Xem hóa đơn')
            ->assertDontSee('Lịch sử giao dịch (')->assertDontSee('<h3>Ghi chú</h3>', false);
    }

    public function test_cashier_can_open_real_payables_list(): void
    {
        $charge = Payable::where('payable_code', 'PT000012')->sole();
        $patient = $charge->medicalVisit->patient;
        $url = route('employee.payments.patient', $patient);
        $response = $this->actingAs($this->account('NV000004'))->get(route('employee.payments.index'))
            ->assertOk()->assertSee('Danh sách bệnh nhân có khoản phải thu')->assertSee($url)
            ->assertDontSee('PT000012')->assertDontSee('Hủy khoản thu');
        $this->assertSame(1, $response->viewData('patients')->getCollection()->where('id', $patient->id)->count());
        $this->get($url)->assertOk()->assertSee('PT000012')->assertSee('PT000011')->assertDontSee('PT000010')
            ->assertDontSee(route('employee.payments.cancel', $charge))
            ->assertDontSee(route('employee.payments.collect.create', $charge));
        $this->get(route('employee.payments.show', $charge))->assertOk()
            ->assertSee(route('employee.payments.cancel', $charge));
    }

    public function test_list_and_detail_show_compact_real_payment_content(): void
    {
        $cashier = $this->account('NV000004');
        $item = \App\Models\ServiceOrderItem::with(['medicalService', 'payable'])->whereHas('medicalService')->whereHas('payable')->firstOrFail();
        $payable = $item->payable;
        $this->actingAs($cashier)->get(route('employee.payments.patient', $payable->medicalVisit->patient))
            ->assertOk()->assertSee('Phí dịch vụ '.$item->medicalService->name)->assertDontSee('Mã khoản thu / lượt khám');
        $this->get(route('employee.payments.show', $payable))
            ->assertOk()->assertSee('Phí dịch vụ '.$item->medicalService->name)->assertDontSee('Mã lượt khám');
        $this->assertSame('Phí khám', (new Payable(['payment_type' => 'EXAMINATION_FEE']))->displayContent());
        $this->assertSame('Tiền thuốc', (new Payable(['payment_type' => 'MEDICINE_FEE']))->displayContent());
    }

    public function test_employee_can_choose_cashier_workspace_but_other_roles_cannot_open_cashier_list(): void
    {
        $user = $this->account('NV000002');
        $this->actingAsEmployeeWorkspace($user, 'cashier')
            ->get(route('employee.payments.index'))
            ->assertOk();
        $this->post(route('employee.payments.filter'), ['q' => 'PT000012'])->assertRedirect();

        foreach (['BN000001', 'QT000001'] as $code) {
            $this->flushSession()->actingAs(User::where('business_code', $code)->firstOrFail())
                ->get(route('employee.payments.index'))->assertForbidden();
        }
    }

    public function test_guest_patient_and_admin_cannot_open_cashier_list(): void
    {
        $this->get(route('employee.payments.index'))
            ->assertRedirect(route('patient.login'));

        foreach (['BN000001', 'QT000001'] as $code) {
            $this->flushSession();
            $this->actingAs($this->account($code))
                ->get(route('employee.payments.index'))
                ->assertForbidden();
        }
    }

    public function test_search_returns_only_matching_payable(): void
    {
        $patient = Payable::where('payable_code', 'PT000012')->sole()->medicalVisit->patient;
        $result = $this->actingAs($this->account('NV000004'))->get($this->searchUrl('PT000012'))->assertOk();
        $this->assertEquals([$patient->id], $result->viewData('patients')->getCollection()->modelKeys());
        $this->assertEquals(1, $result->viewData('patients')->first()->charge_count);
    }

    public function test_cashier_can_search_payables_by_patient_citizen_id_or_phone(): void
    {
        $payable = Payable::where('payable_code', 'PT000012')->firstOrFail();
        $patient = $payable->medicalVisit->patient;
        $this->actingAs($this->account('NV000004'));

        foreach ([$patient->detail->citizen_id_number, $patient->user->phone] as $keyword) {
            $response = $this->get($this->searchUrl($keyword))
                ->assertOk()->assertSee($patient->patient_code)->assertDontSee('PT000010');
            $this->assertNotEmpty($keyword);
            $this->assertSame([$patient->id], $response->viewData('patients')->getCollection()->modelKeys());
        }
    }

    public function test_search_reference_survives_navigation_and_is_scoped_to_the_cashier_session(): void
    {
        $cashier = $this->account('NV000004');
        $this->actingAs($cashier);
        $payable = Payable::where('payable_code', 'PT000012')->firstOrFail();
        $phone = $payable->medicalVisit->patient->user->phone;
        $url = $this->searchUrl($phone, ['payment_type' => 'SERVICE_FEE']);
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $this->assertStringNotContainsString($phone, $url);
        $detail = route('employee.payments.patient', ['patient' => $payable->medicalVisit->patient, ...$query]);
        $this->get($url)->assertOk()->assertSee($detail);
        $this->get($detail)->assertOk()->assertSee($url);
        $this->get($this->searchUrl('PT000010'))->assertOk()->assertDontSee('PT000012');
        $this->get($url)->assertOk()->assertSee($payable->medicalVisit->patient->patient_code);

        $this->post(route('employee.payments.filter'), ['reset' => 1, 'search' => $query['search']])
            ->assertRedirect(route('employee.payments.index'));
        $this->get($url)->assertRedirect(route('employee.payments.index', ['payment_type' => 'SERVICE_FEE']));
        $this->get(route('employee.payments.index', ['q' => $phone]))->assertRedirect(route('employee.payments.index'));
        $url = $this->searchUrl($phone);
        $this->flushSession();
        $this->actingAsEmployeeWorkspace($cashier, 'cashier')->get($url)->assertRedirect(route('employee.payments.index'));
    }

    public function test_medicine_fee_filter_works_before_and_after_a_charge_is_created(): void
    {
        $this->actingAs($this->account('NV000004'));
        $filters = ['payment_type' => 'MEDICINE_FEE'];
        $this->get(route('employee.payments.index', $filters))
            ->assertOk()->assertSee('value="MEDICINE_FEE" selected', false)
            ->assertSee('Phí thuốc')->assertSee('Không tìm thấy khoản phải thu');

        $prescription = \App\Models\Prescription::where('prescription_code', 'DT000001')->firstOrFail();
        $payable = Payable::create([
            'payable_code' => 'PT-THUOC-KIEM-THU',
            'medical_visit_id' => $prescription->medical_visit_id,
            'prescription_id' => $prescription->id,
            'payment_type' => 'MEDICINE_FEE',
            'description' => 'Tiền thuốc - '.$prescription->prescription_code,
            'amount' => 20000,
            'payment_status_id' => PaymentStatus::where('name', 'UNPAID')->value('id'),
            'generated_at' => now(),
        ]);
        $response = $this->get(route('employee.payments.index', $filters))->assertOk();
        $this->assertSame([$payable->medicalVisit->patient_id], $response->viewData('patients')->getCollection()->modelKeys());
    }

    public function test_payment_type_and_status_filters_work(): void
    {
        $unpaid = PaymentStatus::where('name', 'UNPAID')->firstOrFail();
        $this->actingAs($this->account('NV000004'))
            ->get(route('employee.payments.index', [
                'payment_type' => 'SERVICE_FEE',
                'payment_status_id' => $unpaid->id,
            ]))
            ->assertOk()
            ->assertViewHas('patients', fn ($patients) => $patients->count() === 1 && (int) $patients->first()->charge_count === 2 && (int) $patients->first()->amount_due === 270000);
    }

    public function test_date_filter_returns_empty_list_outside_seeded_dates(): void
    {
        $this->actingAs($this->account('NV000004'))
            ->get(route('employee.payments.index', [
                'date_from' => '2026-10-16',
                'date_to' => '2026-10-17',
            ]))
            ->assertOk()
            ->assertSee('Không tìm thấy khoản phải thu')
            ->assertDontSee('PT000012');
    }

    public function test_invalid_search_is_rejected_by_validation(): void
    {
        $this->actingAs($this->account('NV000004'))
            ->post(route('employee.payments.filter'), ['q' => str_repeat('A', 81)])
            ->assertSessionHasErrors('q');
    }

    public function test_invalid_status_and_reversed_dates_are_rejected(): void
    {
        $this->actingAs($this->account('NV000004'))
            ->get(route('employee.payments.index', ['payment_status_id' => 999999]))
            ->assertSessionHasErrors('payment_status_id');

        $this->get(route('employee.payments.index', [
            'date_from' => '2026-10-17',
            'date_to' => '2026-10-15',
        ]))->assertSessionHasErrors('date_to');
    }

    public function test_read_only_requests_do_not_change_money_or_transactions(): void
    {
        $before = Payable::orderBy('id')
            ->get(['id', 'amount', 'payment_status_id'])->toArray();
        $transactionCount = PaymentTransaction::count();

        $this->actingAs($this->account('NV000004'))->get($this->searchUrl('PT000012'))
            ->assertOk();

        $this->assertSame($before, Payable::orderBy('id')
            ->get(['id', 'amount', 'payment_status_id'])->toArray());
        $this->assertSame($transactionCount, PaymentTransaction::count());
    }

    public function test_selected_workspace_remains_available_until_employee_is_revoked(): void
    {
        $cashier = $this->account('NV000004');
        $this->actingAs($cashier)
            ->get(route('employee.payments.index'))->assertOk();

        $this->get(route('employee.payments.index'))->assertOk();
        $cashier->employee->update(['status' => 'INACTIVE']);
        $this->get(route('employee.payments.index'))->assertForbidden();
    }

    public function test_search_escapes_html_and_does_not_treat_sql_as_a_query(): void
    {
        $this->actingAs($this->account('NV000004'));
        $script = '<script>alert(1)</script>';
        $this->get($this->searchUrl($script))
            ->assertOk()->assertSee(e($script), false)->assertDontSee($script, false)
            ->assertSee('Không tìm thấy khoản phải thu');
        $this->get($this->searchUrl("' OR 1=1 --"))
            ->assertOk()->assertSee('Không tìm thấy khoản phải thu')->assertDontSee('PT000012');
    }

    public function test_paginated_payables_do_not_issue_a_query_per_row(): void
    {
        $this->actingAs($this->account('NV000004'));
        $url = $this->searchUrl('PT000012');
        \Illuminate\Support\Facades\DB::enableQueryLog();
        \Illuminate\Support\Facades\DB::flushQueryLog();
        $this->get($url)->assertOk()->assertViewHas('patients', fn ($list) => $list->count() === 1);
        $single = count(\Illuminate\Support\Facades\DB::getQueryLog());
        \Illuminate\Support\Facades\DB::flushQueryLog();
        $response = $this->get(route('employee.payments.index'))->assertOk();
        $many = count(\Illuminate\Support\Facades\DB::getQueryLog());
        $this->assertGreaterThan(1, $response->viewData('patients')->count());
        $this->assertLessThanOrEqual($single + 2, $many, 'Query count grew with the number of payables.');
    }

    public function test_combined_filters_return_only_the_matching_unpaid_service_fee(): void
    {
        $status = PaymentStatus::where('name', 'UNPAID')->firstOrFail();
        $response = $this->actingAs($this->account('NV000004'))->get($this->searchUrl('PT000012', [
            'payment_type' => 'SERVICE_FEE', 'payment_status_id' => $status->id,
            'date_from' => '2026-10-15', 'date_to' => '2026-10-15',
        ]))->assertOk()->assertViewHas('patients', fn ($list) => (int) $list->first()->charge_count === 1 && (int) $list->first()->amount_due === 150000);
        $this->assertSame(1, $response->viewData('patients')->total());
    }

    public function test_pagination_limits_to_ten_and_retains_filter_query(): void
    {
        $this->actingAs($this->account('NV000004'));
        $charge = Payable::where('payable_code', 'PT000012')->sole();
        for ($i = 1; $i <= 11; $i++) {
            $patient = \App\Models\Patient::create(['patient_code' => 'BNPAGE'.$i, 'full_name' => 'Bệnh nhân '.$i, 'status' => 'ACTIVE']);
            $visit = $charge->medicalVisit->replicate()->fill(['patient_id' => $patient->id, 'visit_code' => 'LKPAGE'.$i, 'appointment_id' => null, 'reception_queue_number' => null]);
            $visit->save();
            $charge->replicate()->fill(['medical_visit_id' => $visit->id, 'payable_code' => 'PTPAGE'.$i, 'service_order_item_id' => null])->save();
        }
        $url = $this->searchUrl('PT', ['date_from' => '2026-10-01']);
        $response = $this->get($url)->assertOk();
        $paginator = $response->viewData('patients');
        $this->assertSame(10, $paginator->perPage());
        $this->assertCount(10, $paginator->items());
        $this->assertGreaterThan(10, $paginator->total());
        $this->assertStringContainsString('date_from=2026-10-01', $paginator->nextPageUrl());
        $this->assertStringContainsString('search=', $paginator->nextPageUrl());
        $this->assertStringNotContainsString('q=', $paginator->nextPageUrl());
        $second = $this->get($paginator->nextPageUrl())->assertOk()->viewData('patients');
        $this->assertLessThanOrEqual(10, $second->count());
        $this->assertNotEquals($paginator->items()[0]->id, $second->items()[0]->id);
    }
}
