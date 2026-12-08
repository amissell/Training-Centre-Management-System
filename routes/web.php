<?php

use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\ClassroomController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EnrollmentController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\TrainerController;
use App\Http\Controllers\Admin\TrainingGroupController;
use App\Http\Controllers\Admin\TrainingSessionController;
use App\Http\Controllers\Auth\AdminSessionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/admin/login', [AdminSessionController::class, 'create'])->name('admin.login');
Route::post('/admin/login', [AdminSessionController::class, 'store'])
    ->middleware('throttle:5,1')->name('admin.login.store');
Route::post('/admin/logout', [AdminSessionController::class, 'destroy'])
    ->middleware('auth')->name('admin.logout');

Route::middleware(['auth', 'admin', 'security.headers'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::resource('students', StudentController::class)->except('destroy')->parameters(['students' => 'id']);
    Route::patch('students/{id}/archive', [StudentController::class, 'archive'])->name('students.archive');
    Route::resource('trainers', TrainerController::class)->except('destroy')->parameters(['trainers' => 'id']);
    Route::patch('trainers/{id}/archive', [TrainerController::class, 'archive'])->name('trainers.archive');
    Route::resource('courses', CourseController::class)->except('destroy')->parameters(['courses' => 'id']);
    Route::patch('courses/{id}/archive', [CourseController::class, 'archive'])->name('courses.archive');
    Route::resource('classrooms', ClassroomController::class)->except('destroy')->parameters(['classrooms' => 'id']);
    Route::patch('classrooms/{id}/archive', [ClassroomController::class, 'archive'])->name('classrooms.archive');
    Route::resource('training-groups', TrainingGroupController::class)->except('destroy')->parameters(['training-groups' => 'id']);
    Route::get('enrollments', [EnrollmentController::class, 'index'])->name('enrollments.index');
    Route::get('enrollments/create', [EnrollmentController::class, 'create'])->name('enrollments.create');
    Route::post('enrollments', [EnrollmentController::class, 'store'])->name('enrollments.store');
    Route::get('enrollments/{id}', [EnrollmentController::class, 'show'])->name('enrollments.show');
    Route::patch('enrollments/{id}/status', [EnrollmentController::class, 'status'])->name('enrollments.status');
    Route::resource('schedules', TrainingSessionController::class)->except('destroy')->parameters(['schedules' => 'id']);
    Route::post('schedules/{id}/complete', [TrainingSessionController::class, 'complete'])->name('schedules.complete');
    Route::post('schedules/{id}/cancel', [TrainingSessionController::class, 'cancel'])->name('schedules.cancel');
    Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::get('attendance/{session}', [AttendanceController::class, 'show'])->name('attendance.show');
    Route::put('attendance/{session}', [AttendanceController::class, 'update'])->name('attendance.update');
    Route::resource('payments', PaymentController::class)->only(['index', 'create', 'store', 'show'])->parameters(['payments' => 'id']);
    Route::post('payments/{id}/reverse', [PaymentController::class, 'reverse'])->name('payments.reverse');
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/export', [ReportController::class, 'export'])->middleware('throttle:30,1')->name('reports.export');
    Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('settings/admin', [SettingsController::class, 'updateAdmin'])->name('settings.admin.update');
    Route::put('settings/centre', [SettingsController::class, 'updateCentre'])->name('settings.centre.update');
});
