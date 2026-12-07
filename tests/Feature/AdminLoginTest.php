<?php

use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('allows an admin to sign in and open the overview', function () {
    $departmentID = DB::table('departments')->insertGetId([
        'departmentName' => 'Admin Login Test Department',
        'description' => 'Admin login workflow tests',
    ], 'departmentID');

    $adminRoleID = DB::table('roles')->insertGetId([
        'title' => 'Admin Login Test Admin',
        'salary' => 75000,
        'isSalary' => true,
        'overtimeRate' => null,
        'regHoursPerWeek' => 40,
    ], 'roleID');

    $admin = Employee::create([
        'name' => 'Admin Login Test User',
        'email' => 'admin-login@example.test',
        'password' => 'password',
        'phone' => '7175550122',
        'departmentID' => $departmentID,
        'roleID' => $adminRoleID,
    ]);

    $this->post('/login', [
        'email' => $admin->email,
        'password' => 'password',
        'role' => 'admin',
        'remember' => 'on',
    ])->assertRedirect(route('admin.overview'));

    $this->get(route('admin.overview'))->assertOk();
});
