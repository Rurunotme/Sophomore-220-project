@extends('layouts.employee')

@section('title', 'My attendance')
@section('description', 'Keep track of your time and attendance.')
@section('date-label', now()->format('F j, Y'))

@section('content')
  @include('employee.partials.attendance-controls')

  <div class="stats-grid">
    <article class="card">
      <p>Today's status</p>
      <strong class="stat-value">{{ $activePunch ? 'Clocked in' : 'Clocked out' }}</strong>
      @if ($activePunch)
        <p>Since {{ $activePunch->punchIn->format('g:i A') }} · Current shift {{ $activePunch->duration }}</p>
      @else
        <p>Scheduled shift: {{ $scheduledShiftLabel }}</p>
      @endif
    </article>

    <article class="card">
      <p>Last completed workday</p>
      <strong class="stat-value">{{ $lastCompletedPunch?->duration ?? '—' }}</strong>
      <p>{{ $lastCompletedPunch?->punchIn?->format('F j, Y') ?? 'No completed workday yet' }}</p>
    </article>

    <article class="card">
      <p>Attendance period</p>
      <strong class="stat-value">{{ now()->format('F') }}</strong>
      <p>{{ now()->format('Y') }}</p>
    </article>
  </div>

  <section class="card">
    <h2>Attendance history</h2>
    <p>Your recorded clock-in and clock-out times.</p>

    <div class="table-scroll">
      <table aria-label="Attendance history">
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
              <td>{{ $record->punchout?->format('g:i A') ?? 'In progress' }}</td>
              <td>{{ $record->duration }}</td>
              <td>{{ $record->punchout ? 'Complete' : 'Clocked in' }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="5">No attendance records yet.</td>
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
