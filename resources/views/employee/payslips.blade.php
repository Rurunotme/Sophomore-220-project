<head>
  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
</head>

@extends('layouts.employee')

@section('title', 'My payslips')
@section('description', 'Your pay history, earnings breakdowns, and printable statements.')

@push('styles')
<style>
  .payslips-stack {
    display: flex;
    flex-direction: column;
    gap: 24px;
  }

  .stat-value {
    font-variant-numeric: tabular-nums;
  }

  .stat-note {
    display: inline-block;
    margin-top: 6px;
    font-size: 12px;
    color: var(--muted, #647084);
  }

  .card-highlight {
    border-color: var(--primary-light, #efecff);
    background: var(--primary-light, #efecff);
  }

  .card-highlight p,
  .card-highlight .stat-value,
  .card-highlight .stat-note {
    color: var(--primary, #6554f5);
  }

  /* Calculation formula bar (mirrors admin/payroll.blade.php) */
  .calculation-bar {
    display: flex;
    align-items: center;
    gap: 28px;
    min-height: 52px;
    padding: 16px 18px;
    border-radius: var(--radius, 8px);
    background: #f0f3f9;
    font-size: 12px;
  }

  .calculation-title {
    flex-shrink: 0;
    min-width: 164px;
    font-weight: 600;
  }

  .calculation-formula {
    margin: 0;
    color: var(--muted, #647084);
    line-height: 20px;
  }

  .calculation-meta {
    margin-left: auto;
    color: var(--muted, #647084);
    font-size: 11px;
    white-space: nowrap;
  }

  /* Payslip table card */
  .card-flush {
    padding: 0;
    overflow: hidden;
  }

  .panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 16px 20px;
  }

  .panel-heading {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px 20px;
  }

  .panel-heading h2 {
    margin: 0;
  }

  .year-filter-form {
    margin: 0;
  }

  .year-select {
    min-width: 140px;
    min-height: 36px;
    padding: 8px 12px;
    border: 1px solid var(--border, #e5e9f0);
    border-radius: 6px;
    background: var(--surface, #ffffff);
    color: var(--text, #182338);
    font-size: 12px;
    font-weight: 500;
    cursor: pointer;
  }

  .table-scroll {
    overflow-x: auto;
  }

  .payslips-table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
    min-width: 820px;
  }

  .payslips-table th {
    padding: 10px 20px;
    border-top: 1px solid var(--border, #e5e9f0);
    border-bottom: 1px solid var(--border, #e5e9f0);
    color: var(--muted, #647084);
    font-size: 11px;
    font-weight: 500;
    text-transform: uppercase;
  }

  .payslips-table td {
    padding: 14px 20px;
    border-bottom: 1px solid var(--border, #e5e9f0);
    color: var(--muted, #647084);
    font-size: 13px;
    font-variant-numeric: tabular-nums;
  }

  .payslips-table tbody tr:last-child td {
    border-bottom: 0;
  }

  .payslips-table td small {
    display: block;
    margin-top: 3px;
    color: var(--muted, #647084);
    font-size: 11px;
  }

  .period-label,
  .net-pay {
    color: var(--text, #182338);
    font-weight: 600;
  }

  .badge-primary {
    background: var(--primary-light, #efecff);
    color: var(--primary, #6554f5);
  }

  .badge-success {
    background: #e7f5ee;
    color: var(--success, #187453);
  }

  .badge-negative {
    background: #fdecec;
    color: #c23934;
  }

  .text-link {
    color: var(--primary, #6554f5);
    font-size: 12px;
    font-weight: 500;
    text-decoration: none;
    white-space: nowrap;
  }

  .text-link:hover {
    text-decoration: underline;
  }

  .panel-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 14px 20px;
    border-top: 1px solid var(--border, #e5e9f0);
    color: var(--muted, #647084);
    font-size: 12px;
  }

  .panel-footer p {
    margin: 0;
    font-size: 12px;
  }

  .empty-row {
    text-align: center;
    padding: 32px 20px;
    color: var(--muted, #647084);
  }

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

  @media (max-width: 1000px) {
    .calculation-bar {
      flex-wrap: wrap;
      gap: 8px 20px;
    }
    .calculation-title {
      min-width: auto;
    }
    .calculation-meta {
      margin-left: 0;
    }
  }

  @media (max-width: 720px) {
    .calculation-bar,
    .panel-header,
    .panel-footer {
      align-items: flex-start;
      flex-direction: column;
    }
  }
</style>
@endpush

@section('content')
  @php
    $scopeLabel = $selectedYear === 'all' ? 'All time' : $selectedYear;
  @endphp

  <div class="payslips-stack">
    {{-- Summary Cards --}}
    <section class="stats-grid" aria-label="Paycheck summary">
      <article class="card">
        <p>Latest paycheck (net)</p>
        @if ($latestPaycheck)
          <strong class="stat-value">
            ${{ number_format($latestPaycheck['net_pay'], 2) }}
          </strong>
          <span class="stat-note">{{ $latestPaycheck['month_label'] }}</span>
        @else
          <strong class="stat-value">—</strong>
          <span class="stat-note">No paychecks recorded</span>
        @endif
      </article>

      <article class="card">
        <p>Gross pay ({{ $scopeLabel }})</p>
        <strong class="stat-value">
          ${{ number_format($summary['gross_pay'], 2) }}
        </strong>
        <span class="stat-note">
          Base ${{ number_format($summary['base_pay'], 2) }}
          @if ($summary['overtime'] > 0)
            · OT +${{ number_format($summary['overtime'], 2) }}
          @endif
        </span>
      </article>

      <article class="card">
        <p>Deductions ({{ $deductionRate }}%)</p>
        <strong class="stat-value">
          − ${{ number_format($summary['deductions'], 2) }}
        </strong>
        <span class="stat-note">{{ $scopeLabel }} total</span>
      </article>

      <article class="card card-highlight">
        <p>Net pay ({{ $scopeLabel }})</p>
        <strong class="stat-value">
          ${{ number_format($summary['net_pay'], 2) }}
        </strong>
        <span class="stat-note">
          {{ count($paychecks) }} {{ count($paychecks) === 1 ? 'statement' : 'statements' }}
        </span>
      </article>
    </section>

    {{-- Formula Bar --}}
    <aside class="calculation-bar" aria-label="Paycheck calculation">
      <strong class="calculation-title">Automatic calculation</strong>
      <p class="calculation-formula">
        Base pay + overtime pay − {{ $deductionRate }}% deductions = net pay
      </p>
      <span class="calculation-meta">
        USD · {{ $roleTitle }}
      </span>
    </aside>

    {{-- Paycheck History Table --}}
    <section class="card card-flush" aria-labelledby="payslips-heading">
      <header class="panel-header">
        <div class="panel-heading">
          <h2 id="payslips-heading">Payslip history</h2>
          <span class="badge badge-primary">
            {{ count($paychecks) }} {{ count($paychecks) === 1 ? 'paycheck' : 'paychecks' }}
          </span>
        </div>

        @if (!empty($availableYears))
          <form class="year-filter-form" method="GET" action="{{ route('employee.payslips') }}">
            <label class="sr-only" for="payslip-year">Filter by year</label>
            <select
              id="payslip-year"
              name="year"
              class="select year-select"
              onchange="this.form.submit()"
            >
              @foreach ($availableYears as $year)
                <option value="{{ $year }}" @selected((string) $selectedYear === (string) $year)>
                  {{ $year }}
                </option>
              @endforeach
              <option value="all" @selected($selectedYear === 'all')>
                All years
              </option>
            </select>
          </form>
        @endif
      </header>

      <div
        class="table-scroll"
        role="region"
        aria-labelledby="payslips-heading"
        tabindex="0"
      >
        <table class="payslips-table">
          <caption class="sr-only">
            Recorded paychecks for {{ $user->name }}
          </caption>

          <thead>
            <tr>
              <th scope="col">Pay period</th>
              <th scope="col">Base pay</th>
              <th scope="col">Overtime</th>
              <th scope="col">Deductions</th>
              <th scope="col">Net pay</th>
              <th scope="col">Status</th>
              <th scope="col">Statement</th>
            </tr>
          </thead>

          <tbody>
            @forelse ($paychecks as $paycheck)
              @php
                $badgeClass = match ($paycheck['status']) {
                  'Paid' => 'badge-success',
                  'Failed', 'Cancelled' => 'badge-negative',
                  default => 'badge-primary',
                };
              @endphp
              <tr>
                <td class="period-label">
                  {{ $paycheck['month_label'] }}
                  <small>{{ $paycheck['period_range'] }}</small>
                </td>

                <td>
                  ${{ number_format($paycheck['base_salary'], 2) }}
                  @if ($paycheck['pay_type'] === 'hourly')
                    <small>
                      {{ number_format($paycheck['regular_hours'], 2) }}h reg ×
                      ${{ number_format($paycheck['hourly_rate'], 2) }}/hr
                    </small>
                  @else
                    <small>Salaried (1/12 annual)</small>
                  @endif
                </td>

                <td>
                  @if ($paycheck['pay_type'] === 'salary')
                    —
                  @else
                    ${{ number_format($paycheck['overtime_pay'], 2) }}
                    <small>
                      {{ number_format($paycheck['overtime_hours'], 2) }}h ×
                      ${{ number_format($paycheck['overtime_hourly_rate'], 2) }}/hr
                    </small>
                  @endif
                </td>

                <td>−${{ number_format($paycheck['deductions'], 2) }}</td>

                <td class="net-pay">${{ number_format($paycheck['net_pay'], 2) }}</td>

                <td>
                  <span class="badge {{ $badgeClass }}">
                    {{ $paycheck['status'] }}
                  </span>
                </td>

                <td>
                  <a
                    class="text-link"
                    href="{{ $paycheck['pdf_url'] }}"
                    target="_blank"
                    rel="noopener"
                    aria-label="View payslip PDF for {{ $paycheck['month_label'] }}"
                  >
                    View PDF <span aria-hidden="true">→</span>
                  </a>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="7" class="empty-row">
                  No paychecks have been recorded for this period yet.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <footer class="panel-footer">
        <p>
          Showing {{ count($paychecks) }} {{ count($paychecks) === 1 ? 'statement' : 'statements' }}
          ({{ $scopeLabel }})
        </p>
        <span>Statements open in a print-ready PDF view</span>
      </footer>
    </section>
  </div>
@endsection