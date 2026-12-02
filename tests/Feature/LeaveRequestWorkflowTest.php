<?php

use App\Models\Employee;
use App\Models\LeaveRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function makeLeaveWorkflowAccounts(): array
{
    $departmentID = DB::table('departments')->insertGetId([
        'departmentName' => 'Test Department',
        'description' => 'Leave workflow tests',
    ], 'departmentID');

    $adminRoleID = DB::table('roles')->insertGetId([
        'title' => 'Test Admin',
        'salary' => 75000,
        'isSalary' => true,
        'overtimeRate' => null,
        'regHoursPerWeek' => 40,
    ], 'roleID');

    $employeeRoleID = DB::table('roles')->insertGetId([
        'title' => 'Test Employee',
        'salary' => 50000,
        'isSalary' => true,
        'overtimeRate' => null,
        'regHoursPerWeek' => 40,
    ], 'roleID');

    $admin = Employee::create([
        'name' => 'Test Admin',
        'email' => 'admin@example.test',
        'password' => 'password',
        'phone' => '7175550110',
        'departmentID' => $departmentID,
        'roleID' => $adminRoleID,
    ]);

    $employee = Employee::create([
        'name' => 'Test Employee',
        'email' => 'employee@example.test',
        'password' => 'password',
        'phone' => '7175550111',
        'departmentID' => $departmentID,
        'roleID' => $employeeRoleID,
    ]);

    return compact('admin', 'employee');
}

it('allows an employee to submit and view a pending leave request', function () {
    $accounts = makeLeaveWorkflowAccounts();

    $this->actingAs($accounts['employee'])
        ->post(route('employee.leave.store'), [
            'leave_type' => 'Annual',
            'leave_date' => today()->addDays(3)->toDateString(),
            'return_date' => today()->addDays(6)->toDateString(),
            'reason' => 'Family trip',
        ])
        ->assertRedirect(route('employee.leave'))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('leave_requests', [
        'employeeID' => $accounts['employee']->employeeID,
        'leaveType' => 'Annual',
        'reason' => 'Family trip',
        'status' => 'Pending',
    ]);

    $this->actingAs($accounts['employee'])
        ->get(route('employee.leave'))
        ->assertOk()
        ->assertSee('Family trip')
        ->assertSee('Pending');
});

it('rejects a return date before the leave start date', function () {
    $accounts = makeLeaveWorkflowAccounts();
    $leaveDate = today()->addDays(3);

    $this->actingAs($accounts['employee'])
        ->from(route('employee.leave'))
        ->post(route('employee.leave.store'), [
            'leave_type' => 'Sick',
            'leave_date' => $leaveDate->toDateString(),
            'return_date' => $leaveDate->toDateString(),
            'reason' => 'Medical appointment',
        ])
        ->assertRedirect(route('employee.leave'))
        ->assertSessionHasErrors('return_date');

    $this->assertDatabaseCount('leave_requests', 0);
});

it('allows an admin to approve a pending request', function () {
    $accounts = makeLeaveWorkflowAccounts();
    $requestID = DB::table('leave_requests')->insertGetId([
        'employeeID' => $accounts['employee']->employeeID,
        'leaveType' => 'Annual',
        'reason' => 'Family trip',
        'status' => 'Pending',
        'leaveDate' => today()->addDays(3)->toDateString(),
        'returnDate' => today()->addDays(6)->toDateString(),
    ], 'requestID');

    $this->actingAs($accounts['admin'])
        ->get(route('admin.leave-requests'))
        ->assertOk()
        ->assertSee('Family trip')
        ->assertSee('Approve');

    $this->actingAs($accounts['admin'])
        ->patch(route('admin.leave-requests.update', $requestID), ['status' => 'Approved'])
        ->assertRedirect(route('admin.leave-requests'))
        ->assertSessionHas('status', 'Leave request approved.');

    $this->assertDatabaseHas('leave_requests', [
        'requestID' => $requestID,
        'status' => 'Approved',
    ]);
});

it('prevents an employee from approving leave requests', function () {
    $accounts = makeLeaveWorkflowAccounts();
    $requestID = DB::table('leave_requests')->insertGetId([
        'employeeID' => $accounts['employee']->employeeID,
        'leaveType' => 'Annual',
        'reason' => 'Family trip',
        'status' => 'Pending',
        'leaveDate' => today()->addDays(3)->toDateString(),
        'returnDate' => today()->addDays(6)->toDateString(),
    ], 'requestID');

    $this->actingAs($accounts['employee'])
        ->patch(route('admin.leave-requests.update', $requestID), ['status' => 'Approved'])
        ->assertForbidden();

    $this->assertDatabaseHas('leave_requests', [
        'requestID' => $requestID,
        'status' => 'Pending',
    ]);
});
