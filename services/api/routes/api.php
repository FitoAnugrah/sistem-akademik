<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DocumentController;
use App\Http\Controllers\Api\V1\HealthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — /api/v1
|--------------------------------------------------------------------------
*/

Route::get('/health', [HealthController::class, 'check'])->name('health');
Route::get('/health/storage', [HealthController::class, 'storageCheck'])->middleware('auth:sanctum')->name('health.storage');

// Payment Gateway Webhooks (Server-to-Server HMAC Verified)
Route::post('/webhooks/payment', [\App\Http\Controllers\Api\V1\PaymentWebhookController::class, 'handle'])->name('webhooks.payment');
Route::post('/payment-callback', [\App\Http\Controllers\Api\V1\PaymentWebhookController::class, 'handle'])->name('payment.callback');


// Authentication routes
Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->name('forgot-password');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('reset-password');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/me', [AuthController::class, 'me'])->name('me');
    });
});

// Master Data Read Endpoints (Authenticated)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/faculties', [\App\Http\Controllers\Api\V1\FacultyController::class, 'index'])->name('faculties.index');
    Route::get('/programs', [\App\Http\Controllers\Api\V1\ProgramController::class, 'index'])->name('programs.index');
    Route::get('/academic-periods', [\App\Http\Controllers\Api\V1\AcademicPeriodController::class, 'index'])->name('academic-periods.index');
    Route::get('/courses', [\App\Http\Controllers\Api\V1\CourseController::class, 'index'])->name('courses.index');
    Route::get('/courses/{id}', [\App\Http\Controllers\Api\V1\CourseController::class, 'show'])->name('courses.show');
    Route::get('/lecturers', [\App\Http\Controllers\Api\V1\LecturerController::class, 'index'])->name('lecturers.index');
    Route::get('/course-classes', [\App\Http\Controllers\Api\V1\CourseClassController::class, 'index'])->name('course-classes.index');
    Route::get('/rooms', [\App\Http\Controllers\Api\V1\RoomController::class, 'index'])->name('rooms.index');
    Route::get('/schedules', [\App\Http\Controllers\Api\V1\ScheduleController::class, 'index'])->name('schedules.index');

    // Student-only Endpoints (strictly requires student role + ownership/profile checks)
    Route::middleware('role:student')->group(function () {
        // Student & Dashboard Endpoints
        Route::get('/dashboard/summary', [\App\Http\Controllers\Api\V1\StudentDashboardController::class, 'summary'])->name('dashboard.summary');
        Route::get('/student/profile', [\App\Http\Controllers\Api\V1\StudentProfileController::class, 'show'])->name('student.profile.show');
        Route::patch('/student/profile', [\App\Http\Controllers\Api\V1\StudentProfileController::class, 'update'])->name('student.profile.update');
        Route::get('/student/schedules', [\App\Http\Controllers\Api\V1\StudentScheduleController::class, 'index'])->name('student.schedules.index');

        // Student KRS Endpoints
        Route::prefix('krs')->name('krs.')->group(function () {
            Route::get('/current', [\App\Http\Controllers\Api\V1\KrsController::class, 'current'])->name('current');
            Route::get('/available-courses', [\App\Http\Controllers\Api\V1\KrsController::class, 'availableCourses'])->name('available-courses');
            Route::post('/items', [\App\Http\Controllers\Api\V1\KrsController::class, 'addItem'])->name('items.add');
            Route::delete('/items/{id}', [\App\Http\Controllers\Api\V1\KrsController::class, 'removeItem'])->name('items.remove');
            Route::post('/submit', [\App\Http\Controllers\Api\V1\KrsController::class, 'submit'])->name('submit');
            Route::post('/cancel', [\App\Http\Controllers\Api\V1\KrsController::class, 'cancel'])->name('cancel');
            Route::post('/reopen', [\App\Http\Controllers\Api\V1\KrsController::class, 'reopen'])->name('reopen');
            Route::get('/history', [\App\Http\Controllers\Api\V1\KrsController::class, 'history'])->name('history');
        });

        // Student Grades (KHS & Academic Performance) Endpoints
        Route::prefix('grades')->name('grades.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Api\V1\GradeController::class, 'index'])->name('index');
            Route::get('/summary', [\App\Http\Controllers\Api\V1\GradeController::class, 'summary'])->name('summary');
            Route::get('/khs/{periodId}/download', [\App\Http\Controllers\Api\V1\GradeController::class, 'downloadKhs'])->name('khs.download');
        });

        // Student Billing & Invoicing Endpoints
        Route::prefix('invoices')->name('invoices.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Api\V1\InvoiceController::class, 'index'])->name('index');
            Route::get('/{id}', [\App\Http\Controllers\Api\V1\InvoiceController::class, 'show'])->name('show');
            Route::get('/{id}/items', [\App\Http\Controllers\Api\V1\InvoiceController::class, 'items'])->name('items');
            Route::post('/{id}/pay', [\App\Http\Controllers\Api\V1\PaymentController::class, 'initiate'])->name('pay');
        });

        // Payment Transaction Status Endpoint (Student-owned)
        Route::get('/payments/{transactionId}/status', [\App\Http\Controllers\Api\V1\PaymentController::class, 'status'])->name('payments.status');

        // Student Document Endpoints
        Route::prefix('documents')->name('documents.')->group(function () {
            Route::get('/', [DocumentController::class, 'index'])->name('index');
            Route::get('/{id}', [DocumentController::class, 'show'])->name('show');
            Route::get('/{id}/download', [DocumentController::class, 'download'])->name('download');
        });
    });

    // Admin KRS Review Endpoints
    Route::prefix('admin/krs')->name('admin.krs.')->middleware('role:superadmin')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\V1\Admin\AdminKrsReviewController::class, 'index'])->name('index');
        Route::get('/{id}', [\App\Http\Controllers\Api\V1\Admin\AdminKrsReviewController::class, 'show'])->name('show');
        Route::post('/{id}/approve', [\App\Http\Controllers\Api\V1\Admin\AdminKrsReviewController::class, 'approve'])->name('approve');
        Route::post('/{id}/reject', [\App\Http\Controllers\Api\V1\Admin\AdminKrsReviewController::class, 'reject'])->name('reject');
    });

    // Lecturer Class Grading Endpoints
    Route::prefix('lecturer/classes')->name('lecturer.classes.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\V1\LecturerGradeController::class, 'classes'])->name('index');
        Route::get('/{id}/grades', [\App\Http\Controllers\Api\V1\LecturerGradeController::class, 'classGrades'])->name('grades.index');
        Route::post('/{id}/grades', [\App\Http\Controllers\Api\V1\LecturerGradeController::class, 'save'])->name('grades.save');
        Route::post('/{id}/grades/publish', [\App\Http\Controllers\Api\V1\LecturerGradeController::class, 'publish'])->name('grades.publish');
    });

    // Admin Grade Management Endpoints
    Route::prefix('admin/grades')->name('admin.grades.')->middleware('role:superadmin')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\V1\Admin\AdminGradeController::class, 'index'])->name('index');
        Route::post('/{id}/override', [\App\Http\Controllers\Api\V1\Admin\AdminGradeController::class, 'override'])->name('override');
    });

    // Super Admin User Management Endpoints
    Route::prefix('admin/users')->name('admin.users.')->middleware('role:superadmin')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\V1\Admin\AdminUserController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\Api\V1\Admin\AdminUserController::class, 'store'])->name('store');
        Route::patch('/{id}', [\App\Http\Controllers\Api\V1\Admin\AdminUserController::class, 'update'])->name('update');
        Route::delete('/{id}', [\App\Http\Controllers\Api\V1\Admin\AdminUserController::class, 'destroy'])->name('destroy');
    });

    // Admin Billing & Invoicing Endpoints (Finance & Super Admin)
    Route::prefix('admin/invoices')->name('admin.invoices.')->middleware('role:finance,superadmin')->group(function () {
        Route::get('/summary', [\App\Http\Controllers\Api\V1\Admin\AdminInvoiceController::class, 'summary'])->name('summary');
        Route::get('/', [\App\Http\Controllers\Api\V1\Admin\AdminInvoiceController::class, 'index'])->name('index');
        Route::get('/{id}', [\App\Http\Controllers\Api\V1\Admin\AdminInvoiceController::class, 'show'])->name('show');
        Route::post('/', [\App\Http\Controllers\Api\V1\Admin\AdminInvoiceController::class, 'store'])->name('store');
        Route::patch('/{id}', [\App\Http\Controllers\Api\V1\Admin\AdminInvoiceController::class, 'update'])->name('update');
        Route::post('/{id}/cancel', [\App\Http\Controllers\Api\V1\Admin\AdminInvoiceController::class, 'cancel'])->name('cancel');
        Route::post('/{id}/payments', [\App\Http\Controllers\Api\V1\Admin\AdminInvoiceController::class, 'recordPayment'])->name('payments.record');
    });

    // Admin Document Endpoints (finance, superadmin)
    Route::prefix('admin/documents')->name('admin.documents.')
        ->middleware('role:finance,superadmin')
        ->group(function () {
            Route::get('/', [\App\Http\Controllers\Api\V1\Admin\AdminDocumentController::class, 'index'])->name('index');
            Route::post('/', [\App\Http\Controllers\Api\V1\Admin\AdminDocumentController::class, 'store'])->name('store');
            Route::delete('/{id}', [\App\Http\Controllers\Api\V1\Admin\AdminDocumentController::class, 'destroy'])->name('destroy');
        });

    // Super Admin Master Data CRUD Endpoints
    Route::prefix('admin/master')->name('admin.master.')->middleware('role:superadmin')->group(function () {
        Route::post('/{resource}', [\App\Http\Controllers\Api\V1\Admin\AdminMasterDataController::class, 'store'])->name('store');
        Route::patch('/{resource}/{id}', [\App\Http\Controllers\Api\V1\Admin\AdminMasterDataController::class, 'update'])->name('update');
        Route::delete('/{resource}/{id}', [\App\Http\Controllers\Api\V1\Admin\AdminMasterDataController::class, 'destroy'])->name('destroy');
    });

    // Notification Endpoints (Authenticated User)
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\V1\NotificationController::class, 'index'])->name('index');
        Route::get('/unread-count', [\App\Http\Controllers\Api\V1\NotificationController::class, 'unreadCount'])->name('unread-count');
        Route::get('/preferences', [\App\Http\Controllers\Api\V1\NotificationController::class, 'preferences'])->name('preferences');
        Route::patch('/preferences', [\App\Http\Controllers\Api\V1\NotificationController::class, 'updatePreference'])->name('preferences.update');
        Route::patch('/{id}/read', [\App\Http\Controllers\Api\V1\NotificationController::class, 'markAsRead'])->name('read');
        Route::post('/mark-all-read', [\App\Http\Controllers\Api\V1\NotificationController::class, 'markAllAsRead'])->name('mark-all-read');
    });
});

// Local document serve route (LocalStorageAdapter only — dev environment)
// Serves signed temporary URLs for local-disk documents in development.
Route::get('/documents/local-serve', function (\Illuminate\Http\Request $request) {
    if (!$request->hasValidSignature()) {
        abort(403, 'Signature URL tidak valid atau sudah kadaluarsa.');
    }

    $path = $request->query('path');
    if (!$path || !\Illuminate\Support\Facades\Storage::disk('local')->exists($path)) {
        abort(404, 'File tidak ditemukan.');
    }

    return response()->file(
        \Illuminate\Support\Facades\Storage::disk('local')->path($path)
    );
})->name('documents.local-serve');

