@extends('layouts.admin')

@section('title', 'Attendance')
@section('description', 'Track attendance and working hours.')
@section('actions')
  <a class="button"
     href="{{ route('admin.attendance.export', request()->query()) }}">Export CSV</a>
@endsection

{{-- Page-specific styles. The layout already provides .card, .stats-grid, table, etc. --}}
@push('styles')
<style>
.filters {
    display: grid;
    grid-template-columns: minmax(0, 1.1fr) minmax(0, 1.55fr) minmax(0, 1fr) minmax(0, 1fr);
    margin-bottom: 28px;
    gap: 12px;
  }
  .filters > * {
    min-width: 0;
  }
  .filters .select,
  .filters .search,
  .filters .date-input {
    width: 100%;
    min-width: 0;
    min-height: 38px;
    padding: 0 12px;
    border: 1px solid var(--border);
    border-radius: 7px;
    background: #fff;
    color: var(--text);
    font-size: 12px;
    font-weight: 500;
  }
  .filters .date-range {
    display: flex;
    align-items: center;
    gap: 6px;
    min-width: 0;
    min-height: 38px;
    padding: 0 10px;
    border: 1px solid var(--border);
    border-radius: 7px;
    background: #fff;
    overflow: hidden;
  }
  .date-range input {
    flex: 1 1 0;
    min-width: 0;
    width: 100%;
    border: 0;
    background: transparent;
    color: var(--text);
    font-size: 12px;
    font-weight: 500;
  }

  /* Employee avatar + name cell */
  .employee-cell {
    display: flex;
    align-items: center;
    gap: 10px;
  }
  .employee-cell-avatar {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    flex-shrink: 0;
    border-radius: 999px;
    background: var(--primary-light, #efecff);
    color: var(--primary, #6554f5);
    font-size: 11px;
    font-weight: 600;
    overflow: hidden;
  }
  .employee-cell-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
  }

  /* Status badge colors */
  .badge-present { background: #e9f6ef; color: #187453; }
  .badge-late    { background: #fff4db; color: #936000; }
  .badge-leave   { background: #eeecff; color: #5b4fe9; }
  .badge-absent  { background: #fdecec; color: #b33939; }
  .badge { font-size: 11px; padding: 5px 10px; border-radius: 5px; font-weight: 500; }

  .thead-bg th { background: #f8f9fc; }
  .name-cell { font-weight: 500; }
  .muted-cell { color: var(--muted); }

  .pagination-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-top: 14px;
  }
  .pagination-buttons {
    display: flex;
    align-items: center;
    gap: 8px;
  }
  .page-btn {
    display: inline-flex;
    align-items: center;
    min-height: 34px;
    padding: 0 12px;
    border: 1px solid var(--border);
    border-radius: 7px;
    background: #fff;
    color: var(--text);
    font-size: 12px;
    font-weight: 500;
    text-decoration: none;
  }
  .page-btn.is-disabled {
    opacity: 0.45;
    pointer-events: none;
  }

  @media (max-width: 1180px) {
    .filters { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  }
  @media (max-width: 720px) {
    .filters { grid-template-columns: minmax(0, 1fr); }
  }

</style>
@endpush

@section('content')
  {{-- The 4 summary cards --}}
  <div class="stats-grid">
    <article class="card">
      <p>Present{{ (!$multiDay && $to->isToday()) ? ' today' : '' }}</p>      <strong class="stat-value">{{ $stats['present'] }}</strong>
      <span class="stat-note">{{ $stats['presentRate'] }}% attendance rate</span>
    </article>
    <article class="card">
      <p>Absent</p>
      <strong class="stat-value">{{ $stats['absent'] }}</strong>
    </article>
    <article class="card">
      <p>On approved leave</p>
      <strong class="stat-value">{{ $stats['onLeave'] }}</strong>
    </article>
    <article class="card">
      <p>Average workday</p>
      <strong class="stat-value">{{ $stats['average'] }}</strong>
      <span class="stat-note">Across {{ $stats['averageDays'] }} completed {{ \Illuminate\Support\Str::plural('day', $stats['averageDays']) }}</span>
    </article>
  </div>

  <section class="card" aria-labelledby="records-title">
    {{-- Filters: a GET form, so the choices show up in the URL --}}
    <form class="filters" id="filter-form" method="GET" action="{{ route('admin.attendance') }}">
      <input class="search" type="search" name="q" value="{{ $search }}"
             placeholder="Search employee…" aria-label="Search employee">

      <div class="date-range">
  <input type="date" name="from" value="{{ $from->toDateString() }}"
         max="{{ today()->toDateString() }}" aria-label="From date">
  <span class="muted-cell" aria-hidden="true">–</span>
  <input type="date" name="to" value="{{ $to->toDateString() }}"
         max="{{ today()->toDateString() }}" aria-label="To date">
</div>
      <select class="select" name="department" aria-label="Department">
        <option value="">Department: All</option>
        @foreach ($departments as $id => $deptName)
          <option value="{{ $id }}" @selected((string) $departmentID === (string) $id)>
            {{ $deptName }}
          </option>
        @endforeach
      </select>
      <select class="select" name="status" aria-label="Status">
        <option value="">Status: All</option>
        @foreach ($statuses as $status)
          <option value="{{ $status }}" @selected($statusFilter === $status)>{{ $status }}</option>
        @endforeach
      </select>
    </form>

    <h2 id="records-title">Daily records</h2>
<p>
  @if ($multiDay)
    {{ $from->format('F j, Y') }} – {{ $to->format('F j, Y') }}
  @else
    {{ $to->format('l, F j, Y') }}
  @endif
  · Times in local timezone
</p>
    <div class="table-scroll" style="margin-top: 18px;">
      <table aria-label="Attendance records">
        <thead class="thead-bg">
          <tr>
            <th scope="col">Employee</th>
            @if ($multiDay)<th scope="col">Date</th>@endif
            <th scope="col">Department</th>
            <th scope="col">Clock in</th>
            <th scope="col">Clock out</th>
            <th scope="col">Total hours</th>
            <th scope="col">Status</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($records as $row)
            @php
              // Pick the badge color based on the status
              $badge = match ($row['status']) {
                'Present'  => 'badge-present',
                'Late'     => 'badge-late',
                'On leave' => 'badge-leave',
                default    => 'badge-absent',
              };
            @endphp
            <tr>
              <td class="name-cell">
                <div class="employee-cell">
                  <span class="employee-cell-avatar" aria-hidden="true">
                    @if (!empty($row['hasPicture']))
                      <img src="{{ route('employee.picture', $row['employeeID']) }}" alt="">
                    @else
                      {{ strtoupper(substr($row['name'], 0, 1)) }}
                    @endif
                  </span>
                  <span>{{ $row['name'] }}</span>
                </div>
              </td>
              @if ($multiDay)
              <td class="muted-cell">{{ $row['date']->format('M j, Y') }}</td>
              @endif
              <td class="muted-cell">{{ $row['department'] }}</td>
              <td class="muted-cell">{{ $row['clockIn']?->format('h:i A') ?? '—' }}</td>
              <td class="muted-cell">{{ $row['clockOut']?->format('h:i A') ?? '—' }}</td>
              <td class="muted-cell">{{ $row['hours'] }}</td>
              <td><span class="badge {{ $badge }}">{{ $row['status'] }}</span></td>
            </tr>
          @empty
            <tr>
              <td colspan="{{ $multiDay ? 7 : 6 }}"  class="muted-cell" style="text-align:center; padding: 40px 10px;">
                    No attendance records match these filters.
           
             </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div style="margin-top: 24px;">
      <p>Total hours are calculated automatically after clock-out.</p>
      <div class="pagination-bar">
        <p class="muted-cell" style="margin: 0;">
          @if ($records->total() > 0)
            Showing {{ $records->firstItem() }}–{{ $records->lastItem() }} of {{ $records->total() }} {{ \Illuminate\Support\Str::plural('record', $records->total()) }}
          @else
            Showing 0 records
          @endif
        </p>

        @if ($records->hasPages())
          <div class="pagination-buttons">
            <a class="page-btn {{ $records->onFirstPage() ? 'is-disabled' : '' }}"
               href="{{ $records->previousPageUrl() ?? '#' }}"
               aria-disabled="{{ $records->onFirstPage() ? 'true' : 'false' }}">Previous</a>
            <span class="muted-cell" style="font-size: 12px;">
              Page {{ $records->currentPage() }} of {{ $records->lastPage() }}
            </span>
            <a class="page-btn {{ $records->hasMorePages() ? '' : 'is-disabled' }}"
               href="{{ $records->nextPageUrl() ?? '#' }}"
               aria-disabled="{{ $records->hasMorePages() ? 'false' : 'true' }}">Next</a>
          </div>
        @endif
      </div>
    </div>
  </section>
@endsection

@push('scripts')
<script>
  // Reload the page when the date or department changes (search submits on Enter)
  const filterForm = document.getElementById('filter-form');
  filterForm.querySelectorAll('select, input[type="date"]').forEach(el =>
    el.addEventListener('change', () => filterForm.submit())
  );
</script>
@endpush