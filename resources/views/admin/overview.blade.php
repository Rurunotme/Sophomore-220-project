@extends('layouts.admin')

@section('title', 'Overview')
@section('description', 'A little clarity for your people operations.')

@section('actions')
  <label style='Display:none;'>
    <span class="breadcrumb">Reporting period</span>
    <select class="select" aria-label="Reporting period">
      <option>{{ now()->format('F Y') }}</option>
    </select>
  </label>
@endsection

@section('content')
  <div class="stats-grid">
    <article class="card">
      <p>Total employees</p>
      <strong class="stat-value">{{$employeeCount}}</strong>
      @if ($netEmployeeChange > 0)
        <span class="stat-note positive">↑ {{ $netEmployeeChange }} this month</span>
      @elseif ($netEmployeeChange < 0)
        <span class="stat-note negative">↓ {{ abs($netEmployeeChange) }} this month</span>
      @else
        <span class="stat-note">- 0 this month</span>
      @endif
      <p>New: {{$newEmployees}} Leaving: {{$leavingEmployees}}</p>
    </article>
    <article class="card">
      <p>Present today</p>
      <strong class="stat-value">{{ $presentToday }}</strong>
      <span class="stat-note">{{ $presentPercentage }}% of your team</span>
    </article>
    <article class="card">
      <p>Absent today</p>
      <strong class="stat-value">{{ $absentToday }}</strong>
      <span class="stat-note">{{ $employeesOnApprovedLeave }} more on approved leave</span>
    </article>
    <article class="card">
      <p>Monthly payroll</p>
      <strong class="stat-value">${{ number_format($monthlyPayroll, 0) }}</strong>
      <span class="stat-note">{{ $payrollMonth }} · {{ $payrollEmployeeCount }} employees</span>
    </article>
  </div>

  <div class="content-grid">
    <section class="card" aria-labelledby="trends-title">
      <div class="card-heading">
        <div>
          <h2 id="trends-title">Attendance trends</h2>
          <p>Daily attendance across your team</p>
        </div>
        <span class="stat-note">{{ $presentPercentage }}% today</span>
      </div>

      <svg class="chart" viewBox="0 0 600 190" preserveAspectRatio="none"
          role="img" aria-labelledby="chart-title">
        <title id="chart-title">
          Daily attendance percentage across the last seven days
        </title>
        <g stroke="#e9ecf3" stroke-width="1" vector-effect="non-scaling-stroke">
          <path d="M0 20H600M0 70H600M0 120H600M0 170H600" vector-effect="non-scaling-stroke"/>
        </g>
        <path d="{{ $attendanceAreaPath }}" fill="#efecff"/>
        <path d="{{ $attendanceLinePath }}" fill="none" stroke="#6554f5" stroke-width="3"
              stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>

        @foreach ($attendanceTrend as $point)
          <g>
            <title>{{ $point['date'] }}: {{ $point['percentage'] }}% ({{ $point['present'] }}/{{ $employeeCount }})</title>
            <line x1="{{ $point['x'] }}" y1="{{ $point['y'] }}"
                  x2="{{ $point['x'] }}" y2="{{ $point['y'] }}"
                  stroke="#6554f5" stroke-width="8" stroke-linecap="round"
                  vector-effect="non-scaling-stroke"/>
          </g>
        @endforeach
      </svg>

      <div class="chart-labels" aria-hidden="true">
        @foreach ($attendanceTrend as $point)
          <span>{{ $point['day'] }}</span>
        @endforeach
      </div>
    </section>

    <section class="card" aria-labelledby="departments-title">
      <h2 id="departments-title">Department distribution</h2>
      <p>{{$employeeCount}} employees · {{$departmentCount}} departments</p>

      @php
        $colors = ['#6554f5', '#9587ff', '#b1a7ff', '#cec7ff', '#e6e1ff'];
        $total = $departmentHeadcounts->sum('headCount');
        $segments = [];
        $current = 0;

        if ($total > 0) {
          foreach ($departmentHeadcounts as $index => $dept) {
            if ($dept->headCount <= 0) {
              continue;
            }

            $percent = ($dept->headCount / $total) * 100;
            $next = min(100, round($current + $percent, 2));
            $color = $colors[$index % count($colors)];

            $segments[] = "{$color} {$current}% {$next}%";
            $current = $next;
          }
        }

        $donutBackground = count($segments)
          ? 'conic-gradient(' . implode(', ', $segments) . ')'
          : '#e6e1ff';
      @endphp
      <div class="department-layout">
        <div class="donut" aria-hidden="true" style="background: {{ $donutBackground }};">
          <div class="donut-center">
            <strong>{{ $employeeCount }}</strong>
            <span>people</span>
          </div>
        </div>

        <dl class="legend">
          @forelse ($departmentHeadcounts as $dept)
            <div>
              <dt>{{ $dept->departmentName }}</dt>
              <dd>{{ $dept->headCount }}</dd>
            </div>
          @empty
            <div>
              <dt>No departments found</dt>
              <dd>0</dd>
            </div>
          @endforelse
        </dl>
      </div>
    </section>

    <section class="card" aria-labelledby="requests-title">
      <div class="card-heading">
        <div>
          <h2 id="requests-title">Recent leave requests</h2>
          <p>
            @if ($totalLeaveRequests === 1)
              1 request needs your attention
            @else
              {{ $totalLeaveRequests }} requests need your attention
            @endif
          </p>
        </div>
        <!-- Will need to fix this link -->
          <a class="text-link" href="{{ route('admin.leave-requests') }}">View all →</a>
      </div>

      <div class="table-scroll">
        <table aria-label="Recent leave requests">
          <thead>
            <tr>
              <th scope="col">Employee</th>
              <th scope="col">Leave type</th>
              <th scope="col">Dates</th>
              <th scope="col">Status</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($leaveRequests as $request)
              @php
                $start = \Carbon\Carbon::parse($request->leaveDate);
                $end = \Carbon\Carbon::parse($request->returnDate);
                $dateRange = $start->isSameMonth($end)
                    ? $start->format('M j') . '–' . $end->format('j')
                    : $start->format('M j') . '–' . $end->format('M j');
              @endphp
              <tr>
                <td>{{ $request->name }}<small>{{ $request->title }}</small></td>
                <td>{{ $request->reason }}</td>
                <td>{{ $dateRange }}</td>
                <td><span class="badge">{{ $request->status }}</span></td>
              </tr>
            @empty
              <tr>
                <td colspan="4">No recent leave requests.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>

    <section class="card" aria-labelledby="today-title" style="Display:none;">
      <h2 id="today-title">Today at a glance</h2>
      <p>{{ now()->format('l, F j') }}</p>

      <ul class="activity">
        <li>
          <time datetime="{{ today()->toDateString() }}">All day</time>
          <strong>Third work anniversary</strong>
          <p>Celebrate Jordan’s milestone.</p>
        </li>
        <li>
          <time datetime="{{ today()->toDateString() }}T09:00">09:00 AM</time>
          <strong>Welcome, Daniel Kim</strong>
          <p>Engineering onboarding begins.</p>
        </li>
        <li>
          <time datetime="{{ today()->toDateString() }}T15:00">03:00 PM</time>
          <strong>Payroll ready to review</strong>
          <p>Review this month’s payroll summary.</p>
        </li>
      </ul>
    </section>
  </div>
@endsection
