@extends('layouts.admin')

@section('title', 'Leave requests')
@section('description', 'Review current time-off requests and approve or deny them.')

@push('styles')
  <style>
    .leave-alert {
      margin-bottom: 16px;
      padding: 12px 14px;
      border-radius: 8px;
      font-size: 13px;
      font-weight: 500;
    }

    .leave-alert-success {
      border: 1px solid #b7e4d3;
      background: #e7f5ef;
      color: #237d61;
    }

    .leave-alert-error {
      border: 1px solid #f5c2c7;
      background: #fff1f2;
      color: #b42332;
    }

    .leave-filters {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 10px;
      margin-bottom: 18px;
    }

    .leave-search {
      flex: 1 1 220px;
      min-width: 200px;
      padding: 9px 12px;
      border: 1px solid var(--border, #e5e9f0);
      border-radius: 6px;
      background: var(--surface, #fff);
      color: var(--text, #182338);
      font: inherit;
      font-size: 13px;
    }

    .leave-select {
      padding: 9px 12px;
      border: 1px solid var(--border, #e5e9f0);
      border-radius: 6px;
      background: var(--surface, #fff);
      color: var(--text, #182338);
      font: inherit;
      font-size: 13px;
    }

    .leave-search:focus,
    .leave-select:focus {
      outline: 2px solid var(--primary-light, #efecff);
      border-color: var(--primary, #6554f5);
    }

    .leave-clear-link {
      font-size: 13px;
      color: var(--muted, #647084);
      text-decoration: none;
      padding: 6px 8px;
    }

    .leave-clear-link:hover {
      color: var(--text, #182338);
      text-decoration: underline;
    }

    .leave-person {
      display: flex;
      align-items: center;
      gap: 10px;
      min-width: 180px;
    }

    .leave-avatar {
      flex: 0 0 34px;
      width: 34px;
      height: 34px;
      border-radius: 999px;
      background: var(--primary-light, #efecff);
      color: var(--primary, #6554f5);
      font-size: 12px;
      font-weight: 700;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
    }

    .leave-avatar img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .leave-person-name {
      display: block;
      font-weight: 600;
      color: var(--text, #182338);
    }

    .leave-person-sub {
      display: block;
      font-size: 12px;
      color: var(--muted, #647084);
    }

    .leave-date-main {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 6px;
      font-weight: 600;
      color: var(--text, #182338);
      white-space: nowrap;
    }

    .leave-date-sub {
      display: block;
      margin-top: 2px;
      font-size: 12px;
      color: var(--muted, #647084);
    }

    .leave-reason {
      max-width: 280px;
      font-size: 13px;
      line-height: 1.45;
      color: var(--text, #182338);
      overflow-wrap: anywhere;
    }

    .badge-pending {
      background: #fff6e5;
      color: #a66208;
    }

    .badge-approved {
      background: #e7f5ef;
      color: #237d61;
    }

    .badge-denied {
      background: #fff1f2;
      color: #b42332;
    }

    .badge-active {
      background: var(--primary-light, #efecff);
      color: var(--primary, #6554f5);
      font-size: 11px;
    }

    .leave-actions {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      justify-content: flex-end;
      white-space: nowrap;
    }

    .leave-actions form {
      margin: 0;
    }

    .leave-btn {
      padding: 6px 11px;
      border-radius: 6px;
      border: 1px solid transparent;
      font: inherit;
      font-size: 12px;
      font-weight: 600;
      cursor: pointer;
      transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .leave-btn-approve {
      background: #237d61;
      color: #fff;
    }

    .leave-btn-approve:hover {
      background: #1b654e;
    }

    .leave-btn-deny {
      background: #fff1f2;
      border-color: #f5c2c7;
      color: #b42332;
    }

    .leave-btn-deny:hover {
      background: #ffe2e5;
    }

    .leave-btn-subtle {
      background: var(--background, #f7f8fb);
      border-color: var(--border, #e5e9f0);
      color: var(--muted, #647084);
    }

    .leave-btn-subtle:hover {
      color: var(--text, #182338);
      border-color: #cbd5e1;
    }

    .leave-empty {
      padding: 32px 16px;
      text-align: center;
      color: var(--muted, #647084);
      font-size: 13px;
    }

    .leave-pagination {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      margin-top: 16px;
      padding-top: 14px;
      border-top: 1px solid var(--border, #e5e9f0);
      font-size: 13px;
      color: var(--muted, #647084);
    }

    .leave-pagination-links {
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .leave-page-link {
      padding: 6px 10px;
      border: 1px solid var(--border, #e5e9f0);
      border-radius: 6px;
      color: var(--text, #182338);
      text-decoration: none;
      font-size: 12px;
      font-weight: 500;
    }

    .leave-page-link-current {
      background: var(--primary, #6554f5);
      border-color: var(--primary, #6554f5);
      color: #fff;
    }

    .leave-page-link-disabled {
      opacity: 0.45;
      pointer-events: none;
    }
  </style>
@endpush

@section('content')
  @if (session('status'))
    <div class="leave-alert leave-alert-success" role="status">
      {{ session('status') }}
    </div>
  @endif

  @if ($errors->any())
    <div class="leave-alert leave-alert-error" role="alert">
      {{ $errors->first() }}
    </div>
  @endif

  <div class="stats-grid">
    <article class="card">
      <p>Pending review</p>
      <strong class="stat-value">{{ $stats['pending'] }}</strong>
      <span class="stat-note">Current &amp; upcoming</span>
    </article>
    <article class="card">
      <p>On leave today</p>
      <strong class="stat-value">{{ $stats['onLeaveToday'] }}</strong>
      <span class="stat-note">Approved active leave</span>
    </article>
    <article class="card">
      <p>Approved</p>
      <strong class="stat-value">{{ $stats['approved'] }}</strong>
      <span class="stat-note">Current &amp; upcoming</span>
    </article>
    <article class="card">
      <p>Denied</p>
      <strong class="stat-value">{{ $stats['denied'] }}</strong>
      <span class="stat-note">Current &amp; upcoming</span>
    </article>
  </div>

  <section class="card" aria-labelledby="leave-table-heading">
    <div class="card-heading">
      <div>
        <h2 id="leave-table-heading">Employee leave requests</h2>
        <p>Pending requests appear first so you can review them quickly.</p>
      </div>
    </div>

    <form class="leave-filters" method="GET" action="{{ route('admin.leave-requests') }}">
      <input
        class="leave-search"
        type="search"
        name="q"
        value="{{ $filters['q'] }}"
        placeholder="Search employee name, email, or reason..."
        aria-label="Search leave requests"
      >

      <select
        class="leave-select"
        name="timeframe"
        aria-label="Filter by timeframe"
        onchange="this.form.submit()"
      >
        <option value="current" @selected($filters['timeframe'] === 'current')>Current &amp; upcoming</option>
        <option value="past" @selected($filters['timeframe'] === 'past')>Past requests</option>
        <option value="all" @selected($filters['timeframe'] === 'all')>All time</option>
      </select>

      <select
        class="leave-select"
        name="status"
        aria-label="Filter by status"
        onchange="this.form.submit()"
      >
        <option value="">Status: All</option>
        <option value="Pending" @selected($filters['status'] === 'Pending')>Pending</option>
        <option value="Approved" @selected($filters['status'] === 'Approved')>Approved</option>
        <option value="Denied" @selected($filters['status'] === 'Denied')>Denied</option>
      </select>

      <select
        class="leave-select"
        name="department"
        aria-label="Filter by department"
        onchange="this.form.submit()"
      >
        <option value="">Department: All</option>
        @foreach ($departments as $department)
          <option
            value="{{ $department->departmentID }}"
            @selected((string) $filters['department'] === (string) $department->departmentID)
          >
            {{ $department->departmentName }}
          </option>
        @endforeach
      </select>

      <button class="leave-btn leave-btn-subtle" type="submit">Filter</button>

      @if ($filters['q'] !== '' || $filters['department'] || $filters['status'] !== '' || $filters['timeframe'] !== 'current')
        <a class="leave-clear-link" href="{{ route('admin.leave-requests') }}">Reset</a>
      @endif
    </form>

    @if ($requests->isEmpty())
      <div class="leave-empty">
        No leave requests match the current filters.
      </div>
    @else
      <div class="table-scroll">
        <table aria-label="Employee leave requests">
          <thead>
            <tr>
              <th scope="col">Employee</th>
              <th scope="col">Dates</th>
              <th scope="col">Reason</th>
              <th scope="col">Status</th>
              <th scope="col" style="text-align: right;">Decision</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($requests as $leave)
              <tr>
                <td>
                  <div class="leave-person">
                    <span class="leave-avatar" aria-hidden="true">
                      @if ($leave['has_picture'])
                        <img src="{{ route('employee.picture', $leave['employee_id']) }}" alt="">
                      @else
                        {{ $leave['initials'] }}
                      @endif
                    </span>
                    <div>
                      <span class="leave-person-name">{{ $leave['name'] }}</span>
                      <span class="leave-person-sub">{{ $leave['role'] }} · {{ $leave['department'] }}</span>
                    </div>
                  </div>
                </td>

                <td>
                  <div class="leave-date-main">
                    <span>{{ $leave['date_range'] }}</span>
                    @if ($leave['is_active'] && $leave['status'] === 'Approved')
                      <span class="badge badge-active">On leave</span>
                    @endif
                  </div>
                  <span class="leave-date-sub">
                    {{ $leave['days'] }} {{ $leave['days'] === 1 ? 'day' : 'days' }}
                    · Returns {{ $leave['return_label'] }}
                  </span>
                </td>

                <td>
                  <div class="leave-reason">{{ $leave['reason'] }}</div>
                </td>

                <td>
                  <span class="badge {{ $leave['badge_class'] }}">
                    {{ $leave['status'] }}
                  </span>
                </td>

                <td>
                  <div class="leave-actions">
                    @if ($leave['status'] === 'Pending')
                      <form method="POST" action="{{ route('admin.leave-requests.status', $leave['id']) }}">
                        @csrf
                        <input type="hidden" name="status" value="Approved">
                        <button class="leave-btn leave-btn-approve" type="submit">Approve</button>
                      </form>

                      <form method="POST" action="{{ route('admin.leave-requests.status', $leave['id']) }}">
                        @csrf
                        <input type="hidden" name="status" value="Denied">
                        <button class="leave-btn leave-btn-deny" type="submit">Deny</button>
                      </form>
                    @elseif (!$leave['is_past'])
                      <form method="POST" action="{{ route('admin.leave-requests.status', $leave['id']) }}">
                        @csrf
                        <input
                          type="hidden"
                          name="status"
                          value="{{ $leave['status'] === 'Approved' ? 'Denied' : 'Approved' }}"
                        >
                        <button class="leave-btn leave-btn-subtle" type="submit">
                          {{ $leave['status'] === 'Approved' ? 'Revoke' : 'Approve instead' }}
                        </button>
                      </form>
                    @else
                      <span class="leave-date-sub">Completed</span>
                    @endif
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      @if ($requests->hasPages())
        <footer class="leave-pagination">
          <span>
            Showing {{ $requests->firstItem() }}–{{ $requests->lastItem() }}
            of {{ $requests->total() }} requests
          </span>

          <nav class="leave-pagination-links" aria-label="Leave request pages">
            @if ($requests->onFirstPage())
              <span class="leave-page-link leave-page-link-disabled" aria-disabled="true">&larr; Previous</span>
            @else
              <a class="leave-page-link" href="{{ $requests->previousPageUrl() }}">&larr; Previous</a>
            @endif

            @php
              $firstPage = max(1, $requests->currentPage() - 1);
              $lastPage = min($requests->lastPage(), $requests->currentPage() + 1);
            @endphp
            @for ($page = $firstPage; $page <= $lastPage; $page++)
              @if ($page === $requests->currentPage())
                <span class="leave-page-link leave-page-link-current" aria-current="page">{{ $page }}</span>
              @else
                <a class="leave-page-link" href="{{ $requests->url($page) }}">{{ $page }}</a>
              @endif
            @endfor

            @if ($requests->hasMorePages())
              <a class="leave-page-link" href="{{ $requests->nextPageUrl() }}">Next &rarr;</a>
            @else
              <span class="leave-page-link leave-page-link-disabled" aria-disabled="true">Next &rarr;</span>
            @endif
          </nav>
        </footer>
      @endif
    @endif
  </section>
@endsection