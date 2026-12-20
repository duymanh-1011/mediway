<?php

use App\Http\Controllers\Admin\AdministratorController;
use App\Http\Controllers\Admin\AppointmentController;
use App\Http\Controllers\Admin\AppointmentStatusController;
use App\Http\Controllers\Admin\AppointmentTimeSlotController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CatalogStatusController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DiseaseController;
use App\Http\Controllers\Admin\DiseaseGroupController;
use App\Http\Controllers\Admin\DoctorController;
use App\Http\Controllers\Admin\DoctorScheduleController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\ExaminationRoomController;
use App\Http\Controllers\Admin\ExaminationRoomQueueController;
use App\Http\Controllers\Admin\LookupController;
use App\Http\Controllers\Admin\MedicalServiceController;
use App\Http\Controllers\Admin\MedicalVisitClinicalNoteController;
use App\Http\Controllers\Admin\MedicalVisitConclusionController;
use App\Http\Controllers\Admin\MedicalVisitController;
use App\Http\Controllers\Admin\MedicalVisitDiagnosisController;
use App\Http\Controllers\Admin\MedicineController;
use App\Http\Controllers\Admin\PatientController;
use App\Http\Controllers\Admin\PatientMedicalHistoryController;
use App\Http\Controllers\Admin\PayableController;
use App\Http\Controllers\Admin\PaymentStatusController;
use App\Http\Controllers\Admin\PaymentTransactionController;
use App\Http\Controllers\Admin\PersonalHealthRecordController;
use App\Http\Controllers\Admin\PrescriptionController;
use App\Http\Controllers\Admin\QueueStatusController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\ServiceGroupController;
use App\Http\Controllers\Admin\ServiceOrderController;
use App\Http\Controllers\Admin\ServiceOrderItemController;
use App\Http\Controllers\Admin\ServiceResultController;
use App\Http\Controllers\Admin\ServiceStatusController;
use App\Http\Controllers\Admin\SpecialtyController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VisitClinicalNoteController;
use App\Http\Controllers\Admin\VisitConclusionController;
use App\Http\Controllers\Admin\VisitDiagnosisController;
use App\Http\Controllers\Admin\VisitStatusController;
use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\ValidateAdminFilters;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Portal\AuthController as PortalAuthController;
use App\Http\Controllers\Portal\PasswordResetController;
use App\Http\Controllers\Portal\PublicController;
use App\Http\Controllers\Portal\RegistrationController;
use App\Http\Controllers\Portal\PortalController;
use App\Http\Controllers\Portal\ProfileController;
use App\Http\Middleware\PatientMiddleware;
use App\Http\Controllers\Portal\DoctorController as PortalDoctorController;
use App\Http\Controllers\Portal\AppointmentController as PortalAppointmentController;
use App\Http\Controllers\Portal\QueueController as PortalQueueController;
use App\Http\Controllers\Portal\PaymentController as PortalPaymentController;
use App\Http\Controllers\Portal\AppointmentChangeController as PortalAppointmentChangeController;
use App\Http\Controllers\WalkInReceptionController;
use App\Http\Controllers\ReceptionSlipController;

/*
|--------------------------------------------------------------------------
| Trang gốc
|--------------------------------------------------------------------------
*/

Route::get('/', [PublicController::class, 'home'])->name('public.home');
Route::get('/gioi-thieu', [PublicController::class, 'about'])->name('public.about');
Route::get('/quy-trinh-kham', [PublicController::class, 'careProcess'])->name('public.care-process');
Route::get('/ho-tro', [PublicController::class, 'support'])->name('public.support');
Route::get('/tin-tuc', [PublicController::class, 'news'])->name('public.news');
Route::get('/tin-tuc/{slug}', [PublicController::class, 'article'])->name('public.news.show');

require __DIR__ . '/employee-reception.php';

Route::post('/webhooks/payos', [\App\Http\Controllers\Employee\QrPaymentController::class, 'webhook'])
    ->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)->name('payments.webhooks.payos');

