<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeShift;
use App\Models\EmployeeTimePunch;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\LeaveRequest;
use App\Models\Department;
use App\Models\EmployeePaycheck;
use App\Models\Role;


class EmployeeController extends Controller
{
    private function getNextScheduledShift(int $employeeID, Carbon $now): ?array
    {
        $nextShiftRow = EmployeeShift::join('employee_schedules', 'employee_shifts.scheduleID', '=', 'employee_schedules.scheduleID')
            ->where('employee_schedules.employeeID', $employeeID)
            ->where('employee_shifts.endTime', '>', $now)
            ->orderBy('employee_shifts.startTime')
            ->select(
                'employee_shifts.shiftID',
                'employee_shifts.startTime',
                'employee_shifts.endTime'
            )
            ->first();

        if (!$nextShiftRow) {
            return null;
        }

        $nsStart = Carbon::parse($nextShiftRow->startTime);
        $nsEnd   = Carbon::parse($nextShiftRow->endTime);
        $nsMins  = max(0, (int) round($nsStart->diffInSeconds($nsEnd) / 60));

        if ($nsStart->lte($now) && $nsEnd->gt($now)) {
            $statusLabel = 'In progress';
        } elseif ($nsStart->isToday()) {
            $statusLabel = 'Today';
        } elseif ($nsStart->isTomorrow()) {
            $statusLabel = 'Tomorrow';
        } else {
            $statusLabel = 'Upcoming';
        }

        return [
            'date_label'   => $nsStart->format('D, M j, Y'),
            'time_range'   => $nsStart->format('g:i A') . ' – ' . $nsEnd->format('g:i A'),
            'duration'     => intdiv($nsMins, 60) . 'h ' . ($nsMins % 60) . 'm',
            'status_label' => $statusLabel,
            'is_active'    => $nsStart->lte($now) && $nsEnd->gt($now),
        ];
    }

