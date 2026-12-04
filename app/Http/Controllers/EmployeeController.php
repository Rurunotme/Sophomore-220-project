<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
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

        $leaveRequests = LeaveRequest::where('employeeID', $user->employeeID)
            ->orderByDesc('requestID')
            ->limit(2)
            ->get();
        $pendingLeaveCount = LeaveRequest::where('employeeID', $user->employeeID)
            ->where('status', 'Pending')
            ->count();

        return view('employee.workspace', compact('user', 'leaveRequests', 'pendingLeaveCount'));
    }

    public function attendance(){
        if (!$user = $this->getEmployeeUser()) {
            return redirect('/login');
        }

        return view('employee.attendance', compact('user'));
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