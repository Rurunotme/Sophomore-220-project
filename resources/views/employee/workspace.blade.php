@extends('layouts.employee')

@section('title', 'My workspace')
@section('heading', 'Good morning, ' . explode(' ', trim($user->name))[0])
@section('description', 'Your workday, without the busywork.')

@section('content')
  <div class="portal-grid">
    <div class="stack">
      <section class="card" aria-labelledby="workday-title">
        <div class="card-heading">
          <h2 class="eyebrow" id="workday-title">Today's workday</h2>
          <span class="badge {{ $activePunch ? 'badge-success' : '' }}">
            {{ $activePunch ? 'Clocked in' : 'Clocked out' }}
          </span>
        </div>

        <div class="clock-row">
          <div>
            <strong class="clock-value">{{ $activePunch ? 'Clocked in' : 'Clocked out' }}</strong>
            @if ($activePunch)
              <p>Since {{ $activePunch->punchIn->format('g:i A') }} · Current shift {{ $activePunch->duration }}</p>
            @else
              <p>Scheduled shift: {{ $scheduledShiftLabel }}</p>
            @endif
          </div>
        </div>

        @include('employee.partials.attendance-controls')

        <div class="card-footer">
          <p>Clock in before your scheduled start only after confirming the early punch.</p>
        </div>
      </section>
      
      @if (!$activePunch)
        @include('employee.partials.unscheduled-clockin-dialog')
      @endif

      <section class="card" aria-labelledby="attendance-preview-title">
        <div class="card-heading">
          <div>
            <h2 id="attendance-preview-title">My attendance</h2>
            <p>Your recent attendance records.</p>
          </div>
          <a class="text-link" href="{{ route('employee.attendance') }}">View all →</a>
        </div>

        <div class="table-scroll">
          <table aria-label="Recent attendance">
            <thead>
              <tr>
                <th scope="col">Date</th>
                <th scope="col">In</th>
                <th scope="col">Out</th>
                <th scope="col">Hours</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($recentAttendanceRecords as $record)
                <tr>
                  <td>{{ $record->punchIn->format('M j, Y') }}</td>
                  <td>{{ $record->punchIn->format('g:i A') }}</td>
                  <td>{{ $record->punchout?->format('g:i A') ?? 'In progress' }}</td>
                  <td>{{ $record->duration }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="4">No attendance records yet.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>

      <section class="card" aria-labelledby="payslips-preview-title">
        <div class="card-heading">
          <div>
            <h2 id="payslips-preview-title">My payslips</h2>
            <p>Your latest monthly payments.</p>
          </div>
          <a class="text-link" href="{{ route('employee.payslips') }}">View all →</a>
        </div>

        <div class="table-scroll">
          <table aria-label="Recent payslips">
            <thead>
              <tr>
                <th scope="col">Pay period</th>
                <th scope="col">Net pay</th>
                <th scope="col">Status</th>
              </tr>
            </thead>
            <tbody>
              <@forelse ($recentPayslips as $payslip)
                @php
                  $badgeClass = match ($payslip['status']) {
                    'Paid' => 'badge-success',
                    'Failed', 'Cancelled' => 'badge-negative',
                    default => 'badge-pending',
                  };
                @endphp
                <tr>
                  <td>{{ $payslip['month_label'] }}</td>
                  <td>${{ number_format($payslip['net_pay'], 2) }}</td>
                  <td><span class="badge {{ $badgeClass }}">{{ $payslip['status'] }}</span></td>
                </tr>
              @empty
                <tr>
                  <td colspan="3">No payslips recorded yet.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>
    </div>

    <div class="stack">
      <section class="card" aria-labelledby="time-off-title">
        <h2 id="time-off-title">Plan your time off</h2>
        <p>Check your balance and manage leave requests.</p>

        <div class="balance">
          <span>Approved leave ({{ now()->year }})</span>
          <strong>{{ $approvedDaysThisYear }} {{ $approvedDaysThisYear === 1 ? 'day' : 'days' }} used</strong>
        </div>

        <dl class="details">
          <div><dt>Upcoming requests</dt><dd>{{ $upcomingLeaveCount }}</dd></div>
          <div><dt>Pending requests</dt><dd>{{ $pendingLeaveCount }} {{ $pendingLeaveCount === 1 ? 'request' : 'requests' }}</dd></div>
        </dl>

        <a class="button button-primary" href="{{ route('employee.leave') }}">
          Manage my leave
        </a>
      </section>

      <section class="card" aria-labelledby="leave-preview-title">
        <h2 id="leave-preview-title">My leave status</h2>

       <ul class="request-list">
          @forelse ($leavePreview as $leave)
            <li>
              <div>
                <strong>{{ $leave['reason'] }}</strong>
                <p>{{ $leave['date_range'] }} · {{ $leave['days'] }} {{ $leave['days'] === 1 ? 'day' : 'days' }}</p>
              </div>
              <span class="badge {{ $leave['badge_class'] }}">{{ $leave['status'] }}</span>
            </li>
          @empty
            <li>
              <div>
                <strong>No leave requests</strong>
                <p>You have no requests on file.</p>
              </div>
            </li>
          @endforelse
        </ul>
      </section>

      <section class="card" aria-labelledby="salary-preview-title">
        <h2 id="salary-preview-title">Salary changes</h2>
<p>
          Current rate: <strong>{{ $currentRateFormatted }}</strong>
          @if ($latestSalaryDate)
            · Effective {{ $latestSalaryDate }}
          @endif
        </p>        <div class="card-footer">
          <a class="text-link" href="{{ route('employee.salary-changes') }}">
            View salary history →
          </a>
        </div>
      </section>
    </div>
  </div>
@endsection