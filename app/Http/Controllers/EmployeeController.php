<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeTimePunch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class EmployeeController extends Controller
{
    private function attendanceSchedule(): array
    {
        $scheduledStart = today()->setTime(12, 0);
        $scheduledEnd = today()->setTime(16, 30);

        return [
            'scheduledStart' => $scheduledStart,
            'scheduledShiftLabel' => $scheduledStart->format('g:i A') . '–' . $scheduledEnd->format('g:i A'),
        ];
    }

    private function getEmployeeUser(){
        $user = Auth::user();

        if (!$user || $user->roleID === 1) {
            return null;
        }

        return $user;
    }

    public function workspace(){
        if (!$user = $this->getEmployeeUser()) {
            return redirect('/login');
        }

        $activePunch = EmployeeTimePunch::where('employeeID', $user->employeeID)
            ->whereNull('punchout')
            ->orderByDesc('punchID')
            ->first();
        $recentAttendanceRecords = EmployeeTimePunch::where('employeeID', $user->employeeID)
            ->orderByDesc('punchIn')
            ->limit(2)
            ->get();

        return view('employee.workspace', array_merge(
            compact('user', 'activePunch', 'recentAttendanceRecords'),
            $this->attendanceSchedule()
        ));
    }

    public function attendance(){
        if (!$user = $this->getEmployeeUser()) {
            return redirect('/login');
        }

        $activePunch = EmployeeTimePunch::where('employeeID', $user->employeeID)
            ->whereNull('punchout')
            ->orderByDesc('punchID')
            ->first();
        $attendanceRecords = EmployeeTimePunch::where('employeeID', $user->employeeID)
            ->orderByDesc('punchIn')
            ->paginate(25);
        $lastCompletedPunch = EmployeeTimePunch::where('employeeID', $user->employeeID)
            ->whereNotNull('punchout')
            ->orderByDesc('punchIn')
            ->first();

        return view('employee.attendance', array_merge(
            compact('user', 'activePunch', 'attendanceRecords', 'lastCompletedPunch'),
            $this->attendanceSchedule()
        ));
    }

    public function clockIn(Request $request)
    {
        if (!$user = $this->getEmployeeUser()) {
            return redirect('/login');
        }

        $scheduledStart = today()->setTime(12, 0);
        if (now()->lt($scheduledStart) && !$request->boolean('early_confirmation')) {
            return redirect()->route('employee.attendance')->with(
                'error',
                'Early clock-in requires confirmation for your scheduled shift of 12:00 PM–4:30 PM.'
            );
        }

        $clockedIn = DB::transaction(function () use ($user) {
            Employee::whereKey($user->employeeID)->lockForUpdate()->firstOrFail();

            $activePunchExists = EmployeeTimePunch::where('employeeID', $user->employeeID)
                ->whereNull('punchout')
                ->exists();

            if ($activePunchExists) {
                return false;
            }

            EmployeeTimePunch::create([
                'employeeID' => $user->employeeID,
                'punchIn' => now(),
            ]);

            return true;
        });

        if (!$clockedIn) {
            return redirect()->route('employee.attendance')->with('error', 'You are already clocked in.');
        }

        return redirect()->route('employee.attendance')->with('status', 'Clocked in successfully.');
    }

    public function clockOut()
    {
        if (!$user = $this->getEmployeeUser()) {
            return redirect('/login');
        }

        $clockedOut = DB::transaction(function () use ($user) {
            Employee::whereKey($user->employeeID)->lockForUpdate()->firstOrFail();

            $activePunch = EmployeeTimePunch::where('employeeID', $user->employeeID)
                ->whereNull('punchout')
                ->orderByDesc('punchID')
                ->lockForUpdate()
                ->first();

            if (!$activePunch) {
                return false;
            }

            $activePunch->punchout = now();
            $activePunch->save();

            return true;
        });

        if (!$clockedOut) {
            return redirect()->route('employee.attendance')->with('error', 'You are not currently clocked in.');
        }

        return redirect()->route('employee.attendance')->with('status', 'Clocked out successfully.');
    }

    public function payslips(){
        if (!$user = $this->getEmployeeUser()) {
            return redirect('/login');
        }

        return view('employee.payslips', compact('user'));
    }

    public function leave(){
        if (!$user = $this->getEmployeeUser()) {
            return redirect('/login');
        }

        return view('employee.leave', compact('user'));
    }

    public function salaryChanges(){
        if (!$user = $this->getEmployeeUser()) {
            return redirect('/login');
        }

        return view('employee.salary-changes', compact('user'));
    }
}