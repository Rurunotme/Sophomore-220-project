<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Role;
use Carbon\Carbon;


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

        return view('employee.workspace', compact('user'));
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

        return view('employee.leave', compact('user'));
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