    private function getTodayScheduledShifts(int $employeeID, Carbon $now)
    {
        return EmployeeShift::join('employee_schedules', 'employee_shifts.scheduleID', '=', 'employee_schedules.scheduleID')
            ->where('employee_schedules.employeeID', $employeeID)
            ->where(function ($query) use ($now) {
                $query->whereDate('employee_shifts.startTime', $now->toDateString())
                    ->orWhere(function ($q) use ($now) {
                        $q->where('employee_shifts.startTime', '<=', $now)
                        ->where('employee_shifts.endTime', '>', $now);
                    });
            })
            ->orderBy('employee_shifts.startTime')
            ->select(
                'employee_shifts.shiftID',
                'employee_shifts.startTime',
                'employee_shifts.endTime'
            )
            ->get();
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
        $now = now();
        $role = Role::where('roleID', $user->roleID)->first();

        // Recent payslips (latest 3)
        $deductionMultiplier = AdminController::DEDUCTION_RATE;
        $recentPayslips = EmployeePaycheck::where('employeeID', $user->employeeID)
            ->orderByDesc('payPeriodEnd')
            ->orderByDesc('paycheckID')
            ->limit(3)
            ->get()
            ->map(function ($paycheck) use ($deductionMultiplier) {
                $grossPay   = (float) $paycheck->grossPaymentAmount;
                $deductions = round($grossPay * $deductionMultiplier, 2);

                return [
                    'id'          => $paycheck->paycheckID,
                    'month_label' => Carbon::parse($paycheck->payPeriodEnd)->format('F Y'),
                    'net_pay'     => round($grossPay - $deductions, 2),
                    'status'      => $paycheck->paymentStatus,
                ];
            });

        // Leave summary & preview
        $today = today()->toDateString();
        $upcomingLeave = LeaveRequest::where('employeeID', $user->employeeID)
            ->whereDate('returnDate', '>=', $today)
            ->orderBy('leaveDate')
            ->orderBy('requestID')
            ->get()
            ->map(fn ($leave) => $this->formatLeaveRequest($leave));

        $leavePreview = $upcomingLeave->take(3);
        if ($leavePreview->isEmpty()) {
            $leavePreview = LeaveRequest::where('employeeID', $user->employeeID)
                ->orderByDesc('leaveDate')
                ->orderByDesc('requestID')
                ->limit(3)
                ->get()
                ->map(fn ($leave) => $this->formatLeaveRequest($leave));
        }

        $upcomingLeaveCount = $upcomingLeave->count();
        $pendingLeaveCount  = LeaveRequest::where('employeeID', $user->employeeID)
            ->where('status', 'Pending')
            ->count();

        $approvedDaysThisYear = LeaveRequest::where('employeeID', $user->employeeID)
            ->where('status', 'Approved')
            ->whereYear('leaveDate', $now->year)
            ->get()
            ->sum(function ($leave) {
                $start  = Carbon::parse($leave->leaveDate)->startOfDay();
                $return = Carbon::parse($leave->returnDate)->startOfDay();
                return max(1, (int) $start->diffInDays($return));
            });

        // Current compensation preview
        $db = Employee::query()->getConnection();
        $latestEffectiveSalary = $db->table('salary_changes')
            ->where('employeeID', $user->employeeID)
            ->where('updateTime', '<=', $now)
            ->orderByDesc('updateTime')
            ->orderByDesc('salaryUpdateID')
            ->first();

        if ($latestEffectiveSalary) {
            $currentRate      = (float) $latestEffectiveSalary->newSalary;
            $currentType      = $latestEffectiveSalary->newSalaryType;
            $latestSalaryDate = Carbon::parse($latestEffectiveSalary->updateTime)->format('M j, Y');
        } else {
            $earliestFutureSalary = $db->table('salary_changes')
                ->where('employeeID', $user->employeeID)
                ->where('updateTime', '>', $now)
                ->orderBy('updateTime')
                ->orderBy('salaryUpdateID')
                ->first();

            if ($earliestFutureSalary) {
                $currentRate = (float) $earliestFutureSalary->oldSalary;
                $currentType = $earliestFutureSalary->oldSalaryType;
            } else {
                $currentRate = (float) ($role->salary ?? 0);
                $currentType = !empty($role?->isSalary) ? 'salary' : 'hourly';
            }
            $latestSalaryDate = null;
        }

        $currentRateFormatted = $currentType === 'hourly'
            ? '$' . number_format($currentRate, 2) . '/hr'
            : '$' . number_format($currentRate, 2) . '/yr';

        $now = now();
        $todayShifts = $this->getTodayScheduledShifts((int) $user->employeeID, $now);
        $isScheduledToday = $this->hasScheduledShiftToday((int) $user->employeeID, $now);
        $nextShift = $this->getNextScheduledShift((int) $user->employeeID, $now);

        if ($todayShifts->isNotEmpty()) {
            $scheduledShiftLabel = $todayShifts
                ->map(fn ($shift) => Carbon::parse($shift->startTime)->format('g:i A') . ' – ' . Carbon::parse($shift->endTime)->format('g:i A'))
                ->implode(', ');
        } elseif ($nextShift) {
            $scheduledShiftLabel = 'None today · Next: ' . $nextShift['date_label'] . ' (' . $nextShift['time_range'] . ')';
        } else {
            $scheduledShiftLabel = 'None scheduled';
        }

        return view('employee.workspace', array_merge(
            compact('user', 'activePunch', 'recentAttendanceRecords', 'recentPayslips','leavePreview','upcomingLeaveCount','pendingLeaveCount','approvedDaysThisYear','currentRateFormatted','latestSalaryDate','isScheduledToday','nextShift','scheduledShiftLabel')
        ));
    }

