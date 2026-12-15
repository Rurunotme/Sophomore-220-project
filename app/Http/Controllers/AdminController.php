<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Role;
use App\Models\Employee;
use App\Models\ProfilePicture;
use App\Models\LeaveRequest;
use App\Models\EmployeeSchedule;
use App\Models\EmployeeShift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\EmployeeTimePunch;
use Carbon\Carbon;// Laravel's date/time tool
use Illuminate\Pagination\LengthAwarePaginator; // splits the table into pages
use App\Models\EmployeePaycheck;
use Symfony\Component\HttpFoundation\StreamedResponse;


class AdminController extends Controller
{
    private const LATE_GRACE_MINUTES = 5; // minutes past scheduled shift start before marked "Late"
    private const PER_PAGE = 15;        // how many rows show per page
    public const DEDUCTION_RATE = 0.07;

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

        $todayDate = today()->toDateString();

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
        ->whereDate('leave_requests.returnDate', '>=', $todayDate)
        ->where('leave_requests.status', 'Pending')
        ->where('employees.roleID', '!=', 1)
        ->where('employees.isCurrentEmployee', true)
        ->orderBy('leave_requests.leaveDate')
        ->limit(3)
        ->get();

        $totalLeaveRequests = LeaveRequest::join('employees', 'leave_requests.employeeID', '=', 'employees.employeeID')
        ->whereDate('leave_requests.returnDate', '>=', $todayDate)
        ->where('leave_requests.status', 'Pending')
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

        $payrollQuery = EmployeePaycheck::join('employees', 'employee_paycheck.employeeID', '=', 'employees.employeeID')
        ->where('employee_paycheck.payPeriodEnd', '>=', now()->startOfMonth())
        ->where('employee_paycheck.payPeriodEnd', '<', now()->addMonth()->startOfMonth())
        ->where('employees.roleID', '!=', 1);


        $monthlyPayroll = (float) (clone $payrollQuery)->sum('employee_paycheck.grossPaymentAmount');
        $payrollEmployeeCount = (clone $payrollQuery)->distinct()->count('employee_paycheck.employeeID');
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

        $punchTodayExistsSubquery = EmployeeTimePunch::query()
            ->selectRaw('1')
            ->whereColumn('employee_time_punches.employeeID', 'employees.employeeID')
            ->whereDate('employee_time_punches.punchIn', $currentDateNow)
            ->limit(1);