Route::prefix('nhan-vien')->name('employee.')->middleware([\App\Http\Middleware\EmployeeMiddleware::class, \Illuminate\Session\Middleware\AuthenticateSession::class])->group(function () {
    Route::get('/', [\App\Http\Controllers\Employee\WorkspaceController::class, 'home'])->name('home');
    Route::post('/chon-chuc-nang', [\App\Http\Controllers\Employee\WorkspaceController::class, 'selectWorkspace'])->name('workspace.select');
    Route::get('/ho-so', [\App\Http\Controllers\Employee\WorkspaceController::class, 'profile'])->name('profile');
    Route::get('/ho-so/chinh-sua', [\App\Http\Controllers\Employee\WorkspaceController::class, 'editProfile'])->name('profile.edit');
    Route::put('/ho-so', [\App\Http\Controllers\Employee\WorkspaceController::class, 'updateProfile'])->name('profile.update');
    Route::put('/mat-khau', [\App\Http\Controllers\Employee\WorkspaceController::class, 'changePassword'])->middleware('throttle:5,1')->name('password.update');
    // Các URL cũ là lối tắt theo nhóm cho cùng màn hình thực hiện dịch vụ.
    foreach (['dich-vu' => 'services', 'xet-nghiem' => 'laboratory', 'chan-doan-hinh-anh' => 'imaging'] as $path => $routeName) {
        Route::prefix($path)->name($routeName . '.')->group(function () use ($routeName) {
            $controller = \App\Http\Controllers\Employee\TechnicalServiceController::class;
            $viewPermission = \App\Http\Middleware\EmployeeMiddleware::class . ':services.view';
            $processPermission = \App\Http\Middleware\EmployeeMiddleware::class . ':services.process';
            Route::get('/', [$controller, 'index'])->middleware($viewPermission)->name('index');
            if ($routeName === 'services') {
                Route::get('/nhom/{group}/{service}', [$controller, 'orders'])->middleware($viewPermission)->name('orders');
                Route::post('/nhom/{group}/{service}', [$controller, 'filterOrders'])->middleware($viewPermission)->name('orders.filter');
            }
            Route::get('/{item}', [$controller, 'show'])->whereNumber('item')->middleware($viewPermission)->name('show');
            Route::get('/{item}/phieu-ket-qua', [$controller, 'printResult'])->whereNumber('item')->middleware($viewPermission)->name('print');
            Route::get('/{item}/tep/{type}', [$controller, 'document'])->whereNumber('item')->where('type', 'pdf|image')->middleware($viewPermission)->name('document');
            Route::post('/{item}/bat-dau', [$controller, 'start'])->whereNumber('item')->middleware($processPermission)->name('start');
            Route::get('/{item}/du-lieu-may', [$controller, 'deviceData'])->whereNumber('item')->middleware($processPermission)->name('device-data');
            Route::post('/{item}/ket-qua', [$controller, 'save'])->whereNumber('item')->middleware($processPermission)->name('save');
            Route::post('/{item}/hoan-tat', [$controller, 'complete'])->whereNumber('item')->middleware($processPermission)->name('complete');
        });
    }
    Route::post('/dang-xuat', [PortalAuthController::class, 'destroy'])->name('logout');

    Route::get('/thanh-toan', [\App\Http\Controllers\Employee\PayableController::class, 'index'])->middleware(\App\Http\Middleware\EmployeeMiddleware::class . ':payment.view')->name('payments.index');
    Route::post('/thanh-toan/loc', [\App\Http\Controllers\Employee\PayableController::class, 'filter'])->middleware(\App\Http\Middleware\EmployeeMiddleware::class . ':payment.view')->name('payments.filter');
    Route::get('/thanh-toan/benh-nhan/{patient}', [\App\Http\Controllers\Employee\PayableController::class, 'patient'])->whereNumber('patient')->middleware(\App\Http\Middleware\EmployeeMiddleware::class . ':payment.view')->name('payments.patient');
    Route::get('/thanh-toan/{payable}/ghi-nhan', [\App\Http\Controllers\Employee\PaymentCollectionController::class, 'create'])->middleware(\App\Http\Middleware\EmployeeMiddleware::class . ':payment.collect')->name('payments.collect.create');
    Route::post('/thanh-toan/{payable}/ghi-nhan', [\App\Http\Controllers\Employee\PaymentCollectionController::class, 'store'])->middleware(\App\Http\Middleware\EmployeeMiddleware::class . ':payment.collect')->name('payments.collect.store');
    Route::patch('/thanh-toan/{payable}/huy', [\App\Http\Controllers\Employee\PayableController::class, 'cancel'])->middleware(\App\Http\Middleware\EmployeeMiddleware::class . ':payment.collect')->name('payments.cancel');
    Route::get('/thanh-toan/{payable}', [\App\Http\Controllers\Employee\PayableController::class, 'show'])->middleware(\App\Http\Middleware\EmployeeMiddleware::class . ':payment.view')->name('payments.show');
    Route::get('/thanh-toan/giao-dich/{transaction}/bien-lai', [\App\Http\Controllers\Employee\PaymentReceiptController::class, 'show',])->middleware(\App\Http\Middleware\EmployeeMiddleware::class . ':payment.view')->name('payments.receipt');

    Route::prefix('thanh-toan/qr')->name('payments.qr.')->controller(\App\Http\Controllers\Employee\QrPaymentController::class)->group(function (): void {
        Route::middleware(\App\Http\Middleware\EmployeeMiddleware::class.':payment.collect')->group(function (): void {
            Route::get('/luot-kham/{visit}', 'create')->name('create');
            Route::post('/luot-kham/{visit}', 'store')->name('store');
            Route::post('/{payment}/mo-phong', 'simulate')->name('simulate');
            Route::post('/{payment}/kiem-tra', 'verify')->middleware('throttle:10,1')->name('verify');
            Route::post('/{payment}/huy', 'cancel')->name('cancel');
        });
        Route::middleware(\App\Http\Middleware\EmployeeMiddleware::class.':payment.view')->group(function (): void {
            Route::get('/{payment}', 'show')->name('show');
            Route::get('/{payment}/trang-thai', 'status')->name('status');
            Route::get('/{payment}/bien-lai', 'receipt')->name('receipt');
        });
    });
});

