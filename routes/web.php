<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WebController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\AdminController;
use App\Models\ProfilePicture;

Route::get('/', [WebController::class, 'home']);

Route::get('/login', [WebController::class, 'viewlogin'])->name('login');;

Route::post('/login', [Webcontroller::class, 'login']);

Route::post('/logout', [Webcontroller::class, 'logout']);

Route::get('/admin', [WebController::class, 'admin']);

Route::get('/employeeportal', [WebController::class, 'employeeportal']);

Route::prefix('admin')->name('admin.')->middleware(['auth'])->group(function () {
    Route::get('/overview', [AdminController::class, 'overview'])->name('overview');
    Route::get('/employees', [AdminController::class, 'employees'])->name('employees');
    Route::get('/attendance', [AdminController::class, 'attendance'])->name('attendance');
    Route::get('/attendance/export', [AdminController::class, 'exportAttendance'])->name('attendance.export');
    Route::get('/leave-requests', [AdminController::class, 'leaveRequests'])->name('leave-requests');
    Route::post('/leave-requests/{requestID}/status', [AdminController::class, 'updateLeaveRequestStatus'])->name('leave-requests.status');
    Route::get('/payroll', [AdminController::class, 'payroll'])->name('payroll');
    Route::post('/payroll/process', [AdminController::class, 'processPayroll'])->name('payroll.process');
    Route::get('/payroll/paycheck/{paycheckID}/pdf', [AdminController::class, 'paycheckPdf'])->name('payroll.pdf');
    Route::post('/employees/{employeeID}/profile', [AdminController::class, 'uploadProfile'])->name('employees.upload-profilePicture');
    Route::delete('/employees/{employeeID}/profile', [AdminController::class, 'deleteProfilePicture'])->name('employees.delete-profilePicture');
    Route::post('/employees/{employeeID}/edit-profile', [AdminController::class, 'editProfile'])->name('employees.edit-profile');
    Route::post('/employees', [AdminController::class, 'storeEmployee'])->name('employees.store');
    Route::get('/scheduling', [AdminController::class, 'scheduling'])->name('scheduling');
    Route::post('/scheduling/shifts', [AdminController::class, 'storeShift'])->name('scheduling.shifts.store');
    Route::put('/scheduling/shifts/{shiftID}', [AdminController::class, 'updateShift'])->name('scheduling.shifts.update');
    Route::delete('/scheduling/shifts/{shiftID}', [AdminController::class, 'destroyShift'])->name('scheduling.shifts.destroy');
});

Route::prefix('employee')->name('employee.')->middleware(['auth'])->group(function () {
    Route::get('/workspace', [EmployeeController::class, 'workspace'])->name('workspace');
    Route::get('/attendance', [EmployeeController::class, 'attendance'])->name('attendance');
    Route::post('/attendance/clock-in', [EmployeeController::class, 'clockIn'])->name('attendance.clock-in');
    Route::post('/attendance/clock-out', [EmployeeController::class, 'clockOut'])->name('attendance.clock-out');
    Route::get('/payslips', [EmployeeController::class, 'payslips'])->name('payslips');
    Route::get('/payslips/{paycheckID}/pdf', [EmployeeController::class, 'paycheckPdf'])->name('payslips.pdf');
    Route::get('/leave', [EmployeeController::class, 'leave'])->name('leave');
    Route::post('/leave', [EmployeeController::class, 'storeLeave'])->name('leave.store');
    Route::get('/salary-changes', [EmployeeController::class, 'salaryChanges'])->name('salary-changes');
});

Route::get('/employees/{employeeID}/picture', function ($employeeID) {
    $pic = ProfilePicture::findOrFail($employeeID);

    return response($pic->pictureBlob, 200)->header('Content-Type', $pic->imageType);
})->name('employee.picture');