        $salaryChangeEffectiveAt = now()->endOfDay()->toDateTimeString();
        $annualSalarySql = "(COALESCE(
            (SELECT CASE
                WHEN salary_changes.newSalaryType = 'salary' THEN salary_changes.newSalary
                ELSE salary_changes.newSalary * COALESCE(roles.regHoursPerWeek, 40) * 52
            END
            FROM salary_changes
            WHERE salary_changes.employeeID = employees.employeeID
                AND salary_changes.updateTime <= ?
            ORDER BY salary_changes.updateTime DESC, salary_changes.salaryUpdateID DESC
            LIMIT 1),
            CASE
                WHEN roles.isSalary = 1 THEN roles.salary
                ELSE roles.salary * COALESCE(roles.regHoursPerWeek, 40) * 52
            END
        ))";

        $employees = Employee::query()
            ->where('employees.employeeID', '!=', $user->employeeID)
            ->leftJoin('departments', 'employees.departmentID', '=', 'departments.departmentID')
            ->leftJoin('roles', 'employees.roleID', '=', 'roles.roleID')
            ->leftJoin('profile_pictures', 'employees.employeeID', '=', 'profile_pictures.employeeID')
            ->select('employees.*', 'departments.departmentName', 'roles.title as designation')
            ->selectRaw('profile_pictures.employeeID as profilePictureID')
            ->selectSub($onLeaveSubquery, 'onLeave')
            ->selectSub($punchTodayExistsSubquery, 'hasPunchedToday')
            // search bar ------------
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));

                $query->where(function ($query) use ($search) {
                    $query->where('employees.name', 'like', "%{$search}%")
                        ->orWhere('employees.email', 'like', "%{$search}%");
                });
            })
            // departments ------------
            ->when($request->filled('department'), function ($query) use ($request) {
                $query->where('employees.departmentID', $request->input('department'));
            })
            // designation ------------
            ->when($request->filled('designation'), function ($query) use ($request) {
                $query->where('employees.roleID', $request->input('designation'));
            })
            // employment status (all / active / inactive) ------------
            ->when(in_array($request->input('status'), ['active', 'inactive', 'leave'], true), function ($query) use ($request, $leaveExistsSubquery) {
                if ($request->input('status') === 'active') {
                    $query->where('employees.isCurrentEmployee', true);
                } elseif ($request->input('status') === 'inactive') {
                    $query->where('employees.isCurrentEmployee', false);
                } else {
                    $query->where('employees.isCurrentEmployee', true)
                        ->whereExists($leaveExistsSubquery);
                }
            })
            // annualized salary ranges ------------
            ->when(in_array($request->input('salary'), ['under_25000', '25000_49999', '50000_74999', '75000_plus'], true), function ($query) use ($request, $annualSalarySql, $salaryChangeEffectiveAt) {
                $salaryRange = $request->input('salary');

                if ($salaryRange === 'under_25000') {
                    $query->whereRaw("{$annualSalarySql} < ?", [$salaryChangeEffectiveAt, 25000]);
                } elseif ($salaryRange === '25000_49999') {
                    $query->whereRaw("{$annualSalarySql} >= ? AND {$annualSalarySql} < ?", [
                        $salaryChangeEffectiveAt, 25000, $salaryChangeEffectiveAt, 50000,
                    ]);
                } elseif ($salaryRange === '50000_74999') {
                    $query->whereRaw("{$annualSalarySql} >= ? AND {$annualSalarySql} < ?", [
                        $salaryChangeEffectiveAt, 50000, $salaryChangeEffectiveAt, 75000,
                    ]);
                } else {
                    $query->whereRaw("{$annualSalarySql} >= ?", [$salaryChangeEffectiveAt, 75000]);
                }
            })
            // today's attendance ------------
            ->when(in_array($request->input('attendance'), ['present', 'absent', 'leave'], true), function ($query) use ($request, $leaveExistsSubquery, $punchTodayExistsSubquery) {
                $query->where('employees.isCurrentEmployee', true)
                    ->where('employees.roleID', '!=', 1);

                if ($request->input('attendance') === 'present') {
                    $query->whereExists($punchTodayExistsSubquery);
                } elseif ($request->input('attendance') === 'leave') {
                    $query->whereNotExists($punchTodayExistsSubquery)
                        ->whereExists($leaveExistsSubquery);
                } else {
                    $query->whereNotExists($punchTodayExistsSubquery)
                        ->whereNotExists($leaveExistsSubquery);
                }
            })
            ->orderBy('employees.name')
            ->paginate(7)
            ->withQueryString();

        $departments = Department::query()->orderBy('departmentName')->get();
        $roles = Role::query()->orderBy('title')->get();
        return view('admin.employees', compact('user', 'employees', 'departments', 'roles'));
    }

    public function attendance(Request $request){
    // only admins are allowed here
        if (!$user = $this->getAdminUser()) {
            return redirect('/login');
        }
        
        $filters = $this->resolveAttendanceFilters($request);
        $departments = Department::orderBy('departmentName')->pluck('departmentName', 'departmentID');
        
        [$stats, $filteredRecords] = $this->getFilteredAttendanceRecords($filters, $departments);
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $pageItems = $filteredRecords
            ->slice(($currentPage - 1) * self::PER_PAGE, self::PER_PAGE)
            ->values();

        $records = new LengthAwarePaginator(
            $pageItems,
            $filteredRecords->count(),
            self::PER_PAGE,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        // Send everything to the page 
        return view('admin.attendance', [
            'user' => $user,
            'records' => $records,
            'stats' => $stats,
            'departments' => $departments,
            'from'     => $filters['from'],
            'to'       => $filters['to'],
            'multiDay' => !$filters['from']->isSameDay($filters['to']),
            'search' => $filters['search'],        
            'departmentID' => $filters['departmentID'],
            'statusFilter' => $filters['statusFilter'],
            'statuses'     => ['Present', 'Late', 'On leave', 'Absent'],
        ]);
    }

    public function exportAttendance(Request $request): StreamedResponse
    {
        if (!$this->getAdminUser()) {
            abort(403);
        }

        $filters = $this->resolveAttendanceFilters($request);
        $departments = Department::orderBy('departmentName')->pluck('departmentName', 'departmentID');
        [, $filteredRecords] = $this->getFilteredAttendanceRecords($filters, $departments);

        $filename = 'attendance_' . $filters['from']->format('Ymd') . '_to_' . $filters['to']->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($filteredRecords) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Employee', 'Date', 'Department', 'Clock in', 'Clock out', 'Total hours', 'Status']);

            foreach ($filteredRecords as $row) {
                fputcsv($out, [
                    $this->sanitizeCsvCell((string) $row['name']),
                    $this->sanitizeCsvCell($row['date']->toDateString()),
                    $this->sanitizeCsvCell((string) $row['department']),
                    $this->sanitizeCsvCell($row['clockIn']?->format('H:i') ?? ''),
                    $this->sanitizeCsvCell($row['clockOut']?->format('H:i') ?? ''),
                    $this->sanitizeCsvCell((string) $row['hours']),
                    $this->sanitizeCsvCell((string) $row['status']),
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function resolveAttendanceFilters(Request $request): array
    {
        // "to" date: default to today, and never go past today
        $to = $this->parseDate($request->query('to')) ?? today();
        if ($to->gt(today())) {
            $to = today();
        }

        // "from" date: default to the same day as "to"
        $from = $this->parseDate($request->query('from')) ?? $to->copy();
        if ($from->gt($to)) {
            $from = $to->copy();
        }

        // Limit the range to 31 days so the page stays fast
        if ($from->diffInDays($to, true) > 30) {
            $from = $to->copy()->subDays(30);
        }

        $search = trim((string) $request->query('q', ''));
        $departmentID = $request->query('department');
        $allowedStatuses = ['Present', 'Late', 'On leave', 'Absent'];
        $statusFilter = in_array($request->query('status'), $allowedStatuses, true)
            ? $request->query('status')
            : null;

        return [
            'from' => $from,
            'to' => $to,
            'search' => $search,
            'departmentID' => $departmentID,
            'statusFilter' => $statusFilter,
        ];
    }

    private function getFilteredAttendanceRecords(array $filters, $departments): array
    {
        $allRecords = $this->buildRecords(
            $filters['from'],
            $filters['to'],
            $filters['search'],
            $filters['departmentID'],
            $departments
        );

        // Calculate the 4 cards before status filtering so top stats reflect everyone in scope
        $stats = $this->buildStats($allRecords);

        $filteredRecords = $filters['statusFilter']
            ? $allRecords->where('status', $filters['statusFilter'])->values()
            : $allRecords->values();

        return [$stats, $filteredRecords];
    }

    private function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }
    // Turns "2026-11-16" from the URL into a date.
    // Returns null if it is empty or not a real date.
    private function parseDate($value): ?Carbon
    {
        if (!$value) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }
    }

    // Creates the list of rows shown in the table.
    // Each row = one employee on one day.
    private function buildRecords(Carbon $from, Carbon $to, string $search, $departmentID, $departments)
    {
        // Get current employees, applying the search box and department filter
        $employees = Employee::query()
            ->leftJoin('profile_pictures', 'employees.employeeID', '=', 'profile_pictures.employeeID')
            ->where('employees.isCurrentEmployee', true)
            ->where('employees.roleID', '!=', 1) // leave out admins (roleID 1) from attendance
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('employees.name', 'like', "%{$search}%")
                    ->orWhere('employees.email', 'like', "%{$search}%");
                });
            })
            ->when($departmentID, fn ($q) => $q->where('employees.departmentID', $departmentID))
            ->select(
                'employees.employeeID',
                'employees.name',
                'employees.departmentID'
            )
            ->selectRaw('profile_pictures.employeeID as profilePictureID')
            ->orderBy('employees.name')
            ->get();

        $ids = $employees->pluck('employeeID');

        // Get all clock-in/clock-out records in the date range,
        // grouped by employee, then by day, so we can look them up fast
        $punches = EmployeeTimePunch::whereIn('employeeID', $ids)
            ->whereBetween('punchIn', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderBy('punchIn')
            ->get()
            ->groupBy('employeeID')
            ->map(fn ($rows) => $rows->groupBy(fn ($p) => Carbon::parse($p->punchIn)->toDateString()));

        // Get scheduled shifts in the date range, grouped by employee then by day
        $shifts = EmployeeShift::join('employee_schedules', 'employee_shifts.scheduleID', '=', 'employee_schedules.scheduleID')
            ->whereIn('employee_schedules.employeeID', $ids)
            ->whereBetween('employee_shifts.startTime', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderBy('employee_shifts.startTime')
            ->select(
                'employee_schedules.employeeID',
                'employee_shifts.startTime',
                'employee_shifts.endTime'
            )
            ->get()
            ->groupBy('employeeID')
            ->map(fn ($rows) => $rows->groupBy(fn ($s) => Carbon::parse($s->startTime)->toDateString()));

        // Get approved leave requests that overlap the date range
        $leaves = LeaveRequest::whereIn('employeeID', $ids)
            ->where('status', 'Approved')
            ->whereDate('leaveDate', '<=', $to)
            ->whereDate('returnDate', '>=', $from)
            ->get()
            ->groupBy('employeeID');

        $records = collect();

        // Go through each day (newest first), then each employee
        for ($day = $to->copy(); $day->gte($from); $day->subDay()) {
            $dayKey  = $day->toDateString();
            $isToday = $day->isToday();

            foreach ($employees as $emp) {
                $dayPunches = $punches[$emp->employeeID][$dayKey] ?? collect();
                $dayShifts  = $shifts[$emp->employeeID][$dayKey] ?? collect();

                $clockIn = $clockOut = null;
                $seconds = null;
                $hours   = '—';

                if ($dayPunches->isNotEmpty()) {
                    $clockIn = Carbon::parse($dayPunches->first()->punchIn);

                    $hasOpen = $dayPunches->contains(fn ($p) => $p->punchout === null);

                    if ($hasOpen) {
                        $hours = $isToday ? 'In progress' : 'Missing clock-out';
                    } else {
                        $clockOut = Carbon::parse($dayPunches->last()->punchout);
                        $seconds  = $dayPunches->sum(fn ($p) =>
                            Carbon::parse($p->punchIn)->diffInSeconds(Carbon::parse($p->punchout), true));
                        $hours    = $this->formatDuration($seconds);
                    }

                    // Only mark Late if they actually had a scheduled shift today
                    if ($dayShifts->isEmpty()) {
                        $status = 'Present';
                    } else {
                        $scheduledStart = Carbon::parse($dayShifts->first()->startTime);
                        $lateCutoff     = $scheduledStart->copy()->addMinutes(self::LATE_GRACE_MINUTES);
                        $status         = $clockIn->gt($lateCutoff) ? 'Late' : 'Present';
                    }

                } elseif ($this->onLeave($leaves[$emp->employeeID] ?? collect(), $day)) {
                    $status = 'On leave';

                } else {
                    $status = 'Absent';
                }

                $records->push([
                    'employeeID' => $emp->employeeID,
                    'hasPicture' => !empty($emp->profilePictureID),
                    'name'       => $emp->name,
                    'department' => $departments[$emp->departmentID] ?? '—',
                    'date'       => $day->copy(),
                    'clockIn'    => $clockIn,
                    'clockOut'   => $clockOut,
                    'seconds'    => $seconds,
                    'hours'      => $hours,
                    'status'     => $status,
                ]);
            }
        }

        return $records;
    }

    // Checks if an employee had approved leave on a given day.
    // Leave starts on leaveDate and ends the day BEFORE returnDate.
    private function onLeave($employeeLeaves, Carbon $day): bool
    {
        return $employeeLeaves->contains(function ($leave) use ($day) {
            $start = Carbon::parse($leave->leaveDate)->startOfDay();
            $end   = Carbon::parse($leave->returnDate)->startOfDay();

            return $day->gte($start) && ($day->lt($end) || $start->equalTo($end));
        });
    }

    // Calculates the numbers for the 4 cards at the top of the page
    private function buildStats($records): array
    {
        $total   = $records->count();
        $present = $records->whereIn('status', ['Present', 'Late'])->count(); // late still counts as present
        $absent  = $records->where('status', 'Absent')->count();
        $onLeave = $records->where('status', 'On leave')->count();

        // Average hours, only counting days where they clocked out
        $worked  = $records->whereNotNull('seconds');
        $avgSecs = $worked->isNotEmpty() ? (int) round($worked->avg('seconds')) : null;

        return [
            'present'     => $present,
            'presentRate' => $total ? round($present / $total * 100, 1) : 0,
            'absent'      => $absent,
            'onLeave'     => $onLeave,
            'average'     => $avgSecs !== null ? $this->formatDuration($avgSecs) : '—',
            'averageDays' => $worked->count(),
        ];
    }

    // Turns seconds into text like "8h 24m"
    private function formatDuration(int $seconds): string
    {
        $minutes = intdiv($seconds, 60);

        return intdiv($minutes, 60) . 'h ' . ($minutes % 60) . 'm';
    }

    private function formatAdminLeaveRequest(object $row): array
    {
        $start = Carbon::parse($row->leaveDate)->startOfDay();
        $return = Carbon::parse($row->returnDate)->startOfDay();
        $today = today();
        $days = max(1, (int) $start->diffInDays($return));

        if ($start->isSameDay($return)) {
            $dateRange = $start->format('M j, Y');
        } elseif ($start->year === $return->year && $start->month === $return->month) {
            $dateRange = $start->format('M j') . '–' . $return->format('j, Y');
        } elseif ($start->year === $return->year) {
            $dateRange = $start->format('M j') . ' – ' . $return->format('M j, Y');
        } else {
            $dateRange = $start->format('M j, Y') . ' – ' . $return->format('M j, Y');
        }

        $status = $row->status ?? 'Pending';
        $badgeClass = match ($status) {
            'Approved' => 'badge-approved',
            'Denied' => 'badge-denied',
            default => 'badge-pending',
        };

        $name = $row->employeeName ?? 'Employee';
        $initials = collect(explode(' ', trim($name)))
            ->filter()
            ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
            ->take(2)
            ->join('');

        return [
            'id' => $row->requestID,
            'employee_id' => $row->employeeID ?? null,
            'name' => $name,
            'initials' => $initials ?: 'E',
            'email' => $row->employeeEmail ?? '',
            'department' => $row->departmentName ?? 'Not assigned',
            'role' => $row->roleTitle ?? 'Employee',
            'has_picture' => !empty($row->profilePictureID),
            'reason' => $row->reason ?? '',
            'status' => $status,
            'badge_class' => $badgeClass,
            'date_range' => $dateRange,
            'return_label' => $return->format('M j, Y'),
            'days' => $days,
            'is_active' => $start->lte($today) && ($return->gt($today) || $start->isSameDay($return)),
            'is_past' => $return->lt($today),
        ];
    }

    public function leaveRequests(Request $request){
        if (!$user = $this->getAdminUser()) {
            return redirect('/login');
        }

        $today = today()->toDateString();

        $search = trim((string) $request->query('q', ''));
        $departmentID = $request->query('department');

        $allowedStatuses = ['Pending', 'Approved', 'Denied'];
        $statusFilter = in_array($request->query('status'), $allowedStatuses, true)
            ? $request->query('status')
            : '';

        $allowedTimeframes = ['current', 'past', 'all'];
        $timeframe = in_array($request->query('timeframe'), $allowedTimeframes, true)
            ? $request->query('timeframe')
            : 'current';

        $currentScope = LeaveRequest::join('employees', 'leave_requests.employeeID', '=', 'employees.employeeID')
            ->where('employees.isCurrentEmployee', true)
            ->whereDate('leave_requests.returnDate', '>=', $today);

        $stats = [
            'pending' => (clone $currentScope)->where('leave_requests.status', 'Pending')->count(),
            'approved' => (clone $currentScope)->where('leave_requests.status', 'Approved')->count(),
            'denied' => (clone $currentScope)->where('leave_requests.status', 'Denied')->count(),
            'onLeaveToday' => LeaveRequest::join('employees', 'leave_requests.employeeID', '=', 'employees.employeeID')
                ->where('employees.isCurrentEmployee', true)
                ->where('leave_requests.status', 'Approved')
                ->whereDate('leave_requests.leaveDate', '<=', $today)
                ->where(function ($query) use ($today) {
                    $query->whereDate('leave_requests.returnDate', '>', $today)
                        ->orWhereColumn('leave_requests.leaveDate', 'leave_requests.returnDate');
                })
                ->distinct()
                ->count('leave_requests.employeeID'),
        ];

        $requests = LeaveRequest::query()
            ->join('employees', 'leave_requests.employeeID', '=', 'employees.employeeID')
            ->leftJoin('departments', 'employees.departmentID', '=', 'departments.departmentID')
            ->leftJoin('roles', 'employees.roleID', '=', 'roles.roleID')
            ->leftJoin('profile_pictures', 'employees.employeeID', '=', 'profile_pictures.employeeID')
            ->where('employees.isCurrentEmployee', true)
            ->select(
                'leave_requests.requestID',
                'leave_requests.employeeID',
                'leave_requests.reason',
                'leave_requests.status',
                'leave_requests.leaveDate',
                'leave_requests.returnDate',
                'employees.name as employeeName',
                'employees.email as employeeEmail',
                'departments.departmentName',
                'roles.title as roleTitle'
            )
            ->selectRaw('profile_pictures.employeeID as profilePictureID')
            ->when($timeframe === 'current', fn ($q) => $q->whereDate('leave_requests.returnDate', '>=', $today))
            ->when($timeframe === 'past', fn ($q) => $q->whereDate('leave_requests.returnDate', '<', $today))
            ->when($statusFilter !== '', fn ($q) => $q->where('leave_requests.status', $statusFilter))
            ->when($departmentID, fn ($q) => $q->where('employees.departmentID', $departmentID))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('employees.name', 'like', "%{$search}%")
                        ->orWhere('employees.email', 'like', "%{$search}%")
                        ->orWhere('leave_requests.reason', 'like', "%{$search}%");
                });
            })
            ->orderByRaw("CASE WHEN leave_requests.status = 'Pending' THEN 0 WHEN leave_requests.status = 'Approved' THEN 1 ELSE 2 END")
            ->orderBy('leave_requests.leaveDate')
            ->orderBy('leave_requests.requestID')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn ($row) => $this->formatAdminLeaveRequest($row));

        $departments = Department::where('departmentID', '!=', 1)
            ->orderBy('departmentName')
            ->get();

        return view('admin.leave-requests', [
            'user' => $user,
            'requests' => $requests,
            'stats' => $stats,
            'departments' => $departments,
            'filters' => [
                'q' => $search,
                'department' => $departmentID,
                'status' => $statusFilter,
                'timeframe' => $timeframe,
            ],
        ]);
    }

    public function updateLeaveRequestStatus(Request $request, int $requestID)
    {
        if (!$user = $this->getAdminUser()) {
            return redirect('/login');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:Approved,Denied'],
        ]);

        $db = LeaveRequest::query()->getConnection();

        $leaveRequest = $db->table('leave_requests')
            ->join('employees', 'leave_requests.employeeID', '=', 'employees.employeeID')
            ->where('leave_requests.requestID', $requestID)
            ->select(
                'leave_requests.requestID',
                'leave_requests.leaveDate',
                'leave_requests.returnDate',
                'employees.name as employeeName'
            )
            ->first();

        abort_unless($leaveRequest, 404);

        // Query builder update avoids missing created_at/updated_at column errors on leave_requests
        $db->table('leave_requests')
            ->where('requestID', $requestID)
            ->update(['status' => $validated['status']]);

        $formatted = $this->formatAdminLeaveRequest($leaveRequest);

        return redirect()
            ->back()
            ->with('status', "{$validated['status']} leave request for {$leaveRequest->employeeName} ({$formatted['date_range']}).");
    }

    public function payroll(Request $request){
        if (!$user = $this->getAdminUser()) {
            return redirect('/login');
        }

        $period = $this->resolvePeriod($request->query('period'));

        $availablePeriods = collect(range(0, 11))->map(function ($monthsAgo) {
            $date = now()->startOfMonth()->subMonths($monthsAgo);

            return [
                'value' => $date->format('Y-m'),
                'label' => $date->format('F Y'),
            ];
        })->all();

        $data = $this->buildMonthlyPayrollData($period);

        return view('admin.payroll', array_merge($data, [
            'user' => $user,
            'availablePeriods' => $availablePeriods,
            'processUrl' => route('admin.payroll.process'),
            'exportUrl' => null,
            'reviewUrl' => null,
        ]));
    }

    public function processPayroll(Request $request){
        if (!$this->getAdminUser()) {
            return redirect('/login');
        }

        $validated = $request->validate([
            'period' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ]);

        $period = $validated['period'];
        [$year, $month] = array_map('intval', explode('-', $period));
        $start = now()->setDate($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth()->endOfDay();

        $data = $this->buildMonthlyPayrollData($period);
        $db = EmployeePaycheck::query()->getConnection();
        $created = 0;

        $db->transaction(function () use ($data, $start, $end, &$created) {
            foreach ($data['employees'] as $row) {
                $alreadyRecorded = EmployeePaycheck::where('employeeID', $row['employee_id'])
                    ->whereBetween('payPeriodEnd', [$start->toDateString(), $end->toDateString()])
                    ->exists();

                if ($alreadyRecorded) {
                    continue;
                }

                // Using insert() avoids $fillable / missing created_at/updated_at issues
                EmployeePaycheck::insert([
                    'employeeID' => $row['employee_id'],
                    'payPeriodStart' => $start->toDateString(),
                    'payPeriodEnd' => $end->toDateString(),
                    'regularHours' => $row['regular_hours'],
                    'overtimeHours' => $row['overtime_hours'],
                    'paymentStatus' => 'Paid',
                    'grossPaymentAmount' => $row['gross_pay'],
                    'overtimeRate' => $row['overtime_multiplier'],
                ]);

                $created++;
            }
        });

        return redirect()
            ->route('admin.payroll', ['period' => $period])
            ->with('status', "Recorded {$created} paycheck(s) for {$data['periodLabel']}.");
    }

    public function paycheckPdf(int $paycheckID){
        if (!$user = $this->getAdminUser()) {
            return redirect('/login');
        }

        $paycheck = EmployeePaycheck::join('employees', 'employee_paycheck.employeeID', '=', 'employees.employeeID')
            ->join('roles', 'employees.roleID', '=', 'roles.roleID')
            ->where('employee_paycheck.paycheckID', $paycheckID)
            ->select(
                'employee_paycheck.*',
                'employees.name as employeeName',
                'employees.email as employeeEmail',
                'roles.title as roleTitle',
                'roles.salary',
                'roles.isSalary',
                'roles.regHoursPerWeek'
            )
            ->first();

        abort_unless($paycheck, 404);

        $periodEndDateTime = date('Y-m-d 23:59:59', strtotime($paycheck->payPeriodEnd));
        $comp = $this->getEffectiveCompensation((int) $paycheck->employeeID, $periodEndDateTime, $paycheck);
        $calc = $this->calculateEmployeePay(
            $comp,
            (float) $paycheck->regularHours,
            (float) $paycheck->overtimeHours,
            (float) $paycheck->overtimeRate,
            $paycheck->regHoursPerWeek
        );

        $grossPay = (float) $paycheck->grossPaymentAmount;
        $deductions = round($grossPay * self::DEDUCTION_RATE, 2);
        $netPay = round($grossPay - $deductions, 2);
        $deductionRate = self::DEDUCTION_RATE * 100;

        return view('admin.paycheck-pdf', compact(
            'user',
            'paycheck',
            'comp',
            'calc',
            'grossPay',
            'deductions',
            'netPay',
            'deductionRate'
        ));
    }

    private function resolvePeriod(?string $period): string{
        if ($period && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
            return $period;
        }

        return now()->format('Y-m');
    }

    private function buildMonthlyPayrollData(string $period): array
    {
        [$year, $month] = array_map('intval', explode('-', $period));
        $start = now()->setDate($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth()->endOfDay();

        $eligibleEmployees = Employee::join('roles', 'employees.roleID', '=', 'roles.roleID')
            ->where('employees.roleID', '!=', 1)
            ->where('employees.created_at', '<=', $end->toDateTimeString())
            ->where(function ($query) use ($start) {
                $query->where('employees.isCurrentEmployee', true)
                    ->orWhere(function ($inactiveQuery) use ($start) {
                        $inactiveQuery->where('employees.isCurrentEmployee', false)
                            ->where('employees.updated_at', '>=', $start->toDateTimeString());
                    });
            })
            ->select(
                'employees.employeeID',
                'employees.name',
                'employees.email',
                'employees.isCurrentEmployee',
                'employees.created_at',
                'employees.updated_at',
                'roles.title as roleTitle',
                'roles.salary',
                'roles.isSalary',
                'roles.overtimeRate',
                'roles.regHoursPerWeek'
            )
            ->orderBy('employees.name')
            ->get();

        $existingPaychecks = EmployeePaycheck::whereBetween('payPeriodEnd', [
                $start->toDateString(),
                $end->toDateString(),
            ])
            ->orderByDesc('paycheckID')
            ->get()
            ->keyBy('employeeID');

        $monthlyPunches = EmployeeTimePunch::where('punchIn', '>=', $start->toDateTimeString())
            ->where('punchIn', '<=', $end->toDateTimeString())
            ->whereNotNull('punchout')
            ->get()
            ->groupBy('employeeID');

        $rows = [];
        $totals = [
            'base_salaries' => 0.00,
            'overtime' => 0.00,
            'deductions' => 0.00,
            'net_payroll' => 0.00,
        ];

        $recordedCount = 0;

        foreach ($eligibleEmployees as $emp) {
            $paycheck = $existingPaychecks->get($emp->employeeID);
            $comp = $this->getEffectiveCompensation((int) $emp->employeeID, $end->toDateTimeString(), $emp);
            $otMultiplier = (float) ($paycheck->overtimeRate ?? $emp->overtimeRate ?? 1.50);

            if ($paycheck) {
                $recordedCount++;
                $regHours = (float) $paycheck->regularHours;
                $otHours = (float) $paycheck->overtimeHours;
                $calc = $this->calculateEmployeePay($comp, $regHours, $otHours, $otMultiplier, $emp->regHoursPerWeek);
                $gross = (float) $paycheck->grossPaymentAmount;
                $deductions = round($gross * self::DEDUCTION_RATE, 2);
                $netPay = round($gross - $deductions, 2);
                $status = $paycheck->paymentStatus;
                $payslipUrl = route('admin.payroll.pdf', $paycheck->paycheckID);
            } else {
                $hours = $this->calculateMonthlyHours(
                    $monthlyPunches->get($emp->employeeID, collect()),
                    $comp['type'],
                    $emp->regHoursPerWeek
                );
                $regHours = $hours['regular_hours'];
                $otHours = $hours['overtime_hours'];
                $calc = $this->calculateEmployeePay($comp, $regHours, $otHours, $otMultiplier, $emp->regHoursPerWeek);
                $gross = $calc['gross_pay'];
                $deductions = $calc['deductions'];
                $netPay = $calc['net_pay'];
                $status = 'Ready';
                $payslipUrl = null;
            }

            $totals['base_salaries'] += $calc['base_salary'];
            $totals['overtime'] += $calc['overtime_pay'];
            $totals['deductions'] += $deductions;
            $totals['net_payroll'] += $netPay;

            $rows[] = [
                'employee_id' => $emp->employeeID,
                'name' => $emp->name,
                'is_active' => (bool) $emp->isCurrentEmployee,
                'inactive_on' => !$emp->isCurrentEmployee ? date('M j, Y', strtotime((string) $emp->updated_at)) : null,
                'role' => $emp->roleTitle,
                'pay_type' => $comp['type'],
                'regular_hours' => $regHours,
                'overtime_hours' => $otHours,
                'total_hours' => round($regHours + $otHours, 2),
                'hourly_rate' => $calc['hourly_rate'],
                'overtime_hourly_rate' => $calc['overtime_hourly_rate'],
                'overtime_multiplier' => $otMultiplier,
                'base_salary' => $calc['base_salary'],
                'gross_pay' => $gross,
                'deductions' => $deductions,
                'net_pay' => $netPay,
                'status' => $status,
                'payslip_url' => $payslipUrl,
            ];
        }

        $paymentHistory = EmployeePaycheck::query()
            ->selectRaw('YEAR(payPeriodEnd) as pay_year, MONTH(payPeriodEnd) as pay_month, MAX(payPeriodEnd) as processed_date, COUNT(DISTINCT employeeID) as employees, SUM(grossPaymentAmount) as gross_payroll')
            ->groupByRaw('YEAR(payPeriodEnd), MONTH(payPeriodEnd)')
            ->orderByDesc('pay_year')
            ->orderByDesc('pay_month')
            ->limit(12)
            ->get()
            ->map(function ($row) {
                $gross = (float) $row->gross_payroll;
                $net = round($gross - round($gross * self::DEDUCTION_RATE, 2), 2);

                return [
                    'month' => date('F Y', strtotime($row->processed_date)),
                    'employees' => (int) $row->employees,
                    'net_payroll' => $net,
                    'processed_on' => date('M j, Y', strtotime($row->processed_date)),
                ];
            })
            ->all();

        return [
            'period' => $period,
            'periodLabel' => $start->format('F Y'),
            'payrollTitle' => $start->format('F Y') . ' payroll',
            'employeeCount' => count($rows),
            'deductionRate' => self::DEDUCTION_RATE * 100,
            'isProcessed' => count($rows) > 0 && $recordedCount >= count($rows),
            'summary' => $totals,
            'employees' => $rows,
            'paymentHistory' => $paymentHistory,
        ];
    }

    private function getEffectiveCompensation(int $employeeID, string $periodEndDateTime, object $role): array{
        $db = EmployeePaycheck::query()->getConnection();

        // 1. Most recent salary change on or before the end of the selected month
        $latestBeforeEnd = $db->table('salary_changes')
            ->where('employeeID', $employeeID)
            ->where('updateTime', '<=', $periodEndDateTime)
            ->orderByDesc('updateTime')
            ->orderByDesc('salaryUpdateID')
            ->first();

        if ($latestBeforeEnd) {
            return [
                'rate' => (float) $latestBeforeEnd->newSalary,
                'type' => $latestBeforeEnd->newSalaryType,
            ];
        }

        // 2. Earliest change after the month (use oldSalary that was active during this month)
        $earliestAfterEnd = $db->table('salary_changes')
            ->where('employeeID', $employeeID)
            ->where('updateTime', '>', $periodEndDateTime)
            ->orderBy('updateTime')
            ->orderBy('salaryUpdateID')
            ->first();

        if ($earliestAfterEnd) {
            return [
                'rate' => (float) $earliestAfterEnd->oldSalary,
                'type' => $earliestAfterEnd->oldSalaryType,
            ];
        }

        // 3. Fallback to role default
        return [
            'rate' => (float) $role->salary,
            'type' => $role->isSalary ? 'salary' : 'hourly',
        ];
    }

    private function calculateMonthlyHours($punches, string $payType, ?int $regHoursPerWeek): array
    {
        $weeklyLimit = (float) ($regHoursPerWeek ?? 40);
        $hoursByWeek = [];

        foreach ($punches as $punch) {
            $punchIn = $punch->punchIn ?? $punch->punchIN ?? null;
            $punchOut = $punch->punchout ?? $punch->punchOut ?? $punch->punchOUT ?? null;

            if (!$punchIn || !$punchOut) {
                continue;
            }

            $inTime = strtotime((string) $punchIn);
            $outTime = strtotime((string) $punchOut);

            if ($inTime === false || $outTime === false || $outTime <= $inTime) {
                continue;
            }

            $weekKey = date('o-W', $inTime);
            $hoursByWeek[$weekKey] = ($hoursByWeek[$weekKey] ?? 0.0) + (($outTime - $inTime) / 3600);
        }

        if ($payType === 'salary') {
            $totalPunched = array_sum($hoursByWeek);

            return [
                'regular_hours' => round($totalPunched > 0 ? $totalPunched : ($weeklyLimit * 4), 2),
                'overtime_hours' => 0.00,
            ];
        }

        $regularHours = 0.0;
        $overtimeHours = 0.0;

        foreach ($hoursByWeek as $weekHours) {
            $regularHours += min($weekHours, $weeklyLimit);
            $overtimeHours += max(0.0, $weekHours - $weeklyLimit);
        }

        return [
            'regular_hours' => round($regularHours, 2),
            'overtime_hours' => round($overtimeHours, 2),
        ];
    }

    private function calculateEmployeePay(
        array $comp,
        float $regularHours,
        float $overtimeHours,
        float $overtimeMultiplier,
        ?int $regHoursPerWeek
    ): array {
        if ($comp['type'] === 'hourly') {
            $hourlyRate = $comp['rate'];
            $overtimeHourlyRate = round($hourlyRate * $overtimeMultiplier, 2);
            $basePay = round($regularHours * $hourlyRate, 2);
            $overtimePay = round($overtimeHours * $overtimeHourlyRate, 2);
        } else {
            $annualSalary = $comp['rate'];
            $basePay = round($annualSalary / 12, 2);
            $annualHours = max(1.0, ($regHoursPerWeek ?? 40) * 52);
            $hourlyRate = round($annualSalary / $annualHours, 2);
            $overtimeHourlyRate = 0.00;
            $overtimePay = 0.00;
        }

        $grossPay = round($basePay + $overtimePay, 2);
        $deductions = round($grossPay * self::DEDUCTION_RATE, 2);
        $netPay = round($grossPay - $deductions, 2);

        return [
            'annual_salary' => $comp['type'] === 'salary' ? $comp['rate'] : null,
            'base_salary' => $basePay,
            'hourly_rate' => $hourlyRate,
            'overtime_hourly_rate' => $overtimeHourlyRate,
            'overtime_pay' => $overtimePay,
            'gross_pay' => $grossPay,
            'deductions' => $deductions,
            'net_pay' => $netPay,
        ];
    }

    public function uploadProfile(Request $request, int $employeeID)
    {
        if (!$this->getAdminUser()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $employee = Employee::findOrFail($employeeID);
        $validated = $request->validate([
            'picture' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
        ]);
        $picture = $validated['picture'];

        ProfilePicture::updateOrCreate(
            ['employeeID' => $employee->employeeID],
            [
                'pictureBlob' => file_get_contents($picture->getRealPath()),
                'imageType' => $picture->getMimeType(),
            ]
        );

        return response()->json([
            'url' => route('employee.picture', $employee->employeeID),
        ]);
    }

    // Deleting profile pictures ----------------------------------------------
    public function deleteProfilePicture(int $employeeID)
    {
        if(!$this->getAdminUser()){
            return response()->json(['message'=> 'Unauthorized.'],403);
        }
        $picture = ProfilePicture::where('employeeID', $employeeID)->first();
        if(!$picture) {
            return response()->json(['message'=>'Profile picture not found.'],404);
        } 
         $picture->delete();
          return response()->json(['message'=>'Profile picture deleted successfully.']);
         }

    // Edit profile info ----------------------------------------------
    public function editProfile(Request $request, int $employeeID)
    {
        if (!$user = $this->getAdminUser()) {
            return redirect('/login');
        }

        $employee = Employee::findOrFail($employeeID);

        if ((int) $employee->employeeID === (int) $user->employeeID) {
            $message = 'You cannot edit your own account from the employee directory.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 403);
            }

            return redirect()
                ->back()
                ->withErrors(['employee' => $message]);
        }

        $validated = $request->validate([
            'isCurrentEmployee' => ['required', 'boolean'],
            'name' => ['required', 'string', 'max:255'],
            'roleID' => ['required', 'integer', 'exists:roles,roleID'],
            'departmentID' => ['nullable', 'integer', 'exists:departments,departmentID'],
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:employees,email,' . $employee->employeeID . ',employeeID',
            ],
            'phone' => ['required', 'string', 'max:20'],
        ]);

        $validated['isCurrentEmployee'] = $request->boolean('isCurrentEmployee');
        $employee->update($validated);

        $message = $validated['isCurrentEmployee']
            ? 'Employee profile updated.'
            : 'Employee marked as inactive.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return redirect()
            ->back()
            ->with('status', $message);
    }

    public function storeEmployee(Request $request)
    {
        if (!$user = $this->getAdminUser()) {
            return redirect('/login');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:employees,email'],
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8'],
            'departmentID' => ['required', 'integer', 'exists:departments,departmentID'],
            'roleID' => ['required', 'integer', 'exists:roles,roleID'],
        ]);

        $validated['password'] = \Illuminate\Support\Facades\Hash::make($validated['password']);
        $validated['isCurrentEmployee'] = 1;

        Employee::create($validated);

        return redirect()
            ->back()
            ->with('status', 'Employee created.');
    }

    public function scheduling(Request $request)
    {
        if (!$user = $this->getAdminUser()) {
            return redirect('/login');
        }

        $request->validate([
            'employee_id' => ['nullable', 'integer'],
            'month'       => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'date'        => ['nullable', 'date_format:Y-m-d'],
            'department'  => ['nullable', 'integer'],
            'q'           => ['nullable', 'string', 'max:100'],
        ]);

        $departments = Department::where('departmentID', '!=', 1)
            ->orderBy('departmentName')
            ->get(['departmentID', 'departmentName']);

        $employees = Employee::query()
        ->leftJoin('departments', 'employees.departmentID', '=', 'departments.departmentID')
        ->leftJoin('roles', 'employees.roleID', '=', 'roles.roleID')
        ->leftJoin('profile_pictures', 'employees.employeeID', '=', 'profile_pictures.employeeID')
        ->where('employees.roleID', '!=', 1)
        ->where('employees.isCurrentEmployee', true)
        ->select(
            'employees.employeeID',
            'employees.name',
            'employees.email',
            'employees.departmentID',
            'employees.isCurrentEmployee',
            'departments.departmentName',
            'roles.title as roleTitle'
        )
        ->selectRaw('profile_pictures.employeeID as profilePictureID')
        ->orderBy('employees.name')
        ->get();

        $departmentFilter = $request->filled('department') ? (int) $request->query('department') : null;
        $searchFilter = trim((string) $request->query('q', ''));

        $filteredEmployees = $employees->filter(function ($emp) use ($departmentFilter, $searchFilter) {
            if ($departmentFilter !== null && (int) $emp->departmentID !== $departmentFilter) {
                return false;
            }

            if ($searchFilter !== '') {
                $needle = mb_strtolower($searchFilter);
                $haystack = mb_strtolower(
                    ($emp->name ?? '') . ' ' .
                    ($emp->email ?? '') . ' ' .
                    ($emp->roleTitle ?? '') . ' ' .
                    ($emp->departmentName ?? '')
                );

                if (!str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        })->values();

        $requestedEmployeeId = $request->query('employee_id');
        $selectedEmployee = $requestedEmployeeId
            ? ($employees->firstWhere('employeeID', (int) $requestedEmployeeId) ?? $filteredEmployees->first() ?? $employees->first())
            : ($filteredEmployees->first() ?? $employees->first());

        $now = now();
        $todayStr = $now->toDateString();
        $month = $request->query('month', $now->format('Y-m'));
        $calStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $calEnd = $calStart->copy()->endOfMonth();

        $shiftsByDate = [];
        $punchesByDate = [];
        $leavesByDate = [];
        $monthlySummary = [
            'scheduled_shifts'  => 0,
            'scheduled_minutes' => 0,
            'worked_minutes'    => 0,
            'scheduled_days'    => 0,
            'worked_days'       => 0,
            'leave_days'        => 0,
        ];

        if ($selectedEmployee) {
            $monthShifts = EmployeeShift::join('employee_schedules', 'employee_shifts.scheduleID', '=', 'employee_schedules.scheduleID')
                ->where('employee_schedules.employeeID', $selectedEmployee->employeeID)
                ->where('employee_shifts.startTime', '>=', $calStart->copy()->startOfDay())
                ->where('employee_shifts.startTime', '<=', $calEnd->copy()->endOfDay())
                ->orderBy('employee_shifts.startTime')
                ->select(
                    'employee_shifts.shiftID',
                    'employee_shifts.startTime',
                    'employee_shifts.endTime'
                )
                ->get();

            foreach ($monthShifts as $shift) {
                $sStart = Carbon::parse($shift->startTime);
                $sEnd = Carbon::parse($shift->endTime);
                $dateKey = $sStart->toDateString();
                $mins = max(0, (int) round($sStart->diffInSeconds($sEnd) / 60));

                $monthlySummary['scheduled_shifts']++;
                $monthlySummary['scheduled_minutes'] += $mins;

                $shiftsByDate[$dateKey][] = [
                    'id'          => $shift->shiftID,
                    'date'        => $dateKey,
                    'start_24'    => $sStart->format('H:i'),
                    'end_24'      => $sEnd->format('H:i'),
                    'start_label' => $sStart->format('g:i A'),
                    'end_label'   => $sEnd->format('g:i A'),
                    'compact'     => $sStart->format('g:ia') . '–' . $sEnd->format('g:ia'),
                    'range'       => $sStart->format('g:i A') . ' – ' . $sEnd->format('g:i A'),
                    'duration'    => intdiv($mins, 60) . 'h ' . ($mins % 60) . 'm',
                    'is_editable' => (bool) $selectedEmployee->isCurrentEmployee && $dateKey >= $todayStr,
                    'update_url'  => route('admin.scheduling.shifts.update', $shift->shiftID),
                    'delete_url'  => route('admin.scheduling.shifts.destroy', $shift->shiftID),
                ];
            }

            $monthPunches = EmployeeTimePunch::where('employeeID', $selectedEmployee->employeeID)
                ->where('punchIn', '>=', $calStart->copy()->startOfDay())
                ->where('punchIn', '<=', $calEnd->copy()->endOfDay())
                ->orderBy('punchIn')
                ->get();

            foreach ($monthPunches as $punch) {
                $pIn = Carbon::parse($punch->punchIn);
                $pOut = $punch->punchout ? Carbon::parse($punch->punchout) : null;
                $dateKey = $pIn->toDateString();

                $endForCalc = $pOut ?? ($pIn->isToday() ? $now : null);
                $mins = $endForCalc ? max(0, (int) round($pIn->diffInSeconds($endForCalc) / 60)) : 0;
                $monthlySummary['worked_minutes'] += $mins;

                $punchesByDate[$dateKey][] = [
                    'in_label'  => $pIn->format('g:i A'),
                    'out_label' => $pOut ? $pOut->format('g:i A') : ($pIn->isToday() ? 'In progress' : 'Missing out'),
                    'compact'   => $pIn->format('g:ia') . '–' . ($pOut ? $pOut->format('g:ia') : 'open'),
                    'range'     => $pIn->format('g:i A') . ' – ' . ($pOut ? $pOut->format('g:i A') : ($pIn->isToday() ? 'In progress' : 'Missing clock-out')),
                    'duration'  => $endForCalc ? (intdiv($mins, 60) . 'h ' . ($mins % 60) . 'm') : '—',
                    'is_open'   => $pOut === null,
                ];
            }

            // Approved leave requests overlapping the selected month [leaveDate, returnDate)
            $approvedLeaves = LeaveRequest::where('employeeID', $selectedEmployee->employeeID)
                ->where('status', 'Approved')
                ->whereDate('leaveDate', '<=', $calEnd->toDateString())
                ->whereDate('returnDate', '>=', $calStart->toDateString())
                ->orderBy('leaveDate')
                ->get();

            foreach ($approvedLeaves as $leave) {
                $leaveStart = Carbon::parse($leave->leaveDate)->startOfDay();
                $leaveReturn = Carbon::parse($leave->returnDate)->startOfDay();
                $lastDayOff = $leaveReturn->gt($leaveStart)
                    ? $leaveReturn->copy()->subDay()
                    : $leaveStart->copy();

                $rangeLabel = $this->formatLeaveDateRange($leaveStart, $leaveReturn);
                $returnLabel = $leaveReturn->format('M j, Y');

                $cursor = $leaveStart->copy()->max($calStart->copy()->startOfDay());
                $limit = $lastDayOff->copy()->min($calEnd->copy()->startOfDay());

                while ($cursor->lte($limit)) {
                    $dateKey = $cursor->toDateString();
                    $leavesByDate[$dateKey][] = [
                        'id'           => $leave->requestID,
                        'date_range'   => $rangeLabel,
                        'return_label' => $returnLabel,
                        'reason'       => $leave->reason ?? '',
                    ];
                    $cursor->addDay();
                }
            }

            $monthlySummary['scheduled_days'] = count($shiftsByDate);
            $monthlySummary['worked_days'] = count($punchesByDate);
            $monthlySummary['leave_days'] = count($leavesByDate);
        }

        $requestedDate = $request->query('date');
        if ($requestedDate && str_starts_with($requestedDate, $month . '-')) {
            $selectedDate = $requestedDate;
        } elseif ($calStart->isSameMonth($now)) {
            $selectedDate = $todayStr;
        } elseif (!empty($shiftsByDate)) {
            $selectedDate = array_key_first($shiftsByDate);
        } else {
            $selectedDate = $calStart->toDateString();
        }

        $calendar = [
            'month'         => $month,
            'label'         => $calStart->format('F Y'),
            'prev_month'    => $calStart->copy()->subMonth()->format('Y-m'),
            'next_month'    => $calStart->copy()->addMonth()->format('Y-m'),
            'leading_empty' => $calStart->dayOfWeek,
            'days_in_month' => $calStart->daysInMonth,
            'today'         => $todayStr,
            'selected_date' => $selectedDate,
        ];

        return view('admin.scheduling', compact(
            'user',
            'departments',
            'employees',
            'selectedEmployee',
            'departmentFilter',
            'searchFilter',
            'shiftsByDate',
            'punchesByDate',
            'leavesByDate',
            'monthlySummary',
            'calendar'
        ));
    }

    public function storeShift(Request $request)
    {
        if (!$this->getAdminUser()) {
            return redirect('/login');
        }

        $validated = $request->validate([
            'employeeID' => ['required', 'integer', 'exists:employees,employeeID'],
            'shift_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time'   => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        $employee = Employee::where('employeeID', $validated['employeeID'])
            ->where('roleID', '!=', 1)
            ->where('isCurrentEmployee', true)
            ->firstOrFail();

        if (!$employee->isCurrentEmployee) {
            return redirect()
                ->route('admin.scheduling', [
                    'employee_id' => $employee->employeeID,
                    'month'       => substr($validated['shift_date'], 0, 7),
                    'date'        => $validated['shift_date'],
                ])
                ->with('error', 'Cannot add shifts for an inactive employee.');
        }

        $startDateTime = Carbon::createFromFormat('Y-m-d H:i', $validated['shift_date'] . ' ' . $validated['start_time']);
        $endDateTime = Carbon::createFromFormat('Y-m-d H:i', $validated['shift_date'] . ' ' . $validated['end_time']);

        $overlappingLeave = $this->findOverlappingApprovedLeave($employee->employeeID, $startDateTime, $endDateTime);
        if ($overlappingLeave) {
            return redirect()
                ->route('admin.scheduling', [
                    'employee_id' => $employee->employeeID,
                    'month'       => $startDateTime->format('Y-m'),
                    'date'        => $validated['shift_date'],
                ])
                ->with('error', 'Cannot schedule shift: ' . $employee->name . ' has approved leave (' . $overlappingLeave['date_range'] . ') during this time.');
        }

        $hasOverlap = EmployeeShift::join('employee_schedules', 'employee_shifts.scheduleID', '=', 'employee_schedules.scheduleID')
            ->where('employee_schedules.employeeID', $employee->employeeID)
            ->where('employee_shifts.startTime', '<', $endDateTime->toDateTimeString())
            ->where('employee_shifts.endTime', '>', $startDateTime->toDateTimeString())
            ->exists();

        if ($hasOverlap) {
            return redirect()
                ->route('admin.scheduling', [
                    'employee_id' => $employee->employeeID,
                    'month'       => $startDateTime->format('Y-m'),
                    'date'        => $validated['shift_date'],
                ])
                ->with('error', 'This shift overlaps with an existing shift for ' . $employee->name . '.');
        }

        $schedule = EmployeeSchedule::where('employeeID', $employee->employeeID)
            ->whereYear('scheduleMonth', $startDateTime->year)
            ->whereMonth('scheduleMonth', $startDateTime->month)
            ->first()
            ?? EmployeeSchedule::create([
                'employeeID'    => $employee->employeeID,
                'scheduleMonth' => $startDateTime->copy()->startOfMonth()->toDateString(),
            ]);

        EmployeeShift::create([
            'scheduleID' => $schedule->scheduleID,
            'startTime'  => $startDateTime->toDateTimeString(),
            'endTime'    => $endDateTime->toDateTimeString(),
        ]);

        return redirect()
            ->route('admin.scheduling', [
                'employee_id' => $employee->employeeID,
                'month'       => $startDateTime->format('Y-m'),
                'date'        => $validated['shift_date'],
            ])
            ->with('status', 'Shift scheduled for ' . $startDateTime->format('M j, Y') . ' (' . $startDateTime->format('g:i A') . ' – ' . $endDateTime->format('g:i A') . ').');
    }

    public function updateShift(Request $request, int $shiftID)
    {
        if (!$this->getAdminUser()) {
            return redirect('/login');
        }

        $shift = EmployeeShift::with('schedule')->findOrFail($shiftID);
        $employeeID = (int) $shift->schedule->employeeID;

        if (Carbon::parse($shift->startTime)->lt(today())) {
            return redirect()
                ->route('admin.scheduling', [
                    'employee_id' => $employeeID,
                    'month'       => Carbon::parse($shift->startTime)->format('Y-m'),
                    'date'        => Carbon::parse($shift->startTime)->toDateString(),
                ])
                ->with('error', 'Past shifts cannot be edited.');
        }

        $validated = $request->validate([
            'shift_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time'   => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        $startDateTime = Carbon::createFromFormat('Y-m-d H:i', $validated['shift_date'] . ' ' . $validated['start_time']);
        $endDateTime = Carbon::createFromFormat('Y-m-d H:i', $validated['shift_date'] . ' ' . $validated['end_time']);

        $overlappingLeave = $this->findOverlappingApprovedLeave($employeeID, $startDateTime, $endDateTime);
        if ($overlappingLeave) {
            return redirect()
                ->route('admin.scheduling', [
                    'employee_id' => $employeeID,
                    'month'       => $startDateTime->format('Y-m'),
                    'date'        => $validated['shift_date'],
                ])
                ->with('error', 'Cannot schedule shift: this employee has approved leave (' . $overlappingLeave['date_range'] . ') during this time.');
        }

        $hasOverlap = EmployeeShift::join('employee_schedules', 'employee_shifts.scheduleID', '=', 'employee_schedules.scheduleID')
            ->where('employee_schedules.employeeID', $employeeID)
            ->where('employee_shifts.shiftID', '!=', $shift->shiftID)
            ->where('employee_shifts.startTime', '<', $endDateTime->toDateTimeString())
            ->where('employee_shifts.endTime', '>', $startDateTime->toDateTimeString())
            ->exists();

        if ($hasOverlap) {
            return redirect()
                ->route('admin.scheduling', [
                    'employee_id' => $employeeID,
                    'month'       => $startDateTime->format('Y-m'),
                    'date'        => $validated['shift_date'],
                ])
                ->with('error', 'Updated times overlap with another shift on that date.');
        }

        $targetSchedule = EmployeeSchedule::where('employeeID', $employeeID)
            ->whereYear('scheduleMonth', $startDateTime->year)
            ->whereMonth('scheduleMonth', $startDateTime->month)
            ->first()
            ?? EmployeeSchedule::create([
                'employeeID'    => $employeeID,
                'scheduleMonth' => $startDateTime->copy()->startOfMonth()->toDateString(),
            ]);

        $shift->update([
            'scheduleID' => $targetSchedule->scheduleID,
            'startTime'  => $startDateTime->toDateTimeString(),
            'endTime'    => $endDateTime->toDateTimeString(),
        ]);

        return redirect()
            ->route('admin.scheduling', [
                'employee_id' => $employeeID,
                'month'       => $startDateTime->format('Y-m'),
                'date'        => $validated['shift_date'],
            ])
            ->with('status', 'Shift updated.');
    }

    private function findOverlappingApprovedLeave(int $employeeID, Carbon $shiftStart, Carbon $shiftEnd): ?array
    {
        $leaves = LeaveRequest::where('employeeID', $employeeID)
            ->where('status', 'Approved')
            ->whereDate('leaveDate', '<=', $shiftEnd->toDateString())
            ->whereDate('returnDate', '>=', $shiftStart->toDateString())
            ->get();

        foreach ($leaves as $leave) {
            $leaveStart = Carbon::parse($leave->leaveDate)->startOfDay();
            $leaveReturn = Carbon::parse($leave->returnDate)->startOfDay();
            // Leave runs from leaveDate 00:00 up to returnDate 00:00 (or full day if leaveDate == returnDate)
            $leaveEndExclusive = $leaveReturn->gt($leaveStart)
                ? $leaveReturn->copy()
                : $leaveStart->copy()->addDay();

            if ($shiftStart->lt($leaveEndExclusive) && $shiftEnd->gt($leaveStart)) {
                return [
                    'id'         => $leave->requestID,
                    'date_range' => $this->formatLeaveDateRange($leaveStart, $leaveReturn),
                    'reason'     => $leave->reason ?? '',
                ];
            }
        }

        return null;
    }

    private function formatLeaveDateRange(Carbon $start, Carbon $return): string
    {
        if ($start->isSameDay($return)) {
            return $start->format('M j, Y');
        }

        if ($start->year === $return->year && $start->month === $return->month) {
            return $start->format('M j') . '–' . $return->format('j, Y');
        }

        if ($start->year === $return->year) {
            return $start->format('M j') . ' – ' . $return->format('M j, Y');
        }

        return $start->format('M j, Y') . ' – ' . $return->format('M j, Y');
    }

    public function destroyShift(int $shiftID)
    {
        if (!$this->getAdminUser()) {
            return redirect('/login');
        }

        $shift = EmployeeShift::with('schedule')->findOrFail($shiftID);
        $employeeID = (int) $shift->schedule->employeeID;
        $shiftDate = Carbon::parse($shift->startTime);

        if ($shiftDate->lt(today())) {
            return redirect()
                ->route('admin.scheduling', [
                    'employee_id' => $employeeID,
                    'month'       => $shiftDate->format('Y-m'),
                    'date'        => $shiftDate->toDateString(),
                ])
                ->with('error', 'Past shifts cannot be removed.');
        }

        $shift->delete();

        return redirect()
            ->route('admin.scheduling', [
                'employee_id' => $employeeID,
                'month'       => $shiftDate->format('Y-m'),
                'date'        => $shiftDate->toDateString(),
            ])
            ->with('status', 'Shift removed from schedule.');
    }
}