    public function attendance(Request $request)
    {
        if (!$user = $this->getEmployeeUser()) {
            return redirect('/login');
        }

        $request->validate([
            'from'  => ['nullable', 'date'],
            'to'    => ['nullable', 'date', 'after_or_equal:from'],
            'month' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ]);

        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to   = $request->query('to', now()->toDateString());

        $openPunch = EmployeeTimePunch::where('employeeID', $user->employeeID)
            ->whereNull('punchout')
            ->orderByDesc('punchIn')
            ->first();

        // Hours summaries (a punch that is still open counts up to "now")
        $weekStart  = now()->startOfWeek();
        $monthStart = now()->startOfMonth();

        $recent = EmployeeTimePunch::where('employeeID', $user->employeeID)
            ->where('punchIn', '>=', $monthStart->copy()->min($weekStart))
            ->get();

        $minutesSince = function (Carbon $since) use ($recent) {
            $seconds = $recent
                ->filter(fn ($p) => Carbon::parse($p->punchIn)->gte($since))
                ->sum(function ($p) {
                    $in  = Carbon::parse($p->punchIn);
                    $out = $p->punchout ? Carbon::parse($p->punchout) : now();
                    return max(0, $in->diffInSeconds($out));
                });

            return (int) round($seconds / 60);
        };

        $todayMinutes = $minutesSince(now()->startOfDay());
        $weekMinutes  = $minutesSince($weekStart);
        $monthMinutes = $minutesSince($monthStart);

        $punches = EmployeeTimePunch::where('employeeID', $user->employeeID)
            ->whereDate('punchIn', '>=', $from)
            ->whereDate('punchIn', '<=', $to)
            ->orderByDesc('punchIn')
            ->paginate(10)
            ->withQueryString();

        $now = now();
        $isScheduledToday = $this->hasScheduledShiftToday((int) $user->employeeID, $now);

        // 1. Next scheduled shift (includes an active shift currently in progress)
        $nextShiftRow = EmployeeShift::join('employee_schedules', 'employee_shifts.scheduleID', '=', 'employee_schedules.scheduleID')
            ->where('employee_schedules.employeeID', $user->employeeID)
            ->where('employee_shifts.endTime', '>', $now)
            ->orderBy('employee_shifts.startTime')
            ->select(
                'employee_shifts.shiftID',
                'employee_shifts.startTime',
                'employee_shifts.endTime'
            )
            ->first();

        $nextShift = null;
        if ($nextShiftRow) {
            $nsStart = Carbon::parse($nextShiftRow->startTime);
            $nsEnd   = Carbon::parse($nextShiftRow->endTime);
            $nsMins  = max(0, (int) round($nsStart->diffInSeconds($nsEnd) / 60));

            if ($nsStart->lte($now) && $nsEnd->gt($now)) {
                $statusLabel = 'In progress';
            } elseif ($nsStart->isToday()) {
                $statusLabel = 'Today';
            } elseif ($nsStart->isTomorrow()) {
                $statusLabel = 'Tomorrow';
            } else {
                $statusLabel = 'Upcoming';
            }

            $nextShift = [
                'date_label'   => $nsStart->format('D, M j, Y'),
                'time_range'   => $nsStart->format('g:i A') . ' – ' . $nsEnd->format('g:i A'),
                'duration'     => intdiv($nsMins, 60) . 'h ' . ($nsMins % 60) . 'm',
                'status_label' => $statusLabel,
                'is_active'    => $nsStart->lte($now) && $nsEnd->gt($now),
            ];
        }

        // 2. Monthly shift calendar data
        $calendarMonth = $request->query('month', $now->format('Y-m'));
        $calStart      = Carbon::createFromFormat('Y-m', $calendarMonth)->startOfMonth();
        $calEnd        = $calStart->copy()->endOfMonth();

        $monthShifts = EmployeeShift::join('employee_schedules', 'employee_shifts.scheduleID', '=', 'employee_schedules.scheduleID')
            ->where('employee_schedules.employeeID', $user->employeeID)
            ->where('employee_shifts.startTime', '>=', $calStart->copy()->startOfDay())
            ->where('employee_shifts.startTime', '<=', $calEnd->copy()->endOfDay())
            ->orderBy('employee_shifts.startTime')
            ->select(
                'employee_shifts.shiftID',
                'employee_shifts.startTime',
                'employee_shifts.endTime'
            )
            ->get();

        $shiftsByDate = [];
        foreach ($monthShifts as $shift) {
            $sStart  = Carbon::parse($shift->startTime);
            $sEnd    = Carbon::parse($shift->endTime);
            $dateKey = $sStart->toDateString();
            $mins    = max(0, (int) round($sStart->diffInSeconds($sEnd) / 60));

            $shiftsByDate[$dateKey][] = [
                'id'       => $shift->shiftID,
                'start'    => $sStart->format('g:i A'),
                'end'      => $sEnd->format('g:i A'),
                'range'    => $sStart->format('g:i A') . ' – ' . $sEnd->format('g:i A'),
                'duration' => intdiv($mins, 60) . 'h ' . ($mins % 60) . 'm',
            ];
        }

        // Default selected day on initial load (today if viewing current month, else first shift day)
        if ($calStart->isSameMonth($now)) {
            $selectedDate = $now->toDateString();
        } elseif (!empty($shiftsByDate)) {
            $selectedDate = array_key_first($shiftsByDate);
        } else {
            $selectedDate = $calStart->toDateString();
        }

        $calendar = [
            'month'         => $calendarMonth,
            'label'         => $calStart->format('F Y'),
            'prev_month'    => $calStart->copy()->subMonth()->format('Y-m'),
            'next_month'    => $calStart->copy()->addMonth()->format('Y-m'),
            'leading_empty' => $calStart->dayOfWeek, // 0 (Sun) - 6 (Sat)
            'days_in_month' => $calStart->daysInMonth,
            'today'         => $now->toDateString(),
            'selected_date' => $selectedDate,
            'shift_count'   => $monthShifts->count(),
        ];

        return view('employee.attendance', compact(
            'user',
            'openPunch',
            'punches',
            'from',
            'to',
            'todayMinutes',
            'weekMinutes',
            'monthMinutes',
            'isScheduledToday',
            'nextShift',
            'shiftsByDate',
            'calendar'
        ));
    }

