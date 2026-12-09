<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Paycheck #{{ $paycheck->paycheckID }} — {{ $paycheck->employeeName }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <style>
        body {
            font-family: Inter, system-ui, sans-serif;
            background: #f7f8fc;
            color: #202c46;
            margin: 0;
            padding: 24px;
            font-size: 13px;
        }
        .toolbar {
            max-width: 780px;
            margin: 0 auto 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn {
            padding: 8px 14px;
            border-radius: 6px;
            border: 1px solid #e9ecf3;
            background: #ffffff;
            color: #202c46;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-primary {
            background: #6554f5;
            border-color: #6554f5;
            color: #ffffff;
        }
        .sheet {
            max-width: 780px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #e9ecf3;
            border-radius: 8px;
            padding: 32px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #6554f5;
            padding-bottom: 16px;
            margin-bottom: 24px;
        }
        .header h1 {
            margin: 0;
            font-size: 20px;
            color: #6554f5;
        }
        .muted { color: #737e94; font-size: 12px; }
        .meta {
            display: flex;
            justify-content: space-between;
            gap: 24px;
            margin-bottom: 24px;
            line-height: 1.7;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 10px 12px;
            border-bottom: 1px solid #e9ecf3;
            text-align: left;
        }
        th {
            background: #f7f8fc;
            color: #737e94;
            font-size: 11px;
            text-transform: uppercase;
        }
        .right { text-align: right; font-variant-numeric: tabular-nums; }
        .total td {
            font-weight: 700;
            background: #efecff;
            color: #202c46;
            border-bottom: 0;
        }
        @media print {
            body { background: #ffffff; padding: 0; }
            .toolbar { display: none; }
            .sheet { border: 0; border-radius: 0; padding: 0; max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a
            class="btn"
            href="{{ $backUrl ?? route('admin.payroll', ['period' => date('Y-m', strtotime($paycheck->payPeriodEnd))]) }}"
        >
            {{ $backLabel ?? '← Back to Payroll' }}
        </a>
        <button class="btn btn-primary" type="button" onclick="window.print()">
            Save / Print PDF
        </button>
    </div>

    <div class="sheet">
        <div class="header">
            <div>
                <h1>employease</h1>
                <div class="muted">Earnings Statement · Paycheck #{{ $paycheck->paycheckID }}</div>
            </div>
            <div class="right muted">
                <strong>Pay Period</strong><br>
                {{ date('M j, Y', strtotime($paycheck->payPeriodStart)) }}
                – {{ date('M j, Y', strtotime($paycheck->payPeriodEnd)) }}
            </div>
        </div>

        <div class="meta">
            <div>
                <strong>{{ $paycheck->employeeName }}</strong><br>
                <span class="muted">{{ $paycheck->roleTitle }}</span><br>
                <span class="muted">{{ $paycheck->employeeEmail }}</span>
            </div>
            <div class="right">
                <strong>Pay Type:</strong> {{ ucfirst($comp['type']) }}<br>
                <strong>Status:</strong> {{ $paycheck->paymentStatus }}
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Earnings</th>
                    <th class="right">Hours</th>
                    <th class="right">Rate</th>
                    <th class="right">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Regular Pay ({{ ucfirst($comp['type']) }})</td>
                    <td class="right">
                        {{ $comp['type'] === 'salary' ? 'Monthly (1/12)' : number_format($paycheck->regularHours, 2) }}
                    </td>
                    <td class="right">
                        @if($comp['type'] === 'salary')
                            ${{ number_format($calc['annual_salary'], 2) }}/yr
                        @else
                            ${{ number_format($calc['hourly_rate'], 2) }}/hr
                        @endif
                    </td>
                    <td class="right">${{ number_format($calc['base_salary'], 2) }}</td>
                </tr>

                @if($paycheck->overtimeHours > 0)
                    <tr>
                        <td>Overtime Pay ({{ number_format($paycheck->overtimeRate, 2) }}x)</td>
                        <td class="right">{{ number_format($paycheck->overtimeHours, 2) }}</td>
                        <td class="right">${{ number_format($calc['overtime_hourly_rate'], 2) }}/hr</td>
                        <td class="right">${{ number_format($calc['overtime_pay'], 2) }}</td>
                    </tr>
                @endif

                <tr>
                    <td colspan="3"><strong>Gross Pay</strong></td>
                    <td class="right"><strong>${{ number_format($grossPay, 2) }}</strong></td>
                </tr>

                <tr>
                    <td colspan="3">Automatic Deductions ({{ $deductionRate }}%)</td>
                    <td class="right">−${{ number_format($deductions, 2) }}</td>
                </tr>

                <tr class="total">
                    <td colspan="3">Net Pay</td>
                    <td class="right">${{ number_format($netPay, 2) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</body>
</html>