<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\EmployeeTimePunch;
use App\Models\EmployeePaycheck;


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
        $employeeCount = Employee::where('roleID', '!=', 1)->where('employees.departmentID', '!=', 1)->where('isCurrentEmployee', true)->count();
        $newEmployees = Employee::where('roleID', '!=', 1)->where('employees.departmentID', '!=', 1)->where('isCurrentEmployee', true)->where('created_at', '>=', now()->subMonth())->count();
        $leavingEmployees = Employee::where('roleID', '!=', 1)->where('employees.departmentID', '!=', 1)->where('isCurrentEmployee', false)->where('updated_at', '>=', now()->subMonth())->count();
        $netEmployeeChange = $newEmployees - $leavingEmployees;
        
        $presentToday = EmployeeTimePunch::join('employees', 'employee_time_punches.employeeID', '=', 'employees.employeeID')
        ->where('employee_time_punches.punchIN', '>=', today())
        ->where('employee_time_punches.punchIN', '<', today()->addDay())
        ->where('employees.roleID', '!=', 1)
        ->where('employees.isCurrentEmployee', true)
        ->distinct()
        ->count('employee_time_punches.employeeID');
        
        $presentPercentage = $employeeCount > 0
        ? round(($presentToday / $employeeCount) * 100, 1)
        : 0;

        $departmentCount = Department::where('departmentID','!=',1)->count();

        $departmentHeadcounts = Department::leftJoin('employees', function ($join) {
            $join->on('departments.departmentID', '=', 'employees.departmentID')
             ->where('employees.roleID', '!=', 1)
             ->where('employees.isCurrentEmployee', true);
            })
        ->where('departments.departmentID', '!=', 1)
        ->selectRaw('departments.departmentName, COUNT(employees.departmentID) as headCount')
        ->groupBy('departments.departmentID', 'departments.departmentName')
        ->get();

        $leaveRequests = LeaveRequest::join('employees', 'leave_requests.employeeID', '=', 'employees.employeeID')
        ->join('roles', 'employees.roleID', '=', 'roles.roleID')
        ->select(
            'employees.name',
            'roles.title',
            'leave_requests.reason',
            'leave_requests.leaveDate',
            'leave_requests.returnDate',
            'leave_requests.status'
        )
        ->where('leave_requests.leaveDate', '>=', today())
        ->where('leave_requests.status','=','Pending')
        ->where('employees.roleID', '!=', 1)
        ->where('employees.isCurrentEmployee', true)
        ->orderByDesc('leave_requests.leaveDate')
        ->limit(3)
        ->get();

        $totalLeaveRequests = Employee::join('leave_requests', 'employees.employeeID', '=', 'leave_requests.employeeID')
        ->where('leave_requests.leaveDate', '>=', today())
        ->where('leave_requests.status','!=','Approved')
        ->where('employees.roleID', '!=', 1)
        ->where('employees.isCurrentEmployee', true)
        ->count();

        $employeesOnApprovedLeave = LeaveRequest::join('employees', 'leave_requests.employeeID', '=', 'employees.employeeID')
        ->where('leave_requests.leaveDate', '<=', today())
        ->where('leave_requests.returnDate', '>', today())
        ->where('leave_requests.status', 'Approved')
        ->where('employees.roleID', '!=', 1)
        ->where('employees.isCurrentEmployee', true)
        ->distinct()
        ->count('leave_requests.employeeID');

        $absentToday = max(0, $employeeCount - $presentToday - $employeesOnApprovedLeave);

        $payrollQuery = EmployeePaycheck::join('employees', 'employee_paychecks.employeeID', '=', 'employees.employeeID')
        ->where('employee_paychecks.payPeriodEnd', '>=', now()->startOfMonth())
        ->where('employee_paychecks.payPeriodEnd', '<', now()->addMonth()->startOfMonth())
        ->where('employees.roleID', '!=', 1);


        $monthlyPayroll = (float) (clone $payrollQuery)->sum('employee_paychecks.grossPaymentAmount');
        $payrollEmployeeCount = (clone $payrollQuery)->distinct()->count('employee_paychecks.employeeID');
        $payrollMonth = now()->format('F');

        $startDate = today()->subDays(6);

        $dailyPunches = EmployeeTimePunch::join('employees', 'employee_time_punches.employeeID', '=', 'employees.employeeID')
        ->where('employee_time_punches.punchIN', '>=', $startDate)
        ->where('employee_time_punches.punchIN', '<', today()->addDay())
        ->where('employees.roleID', '!=', 1)
        ->where('employees.isCurrentEmployee', true)
        ->selectRaw('DATE(employee_time_punches.punchIN) as punch_date, COUNT(DISTINCT employee_time_punches.employeeID) as present_count')
        ->groupBy('punch_date')
        ->pluck('present_count', 'punch_date');

        $attendanceTrend = collect(range(0, 6))->map(function ($i) use ($startDate, $dailyPunches, $employeeCount) {
            $date = $startDate->copy()->addDays($i);
            $present = (int) ($dailyPunches[$date->toDateString()] ?? 0);
            $percentage = $employeeCount > 0 ? round(($present / $employeeCount) * 100, 1) : 0;
            $clampedPercentage = min(100, max(0, $percentage));

            return [
                'day' => $date->format('D'),
                'date' => $date->format('M j'),
                'present' => $present,
                'percentage' => $percentage,
                'x' => round((600 / 7) * ($i + 0.5), 1),
                'y' => round(170 - ($clampedPercentage / 100) * 150, 1),
            ];
        });

        $attendanceLinePath = $attendanceTrend
            ->map(fn ($point, $i) => ($i === 0 ? 'M' : 'L') . "{$point['x']} {$point['y']}")
            ->implode(' ');

        $firstX = $attendanceTrend->first()['x'];
        $lastX = $attendanceTrend->last()['x'];
        $attendanceAreaPath = "{$attendanceLinePath} L{$lastX} 170 L{$firstX} 170 Z";

        return view('admin.overview', compact(
            'user', 
            'employeeCount',
            'departmentCount',
            'newEmployees',
            'netEmployeeChange',
            'leavingEmployees',
            'departmentHeadcounts',
            'leaveRequests',
            'totalLeaveRequests',
            'presentToday',
            'presentPercentage',
            'absentToday',
            'employeesOnApprovedLeave',
            'monthlyPayroll',
            'payrollEmployeeCount',
            'payrollMonth',
            'attendanceTrend',
            'attendanceLinePath',
            'firstX',
            'lastX',
            'attendanceAreaPath'
        ));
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

        $leaveRequests = LeaveRequest::query()
            ->join('employees', 'leave_requests.employeeID', '=', 'employees.employeeID')
            ->select('leave_requests.*', 'employees.name as employeeName', 'employees.email as employeeEmail')
            ->orderByRaw("CASE WHEN leave_requests.status = 'Pending' THEN 0 ELSE 1 END")
            ->orderByDesc('leave_requests.requestID')
            ->get();
        $pendingCount = $leaveRequests->where('status', 'Pending')->count();

        return view('admin.leave-requests', compact('user', 'leaveRequests', 'pendingCount'));
    }

    public function updateLeaveRequest(Request $request, int $requestID)
    {
        if (!$this->getAdminUser()) {
            abort(403);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:Approved,Denied'],
        ]);

        $leaveRequest = LeaveRequest::where('requestID', $requestID)->firstOrFail();

        if ($leaveRequest->status !== 'Pending') {
            return redirect()->route('admin.leave-requests')
                ->withErrors(['status' => 'Only pending leave requests can be updated.']);
        }

        $leaveRequest->update(['status' => $validated['status']]);

        return redirect()->route('admin.leave-requests')
            ->with('status', 'Leave request ' . strtolower($validated['status']) . '.');
    }

    public function payroll(){
        if (!$user = $this->getAdminUser()) {
            return redirect('/login');
        }

        return view('admin.payroll', compact('user'));
    }
}
