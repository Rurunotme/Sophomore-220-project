<?php

use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

afterEach(function () {
    Carbon::setTestNow();
});

function makeAttendanceWorkflowAccounts(): array
{
    $departmentID = DB::table('departments')->insertGetId([
        'departmentName' => 'Attendance Test Department',
        'description' => 'Attendance workflow tests',
    ], 'departmentID');

    $adminRoleID = DB::table('roles')->insertGetId([
        'title' => 'Attendance Test Admin',
        'salary' => 75000,
        'isSalary' => true,
        'overtimeRate' => null,
        'regHoursPerWeek' => 40,
    ], 'roleID');

    $employeeRoleID = DB::table('roles')->insertGetId([
        'title' => 'Attendance Test Employee',
        'salary' => 50000,
        'isSalary' => true,
        'overtimeRate' => null,
        'regHoursPerWeek' => 40,
    ], 'roleID');

    $admin = Employee::create([
        'name' => 'Attendance Admin',
        'email' => 'attendance-admin@example.test',
        'password' => 'password',
        'phone' => '7175550120',
        'departmentID' => $departmentID,
        'roleID' => $adminRoleID,
    ]);

    $employee = Employee::create([
        'name' => 'Attendance Employee',
        'email' => 'attendance-employee@example.test',
        'password' => 'password',
        'phone' => '7175550121',
        'departmentID' => $departmentID,
        'roleID' => $employeeRoleID,
    ]);

    return compact('admin', 'employee');
}

it('lets an employee clock in once and clock out of the active shift', function () {
    $accounts = makeAttendanceWorkflowAccounts();
    $clockedInAt = now()->startOfDay()->addHours(9);
    Carbon::setTestNow($clockedInAt);

    $this->actingAs($accounts['employee'])
        ->post(route('employee.attendance.clock-in'))
        ->assertRedirect(route('employee.attendance'))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('employee_time_punches', [
        'employeeID' => $accounts['employee']->employeeID,
        'punchIn' => $clockedInAt->toDateTimeString(),
        'punchout' => null,
    ]);

    $this->actingAs($accounts['employee'])
        ->get(route('employee.workspace'))
        ->assertOk()
        ->assertSee('Clocked in')
        ->assertSee('9:00 AM');

    $this->actingAs($accounts['employee'])
        ->post(route('employee.attendance.clock-in'))
        ->assertRedirect(route('employee.attendance'))
        ->assertSessionHas('error');

    $this->assertDatabaseCount('employee_time_punches', 1);

    $clockedOutAt = $clockedInAt->copy()->addHour();
    Carbon::setTestNow($clockedOutAt);

    $this->actingAs($accounts['employee'])
        ->post(route('employee.attendance.clock-out'))
        ->assertRedirect(route('employee.attendance'))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('employee_time_punches', [
        'employeeID' => $accounts['employee']->employeeID,
        'punchIn' => $clockedInAt->toDateTimeString(),
        'punchout' => $clockedOutAt->toDateTimeString(),
    ]);

    $this->actingAs($accounts['employee'])
        ->get(route('employee.attendance'))
        ->assertOk()
        ->assertSee('Complete')
        ->assertSee('1h 0m');
});

it('does not let an employee clock out without an active shift', function () {
    $accounts = makeAttendanceWorkflowAccounts();

    $this->actingAs($accounts['employee'])
        ->post(route('employee.attendance.clock-out'))
        ->assertRedirect(route('employee.attendance'))
        ->assertSessionHas('error');

    $this->assertDatabaseCount('employee_time_punches', 0);
});

it('lets admins filter attendance records by date and status', function () {
    $accounts = makeAttendanceWorkflowAccounts();
    $clockedInAt = today()->setTime(9, 0);

    DB::table('employee_time_punches')->insert([
        'employeeID' => $accounts['employee']->employeeID,
        'punchIn' => $clockedInAt->toDateTimeString(),
        'punchout' => null,
    ]);

    $this->actingAs($accounts['admin'])
        ->get(route('admin.attendance', [
            'date' => today()->toDateString(),
            'status' => 'clocked-in',
        ]))
        ->assertOk()
        ->assertSee('Attendance Employee')
        ->assertSee('Clocked in');

    $this->actingAs($accounts['admin'])
        ->get(route('admin.attendance', [
            'date' => today()->toDateString(),
            'status' => 'clocked-out',
        ]))
        ->assertOk()
        ->assertDontSee('Attendance Employee');
});
