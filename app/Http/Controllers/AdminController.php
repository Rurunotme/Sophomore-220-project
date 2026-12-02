<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminController extends Controller
{
    private function getAdminUser(){
        $user = Auth::user();

        if (!$user || $user->roleID != 1) {
            return null;
        }

        return $user;
    }

    public function overview(){
        if (!$user = $this->getAdminUser()) {
            return redirect('/login');
        }

        return view('admin.overview', compact('user'));
    }
    
    public function employees(Request $request){
        if (!$user = $this->getAdminUser()) {
            return redirect('/login');
        }

        $currentDateNow = now()->toDateString();
        $onLeaveSubquery = LeaveRequest::query()
            ->selectRaw('1')
            ->whereColumn('leave_requests.employeeID', 'employees.employeeID')
            ->where('leave_requests.status', 'Approved')
            ->whereDate('leave_requests.leaveDate', '<=', $currentDateNow)
            ->whereDate('leave_requests.returnDate', '>=', $currentDateNow)
            ->limit(1);

        $leaveExistsSubquery = LeaveRequest::query()
            ->whereColumn('leave_requests.employeeID', 'employees.employeeID')
            ->where('leave_requests.status', 'Approved')
            ->whereDate('leave_requests.leaveDate', '<=', $currentDateNow)
            ->whereDate('leave_requests.returnDate', '>=', $currentDateNow);

        $employees = Employee::query()
            ->leftJoin('departments', 'employees.departmentID', '=', 'departments.departmentID')
            ->leftJoin('roles', 'employees.roleID', '=', 'roles.roleID')
            ->select('employees.*', 'departments.departmentName', 'roles.title as designation')
            ->selectSub($onLeaveSubquery, 'onLeave')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));

                $query->where(function ($query) use ($search) {
                    $query->where('employees.name', 'like', "%{$search}%")
                        ->orWhere('employees.email', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('department'), function ($query) use ($request) {
                $query->where('employees.departmentID', $request->input('department'));
            })
            ->when($request->filled('status'), function ($query) use ($request, $leaveExistsSubquery) {
                $status = $request->input('status');

                if ($status === 'active') {
                    $query->where('employees.isCurrentEmployee', true)
                        ->whereNotExists($leaveExistsSubquery);
                } elseif ($status === 'leave') {
                    $query->whereExists($leaveExistsSubquery);
                } elseif ($status === 'inactive') {
                    $query->where('employees.isCurrentEmployee', false)
                        ->whereNotExists($leaveExistsSubquery);
                }
            })
            ->orderBy('employees.name')
            ->paginate(7)
            ->withQueryString();

        $departments = Department::query()->orderBy('departmentName')->get();
        return view('admin.employees', compact('user', 'employees', 'departments'));
    }

    public function attendance(){
        if (!$user = $this->getAdminUser()) {
            return redirect('/login');
        }

        return view('admin.attendance', compact('user'));
    }

    public function leaveRequests(){
        if (!$user = $this->getAdminUser()) {
            return redirect('/login');
        }

        return view('admin.leave-requests', compact('user'));
    }

    public function payroll(){
        if (!$user = $this->getAdminUser()) {
            return redirect('/login');
        }

        return view('admin.payroll', compact('user'));
    }
}