// Các chức năng bác sĩ dùng chung phiên đăng nhập và kiểm tra chế độ theo từng route.
Route::prefix('bac-si')->name('doctor.')->middleware([\App\Support\Doctor\DoctorMiddleware::class, \Illuminate\Session\Middleware\AuthenticateSession::class])->group(function (): void {
    Route::get('/', [\App\Http\Controllers\Doctor\WorkspaceController::class, 'home'])->name('home');
    Route::post('/chon-chuc-nang', [\App\Http\Controllers\Doctor\WorkspaceController::class, 'selectWorkspace'])->name('workspace.select');
    Route::get('/lich-lam-viec', [\App\Http\Controllers\Doctor\WorkspaceController::class, 'schedule'])->name('schedule');
    Route::get('/kham-benh/lich-lam-viec', [\App\Http\Controllers\Doctor\WorkspaceController::class, 'schedule'])->name('schedule.legacy');
    Route::get('/ho-so', [\App\Http\Controllers\Doctor\WorkspaceController::class, 'profile'])->name('profile');
    Route::get('/ho-so/chinh-sua', [\App\Http\Controllers\Doctor\WorkspaceController::class, 'editProfile'])->name('profile.edit');
    Route::put('/ho-so', [\App\Http\Controllers\Doctor\WorkspaceController::class, 'updateProfile'])->name('profile.update');
    Route::put('/ho-so/doi-mat-khau', [\App\Http\Controllers\Doctor\WorkspaceController::class, 'changePassword'])->middleware('throttle:5,1')->name('password.change');
    Route::post('/dang-xuat', [PortalAuthController::class, 'destroy'])->name('logout');

    Route::prefix('kham-benh')->name('examination.')->controller(\App\Http\Controllers\Doctor\ExaminationController::class)->group(function () {
        Route::get('/phong', 'rooms')->name('rooms.index');
        Route::get('/phong/{room}/hang-doi', 'queue')->name('rooms.queue');
        Route::post('/phong/{room}/hang-doi/loc', 'filterQueue')->name('rooms.queue.filter');
        Route::post('/phong/{room}/hang-doi/{queue}/goi', 'call')->whereNumber('queue')->name('queue.call');
        Route::post('/phong/{room}/hang-doi/{queue}/goi-lai', 'recall')->whereNumber('queue')->name('queue.recall');
        Route::post('/phong/{room}/hang-doi/{queue}/bo-qua', 'skip')->whereNumber('queue')->name('queue.skip');
        Route::post('/phong/{room}/hang-doi/{queue}/bat-dau', 'start')->whereNumber('queue')->name('visits.start');
        Route::post('/phong/{room}/luot-kham/{visit}/hoan-tat', 'complete')->whereNumber('visit')->name('visits.complete');
    });
    Route::get('/kham-benh/luot-kham/{visit}', [\App\Http\Controllers\Doctor\VisitController::class, 'show'])->whereNumber('visit')->name('examination.visits.show');

    // Trang hồ sơ và các thao tác khám được giới hạn theo lượt được phân công.
    Route::get('/luot-kham', [\App\Http\Controllers\Doctor\VisitController::class, 'index'])->name('visits.index');
    Route::get('/luot-kham/{visit}', [\App\Http\Controllers\Doctor\VisitController::class, 'show'])->whereNumber('visit')->name('visits.show');
    Route::get('/luot-kham/{visit}/ket-qua/{result}/tep/{type}', [\App\Http\Controllers\Doctor\VisitController::class, 'resultDocument'])->whereNumber(['visit', 'result'])->where('type', 'pdf|image')->name('visits.results.document');
    Route::get('/luot-kham/{visit}/chi-dinh', [\App\Http\Controllers\Doctor\ServiceOrderController::class, 'create'])->whereNumber('visit')->name('visits.orders.create');
    Route::post('/luot-kham/{visit}/chi-dinh', [\App\Http\Controllers\Doctor\ServiceOrderController::class, 'store'])->whereNumber('visit')->name('visits.orders.store');
    Route::put('/luot-kham/{visit}/noi-dung-kham', [\App\Http\Controllers\Doctor\ClinicalController::class, 'saveNote'])->whereNumber('visit')->name('visits.clinical.update');
    Route::post('/luot-kham/{visit}/chan-doan', [\App\Http\Controllers\Doctor\ClinicalController::class, 'storeDiagnosis'])->whereNumber('visit')->name('visits.diagnoses.store');
    Route::put('/luot-kham/{visit}/chan-doan/{diagnosis}', [\App\Http\Controllers\Doctor\ClinicalController::class, 'updateDiagnosis'])->whereNumber(['visit', 'diagnosis'])->name('visits.diagnoses.update');
    Route::get('/luot-kham/{visit}/don-thuoc/tao', [\App\Http\Controllers\Doctor\PrescriptionController::class, 'create'])->whereNumber('visit')->name('visits.prescriptions.create');
    Route::post('/luot-kham/{visit}/don-thuoc', [\App\Http\Controllers\Doctor\PrescriptionController::class, 'store'])->whereNumber('visit')->name('visits.prescriptions.store');
    Route::get('/luot-kham/{visit}/don-thuoc/in', [\App\Http\Controllers\Doctor\PrescriptionController::class, 'print'])->whereNumber('visit')->name('visits.prescriptions.print');
    Route::put('/luot-kham/{visit}/ket-luan', [\App\Http\Controllers\Doctor\ConclusionController::class, 'save'])->whereNumber('visit')->name('visits.conclusion.save');
    Route::post('/luot-kham/{visit}/hoan-tat', [\App\Http\Controllers\Doctor\VisitController::class, 'complete'])->whereNumber('visit')->name('visits.complete');

    foreach (['dich-vu' => 'services', 'xet-nghiem' => 'laboratory', 'chan-doan-hinh-anh' => 'imaging'] as $path => $routeName) {
        Route::prefix($path)->name($routeName.'.')->group(function () use ($routeName): void {
            $controller = \App\Http\Controllers\Employee\TechnicalServiceController::class;
            Route::get('/', [$controller, 'index'])->name('index');
            if ($routeName === 'services') {
                Route::get('/nhom/{group}/{service}', [$controller, 'orders'])->name('orders');
                Route::post('/nhom/{group}/{service}', [$controller, 'filterOrders'])->name('orders.filter');
            }
            Route::get('/{item}', [$controller, 'show'])->whereNumber('item')->name('show');
            Route::get('/{item}/phieu-ket-qua', [$controller, 'printResult'])->whereNumber('item')->name('print');
            Route::get('/{item}/tep/{type}', [$controller, 'document'])->whereNumber('item')->where('type', 'pdf|image')->name('document');
            Route::post('/{item}/bat-dau', [$controller, 'start'])->whereNumber('item')->name('start');
            Route::get('/{item}/du-lieu-may', [$controller, 'deviceData'])->whereNumber('item')->name('device-data');
            Route::post('/{item}/ket-qua', [$controller, 'save'])->whereNumber('item')->name('save');
            Route::post('/{item}/hoan-tat', [$controller, 'complete'])->whereNumber('item')->name('complete');
        });
    }
});


