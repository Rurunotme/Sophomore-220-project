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

    DB::table('roles')->insert([
        'title' => 'Attendance Test Admin',
        'salary' => 75000,
        'isSalary' => true,
        'overtimeRate' => null,
        'regHoursPerWeek' => 40,
    ]);

    $employeeRoleID = DB::table('roles')->insertGetId([
        'title' => 'Attendance Test Employee',
        'salary' => 50000,
        'isSalary' => true,
        'overtimeRate' => null,
        'regHoursPerWeek' => 40,
    ], 'roleID');

    $employee = Employee::create([
        'name' => 'Attendance Employee',
        'email' => 'attendance-employee@example.test',
        'password' => 'password',
        'phone' => '7175550121',
        'departmentID' => $departmentID,
        'roleID' => $employeeRoleID,
    ]);

    return compact('employee');
}

it('lets an employee clock in once and clock out of the active shift', function () {
    $accounts = makeAttendanceWorkflowAccounts();
    $clockedInAt = Carbon::parse('2026-12-07 12:05:00', config('app.timezone'));
    Carbon::setTestNow($clockedInAt);

    $this->actingAs($accounts['employee'])
        ->post(route('employee.attendance.clock-in'))
        ->assertRedirect(route('employee.attendance'))
        ->assertSessionHas('status', 'Clocked in successfully.');

    $this->assertDatabaseHas('employee_time_punches', [
        'employeeID' => $accounts['employee']->employeeID,
        'punchIn' => $clockedInAt->toDateTimeString(),
        'punchout' => null,
    ]);

    $this->actingAs($accounts['employee'])
        ->get(route('employee.workspace'))
        ->assertOk()
        ->assertSee('Clocked in')
        ->assertSee('12:05 PM');

    $this->actingAs($accounts['employee'])
        ->post(route('employee.attendance.clock-in'))
        ->assertRedirect(route('employee.attendance'))
        ->assertSessionHas('error', 'You are already clocked in.');

    $this->assertDatabaseCount('employee_time_punches', 1);

    $clockedOutAt = $clockedInAt->copy()->addHour();
    Carbon::setTestNow($clockedOutAt);

    $this->actingAs($accounts['employee'])
        ->post(route('employee.attendance.clock-out'))
        ->assertRedirect(route('employee.attendance'))
        ->assertSessionHas('status', 'Clocked out successfully.');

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

it('requires confirmation before clocking in early', function () {
    $accounts = makeAttendanceWorkflowAccounts();
    $earlyClockInAt = Carbon::parse('2026-12-07 11:40:00', config('app.timezone'));
    Carbon::setTestNow($earlyClockInAt);

    $this->actingAs($accounts['employee'])
        ->post(route('employee.attendance.clock-in'))
        ->assertRedirect(route('employee.attendance'))
        ->assertSessionHas(
            'error',
            'Early clock-in requires confirmation for your scheduled shift of 12:00 PM–4:30 PM.'
        );

    $this->assertDatabaseCount('employee_time_punches', 0);

    $this->actingAs($accounts['employee'])
        ->post(route('employee.attendance.clock-in'), ['early_confirmation' => '1'])
        ->assertRedirect(route('employee.attendance'))
        ->assertSessionHas('status', 'Clocked in successfully.');

    $this->assertDatabaseHas('employee_time_punches', [
        'employeeID' => $accounts['employee']->employeeID,
        'punchIn' => $earlyClockInAt->toDateTimeString(),
        'punchout' => null,
    ]);
});

it('shows the current date and scheduled shift on the attendance page', function () {
    $accounts = makeAttendanceWorkflowAccounts();
    Carbon::setTestNow(Carbon::parse('2026-12-07 11:40:00', config('app.timezone')));

    $this->actingAs($accounts['employee'])
        ->get(route('employee.attendance'))
        ->assertOk()
        ->assertSee('December 7, 2026')
        ->assertSee('12:00 PM')
        ->assertSee('4:30 PM')
        ->assertSee('early_confirmation')
        ->assertSee('window.confirm');
});

it('does not let an employee clock out without an active shift', function () {
    $accounts = makeAttendanceWorkflowAccounts();

    $this->actingAs($accounts['employee'])
        ->post(route('employee.attendance.clock-out'))
        ->assertRedirect(route('employee.attendance'))
        ->assertSessionHas('error', 'You are not currently clocked in.');

    $this->assertDatabaseCount('employee_time_punches', 0);
});