    public function clockIn(Request $request)
    {
        if (!$user = $this->getEmployeeUser()) {
            return redirect('/login');
        }

        $isScheduledToday = $this->hasScheduledShiftToday((int) $user->employeeID, now());

        if (!$isScheduledToday && !$request->boolean('unscheduled_confirmed')) {
            return redirect()
                ->back(fallback: route('employee.attendance'))
                ->with('confirm_unscheduled_clockin', true);
        }

        $clockedIn = DB::transaction(function () use ($user) {
            // Lock the employee row so a double-click can't create two open punches
            Employee::where('employeeID', $user->employeeID)->lockForUpdate()->first();

            $alreadyOpen = EmployeeTimePunch::where('employeeID', $user->employeeID)
                ->whereNull('punchout')
                ->exists();

            if ($alreadyOpen) {
                return false;
            }

            EmployeeTimePunch::create([
                'employeeID' => $user->employeeID,
                'punchIn'    => now(),
            ]);

            return true;
        });

        $successMessage = $isScheduledToday
            ? 'You are clocked in. Have a good shift!'
            : 'You are clocked in for an unscheduled shift.';

        return redirect()
            ->back(fallback: route('employee.attendance'))
            ->with(
                $clockedIn ? 'status' : 'error',
                $clockedIn ? $successMessage : 'You are already clocked in.'
            );
    }

    private function hasScheduledShiftToday(int $employeeID, Carbon $now): bool
    {
        return EmployeeShift::join('employee_schedules', 'employee_shifts.scheduleID', '=', 'employee_schedules.scheduleID')
            ->where('employee_schedules.employeeID', $employeeID)
            ->where(function ($query) use ($now) {
                $query->whereDate('employee_shifts.startTime', $now->toDateString())
                    ->orWhere(function ($q) use ($now) {
                        $q->where('employee_shifts.startTime', '<=', $now)
                          ->where('employee_shifts.endTime', '>', $now);
                    });
            })
            ->exists();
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
                return 'not_clocked_in';
            }

            if (now()->lte($activePunch->punchIn)) {
                return 'too_soon';
            }

            $activePunch->punchout = now();
            $activePunch->save();

