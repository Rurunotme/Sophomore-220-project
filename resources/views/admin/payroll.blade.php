
@extends('layouts.admin')

@php
    $processUrl = $processUrl ?? null;
    $exportUrl = $exportUrl ?? null;
    $reviewUrl = $reviewUrl ?? null;
@endphp

@section('title', 'Payroll')
@section('description', 'Confident calculations. On-time payments.')

@push('styles')
<style>
    /* Modifiers extending admin layout classes */
    .actions form { margin: 0; }
    .period-select { min-width: 172px; font-weight: 500; }

    .button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 500;
    }
    .button:hover { background: var(--background); }
    .button-primary:hover { background: #5343e0; }
    .button:disabled { cursor: not-allowed; opacity: 0.65; }

    .stats-grid .card {
        container-type: inline-size;
        overflow: hidden;
    }

    .stat-value {
        font-size: clamp(16px, 12.5cqi, 29px);
        line-height: 1.2;
        font-variant-numeric: tabular-nums;
        overflow-wrap: anywhere;
    }

    .card-highlight {
        border-color: var(--primary-light);
        background: var(--primary-light);
    }
    .card-highlight p,
    .card-highlight .stat-value { color: var(--primary); }

    .card-flush { padding: 0; overflow: hidden; }
    .card + .card { margin-top: 24px; }

    .panel-header {
        align-items: center;
        margin-bottom: 0;
        padding: 16px 20px;
    }

    .panel-heading {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px 32px;
    }
    .panel-heading h2 { margin: 0; }

    .badge-primary {
        background: var(--primary-light);
        color: var(--primary);
    }
    .badge-success {
        background: #e7f5ee;
        color: var(--success);
    }

    /* Calculation Formula Bar */
    .calculation-bar {
        display: flex;
        align-items: center;
        gap: 28px;
        min-height: 52px;
        margin-bottom: 24px;
        padding: 16px 18px;
        border-radius: var(--radius);
        background: #f0f3f9;
        font-size: 12px;
    }
    .calculation-title {
        flex-shrink: 0;
        min-width: 164px;
        font-weight: 600;
    }
    .calculation-formula { margin: 0; line-height: 20px; }
    .calculation-meta {
        margin-left: auto;
        color: var(--muted);
        font-size: 11px;
        white-space: nowrap;
    }

    /* Payroll-specific table spacing & columns */
    .card-flush table { table-layout: fixed; }
    .payroll-table { min-width: 900px; }
    .history-table { min-width: 700px; }

    .card-flush th,
    .card-flush td { padding: 12px 20px; }
    .card-flush td {
        color: var(--muted);
        font-variant-numeric: tabular-nums;
    }

    .payroll-table .profile {
        display: flex;
        min-width: 0;
    }
    .payroll-table .profile > div {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .employee-name,
    .net-pay {
        color: var(--text);
        font-weight: 500;
    }

    .unavailable {
        color: var(--muted);
        font-size: 11px;
    }

    .panel-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 16px 20px;
        border-top: 1px solid var(--border);
        color: var(--muted);
        font-size: 11px;
    }
    .panel-footer p { font-size: 11px; }

    .sr-only {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
        border: 0;
    }

    @media (max-width: 1180px) {
        .calculation-bar { flex-wrap: wrap; gap: 8px 20px; }
        .calculation-title { min-width: auto; }
        .calculation-meta { margin-left: 0; }
    }

    @media (max-width: 720px) {
        .calculation-bar,
        .panel-header,
        .panel-footer {
            align-items: flex-start;
            flex-direction: column;
        }
        .panel-heading { gap: 12px; }
        .calculation-meta { white-space: normal; }
    }

    @media (max-width: 480px) {
        .stats-grid {
            grid-template-columns: minmax(0, 1fr);
        }
    }
</style>
@endpush

@section('actions')
    <form method="GET" action="{{ url()->current() }}">
        <label class="sr-only" for="payroll-period">Payroll period</label>
        <select
            id="payroll-period"
            name="period"
            class="select period-select"
            onchange="this.form.submit()"
        >
            @foreach($availablePeriods ?? [['value' => $period, 'label' => $periodLabel]] as $option)
                <option value="{{ $option['value'] }}" @selected($option['value'] === $period)>
                    {{ $option['label'] }}
                </option>
            @endforeach
        </select>
    </form>

    <form method="POST" action="{{ $processUrl ?? '#' }}">
        @csrf
        <input type="hidden" name="period" value="{{ $period }}">
        <button
            type="submit"
            class="button button-primary"
            @disabled(!$processUrl)
        >
            Process payroll
        </button>
    </form>
@endsection

@section('content')
    <section class="stats-grid" aria-label="Payroll summary">
        <article class="card">
            <p>Base salaries</p>
            <strong class="stat-value">
                ${{ number_format($summary['base_salaries'], 2) }}
            </strong>
        </article>

        <article class="card">
            <p>Overtime pay</p>
            <strong class="stat-value">
                +&nbsp;${{ number_format($summary['overtime'], 2) }}
            </strong>
        </article>

        <article class="card">
            <p>Deductions ({{ $deductionRate ?? 7 }}%)</p>
            <strong class="stat-value">
                −&nbsp;${{ number_format($summary['deductions'], 2) }}
            </strong>
        </article>

        <article class="card card-highlight">
            <p>Net payroll</p>
            <strong class="stat-value">
                ${{ number_format($summary['net_payroll'], 2) }}
            </strong>
        </article>
    </section>

    <aside class="calculation-bar" aria-label="Payroll calculation">
        <strong class="calculation-title">Automatic calculation</strong>

        <p class="calculation-formula">
            Base salary + overtime pay − {{ $deductionRate ?? 7 }}% deductions = net pay
        </p>

        <span class="calculation-meta">
            USD · {{ number_format($employeeCount) }} employees
        </span>
    </aside>

    <section class="card card-flush" aria-labelledby="payroll-heading">
        <header class="card-heading panel-header">
            <div class="panel-heading">
                <h2 id="payroll-heading">{{ $payrollTitle }}</h2>
                @if($isProcessed ?? false)
                    <span class="badge badge-success">Processed</span>
                @elseif(collect($employees)->contains('status', 'Paid'))
                    <span class="badge">Partially processed</span>
                @elseif(count($employees) > 0)
                    <span class="badge badge-primary">Ready for review</span>
                @else
                    <span class="badge">No entries</span>
                @endif
            </div>

            @if($exportUrl)
                <a href="{{ $exportUrl }}" class="button">Export register</a>
            @endif
        </header>

        <div
            class="table-scroll"
            role="region"
            aria-labelledby="payroll-heading"
            tabindex="0"
        >
            <table class="payroll-table">
                <caption class="sr-only">
                    Employee payroll for {{ $periodLabel }}
                </caption>

                <colgroup>
                    <col style="width: 21.8%">
                    <col style="width: 13.3%">
                    <col style="width: 11.8%">
                    <col style="width: 12.2%">
                    <col style="width: 10.9%">
                    <col style="width: 12.5%">
                    <col style="width: 17.5%">
                </colgroup>

                <thead>
                <tr>
                    <th scope="col">Employee</th>
                    <th scope="col">Base salary</th>
                    <th scope="col">Overtime</th>
                    <th scope="col">Deductions</th>
                    <th scope="col">Net pay</th>
                    <th scope="col">Status</th>
                    <th scope="col">Payslip</th>
                </tr>
                </thead>

                <tbody>
                @forelse($employees as $employee)
                    <tr>
                        <td class="employee-name">
                            <div class="profile">
                                @if(!empty($employee['employee_id']))
                                    <img
                                        class="avatar"
                                        src="{{ route('employee.picture', $employee['employee_id']) }}"
                                        alt=""
                                        onerror="this.hidden = true; this.nextElementSibling.hidden = false;"
                                    >
                                    <span class="avatar" aria-hidden="true" hidden>
                                        {{ strtoupper(substr($employee['name'], 0, 1)) }}
                                    </span>
                                @else
                                    <span class="avatar" aria-hidden="true">
                                        {{ strtoupper(substr($employee['name'], 0, 1)) }}
                                    </span>
                                @endif

                                <div>
                                    {{ $employee['name'] }}
                                    @if(!($employee['is_active'] ?? true))
                                        <small>Inactive since {{ $employee['inactive_on'] }}</small>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>
                            ${{ number_format($employee['base_salary'], 2) }}
                            @if(($employee['pay_type'] ?? 'hourly') === 'hourly')
                                <small>
                                    {{ number_format($employee['total_hours'] ?? 0, 2) }}h total
                                    ({{ number_format($employee['regular_hours'] ?? 0, 2) }}h reg ×
                                    ${{ number_format($employee['hourly_rate'] ?? 0, 2) }}/hr)
                                </small>
                            @else
                                <small>Salaried (1/12 annual)</small>
                            @endif
                        </td>
                        <td>
                            @if(($employee['pay_type'] ?? 'hourly') === 'salary')
                                —
                            @else
                                {{ number_format($employee['overtime_hours'], 2) }}h ×
                                ${{ number_format($employee['overtime_hourly_rate'] ?? $employee['hourly_rate'], 2) }}
                            @endif
                        </td>
                        <td>${{ number_format($employee['deductions'], 2) }}</td>
                        <td class="net-pay">${{ number_format($employee['net_pay'], 2) }}</td>
                        <td>
                            <span class="badge {{ ($employee['status'] ?? 'Ready') === 'Paid' ? 'badge-success' : 'badge-primary' }}">
                                {{ $employee['status'] ?? 'Ready' }}
                            </span>
                        </td>
                        <td>
                            @if($employee['payslip_url'])
                                <a
                                    class="text-link"
                                    href="{{ $employee['payslip_url'] }}"
                                    target="_blank"
                                    rel="noopener"
                                    aria-label="View payslip for {{ $employee['name'] }}"
                                >
                                    View PDF <span aria-hidden="true">→</span>
                                </a>
                            @else
                                <span class="unavailable">Process to generate PDF</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty-state">
                            No payroll entries for this period.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <footer class="panel-footer">
            <p>
                Showing {{ count($employees) ? '1–'.count($employees) : '0' }}
                of {{ number_format($employeeCount) }} employees
            </p>

        </footer>
    </section>

    <section class="card card-flush" aria-labelledby="history-heading">
        <header class="card-heading panel-header">
            <h2 id="history-heading">Payment history</h2>
        </header>

        <div
            class="table-scroll"
            role="region"
            aria-labelledby="history-heading"
            tabindex="0"
        >
            <table class="history-table">
                <caption class="sr-only">Previous payroll payments</caption>

                <colgroup>
                    <col style="width: 21.6%">
                    <col style="width: 19.5%">
                    <col style="width: 19.6%">
                    <col style="width: 24%">
                    <col style="width: 15.3%">
                </colgroup>

                <thead>
                <tr>
                    <th scope="col">Month</th>
                    <th scope="col">Employees</th>
                    <th scope="col">Net payroll</th>
                    <th scope="col">Processed on</th>
                    <th scope="col">Status</th>
                </tr>
                </thead>

                <tbody>
                @forelse($paymentHistory as $payment)
                    <tr>
                        <td>{{ $payment['month'] }}</td>
                        <td>{{ number_format($payment['employees']) }}</td>
                        <td class="net-pay">${{ number_format($payment['net_payroll'], 2) }}</td>
                        <td>{{ $payment['processed_on'] }}</td>
                        <td><span class="badge badge-success">Processed</span></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="empty-state">
                            No previous payments.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
