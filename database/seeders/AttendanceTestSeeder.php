<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeTimePunch;
use App\Models\LeaveRequest;
use App\Models\Role;
/**
 * Sample data for testing the admin attendance page.
 *
 * Run with:  php artisan db:seed --class=AttendanceTestSeeder
 * Safe to run more than once.
 */
class AttendanceTestSeeder extends Seeder
{
    public function run(): void
    {
        // ---- Departments ------------------------------------------
        $departments = [];
        foreach (['Engineering', 'Design', 'Marketing', 'People'] as $name) {
            $departments[$name] = Department::firstOrCreate(
                ['departmentName' => $name],
                ['description' => $name . ' team']
            )->departmentID;
        }

        // ---- A regular (non-admin) role ---------------------------
        // Admin is roleID 1, so these people are regular employees.
        $role = Role::firstOrCreate(
            ['title' => 'Staff'],
            [
                'salary'          => 30.00,
                'isSalary'        => false,
                'overtimeRate'    => 1.50,
                'regHoursPerWeek' => 40,
            ]
        );

        // ---- Employees (password for all of them: "password") -----
        $people = [
            'alex'   => ['Alex Morgan',  'alex@example.com',   'Engineering'],
            'sophie' => ['Sophie Chen',  'sophie@example.com', 'Design'],
            'james'  => ['James Wilson', 'james@example.com',  'Engineering'],
            'priya'  => ['Priya Sharma', 'priya@example.com',  'Marketing'],
            'daniel' => ['Daniel Kim',   'daniel@example.com', 'Engineering'],
            'emma'   => ['Emma Davis',   'emma@example.com',   'People'],
        ];

        $ids = [];
        foreach ($people as $key => [$name, $email, $dept]) {
            $ids[$key] = Employee::firstOrCreate(
                ['email' => $email],
                [
                    'name'         => $name,
                    'password'     => 'password', // the model hashes it automatically
                    'phone'        => '7175550100',
                    'departmentID' => $departments[$dept],
                    'roleID'       => $role->roleID,
                ]
            )->employeeID;
        }

        // ---- Clear old test punches so re-running does not duplicate
        EmployeeTimePunch::whereIn('employeeID', $ids)->delete();

        // ---- Today ------------------------------------------------
        // Open punch (no clock-out) = "In progress"
        $this->punch($ids['alex'],   today(), 8, 54);   // Present
        $this->punch($ids['sophie'], today(), 9, 0);    // Present
        $this->punch($ids['james'],  today(), 9, 17);   // Late
        $this->punch($ids['daniel'], today(), 8, 49);   // Present
        // Priya: on approved leave (below)   Emma: no punch = Absent

        // ---- Previous 5 days: completed workdays ------------------
        for ($i = 1; $i <= 5; $i++) {
            $day = today()->subDays($i);

            $this->punch($ids['alex'],   $day, 8, 55, 17, 20);
            $this->punch($ids['sophie'], $day, 9, 0,  17, 30);
            $this->punch($ids['james'],  $day, 9, 10, 17, 45); // Late
            $this->punch($ids['daniel'], $day, 8, 50, 16, 55);
            $this->punch($ids['emma'],   $day, 9, 0,  17, 0);
        }

        // ---- Leave ------------------------------------------------
        // Approved leave covering today
        LeaveRequest::updateOrCreate(
            ['employeeID' => $ids['priya'], 'reason' => 'Family vacation'],
            [
                'status'     => 'Approved',
                'leaveDate'  => today()->toDateString(),
                'returnDate' => today()->addDays(3)->toDateString(),
            ]
        );

        // Pending leave: does NOT count as "On leave"
        LeaveRequest::updateOrCreate(
            ['employeeID' => $ids['emma'], 'reason' => 'Doctor appointment'],
            [
                'status'     => 'Pending',
                'leaveDate'  => today()->toDateString(),
                'returnDate' => today()->addDay()->toDateString(),
            ]
        );
    }

    /**
     * Create one clock-in record.
     * Leave the clock-out hour/minute off to make an open punch.
     */
    private function punch(int $employeeID, $day, int $inH, int $inM, ?int $outH = null, ?int $outM = null): void
    {
        EmployeeTimePunch::create([
            'employeeID' => $employeeID,
            'punchIn'    => $day->copy()->setTime($inH, $inM),
            'punchout'   => $outH !== null ? $day->copy()->setTime($outH, $outM) : null,
        ]);
    }
}
