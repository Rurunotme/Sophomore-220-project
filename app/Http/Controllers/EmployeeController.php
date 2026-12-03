<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\EmployeeTimePunch;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EmployeeController extends Controller
{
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
        $leaveRequests = LeaveRequest::where('employeeID', $user->employeeID)
            ->orderByDesc('requestID')
            ->limit(2)
            ->get();
        $pendingLeaveCount = LeaveRequest::where('employeeID', $user->employeeID)
            ->where('status', 'Pending')
            ->count();

        return view('employee.workspace', compact(
            'user',
            'activePunch',
            'recentAttendanceRecords',
            'leaveRequests',
            'pendingLeaveCount'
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

        return view('employee.attendance', compact('user', 'activePunch', 'attendanceRecords'));
    }

    public function clockIn()
    {
        if (!$user = $this->getEmployeeUser()) {
            return redirect('/login');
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

        $leaveRequests = LeaveRequest::where('employeeID', $user->employeeID)
            ->orderByDesc('requestID')
            ->get();

        return view('employee.leave', compact('user', 'leaveRequests'));
    }

    public function storeLeaveRequest(Request $request)
    {
        if (!$user = $this->getEmployeeUser()) {
            return redirect('/login');
        }

        $validated = $request->validate([
            'leave_type' => ['required', 'in:Annual,Sick,Personal,Other'],
            'leave_date' => ['required', 'date', 'after_or_equal:today'],
            'return_date' => ['required', 'date', 'after:leave_date'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        LeaveRequest::create([
            'employeeID' => $user->employeeID,
            'leaveType' => $validated['leave_type'],
            'reason' => $validated['reason'],
            'status' => 'Pending',
            'leaveDate' => $validated['leave_date'],
            'returnDate' => $validated['return_date'],
        ]);

        return redirect()->route('employee.leave')->with('status', 'Your leave request was submitted.');
    }

    public function salaryChanges(){
        if (!$user = $this->getEmployeeUser()) {
            return redirect('/login');
        }

        return view('employee.salary-changes', compact('user'));
    }
}