@extends('layouts.employee')

@section('title', 'My workspace')
@section('heading', 'Good morning, ' . explode(' ', trim($user->name))[0])
@section('description', 'Your workday, without the busywork.')

@push('styles')
  <style>
    .clock-actions { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; }
  </style>
@endpush

@section('content')
  <div class="portal-grid">
    <div class="stack">
      <section class="card" aria-labelledby="workday-title">
        <div class="card-heading">
          <h2 class="eyebrow" id="workday-title">Today's workday</h2>
          <span class="badge badge-success">Clocked in</span>
        </div>

        <div class="clock-row">
          <div>
            <strong class="clock-value">{{ $activePunch ? 'Clocked in' : 'Clocked out' }}</strong>
            @if ($activePunch)
              <p>Since {{ $activePunch->punchIn->format('g:i A') }} · Current shift {{ $activePunch->duration }}</p>
            @else
              <p>You do not have an active shift.</p>
            @endif
          </div>
          <div class="clock-actions">
            @if ($activePunch)
              <form method="POST" action="{{ route('employee.attendance.clock-out') }}">
                @csrf
                <button class="button button-primary" type="submit">Clock out</button>
              </form>
            @else
              <form method="POST" action="{{ route('employee.attendance.clock-in') }}">
                @csrf
                <button class="button button-primary" type="submit">Clock in</button>
              </form>
            @endif
            <a class="button" href="{{ route('employee.attendance') }}">View attendance</a>
          </div>
        </div>

        <div class="card-footer">
          <p>Clock in when your shift starts and clock out when it ends.</p>
        </div>
      </section>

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
              <tr>
                <td>October 2026</td>
                <td>$5,200.00</td>
                <td><span class="badge badge-success">Paid</span></td>
              </tr>
              <tr>
                <td>September 2026</td>
                <td>$5,150.00</td>
                <td><span class="badge badge-success">Paid</span></td>
              </tr>
              <tr>
                <td>August 2026</td>
                <td>$5,125.00</td>
                <td><span class="badge badge-success">Paid</span></td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </div>

    <div class="stack">
      <section class="card" aria-labelledby="time-off-title">
        <h2 id="time-off-title">Plan your time off</h2>
        <p>Submit time off and track your request status.</p>

        <div class="balance">
          <span>Pending requests</span>
          <strong>{{ $pendingLeaveCount }}</strong>
        </div>

        <a class="button button-primary" href="{{ route('employee.leave') }}">
          Manage my leave
        </a>
      </section>

      <section class="card" aria-labelledby="leave-preview-title">
        <h2 id="leave-preview-title">My leave status</h2>

        <ul class="request-list">
          @forelse ($leaveRequests as $leaveRequest)
            <li>
              <div>
                <strong>{{ $leaveRequest->leaveType }} leave</strong>
                <p>
                  {{ $leaveRequest->leaveDate->format('M j, Y') }}
                  to
                  {{ $leaveRequest->returnDate->format('M j, Y') }}
                </p>
              </div>
              <span class="badge {{ $leaveRequest->status === 'Approved' ? 'badge-success' : ($leaveRequest->status === 'Denied' ? 'badge-denied' : 'badge-pending') }}">
                {{ $leaveRequest->status }}
              </span>
            </li>
          @empty
            <li>
              <div>
                <strong>No requests yet</strong>
                <p>Your time-off requests will appear here.</p>
              </div>
            </li>
          @endforelse
        </ul>
      </section>

      <section class="card" aria-labelledby="salary-preview-title">
        <h2 id="salary-preview-title">Salary changes</h2>
        <p>Review your compensation history and effective dates.</p>
        <div class="card-footer">
          <a class="text-link" href="{{ route('employee.salary-changes') }}">
            View salary history →
          </a>
        </div>
      </section>
    </div>
  </div>
@endsection