Route::prefix('tai-khoan')->name('patient.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/dang-nhap', [PortalAuthController::class, 'create'])->name('login');
        Route::post('/dang-nhap', [PortalAuthController::class, 'store'])->name('login.store');
        Route::get('/dang-ky', [RegistrationController::class, 'create'])->name('register');
        Route::post('/dang-ky', [RegistrationController::class, 'store'])->middleware('throttle:10,1')->name('register.store');
        Route::get('/quen-mat-khau', [PasswordResetController::class, 'create'])->name('password.request');
        Route::post('/quen-mat-khau', [PasswordResetController::class, 'send'])->name('password.send');
        Route::get('/quen-mat-khau/xac-minh', [PasswordResetController::class, 'verifyForm'])->name('password.verify');
        Route::post('/quen-mat-khau/xac-minh', [PasswordResetController::class, 'verify'])->name('password.verify.store');
        Route::get('/quen-mat-khau/dat-lai', [PasswordResetController::class, 'resetForm'])->name('password.reset');
        Route::post('/quen-mat-khau/dat-lai', [PasswordResetController::class, 'reset'])->name('password.reset.store');
    });

    Route::post('/dang-xuat', [PortalAuthController::class, 'destroy'])->middleware(PatientMiddleware::class)->name('logout');
    Route::get('/doi-mat-khau-lan-dau', [PortalAuthController::class, 'initialPassword'])->middleware(PatientMiddleware::class)->name('password.initial');
    Route::put('/doi-mat-khau-lan-dau', [PortalAuthController::class, 'updateInitialPassword'])->middleware([PatientMiddleware::class, 'throttle:5,1'])->name('password.initial.update');
    Route::middleware(PatientMiddleware::class)->get('/', [PortalController::class, 'placeholder'])->name('home');
    Route::middleware(PatientMiddleware::class)->get('/lich-kham', [PortalController::class, 'appointments'])->name('appointments');
    Route::middleware(PatientMiddleware::class)->group(function () {
        Route::get('/ho-so', [ProfileController::class, 'show'])->name('profile.show');
        Route::get('/ho-so/chinh-sua', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::get('/ho-so/doi-so-dien-thoai', [ProfileController::class, 'phoneChange'])->name('profile.phone');
        Route::put('/ho-so/doi-so-dien-thoai', [ProfileController::class, 'updatePhone'])->middleware('throttle:5,1')->name('profile.phone.update');
        Route::put('/ho-so', [ProfileController::class, 'update'])->name('profile.update');
        Route::get('/ho-so/anh-dai-dien', [ProfileController::class, 'avatar'])->name('profile.avatar');
    });
    Route::middleware(PatientMiddleware::class)->get('/thong-bao', [PortalController::class, 'notifications'])->name('notifications');
    Route::middleware(PatientMiddleware::class)->post('/thong-bao/mo', [PortalController::class, 'openNotification'])->name('notifications.open');
    Route::middleware(PatientMiddleware::class)->delete('/thong-bao', [PortalController::class, 'deleteNotification'])->name('notifications.destroy');
    // Các trang hồ sơ và tài liệu yêu cầu tài khoản bệnh nhân hợp lệ.
    Route::middleware(PatientMiddleware::class)->get('/ho-so-suc-khoe', [\App\Http\Controllers\Portal\ClinicalHistoryController::class, 'index'])->name('health-history');
    Route::middleware(PatientMiddleware::class)->post('/ho-so-suc-khoe', [\App\Http\Controllers\Portal\ClinicalHistoryController::class, 'store'])->name('health-history.store');
    // Đường dẫn tài liệu cũ chuyển đến trang kết quả, nơi tài liệu được hiển thị.
    Route::redirect('/tai-lieu', '/tai-khoan/ket-qua')->middleware(PatientMiddleware::class)->name('documents.index');
    Route::middleware(PatientMiddleware::class)->get('/tai-lieu/{type}', [\App\Http\Controllers\Portal\PatientDocumentController::class, 'show'])->where('type', 'avatar|citizen-id-front|citizen-id-back|profile-pdf')->name('documents.show');
    Route::middleware(PatientMiddleware::class)->get('/ket-qua', [\App\Http\Controllers\Portal\ClinicalRecordsController::class, 'results'])->name('results');
    Route::middleware(PatientMiddleware::class)->get('/ket-qua/{visit}', [\App\Http\Controllers\Portal\ClinicalRecordsController::class, 'visit'])->whereNumber('visit')->name('results.visit');
    Route::middleware(PatientMiddleware::class)->get('/ket-qua/{visit}/phieu-kham', [\App\Http\Controllers\Portal\ClinicalRecordsController::class, 'printVisitResult'])->whereNumber('visit')->name('results.visit-print');
    Route::middleware(PatientMiddleware::class)->get('/ket-qua/dich-vu/{result}/phieu-ket-qua', [\App\Http\Controllers\Portal\ClinicalRecordsController::class, 'printServiceResult'])->whereNumber('result')->name('results.service-print');
    Route::middleware(PatientMiddleware::class)->get('/ket-qua/{visit}/phieu-thu/{transaction}', [\App\Http\Controllers\Portal\ClinicalRecordsController::class, 'receipt'])->whereNumber(['visit', 'transaction'])->name('results.receipt');
    Route::middleware(PatientMiddleware::class)->get('/ket-qua/{result}/tai-lieu/{type}', [\App\Http\Controllers\Portal\ClinicalRecordsController::class, 'resultDocument'])->where('type', 'result_pdf|result_image')->name('results.document');
    Route::middleware(PatientMiddleware::class)->get('/don-thuoc', [\App\Http\Controllers\Portal\ClinicalRecordsController::class, 'prescriptions'])->name('prescriptions');
    Route::middleware(PatientMiddleware::class)->get('/don-thuoc/{prescription}', [\App\Http\Controllers\Portal\ClinicalRecordsController::class, 'prescription'])->whereNumber('prescription')->name('prescriptions.show');
    Route::middleware(PatientMiddleware::class)->get('/don-thuoc/{prescription}/mua-thuoc', [\App\Http\Controllers\Portal\PrescriptionPurchaseController::class, 'show'])->whereNumber('prescription')->name('prescriptions.purchase.show');
    Route::middleware(PatientMiddleware::class)->post('/don-thuoc/{prescription}/mua-thuoc', [\App\Http\Controllers\Portal\PrescriptionPurchaseController::class, 'store'])->whereNumber('prescription')->name('prescriptions.purchase.store');
    Route::middleware(PatientMiddleware::class)->get('/don-thuoc/{prescription}/pdf', [\App\Http\Controllers\Portal\ClinicalRecordsController::class, 'prescriptionDocument'])->name('prescriptions.document');
    Route::middleware(PatientMiddleware::class)->group(function () {
        Route::middleware(PatientMiddleware::class)->group(function () {
            // M05 - Tra cứu bác sĩ, chuyên khoa
            Route::get('/bac-si', [PortalDoctorController::class, 'index'])->name('doctors.index');
            Route::get('/bac-si/{doctor}', [PortalDoctorController::class, 'show'])->name('doctors.show');
            Route::get('/chuyen-khoa/{specialty}', [PortalDoctorController::class, 'specialty'])->name('specialties.show');
            // M06 - Đặt lịch khám
            Route::get('/dat-lich/{slot}', [PortalAppointmentController::class, 'create'])->name('appointments.create');
            Route::post('/dat-lich', [PortalAppointmentController::class, 'store'])->name('appointments.store');
            // Danh sách lịch hẹn
            Route::get('/lich-hen', [PortalAppointmentController::class, 'index'])->name('appointments.index');
            // M07 - Hiển thị trang hủy lịch
            Route::get('/lich-hen/{appointment}/huy', [PortalAppointmentChangeController::class, 'cancelForm'])->name('appointments.cancel.form');
            // M07 - Xử lý hủy lịch
            Route::post('/lich-hen/{appointment}/huy', [PortalAppointmentChangeController::class, 'cancel'])->name('appointments.cancel');
            // Chi tiết lịch hẹn
            Route::get('/lich-hen/{appointment}', [PortalAppointmentController::class, 'show'])->name('appointments.show');
            // M08 - Lịch khám và hàng đợi
            Route::get('/lich-kham-hang-doi', [PortalQueueController::class, 'index'])->name('queues.index');
            // M13 - Khoản cần thanh toán
            Route::get('/thanh-toan', [PortalPaymentController::class, 'index'])->name('payments.index');
        });
    });
});

