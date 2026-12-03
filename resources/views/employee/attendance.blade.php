@extends('layouts.employee')

@section('title', 'My attendance')
@section('description', 'Clock in and out, then review your attendance history.')
@section('date-label', now()->format('F j, Y'))

@push('styles')
  <style>
    .notice { margin-bottom: 18px; padding: 12px 14px; border-radius: 6px; font-size: 12px; }
    .notice-success { color: var(--success); background: var(--success-soft); }
    .notice-error { color: #b42332; background: #fff1f2; }
    .attendance-controls { display: flex; align-items: center; justify-content: space-between; gap: 20px; flex-wrap: wrap; }
    .attendance-status { display: flex; align-items: center; gap: 12px; }
    .status-dot { width: 10px; height: 10px; border-radius: 50%; background: #9aa3b2; }
    .status-dot-active { background: var(--success); }
    .attendance-controls h2 { margin: 0 0 4px; }
    .history-table { margin-top: 18px; }
    .history-table td { white-space: nowrap; }
    @media (max-width: 600px) {
      .attendance-controls { align-items: flex-start; }
    }
  </style>
@endpush

@section('content')
  @if (session('status'))
    <div class="notice notice-success" role="status">{{ session('status') }}</div>
  @endif
  @if (session('error'))
    <div class="notice notice-error" role="alert">{{ session('error') }}</div>
  @endif

  <section class="card" aria-labelledby="clock-status-title">
    <div class="attendance-controls">
      <div class="attendance-status">
        <span class="status-dot {{ $activePunch ? 'status-dot-active' : '' }}" aria-hidden="true"></span>
        <div>
          <h2 id="clock-status-title">{{ $activePunch ? 'You are clocked in' : 'You are clocked out' }}</h2>
          @if ($activePunch)
            <p>Clocked in at {{ $activePunch->punchIn->format('g:i A') }} today · Current shift {{ $activePunch->duration }}</p>
          @else
            <p>You do not have an active shift.</p>
          @endif
        </div>
      </div>

      @if ($activePunch)
        <form method="POST" action="{{ route('employee.attendance.clock-out') }}">
          @csrf
          <button class="button" type="submit">Clock out</button>
        </form>
      @else
        <form method="POST" action="{{ route('employee.attendance.clock-in') }}">
          @csrf
          <button class="button button-primary" type="submit">Clock in</button>
        </form>
      @endif
    </div>
  </section>

  <section class="card" style="margin-top: 24px;">
    <div class="card-heading">
      <div>
        <h2>Attendance history</h2>
        <p>Your most recent clock-in and clock-out records.</p>
      </div>
    </div>

    <div class="table-scroll">
      <table class="history-table" aria-label="Attendance history">
        <thead>
          <tr>
            <th scope="col">Date</th>
            <th scope="col">Clock in</th>
            <th scope="col">Clock out</th>
            <th scope="col">Duration</th>
            <th scope="col">Status</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($attendanceRecords as $record)
            <tr>
              <td>{{ $record->punchIn->format('M j, Y') }}</td>
              <td>{{ $record->punchIn->format('g:i A') }}</td>
              <td>{{ $record->punchout?->format('g:i A') ?? 'Not clocked out' }}</td>
              <td>{{ $record->duration }}</td>
              <td>
                <span class="badge {{ $record->punchout ? 'badge-success' : 'badge-pending' }}">
                  {{ $record->punchout ? 'Complete' : 'In progress' }}
                </span>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5">No attendance records yet. Clock in to start your first shift.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if ($attendanceRecords->hasPages())
      <div class="card-footer">{{ $attendanceRecords->links() }}</div>
    @endif
  </section>
@endsection