            return 'clocked_out';
        });

        if ($clockedOut === 'not_clocked_in') {
            return redirect()->route('employee.attendance')->with('error', 'You are not currently clocked in.');
        }

        if ($clockedOut === 'too_soon') {
            return redirect()->route('employee.attendance')->with('error', 'Please wait a moment before clocking out.');
        }

        return redirect()->route('employee.attendance')->with('status', 'Clocked out successfully.');
    }

    public function payslips(Request $request){
        if (!$user = $this->getEmployeeUser()) {
            return redirect('/login');
        }

        $role = Role::where('roleID', $user->roleID)->first();
        $deductionMultiplier = AdminController::DEDUCTION_RATE;

        // Fetch all recorded paychecks for the logged-in employee, newest first
        $allPaychecks = EmployeePaycheck::where('employeeID', $user->employeeID)
            ->orderByDesc('payPeriodEnd')
            ->orderByDesc('paycheckID')
            ->get();

        // Build year filter options from recorded paychecks
        $availableYears = $allPaychecks
            ->map(fn ($p) => Carbon::parse($p->payPeriodEnd)->format('Y'))
            ->unique()
            ->values()
            ->all();

        $requestedYear = $request->query('year');
        if ($requestedYear === 'all') {
            $selectedYear = 'all';
        } elseif ($requestedYear && in_array($requestedYear, $availableYears, true)) {
            $selectedYear = $requestedYear;
        } else {
            $selectedYear = $availableYears[0] ?? now()->format('Y');
        }

        $filteredPaychecks = $selectedYear === 'all'
            ? $allPaychecks
            : $allPaychecks->filter(
                fn ($p) => Carbon::parse($p->payPeriodEnd)->format('Y') === $selectedYear
            )->values();

        $summary = [
            'base_pay' => 0.00,
            'overtime' => 0.00,
            'gross_pay' => 0.00,
            'deductions' => 0.00,
            'net_pay' => 0.00,
        ];

        $paychecks = [];

        foreach ($filteredPaychecks as $paycheck) {
            $periodStart = Carbon::parse($paycheck->payPeriodStart);
            $periodEnd = Carbon::parse($paycheck->payPeriodEnd);
            $periodEndDateTime = $periodEnd->copy()->endOfDay()->toDateTimeString();

            $comp = $this->getEffectiveCompensation((int) $user->employeeID, $periodEndDateTime, $role);
            $otMultiplier = (float) ($paycheck->overtimeRate ?? $role?->overtimeRate ?? 1.50);
            $regHours = (float) $paycheck->regularHours;
            $otHours = (float) $paycheck->overtimeHours;

            $calc = $this->calculateEmployeePay(
                $comp,
                $regHours,
                $otHours,
                $otMultiplier,
                $role?->regHoursPerWeek,
                $deductionMultiplier
            );

            $grossPay = (float) $paycheck->grossPaymentAmount;
            $deductions = round($grossPay * $deductionMultiplier, 2);
            $netPay = round($grossPay - $deductions, 2);

            $summary['base_pay'] += $calc['base_salary'];
            $summary['overtime'] += $calc['overtime_pay'];
            $summary['gross_pay'] += $grossPay;
            $summary['deductions'] += $deductions;
            $summary['net_pay'] += $netPay;

            $paychecks[] = [
                'id' => $paycheck->paycheckID,
                'month_label' => $periodEnd->format('F Y'),
                'period_range' => $periodStart->format('M j') . ' – ' . $periodEnd->format('M j, Y'),
                'pay_type' => $comp['type'],
                'regular_hours' => $regHours,
                'overtime_hours' => $otHours,
                'total_hours' => round($regHours + $otHours, 2),
                'hourly_rate' => $calc['hourly_rate'],
                'overtime_hourly_rate' => $calc['overtime_hourly_rate'],
                'base_salary' => $calc['base_salary'],
                'overtime_pay' => $calc['overtime_pay'],
                'gross_pay' => $grossPay,
                'deductions' => $deductions,
                'net_pay' => $netPay,
                'status' => $paycheck->paymentStatus,
                'pdf_url' => route('employee.payslips.pdf', $paycheck->paycheckID),
            ];
        }

        return view('employee.payslips', [
            'user' => $user,
            'roleTitle' => $role->title ?? 'Employee',
            'selectedYear' => $selectedYear,
            'availableYears' => $availableYears,
            'deductionRate' => $deductionMultiplier * 100,
            'summary' => $summary,
            'latestPaycheck' => $paychecks[0] ?? null,
            'paychecks' => $paychecks,
        ]);
    }

    public function paycheckPdf(int $paycheckID)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect('/login');
        }

        // Restrict strictly to the authenticated employee's own paycheckID
        $paycheck = EmployeePaycheck::join('employees', 'employee_paycheck.employeeID', '=', 'employees.employeeID')
            ->join('roles', 'employees.roleID', '=', 'roles.roleID')
            ->where('employee_paycheck.paycheckID', $paycheckID)
            ->where('employee_paycheck.employeeID', $user->employeeID)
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

        $deductionMultiplier = AdminController::DEDUCTION_RATE;
        $periodEndDateTime = date('Y-m-d 23:59:59', strtotime($paycheck->payPeriodEnd));
        $comp = $this->getEffectiveCompensation((int) $paycheck->employeeID, $periodEndDateTime, $paycheck);
        $calc = $this->calculateEmployeePay(
            $comp,
            (float) $paycheck->regularHours,
            (float) $paycheck->overtimeHours,
            (float) $paycheck->overtimeRate,
            $paycheck->regHoursPerWeek,
            $deductionMultiplier
        );

        $grossPay = (float) $paycheck->grossPaymentAmount;
        $deductions = round($grossPay * $deductionMultiplier, 2);
        $netPay = round($grossPay - $deductions, 2);
        $deductionRate = $deductionMultiplier * 100;
        $backUrl = route('employee.payslips');
        $backLabel = '← Back to My Payslips';

        return view('admin.paycheck-pdf', compact(
            'user',
            'paycheck',
            'comp',
            'calc',
            'grossPay',
            'deductions',
            'netPay',
            'deductionRate',
            'backUrl',
            'backLabel'
        ));
    }

    private function getEffectiveCompensation(int $employeeID, string $periodEndDateTime, ?object $role): array
    {
        $db = Employee::query()->getConnection();

        // 1. Most recent salary change on or before the end of the pay period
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

        // 2. Earliest change after the pay period (use oldSalary active during this period)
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
            'rate' => (float) ($role->salary ?? 0),
            'type' => !empty($role?->isSalary) ? 'salary' : 'hourly',
        ];
    }

    private function calculateEmployeePay(
        array $comp,
        float $regularHours,
        float $overtimeHours,
        float $overtimeMultiplier,
        ?int $regHoursPerWeek,
        float $deductionMultiplier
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
        $deductions = round($grossPay * $deductionMultiplier, 2);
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

    private function formatLeaveRequest(object $leave): array
    {
        $start = Carbon::parse($leave->leaveDate)->startOfDay();
        $return = Carbon::parse($leave->returnDate)->startOfDay();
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

        $badgeClass = match ($leave->status) {
            'Approved' => 'badge-success',
            'Denied' => 'badge-denied',
            default => 'badge-pending',
        };

        return [
            'id' => $leave->requestID,
            'reason' => $leave->reason,
            'status' => $leave->status,
            'badge_class' => $badgeClass,
            'date_range' => $dateRange,
            'leave_label' => $start->format('M j, Y'),
            'return_label' => $return->format('M j, Y'),
            'days' => $days,
            'is_active' => $start->lte(today()) && ($return->gt(today()) || $start->isSameDay($return)),
        ];
    }
    public function leave(){
        if (!$user = $this->getEmployeeUser()) {
            return redirect('/login');
        }

        $today = today()->toDateString();

        $upcomingRequests = LeaveRequest::where('employeeID', $user->employeeID)
            ->whereDate('returnDate', '>=', $today)
            ->orderBy('leaveDate')
            ->orderBy('requestID')
            ->get()
            ->map(fn ($leave) => $this->formatLeaveRequest($leave));

        $pastRequests = LeaveRequest::where('employeeID', $user->employeeID)
            ->whereDate('returnDate', '<', $today)
            ->orderByDesc('leaveDate')
            ->orderByDesc('requestID')
            ->get()
            ->map(fn ($leave) => $this->formatLeaveRequest($leave));

        $counts = [
            'upcoming' => $upcomingRequests->count(),
            'pending' => $upcomingRequests->where('status', 'Pending')->count(),
            'approved' => $upcomingRequests->where('status', 'Approved')->count(),
        ];

        return view('employee.leave', compact(
            'user',
            'upcomingRequests',
            'pastRequests',
            'counts'
        ));
    }

    public function storeLeave(Request $request)
    {
        if (!$user = $this->getEmployeeUser()) {
            return redirect('/login');
        }

        $validated = $request->validate([
            'leaveDate' => ['required', 'date', 'after_or_equal:today'],
            'returnDate' => ['required', 'date', 'after_or_equal:leaveDate'],
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'leaveDate.after_or_equal' => 'Leave start date must be today or later.',
            'returnDate.after_or_equal' => 'Return date must be on or after the leave start date.',
        ]);

        // Match AdminController::onLeave() convention: leave covers [leaveDate, returnDate)
        $newStart = Carbon::parse($validated['leaveDate'])->startOfDay();
        $newReturn = Carbon::parse($validated['returnDate'])->startOfDay();
        $newLastDayOff = $newReturn->gt($newStart)
            ? $newReturn->copy()->subDay()
            : $newStart->copy();

        $hasOverlap = LeaveRequest::where('employeeID', $user->employeeID)
            ->whereIn('status', ['Pending', 'Approved'])
            ->whereDate('returnDate', '>=', $newStart->toDateString())
            ->get()
            ->contains(function ($existing) use ($newStart, $newLastDayOff) {
                $existingStart = Carbon::parse($existing->leaveDate)->startOfDay();
                $existingReturn = Carbon::parse($existing->returnDate)->startOfDay();
                $existingLastDayOff = $existingReturn->gt($existingStart)
                    ? $existingReturn->copy()->subDay()
                    : $existingStart->copy();

                return $newStart->lte($existingLastDayOff)
                    && $newLastDayOff->gte($existingStart);
            });

        if ($hasOverlap) {
            return redirect()
                ->route('employee.leave')
                ->withErrors([
                    'leaveDate' => 'You already have a pending or approved leave request covering those dates.',
                ])
                ->withInput();
        }

        // Using insert() avoids $fillable and missing created_at/updated_at column issues
        LeaveRequest::insert([
            'employeeID' => $user->employeeID,
            'reason' => trim($validated['reason']),
            'status' => 'Pending',
            'leaveDate' => $validated['leaveDate'],
            'returnDate' => $validated['returnDate'],
        ]);

        return redirect()
            ->route('employee.leave')
            ->with('status', 'Leave request submitted and marked as Pending.');
    }

    

    public function salaryChanges(){
        if (!$user = $this->getEmployeeUser()) {
            return redirect('/login');
        }

        $role = Role::where('roleID', $user->roleID)->first();
        $department = $user->departmentID
            ? Department::where('departmentID', $user->departmentID)->first()
            : null;

        $weeklyHours = max(1.0, (float) ($role->regHoursPerWeek ?? 40));
        $overtimeMultiplier = (float) ($role->overtimeRate ?? 1.50);

        $db = Employee::query()->getConnection();
        $now = now();

        $allChangesAsc = $db->table('salary_changes')
            ->where('employeeID', $user->employeeID)
            ->orderBy('updateTime')
            ->orderBy('salaryUpdateID')
            ->get();

        // Split effective vs. future-scheduled changes to match AdminController::getEffectiveCompensation()
        $effectiveChangesAsc = $allChangesAsc
            ->filter(fn ($change) => Carbon::parse($change->updateTime)->lte($now))
            ->values();

        if ($effectiveChangesAsc->isNotEmpty()) {
            $latestEffective = $effectiveChangesAsc->last();
            $currentRate = (float) $latestEffective->newSalary;
            $currentType = $latestEffective->newSalaryType;
            $effectiveSince = Carbon::parse($latestEffective->updateTime)->format('M j, Y');
        } elseif ($allChangesAsc->isNotEmpty()) {
            // Only future-dated changes exist; current rate is the earliest row's oldSalary
            $earliestFuture = $allChangesAsc->first();
            $currentRate = (float) $earliestFuture->oldSalary;
            $currentType = $earliestFuture->oldSalaryType;
            $effectiveSince = $user->created_at
                ? Carbon::parse($user->created_at)->format('M j, Y')
                : 'Initial rate';
        } else {
            $currentRate = (float) ($role->salary ?? 0);
            $currentType = !empty($role?->isSalary) ? 'salary' : 'hourly';
            $effectiveSince = $user->created_at
                ? Carbon::parse($user->created_at)->format('M j, Y')
                : 'Initial rate';
        }

        $formatRate = function (float $amount, string $type): string {
            return $type === 'hourly'
                ? '$' . number_format($amount, 2) . '/hr'
                : '$' . number_format($amount, 2) . '/yr';
        };

        $toAnnual = function (float $amount, string $type) use ($weeklyHours): float {
            return $type === 'hourly' ? $amount * $weeklyHours * 52 : $amount;
        };

        // Secondary note under the top current-salary stat
        if ($currentType === 'salary') {
            $currentSubnote = '$' . number_format($currentRate / 12, 2) . '/mo gross · '
                . ($role->title ?? 'Employee');
        } else {
            $otHourly = round($currentRate * $overtimeMultiplier, 2);
            $currentSubnote = 'OT $' . number_format($otHourly, 2) . '/hr ('
                . rtrim(rtrim(number_format($overtimeMultiplier, 2), '0'), '.')
                . '×) · ' . ($role->title ?? 'Employee');
        }

        // Build chronological points for the SVG chart (effective history up to now)
        $startCarbon = $user->created_at ? Carbon::parse($user->created_at) : null;
        $rawPoints = [];

        if ($effectiveChangesAsc->isNotEmpty()) {
            $first = $effectiveChangesAsc->first();
            $rawPoints[] = [
                'label' => $startCarbon ? $startCarbon->format('M Y') : 'Start',
                'date' => $startCarbon ? $startCarbon->format('M j, Y') : 'Initial rate',
                'rate' => (float) $first->oldSalary,
                'type' => $first->oldSalaryType,
            ];

            foreach ($effectiveChangesAsc as $change) {
                $dt = Carbon::parse($change->updateTime);
                $rawPoints[] = [
                    'label' => $dt->format('M j, Y'),
                    'date' => $dt->format('M j, Y'),
                    'rate' => (float) $change->newSalary,
                    'type' => $change->newSalaryType,
                ];
            }
        } else {
            $rawPoints[] = [
                'label' => $startCarbon ? $startCarbon->format('M Y') : 'Start',
                'date' => $startCarbon ? $startCarbon->format('M j, Y') : 'Initial rate',
                'rate' => $currentRate,
                'type' => $currentType,
            ];
            $rawPoints[] = [
                'label' => 'Current',
                'date' => $now->format('M j, Y'),
                'rate' => $currentRate,
                'type' => $currentType,
            ];
        }

        // Normalize to annualized figures only if the employee switched between hourly & salary
        $types = array_unique(array_column($rawPoints, 'type'));
        $isMixedTypes = count($types) > 1;

        $plotValues = array_map(
            fn (array $p) => $isMixedTypes ? $toAnnual($p['rate'], $p['type']) : $p['rate'],
            $rawPoints
        );

        $minPlot = min($plotValues);
        $maxPlot = max($plotValues);
        $pointCount = count($rawPoints);

        $salaryTrend = collect($rawPoints)->values()->map(function (array $point, int $i) use (
            $pointCount,
            $plotValues,
            $minPlot,
            $maxPlot,
            $formatRate
        ) {
            $plotVal = $plotValues[$i];
            $x = round((600 / $pointCount) * ($i + 0.5), 1);

            // Keep dots inside y = [40, 145] within the [20, 170] gridlines
            if ($maxPlot > $minPlot) {
                $ratio = ($plotVal - $minPlot) / ($maxPlot - $minPlot);
                $y = round(145 - ($ratio * 105), 1);
            } else {
                $y = 95.0;
            }

            return [
                'label' => $point['label'],
                'date' => $point['date'],
                'rate' => $point['rate'],
                'type' => $point['type'],
                'formatted' => $formatRate($point['rate'], $point['type']),
                'x' => $x,
                'y' => $y,
            ];
        });

        $salaryLinePath = $salaryTrend
            ->map(fn ($point, $i) => ($i === 0 ? 'M' : 'L') . "{$point['x']} {$point['y']}")
            ->implode(' ');

        $firstX = $salaryTrend->first()['x'];
        $lastX = $salaryTrend->last()['x'];
        $salaryAreaPath = "{$salaryLinePath} L{$lastX} 170 L{$firstX} 170 Z";

        // Build newest-first rows for the updates table
        $salaryHistory = $allChangesAsc->reverse()->values()->map(function ($change) use (
            $formatRate,
            $toAnnual,
            $now
        ) {
            $oldRate = (float) $change->oldSalary;
            $newRate = (float) $change->newSalary;
            $sameType = $change->oldSalaryType === $change->newSalaryType;
            $dt = Carbon::parse($change->updateTime);

            if ($sameType) {
                $diff = round($newRate - $oldRate, 2);
                $percent = $oldRate > 0 ? round(($diff / $oldRate) * 100, 1) : null;
                $sign = $diff >= 0 ? '+' : '−';
                $diffFormatted = $sign . '$' . number_format(abs($diff), 2)
                    . ($change->newSalaryType === 'hourly' ? '/hr' : '/yr');
            } else {
                $oldAnnual = $toAnnual($oldRate, $change->oldSalaryType);
                $newAnnual = $toAnnual($newRate, $change->newSalaryType);
                $diff = round($newAnnual - $oldAnnual, 2);
                $percent = $oldAnnual > 0 ? round(($diff / $oldAnnual) * 100, 1) : null;
                $diffFormatted = ucfirst($change->oldSalaryType) . ' → ' . ucfirst($change->newSalaryType);
            }

            return [
                'id' => $change->salaryUpdateID,
                'date' => $dt->format('M j, Y'),
                'time' => $dt->format('g:i A'),
                'is_scheduled' => $dt->gt($now),
                'old_formatted' => $formatRate($oldRate, $change->oldSalaryType),
                'new_formatted' => $formatRate($newRate, $change->newSalaryType),
                'old_type' => $change->oldSalaryType,
                'new_type' => $change->newSalaryType,
                'diff' => $diff,
                'diff_formatted' => $diffFormatted,
                'percent' => $percent,
                'same_type' => $sameType,
            ];
        });

        $latestEffectiveChange = $salaryHistory->firstWhere('is_scheduled', false);

        return view('employee.salary-changes', [
            'user' => $user,
            'roleTitle' => $role->title ?? 'Employee',
            'departmentName' => $department->departmentName ?? null,
            'currentRateFormatted' => $formatRate($currentRate, $currentType),
            'currentType' => $currentType,
            'currentSubnote' => $currentSubnote,
            'effectiveSince' => $effectiveSince,
            'latestChange' => $latestEffectiveChange,
            'totalChanges' => $salaryHistory->count(),
            'isMixedTypes' => $isMixedTypes,
            'salaryTrend' => $salaryTrend,
            'salaryLinePath' => $salaryLinePath,
            'salaryAreaPath' => $salaryAreaPath,
            'salaryHistory' => $salaryHistory,
        ]);
    
    }
}