/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
*/

Route::prefix('admin')
    ->name('admin.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Đăng nhập
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/login',
            [AuthController::class, 'showLoginForm']
        )->name('login');

        Route::post(
            '/login',
            [AuthController::class, 'login']
        )->name('login.submit');

        /*
        |--------------------------------------------------------------------------
        | Khu vực Admin
        |--------------------------------------------------------------------------
        */

        Route::middleware(
            [AdminMiddleware::class, ValidateAdminFilters::class]
        )->group(function () {
            Route::get('status-settings', [\App\Http\Controllers\Admin\StatusSettingsController::class, 'index'])
                ->name('status-settings.index');

            Route::prefix('payments/qr')->name('payments.qr.')->controller(\App\Http\Controllers\Employee\QrPaymentController::class)->group(function () {
                Route::get('/{payment}', 'show')->name('show');
                Route::get('/{payment}/status', 'status')->name('status');
                Route::get('/{payment}/receipt', 'receipt')->name('receipt');
                Route::post('/{payment}/simulate', 'simulate')->name('simulate');
                Route::post('/{payment}/verify', 'verify')->middleware('throttle:10,1')->name('verify');
                Route::post('/{payment}/cancel', 'cancel')->name('cancel');
            });

            Route::get('/lookups', [LookupController::class, 'index'])->name('lookups');

            /*
            |--------------------------------------------------------------------------
            | Dashboard
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/dashboard',
                [DashboardController::class, 'index']
            )->name('dashboard');

            /*
            |--------------------------------------------------------------------------
            | Nhật ký hoạt động
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/audit-logs',
                [AuditLogController::class, 'index']
            )->name('audit-logs.index');

            Route::get(
                '/audit-logs/{id}',
                [AuditLogController::class, 'show']
            )->name('audit-logs.show');

            /*
            |--------------------------------------------------------------------------
            | Vai trò
            |--------------------------------------------------------------------------
            */

            Route::resource(
                'roles',
                RoleController::class
            );

            /*
            |--------------------------------------------------------------------------
            | Tài khoản
            |--------------------------------------------------------------------------
            */

            Route::patch(
                'users/{user}/status',
                [UserController::class, 'updateStatus']
            )->name('users.update-status');

            Route::patch(
                'users/{user}/reset-password',
                [UserController::class, 'resetPassword']
            )->name('users.reset-password');

            Route::resource(
                'users',
                UserController::class
            )->except([
                'destroy',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Quản trị viên
            |--------------------------------------------------------------------------
            */

            Route::patch(
                'administrators/{administrator}/status',
                [AdministratorController::class, 'updateStatus']
            )->name('administrators.update-status');

            Route::resource(
                'administrators',
                AdministratorController::class
            )->except([
                'destroy',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Bệnh nhân
            |--------------------------------------------------------------------------
            */

            Route::get(
                'patients/{patient}/documents/{type}',
                [PatientController::class, 'document']
            )
                ->where(
                    'type',
                    'avatar|citizen-id-front|citizen-id-back|profile-pdf'
                )
                ->name('patients.document');

            Route::get('patient-medical-history', [PatientMedicalHistoryController::class, 'index'])
                ->name('patient-medical-history.index');

            Route::post('patients/filter', [PatientController::class, 'filter'])->name('patients.filter');

            Route::resource(
                'patients',
                PatientController::class
            )->except([
                'destroy',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Hồ sơ sức khỏe cá nhân
            |--------------------------------------------------------------------------
            */

            Route::resource(
                'personal-health-records',
                PersonalHealthRecordController::class
            )->except([
                'destroy',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Bác sĩ
            |--------------------------------------------------------------------------
            */

            Route::get(
                'doctors/{doctor}/documents/{type}',
                [DoctorController::class, 'document']
            )
                ->where(
                    'type',
                    'avatar|citizen-id-front|citizen-id-back|practice-license|profile-pdf'
                )
                ->name('doctors.document');

            Route::resource(
                'doctors',
                DoctorController::class
            )->except([
                'destroy',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Nhân viên
            |--------------------------------------------------------------------------
            */

            Route::get(
                'employees/{employee}/documents/{type}',
                [EmployeeController::class, 'document']
            )
                ->where(
                    'type',
                    'avatar|citizen-id-front|citizen-id-back|profile-pdf'
                )
                ->name('employees.document');

            Route::resource(
                'employees',
                EmployeeController::class
            )->except([
                'destroy',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Chuyên khoa
            |--------------------------------------------------------------------------
            */

            Route::resource(
                'specialties',
                SpecialtyController::class
            );

            /*
            |--------------------------------------------------------------------------
            | Phòng khám
            |--------------------------------------------------------------------------
            */

            Route::resource(
                'examination-rooms',
                ExaminationRoomController::class
            );

            /*
            |--------------------------------------------------------------------------
            | Nhóm dịch vụ
            |--------------------------------------------------------------------------
            */

            Route::resource(
                'service-groups',
                ServiceGroupController::class
            );

            Route::post('service-groups/{serviceGroup}/services', [ServiceGroupController::class, 'assign'])->name('service-groups.assign');
            Route::patch('catalog/{catalog}/{id}/status', [CatalogStatusController::class, 'update'])->whereNumber('id')->name('catalog.status');
            Route::patch('service-groups/{serviceGroup}/activate', [ServiceGroupController::class, 'activate'])->name('service-groups.activate');
            Route::patch('medical-services/{medicalService}/activate', [MedicalServiceController::class, 'activate'])->name('medical-services.activate');
            Route::patch('service-result-templates/{serviceResultTemplate}/status', [\App\Http\Controllers\Admin\ServiceResultTemplateController::class, 'setStatus'])->name('service-result-templates.status');
            Route::resource('service-result-templates', \App\Http\Controllers\Admin\ServiceResultTemplateController::class)
                ->only(['index', 'create', 'store', 'show', 'edit', 'update']);

            /*
            |--------------------------------------------------------------------------
            | Dịch vụ y tế
            |--------------------------------------------------------------------------
            */

            Route::resource(
                'medical-services',
                MedicalServiceController::class
            );

            /*
            |--------------------------------------------------------------------------
            | Nhóm bệnh
            |--------------------------------------------------------------------------
            */

            Route::resource(
                'disease-groups',
                DiseaseGroupController::class
            );

            /*
            |--------------------------------------------------------------------------
            | Danh mục bệnh
            |--------------------------------------------------------------------------
            */

            Route::resource(
                'diseases',
                DiseaseController::class
            );

            /*
            |--------------------------------------------------------------------------
            | Thuốc
            |--------------------------------------------------------------------------
            */

            Route::resource(
                'medicines',
                MedicineController::class
            );

            /*
            |--------------------------------------------------------------------------
            | Trạng thái lịch hẹn
            |--------------------------------------------------------------------------
            */

            Route::resource(
                'appointment-statuses',
                AppointmentStatusController::class
            )->only([
                'index',
                'show',
                'edit',
                'update',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Lịch làm việc bác sĩ
            |--------------------------------------------------------------------------
            */

            Route::prefix('doctor-schedules/month')->name('doctor-schedules.month.')->controller(\App\Http\Controllers\Admin\DoctorMonthlyScheduleController::class)->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/shift-hours', 'editShiftHours')->name('shift-hours.edit');
                Route::put('/shift-hours', 'updateShiftHours')->name('shift-hours.update');
                Route::get('/batch-template', 'batchTemplate')->name('batch.template');
                Route::post('/batch-import', 'batchImport')->name('batch.import');
                Route::get('/template', 'template')->name('template');
                Route::get('/{doctor}', 'show')->whereNumber('doctor')->name('show');
                Route::put('/{doctor}', 'update')->whereNumber('doctor')->name('update');
                Route::post('/{doctor}/import', 'preview')->whereNumber('doctor')->name('import.preview');
                Route::post('/{doctor}/import/apply', 'import')->whereNumber('doctor')->name('import.apply');
                Route::get('/{doctor}/import/{token}', 'review')->whereNumber('doctor')->where('token', '[A-Za-z0-9]{48}')->name('import.show');
                Route::put('/{doctor}/import/{token}', 'assignments')->whereNumber('doctor')->where('token', '[A-Za-z0-9]{48}')->name('import.assignments');
                Route::post('/{doctor}/import/{token}', 'confirm')->whereNumber('doctor')->where('token', '[A-Za-z0-9]{48}')->name('import.confirm');
            });

            Route::controller(DoctorScheduleController::class)->prefix('doctor-schedules')->name('doctor-schedules.')->group(function (): void {
                Route::get('/', 'redirectToMonth')->name('index');
                Route::get('/calendar', 'redirectToMonth')->name('calendar');
                Route::get('/create', 'redirectToMonth')->name('create');
                Route::post('/', 'redirectLegacyStore')->name('store');
            });
            Route::resource('doctor-schedules', DoctorScheduleController::class)->only(['show', 'edit', 'update', 'destroy']);

            /*
            |--------------------------------------------------------------------------
            | Khung giờ khám
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/doctor-schedules/{doctorSchedule}/time-slots/create',
                [AppointmentTimeSlotController::class, 'create']
            )->name(
                'doctor-schedules.time-slots.create'
            );

            Route::post(
                '/doctor-schedules/{doctorSchedule}/time-slots',
                [AppointmentTimeSlotController::class, 'store']
            )->name(
                'doctor-schedules.time-slots.store'
            );

            Route::get(
                '/appointment-time-slots/{appointmentTimeSlot}/edit',
                [AppointmentTimeSlotController::class, 'edit']
            )->name(
                'appointment-time-slots.edit'
            );

            Route::put(
                '/appointment-time-slots/{appointmentTimeSlot}',
                [AppointmentTimeSlotController::class, 'update']
            )->name(
                'appointment-time-slots.update'
            );

            Route::delete(
                '/appointment-time-slots/{appointmentTimeSlot}',
                [AppointmentTimeSlotController::class, 'destroy']
            )->name(
                'appointment-time-slots.destroy'
            );

            /*
            |--------------------------------------------------------------------------
            | Lịch hẹn
            |--------------------------------------------------------------------------
            */

            Route::post(
                '/appointments/{appointment}/check-in',
                [AppointmentController::class, 'checkIn']
            )->name(
                'appointments.check-in'
            );

            Route::post(
                '/appointments/{appointment}/cancel',
                [AppointmentController::class, 'cancel']
            )->name(
                'appointments.cancel'
            );

            Route::resource(
                'appointments',
                AppointmentController::class
            )->only([
                'index',
                'create',
                'store',
                'show',
                'edit',
                'update',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Trạng thái lượt khám
            |--------------------------------------------------------------------------
            */

            Route::resource(
                'visit-statuses',
                VisitStatusController::class
            )->only([
                'index',
                'show',
                'edit',
                'update',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Trạng thái hàng đợi
            |--------------------------------------------------------------------------
            */

            Route::resource(
                'queue-statuses',
                QueueStatusController::class
            )->only([
                'index',
                'show',
                'edit',
                'update',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Lượt khám
            |--------------------------------------------------------------------------
            */

            Route::get('/visits/walk-in', [WalkInReceptionController::class, 'create'])->name('visits.walk-in.create');
            Route::post('/visits/walk-in/search', [WalkInReceptionController::class, 'search'])->name('visits.walk-in.search');
            Route::post('/visits/walk-in/{patient}/activation-code', [WalkInReceptionController::class, 'issueActivation'])->whereNumber('patient')->name('visits.walk-in.activation');
            Route::post('/visits/walk-in', [WalkInReceptionController::class, 'store'])->block()->name('visits.walk-in.store');
            Route::get('/visits/walk-in/{visit}/credentials', static fn(string $visit) => redirect()->route('admin.visits.show', $visit))
                ->whereNumber('visit')->name('visits.walk-in.credentials');
            Route::get('/visits/{visit}/reception-slip', ReceptionSlipController::class)->whereNumber('visit')->name('visits.reception-slip');

            Route::patch(
                '/visits/{medicalVisit}/status',
                [MedicalVisitController::class, 'updateStatus']
            )->name(
                'visits.update-status'
            );

            Route::post('/visits/{medicalVisit}/close-unstarted', [MedicalVisitController::class, 'closeUnstarted'])
                ->name('visits.close-unstarted');

            Route::resource(
                'visits',
                MedicalVisitController::class
            )->only([
                'index',
                'show',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Hàng đợi phòng khám
            |--------------------------------------------------------------------------
            */

            Route::post(
                '/queues/{queue}/call',
                [ExaminationRoomQueueController::class, 'call']
            )->name(
                'queues.call'
            );

            Route::post(
                '/queues/{queue}/start-service',
                [
                    ExaminationRoomQueueController::class,
                    'startService',
                ]
            )->name(
                'queues.start-service'
            );

            Route::post(
                '/queues/{queue}/complete',
                [ExaminationRoomQueueController::class, 'complete']
            )->name(
                'queues.complete'
            );

            Route::post(
                '/queues/{queue}/skip',
                [ExaminationRoomQueueController::class, 'skip']
            )->name(
                'queues.skip'
            );

            Route::resource(
                'queues',
                ExaminationRoomQueueController::class
            )->only([
                'index',
                'show',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Nội dung khám
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/visits/{visit}/clinical-note/create',
                [
                    MedicalVisitClinicalNoteController::class,
                    'create',
                ]
            )->name(
                'visits.clinical-note.create'
            );

            Route::post(
                '/visits/{visit}/clinical-note',
                [
                    MedicalVisitClinicalNoteController::class,
                    'store',
                ]
            )->name(
                'visits.clinical-note.store'
            );

            Route::resource(
                'clinical-notes',
                VisitClinicalNoteController::class
            )->only([
                'index',
                'show',
                'edit',
                'update',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Chẩn đoán
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/visits/{visit}/diagnoses/create',
                [
                    MedicalVisitDiagnosisController::class,
                    'create',
                ]
            )->name(
                'visits.diagnoses.create'
            );

            Route::post(
                '/visits/{visit}/diagnoses',
                [
                    MedicalVisitDiagnosisController::class,
                    'store',
                ]
            )->name(
                'visits.diagnoses.store'
            );

            Route::resource(
                'diagnoses',
                VisitDiagnosisController::class
            )->only([
                'index',
                'show',
                'edit',
                'update',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Kết luận lượt khám
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/visits/{visit}/conclusion/create',
                [
                    MedicalVisitConclusionController::class,
                    'create',
                ]
            )->name(
                'visits.conclusion.create'
            );

            Route::post(
                '/visits/{visit}/conclusion',
                [
                    MedicalVisitConclusionController::class,
                    'store',
                ]
            )->name(
                'visits.conclusion.store'
            );

            Route::resource(
                'conclusions',
                VisitConclusionController::class
            )->only([
                'index',
                'show',
                'edit',
                'update',
            ]);

            /*
            |--------------------------------------------------------------------------
            | PHẦN CỦA TẠO
            |--------------------------------------------------------------------------
            */

            /*
            |--------------------------------------------------------------------------
            | Trạng thái dịch vụ
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/service-statuses',
                [ServiceStatusController::class, 'index']
            )->name(
                'service-statuses.index'
            );

            Route::get(
                '/service-statuses/{id}',
                [ServiceStatusController::class, 'show']
            )->name(
                'service-statuses.show'
            );

            Route::get(
                '/service-statuses/{id}/edit',
                [ServiceStatusController::class, 'edit']
            )->name(
                'service-statuses.edit'
            );

            Route::patch(
                '/service-statuses/{id}',
                [ServiceStatusController::class, 'update']
            )->name(
                'service-statuses.update'
            );

            /*
            |--------------------------------------------------------------------------
            | Trạng thái thanh toán
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/payment-statuses',
                [PaymentStatusController::class, 'index']
            )->name(
                'payment-statuses.index'
            );

            Route::get(
                '/payment-statuses/{id}',
                [PaymentStatusController::class, 'show']
            )->name(
                'payment-statuses.show'
            );

            Route::get(
                '/payment-statuses/{id}/edit',
                [PaymentStatusController::class, 'edit']
            )->name(
                'payment-statuses.edit'
            );

            Route::patch(
                '/payment-statuses/{id}',
                [PaymentStatusController::class, 'update']
            )->name(
                'payment-statuses.update'
            );

            /*
            |--------------------------------------------------------------------------
            | Chỉ định dịch vụ
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/visits/{visit}/service-orders/create',
                [ServiceOrderController::class, 'create']
            )->name(
                'visits.service-orders.create'
            );

            Route::post(
                '/visits/{visit}/service-orders',
                [ServiceOrderController::class, 'store']
            )->name(
                'visits.service-orders.store'
            );

            Route::get(
                '/service-orders',
                [ServiceOrderController::class, 'index']
            )->name(
                'service-orders.index'
            );

            Route::get(
                '/service-orders/{id}',
                [ServiceOrderController::class, 'show']
            )->name(
                'service-orders.show'
            );

            /*
            |--------------------------------------------------------------------------
            | Thực hiện dịch vụ
            |--------------------------------------------------------------------------
            */

            Route::post(
                '/service-order-items/{serviceOrderItem}/start',
                [
                    ServiceOrderItemController::class,
                    'start',
                ]
            )->name(
                'service-order-items.start'
            );

            Route::post(
                '/service-order-items/{serviceOrderItem}/complete',
                [
                    ServiceOrderItemController::class,
                    'complete',
                ]
            )->name(
                'service-order-items.complete'
            );

            /*
            |--------------------------------------------------------------------------
            | Kết quả dịch vụ
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/service-order-items/{serviceOrderItem}/service-result/create',
                [
                    ServiceResultController::class,
                    'create',
                ]
            )->name(
                'service-order-items.service-results.create'
            );

            Route::post(
                '/service-order-items/{serviceOrderItem}/service-result',
                [
                    ServiceResultController::class,
                    'store',
                ]
            )->name(
                'service-order-items.service-results.store'
            );

            Route::get(
                '/service-results',
                [ServiceResultController::class, 'index']
            )->name(
                'service-results.index'
            );

            Route::get('/service-results/{id}/documents/{type}', [ServiceResultController::class, 'document'])
                ->whereIn('type', ['pdf', 'image'])->name('service-results.document');

            Route::get(
                '/service-results/{id}',
                [ServiceResultController::class, 'show']
            )->name(
                'service-results.show'
            );

            Route::get(
                '/service-results/{id}/edit',
                [ServiceResultController::class, 'edit']
            )->name(
                'service-results.edit'
            );

            Route::patch(
                '/service-results/{id}',
                [ServiceResultController::class, 'update']
            )->name(
                'service-results.update'
            );

            /*
            |--------------------------------------------------------------------------
            | Đơn thuốc
            |--------------------------------------------------------------------------
            */

            Route::get('/visits/{visit}/prescription/create', [PrescriptionController::class, 'create'])
                ->name('visits.prescription.create');
            Route::post('/visits/{visit}/prescription', [PrescriptionController::class, 'store'])
                ->name('visits.prescription.store');

            Route::get(
                '/prescriptions',
                [PrescriptionController::class, 'index']
            )->name(
                'prescriptions.index'
            );

            Route::post('/prescriptions/{prescription}/payable', [PrescriptionController::class, 'createPayable'])->name('prescriptions.payable.store');

            Route::get('/prescriptions/{id}/document', [PrescriptionController::class, 'document'])
                ->name('prescriptions.document');

            Route::get(
                '/prescriptions/{id}',
                [PrescriptionController::class, 'show']
            )->name(
                'prescriptions.show'
            );

            Route::get(
                '/prescriptions/{id}/edit',
                [PrescriptionController::class, 'edit']
            )->name(
                'prescriptions.edit'
            );

            Route::patch(
                '/prescriptions/{id}',
                [PrescriptionController::class, 'update']
            )->name(
                'prescriptions.update'
            );

            /*
            |--------------------------------------------------------------------------
            | Khoản phải thanh toán
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/payments/examination-fee',
                [\App\Http\Controllers\Admin\ExaminationFeeSettingsController::class, 'edit']
            )->name('payments.examination-fee.edit');

            Route::patch(
                '/payments/examination-fee',
                [\App\Http\Controllers\Admin\ExaminationFeeSettingsController::class, 'update']
            )->name('payments.examination-fee.update');

            Route::get(
                '/payables',
                [PayableController::class, 'index']
            )->name(
                'payables.index'
            );

            Route::get(
                '/payables/{id}',
                [PayableController::class, 'show']
            )->name(
                'payables.show'
            );

            Route::patch(
                '/payables/{id}/status',
                [PayableController::class, 'updateStatus']
            )->name(
                'payables.update-status'
            );

            Route::patch(
                '/payables/{id}/cancel',
                [PayableController::class, 'cancel']
            )->name(
                'payables.cancel'
            );

            /*
            |--------------------------------------------------------------------------
            | Giao dịch thanh toán
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/payables/{payable}/payment-transactions/create',
                [PaymentTransactionController::class, 'create']
            )->name(
                'payables.payment-transactions.create'
            );

            Route::post(
                '/payables/{payable}/payment-transactions',
                [PaymentTransactionController::class, 'store']
            )->name(
                'payables.payment-transactions.store'
            );

            Route::get(
                '/payment-transactions',
                [PaymentTransactionController::class, 'index']
            )->name(
                'payment-transactions.index'
            );

            Route::get(
                '/payment-transactions/{id}',
                [PaymentTransactionController::class, 'show']
            )->name(
                'payment-transactions.show'
            );

            Route::get('payment-transactions/{transaction}/receipt', [PaymentTransactionController::class, 'receipt'])
                ->whereNumber('transaction')->name('payment-transactions.receipt');

            /*
            |--------------------------------------------------------------------------
            | Đăng xuất
            |--------------------------------------------------------------------------
            */

            Route::post(
                '/logout',
                [AuthController::class, 'logout']
            )->name(
                'logout'
            );
        });
    });
