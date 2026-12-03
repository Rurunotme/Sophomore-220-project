@extends('layouts.admin')

@section('title', 'Attendance')
@section('description', 'Review employee clock-in and clock-out records.')

@push('styles')
  <style>
    .attendance-filters { display: flex; align-items: end; flex-wrap: wrap; gap: 12px; }
    .attendance-filters label { display: grid; gap: 6px; color: var(--muted); font-size: 11px; }
    .attendance-filters input, .attendance-filters select {
      min-height: 36px;
      padding: 8px 10px;
      border: 1px solid var(--border);
      border-radius: 6px;
      background: white;
      color: var(--text);
      font: inherit;
    }
    .attendance-status-complete { background: #e7f5ef; color: #176b4b; }
    .attendance-status-active { background: #fff3d6; color: #855b0a; }
    @media (max-width: 600px) {
      .attendance-filters { align-items: stretch; }
      .attendance-filters label { flex: 1 1 160px; }
    }
  </style>
@endpush

@section('content')
  <div class="content-grid">
    <article class="card">
      <p>Currently clocked in on {{ \Illuminate\Support\Carbon::parse($date)->format('M j, Y') }}</p>
      <strong class="stat-value">{{ $clockedInCount }}</strong>
      <p class="stat-note">Employees with an open attendance record.</p>
    </article>

    <section class="card">
      <form class="attendance-filters" method="GET" action="{{ route('admin.attendance') }}">
        <label for="attendance-date">
          Date
          <input id="attendance-date" type="date" name="date" value="{{ $date }}">
        </label>

        <label for="attendance-status">
          Status
          <select id="attendance-status" name="status">
            <option value="all" @selected($status === 'all')>All records</option>
            <option value="clocked-in" @selected($status === 'clocked-in')>Currently clocked in</option>
            <option value="clocked-out" @selected($status === 'clocked-out')>Clocked out</option>
          </select>
        </label>

        <button class="button button-primary" type="submit">Filter</button>
      </form>
    </section>
  </div>

  <section class="card" style="margin-top: 24px;">
    <div class="card-heading">
      <div>
        <h2>Attendance records</h2>
        <p>{{ $records->total() }} record(s) for {{ \Illuminate\Support\Carbon::parse($date)->format('F j, Y') }}.</p>
      </div>
    </div>

    <div class="table-scroll">
      <table aria-label="Employee attendance records">
        <thead>
          <tr>
            <th scope="col">Employee</th>
            <th scope="col">Department</th>
            <th scope="col">Clock in</th>
            <th scope="col">Clock out</th>
            <th scope="col">Duration</th>
            <th scope="col">Status</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($records as $record)
            <tr>
              <td>{{ $record->employeeName }}<small>{{ $record->employeeEmail }}</small></td>
              <td>{{ $record->departmentName ?? 'Unassigned' }}</td>
              <td>{{ $record->punchIn->format('g:i A') }}</td>
              <td>{{ $record->punchout?->format('g:i A') ?? 'Not clocked out' }}</td>
              <td>{{ $record->duration }}</td>
              <td>
                <span class="badge {{ $record->punchout ? 'attendance-status-complete' : 'attendance-status-active' }}">
                  {{ $record->punchout ? 'Complete' : 'Clocked in' }}
                </span>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6">No attendance records match these filters.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if ($records->hasPages())
      <div class="card-footer">{{ $records->links() }}</div>
    @endif
  </section>
@endsection
