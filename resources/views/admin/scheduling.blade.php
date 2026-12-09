@extends('layouts.admin')

@section('title', 'Scheduling')
@section('description', 'Review schedules against actual punches and manage upcoming shifts.')

@push('styles')
  <style>
    .sched-toolbar {
      display: flex;
      align-items: flex-end;
      gap: 10px;
      flex-wrap: wrap;
    }

    .sched-toolbar label {
      display: flex;
      flex-direction: column;
      gap: 4px;
      font-size: 11px;
      font-weight: 600;
      color: var(--muted, #647084);
      text-transform: uppercase;
      letter-spacing: 0.03em;
    }

    /* Employee picker card */
    .sched-picker-card {
      margin-bottom: 20px;
    }

    .sched-picker-controls {
      display: grid;
      grid-template-columns: 220px minmax(220px, 1fr) auto;
      gap: 10px;
      align-items: center;
      margin-bottom: 14px;
    }

    .sched-search-wrap {
      position: relative;
      display: flex;
      align-items: center;
    }

    .sched-search-icon {
      position: absolute;
      left: 11px;
      width: 15px;
      height: 15px;
      color: var(--muted, #647084);
      pointer-events: none;
    }

    .sched-search-input {
      width: 100%;
      height: 36px;
      padding: 0 32px 0 34px;
      border: 1px solid var(--border, #e5e9f0);
      border-radius: 6px;
      background: var(--surface, #ffffff);
      color: var(--text, #182338);
      font: inherit;
      font-size: 13px;
    }

    .sched-search-input:focus {
      outline: none;
      border-color: var(--primary, #6554f5);
      box-shadow: 0 0 0 2px rgba(101, 84, 245, 0.15);
    }

    .sched-search-clear {
      position: absolute;
      right: 8px;
      width: 20px;
      height: 20px;
      padding: 0;
      border: 0;
      border-radius: 999px;
      background: var(--background, #f7f8fb);
      color: var(--muted, #647084);
      font-size: 13px;
      line-height: 1;
      cursor: pointer;
    }

    .sched-search-clear:hover {
      color: var(--text, #182338);
    }

    .sched-picker-meta {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 12px;
      color: var(--muted, #647084);
      white-space: nowrap;
    }

    .sched-emp-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
      gap: 8px;
      max-height: 176px;
      overflow-y: auto;
      padding-right: 2px;
    }

    .sched-emp-chip {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 8px 10px;
      border: 1px solid var(--border, #e5e9f0);
      border-radius: 8px;
      background: var(--surface, #ffffff);
      color: var(--text, #182338);
      text-decoration: none;
      transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
    }

    .sched-emp-chip:hover {
      border-color: var(--primary, #6554f5);
      background: var(--background, #f7f8fb);
    }

    .sched-emp-chip.is-active {
      border-color: var(--primary, #6554f5);
      background: var(--primary-light, #efecff);
      box-shadow: 0 0 0 1px var(--primary, #6554f5);
    }

    .sched-emp-chip[hidden] {
      display: none;
    }

    .sched-emp-avatar {
      flex-shrink: 0;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 32px;
      height: 32px;
      border-radius: 999px;
      background: var(--primary-light, #efecff);
      color: var(--primary, #6554f5);
      font-size: 12px;
      font-weight: 700;
      overflow: hidden;
    }

    .sched-emp-chip.is-active .sched-emp-avatar {
      background: var(--primary, #6554f5);
      color: #ffffff;
    }

    .sched-emp-avatar img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .sched-emp-info {
      min-width: 0;
      flex: 1;
    }

    .sched-emp-name {
      display: block;
      font-size: 13px;
      font-weight: 600;
      color: var(--text, #182338);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .sched-emp-sub {
      display: block;
      font-size: 11px;
      color: var(--muted, #647084);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .sched-emp-no-matches {
      padding: 14px;
      border: 1px dashed var(--border, #e5e9f0);
      border-radius: 8px;
      text-align: center;
      font-size: 13px;
      color: var(--muted, #647084);
    }

    /* Calendar & day inspector */
    .sched-layout {
      display: grid;
      grid-template-columns: minmax(0, 1.75fr) minmax(300px, 1fr);
      gap: 20px;
      align-items: start;
    }

    .sched-cal-nav {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
    }

    .sched-cal-month {
      min-width: 136px;
      text-align: center;
      font-size: 14px;
      font-weight: 600;
      color: var(--text, #182338);
    }

    .sched-weekdays,
    .sched-grid {
      display: grid;
      grid-template-columns: repeat(7, minmax(0, 1fr));
      gap: 6px;
    }

    .sched-weekdays {
      margin-bottom: 6px;
      text-align: center;
      font-size: 11px;
      font-weight: 600;
      color: var(--muted, #647084);
      text-transform: uppercase;
      letter-spacing: 0.04em;
    }

    .sched-day-empty {
      min-height: 88px;
      border-radius: 8px;
      background: var(--background, #f7f8fb);
      opacity: 0.45;
    }

    .sched-day {
      display: flex;
      flex-direction: column;
      align-items: stretch;
      justify-content: flex-start;
      gap: 4px;
      min-height: 88px;
      padding: 6px;
      border: 1px solid var(--border, #e5e9f0);
      border-radius: 8px;
      background: var(--surface, #ffffff);
      color: var(--text, #182338);
      font: inherit;
      text-align: left;
      cursor: pointer;
      transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
    }

    .sched-day:hover {
      border-color: var(--primary, #6554f5);
      background: var(--background, #f7f8fb);
    }

    .sched-day.is-past {
      background: #fbfbfd;
    }

    .sched-day.has-shift {
      border-color: #d6d0fc;
    }

    .sched-day.has-leave {
      background: #f6fbff;
      border-color: #bae6fd;
    }

    .sched-day.is-selected {
      border-color: var(--primary, #6554f5);
      background: var(--primary-light, #efecff);
      box-shadow: 0 0 0 2px rgba(101, 84, 245, 0.18);
    }

    .sched-day-top {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 4px;
      margin-bottom: 2px;
    }

    .sched-day-num {
      font-size: 12px;
      font-weight: 600;
      color: var(--text, #182338);
    }

    .sched-day.is-today .sched-day-num {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 22px;
      height: 22px;
      border-radius: 999px;
      background: var(--text, #182338);
      color: #ffffff;
      font-size: 11px;
    }

    .sched-day-add-hint {
      font-size: 11px;
      font-weight: 700;
      color: var(--primary, #6554f5);
      opacity: 0;
      transition: opacity 0.12s ease;
    }

    .sched-day:hover .sched-day-add-hint,
    .sched-day.is-selected .sched-day-add-hint {
      opacity: 1;
    }

    .sched-pill {
      display: block;
      padding: 2px 5px;
      border-radius: 4px;
      font-size: 10px;
      font-weight: 600;
      line-height: 1.3;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .sched-pill-leave {
      background: #e0f2fe;
      color: #0369a1;
      border-left: 2px solid #0284c7;
    }

    .sched-pill-shift {
      background: #efecff;
      color: #4b39d6;
      border-left: 2px solid var(--primary, #6554f5);
    }

    .sched-pill-punch {
      background: #e7f8ef;
      color: #136c3e;
      border-left: 2px solid #16a34a;
    }

    .sched-pill-punch.is-open {
      background: #fef6e6;
      color: #9a5b00;
      border-left-color: #d97706;
    }

    .sched-pill-missed {
      background: #fdecec;
      color: #b42332;
      border-left: 2px solid #dc2626;
    }

    .sched-legend {
      display: flex;
      align-items: center;
      gap: 16px;
      flex-wrap: wrap;
      margin-top: 14px;
      font-size: 12px;
      color: var(--muted, #647084);
    }

    .sched-legend-item {
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }

    .sched-legend-swatch {
      width: 12px;
      height: 12px;
      border-radius: 3px;
    }

    .sched-inspector {
      padding: 16px;
      border: 1px solid var(--border, #e5e9f0);
      border-radius: 10px;
      background: var(--background, #f7f8fb);
    }

    .sched-inspector-head {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 8px;
      margin-bottom: 14px;
    }

    .sched-inspector-eyebrow {
      font-size: 11px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: var(--muted, #647084);
    }

    .sched-inspector-date {
      margin: 2px 0 0;
      font-size: 16px;
      font-weight: 700;
      color: var(--text, #182338);
    }

    .sched-block {
      margin-bottom: 16px;
    }

    .sched-block:last-child {
      margin-bottom: 0;
    }

    .sched-block-title {
      margin: 0 0 8px;
      font-size: 12px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.03em;
      color: var(--muted, #647084);
    }

    .sched-item-list {
      display: grid;
      gap: 8px;
      margin: 0;
      padding: 0;
      list-style: none;
    }

    .sched-item-card {
      padding: 10px 12px;
      border: 1px solid var(--border, #e5e9f0);
      border-radius: 8px;
      background: var(--surface, #ffffff);
    }

    .sched-item-card.is-leave {
      border-color: #bae6fd;
      background: #f6fbff;
    }

    .sched-item-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
    }

    .sched-item-time {
      font-size: 13px;
      font-weight: 600;
      color: var(--text, #182338);
    }

    .sched-item-sub {
      margin: 4px 0 0;
      font-size: 12px;
      color: var(--muted, #647084);
      line-height: 1.4;
      overflow-wrap: anywhere;
    }

    .badge-leave {
      background: #e0f2fe;
      color: #0369a1;
    }

    .sched-item-actions {
      display: flex;
      align-items: center;
      gap: 6px;
      margin-top: 8px;
      padding-top: 8px;
      border-top: 1px solid var(--border, #e5e9f0);
    }

    .sched-mini-btn {
      padding: 4px 9px;
      border: 1px solid var(--border, #e5e9f0);
      border-radius: 6px;
      background: var(--surface, #ffffff);
      color: var(--text, #182338);
      font: inherit;
      font-size: 12px;
      font-weight: 500;
      cursor: pointer;
    }

    .sched-mini-btn:hover {
      border-color: var(--primary, #6554f5);
      color: var(--primary, #6554f5);
    }

    .sched-mini-btn.is-danger:hover {
      border-color: #dc2626;
      color: #b42332;
    }

    .sched-empty-note {
      padding: 12px;
      border: 1px dashed var(--border, #e5e9f0);
      border-radius: 8px;
      background: var(--surface, #ffffff);
      color: var(--muted, #647084);
      font-size: 13px;
    }

    .sched-leave-lock-note {
      padding: 12px;
      border: 1px solid #bae6fd;
      border-radius: 8px;
      background: #f6fbff;
      color: #0369a1;
      font-size: 13px;
      line-height: 1.45;
    }

    .sched-form-card {
      padding: 12px;
      border: 1px solid var(--border, #e5e9f0);
      border-radius: 8px;
      background: var(--surface, #ffffff);
    }

    .sched-time-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px;
      margin-bottom: 10px;
    }

    .sched-field label {
      display: block;
      margin-bottom: 4px;
      font-size: 11px;
      font-weight: 600;
      color: var(--muted, #647084);
    }

    .sched-field input[type="time"] {
      width: 100%;
      padding: 7px 8px;
      border: 1px solid var(--border, #e5e9f0);
      border-radius: 6px;
      font: inherit;
      font-size: 13px;
      color: var(--text, #182338);
      background: var(--surface, #ffffff);
    }

    .sched-presets {
      display: flex;
      gap: 6px;
      flex-wrap: wrap;
      margin-bottom: 10px;
    }

    .sched-preset-btn {
      padding: 3px 8px;
      border: 1px solid var(--border, #e5e9f0);
      border-radius: 999px;
      background: var(--background, #f7f8fb);
      color: var(--muted, #647084);
      font: inherit;
      font-size: 11px;
      cursor: pointer;
    }

    .sched-preset-btn:hover {
      border-color: var(--primary, #6554f5);
      color: var(--primary, #6554f5);
    }

    .sched-edit-box {
      margin-top: 8px;
      padding-top: 8px;
      border-top: 1px dashed var(--border, #e5e9f0);
    }

    @media (max-width: 960px) {
      .sched-layout {
        grid-template-columns: 1fr;
      }

      .sched-picker-controls {
        grid-template-columns: 1fr;
      }
    }
  </style>
@endpush

@section('actions')
  @if ($employees->isNotEmpty())
    <form method="GET" action="{{ route('admin.scheduling') }}" class="sched-toolbar" id="sched-month-form">
      @if ($selectedEmployee)
        <input type="hidden" name="employee_id" value="{{ $selectedEmployee->employeeID }}">
      @endif
      <input type="hidden" name="department" id="sched-month-dept" value="{{ $departmentFilter ?? '' }}">
      <input type="hidden" name="q" id="sched-month-q" value="{{ $searchFilter }}">

      <label>
        <span>Schedule month</span>
        <input
          type="month"
          name="month"
          value="{{ $calendar['month'] }}"
          class="button"
          onchange="this.form.submit()"
          aria-label="Select schedule month"
        >
      </label>
    </form>
  @endif
@endsection

@section('content')
  @php
    $fmtMins = fn (int $m) => intdiv($m, 60) . 'h ' . ($m % 60) . 'm';
    $sharedQuery = array_filter([
        'month'      => $calendar['month'],
        'department' => $departmentFilter,
        'q'          => $searchFilter !== '' ? $searchFilter : null,
    ], fn ($v) => $v !== null && $v !== '');
  @endphp

  @if (session('status'))
    <div class="starter-note" style="margin:0 0 18px;color:var(--success, #136c3e)">{{ session('status') }}</div>
  @endif
  @if (session('error'))
    <div class="starter-note" style="margin:0 0 18px;color:#b42332">{{ session('error') }}</div>
  @endif
  @if ($errors->any())
    <div class="starter-note" style="margin:0 0 18px;color:#b42332">{{ $errors->first() }}</div>
  @endif

  @if ($employees->isEmpty())
    <div class="card empty-state">
      <h2>No employees available</h2>
      <p>Add employees in the Employees tab before building schedules.</p>
    </div>
  @else
    {{-- Department + Search Employee Selector --}}
    <section class="card sched-picker-card" aria-label="Select employee">
      <div class="sched-picker-controls">
        <select
          id="sched-dept-filter"
          class="select"
          aria-label="Filter employees by department"
        >
          <option value="">Department: All</option>
          @foreach ($departments as $dept)
            <option value="{{ $dept->departmentID }}" @selected((string) $departmentFilter === (string) $dept->departmentID)>
              {{ $dept->departmentName }}
            </option>
          @endforeach
        </select>

        <div class="sched-search-wrap">
          <svg class="sched-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="11" cy="11" r="8"></circle>
            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
          </svg>
          <input
            type="search"
            id="sched-emp-search"
            class="sched-search-input"
            value="{{ $searchFilter }}"
            placeholder="Search employee by name, email, or role..."
            aria-label="Search employees"
            autocomplete="off"
          >
          <button
            type="button"
            id="sched-search-clear"
            class="sched-search-clear"
            aria-label="Clear search"
            @if ($searchFilter === '') hidden @endif
          >×</button>
        </div>

        <div class="sched-picker-meta">
          <span id="sched-emp-count">{{ $employees->count() }} {{ \Illuminate\Support\Str::plural('employee', $employees->count()) }}</span>
          <button
            type="button"
            id="sched-reset-filters"
            class="sched-mini-btn"
            @if ($departmentFilter === null && $searchFilter === '') hidden @endif
          >Reset</button>
        </div>
      </div>

      <div class="sched-emp-grid" id="sched-emp-grid" role="list">
        @foreach ($employees as $emp)
          @php
            $isCurrent = $selectedEmployee && $selectedEmployee->employeeID === $emp->employeeID;
            $empUrl = route('admin.scheduling', array_merge($sharedQuery, ['employee_id' => $emp->employeeID]));
            $searchBlob = mb_strtolower(
                ($emp->name ?? '') . ' ' .
                ($emp->email ?? '') . ' ' .
                ($emp->roleTitle ?? '') . ' ' .
                ($emp->departmentName ?? '')
            );
          @endphp

          <a
            href="{{ $empUrl }}"
            role="listitem"
            class="sched-emp-chip {{ $isCurrent ? 'is-active' : '' }}"
            data-emp-id="{{ $emp->employeeID }}"
            data-dept-id="{{ $emp->departmentID ?? '' }}"
            data-search="{{ $searchBlob }}"
            @if ($isCurrent) aria-current="true" @endif
          >
            <span class="sched-emp-avatar" aria-hidden="true">
              @if ($emp->profilePictureID)
                <img src="{{ route('employee.picture', $emp->employeeID) }}" alt="">
              @else
                {{ strtoupper(substr($emp->name, 0, 1)) }}
              @endif
            </span>

            <span class="sched-emp-info">
              <span class="sched-emp-name">{{ $emp->name }}</span>
              <span class="sched-emp-sub">
                {{ $emp->roleTitle ?? 'Staff' }}{{ $emp->departmentName ? ' · ' . $emp->departmentName : '' }}{{ !$emp->isCurrentEmployee ? ' · Inactive' : '' }}
              </span>
            </span>
          </a>
        @endforeach
      </div>

      <div class="sched-emp-no-matches" id="sched-emp-empty" hidden>
        No employees match the selected department or search query.
      </div>
    </section>

    <div class="stats-grid">
      <article class="card">
        <p>Selected employee</p>
        <strong class="stat-value" style="font-size:20px">{{ $selectedEmployee->name }}</strong>
        <span class="stat-note">
          {{ $selectedEmployee->roleTitle ?? 'No role' }}
          @if ($selectedEmployee->departmentName)
            · {{ $selectedEmployee->departmentName }}
          @endif
          @if (!$selectedEmployee->isCurrentEmployee)
            · Inactive
          @endif
        </span>
      </article>

      <article class="card">
        <p>Scheduled ({{ $calendar['label'] }})</p>
        <strong class="stat-value">{{ $fmtMins($monthlySummary['scheduled_minutes']) }}</strong>
        <span class="stat-note">
          {{ $monthlySummary['scheduled_shifts'] }} {{ \Illuminate\Support\Str::plural('shift', $monthlySummary['scheduled_shifts']) }}
          across {{ $monthlySummary['scheduled_days'] }} {{ \Illuminate\Support\Str::plural('day', $monthlySummary['scheduled_days']) }}
          @if ($monthlySummary['leave_days'] > 0)
            · {{ $monthlySummary['leave_days'] }} {{ \Illuminate\Support\Str::plural('day', $monthlySummary['leave_days']) }} approved leave
          @endif
        </span>
      </article>

      <article class="card">
        <p>Actual punched ({{ $calendar['label'] }})</p>
        <strong class="stat-value">{{ $fmtMins($monthlySummary['worked_minutes']) }}</strong>
        <span class="stat-note">
          Across {{ $monthlySummary['worked_days'] }} {{ \Illuminate\Support\Str::plural('day', $monthlySummary['worked_days']) }} clocked in
        </span>
      </article>
    </div>

    <section class="card" aria-labelledby="sched-cal-heading">
      <div class="card-heading">
        <div>
          <h2 id="sched-cal-heading">{{ $selectedEmployee->name }} — {{ $calendar['label'] }}</h2>
          <p>Click any date to inspect punched vs. scheduled hours, approved leave, or upcoming shifts.</p>
        </div>

        <div class="sched-cal-nav">
          <a
            class="button"
            data-month-link
            href="{{ route('admin.scheduling', array_merge($sharedQuery, ['employee_id' => $selectedEmployee->employeeID, 'month' => $calendar['prev_month']])) }}"
            aria-label="Previous month"
          >←</a>
          <span class="sched-cal-month">{{ $calendar['label'] }}</span>
          <a
            class="button"
            data-month-link
            href="{{ route('admin.scheduling', array_merge($sharedQuery, ['employee_id' => $selectedEmployee->employeeID, 'month' => $calendar['next_month']])) }}"
            aria-label="Next month"
          >→</a>
          @if (substr($calendar['today'], 0, 7) !== $calendar['month'])
            <a
              class="button"
              data-month-link
              href="{{ route('admin.scheduling', array_merge($sharedQuery, ['employee_id' => $selectedEmployee->employeeID, 'month' => substr($calendar['today'], 0, 7)])) }}"
            >Current month</a>
          @endif
        </div>
      </div>

      <div class="sched-layout">
        <div>
          <div class="sched-weekdays" aria-hidden="true">
            <span>Sun</span>
            <span>Mon</span>
            <span>Tue</span>
            <span>Wed</span>
            <span>Thu</span>
            <span>Fri</span>
            <span>Sat</span>
          </div>

          <div class="sched-grid" id="admin-sched-grid">
            @for ($blank = 0; $blank < $calendar['leading_empty']; $blank++)
              <div class="sched-day-empty" aria-hidden="true"></div>
            @endfor

            @for ($day = 1; $day <= $calendar['days_in_month']; $day++)
              @php
                $dateKey    = $calendar['month'] . '-' . str_pad((string) $day, 2, '0', STR_PAD_LEFT);
                $dayShifts  = $shiftsByDate[$dateKey] ?? [];
                $dayPunches = $punchesByDate[$dateKey] ?? [];
                $dayLeaves  = $leavesByDate[$dateKey] ?? [];
                $isPast     = $dateKey < $calendar['today'];
                $isToday    = $dateKey === $calendar['today'];
                $isEditable = (bool) $selectedEmployee->isCurrentEmployee && $dateKey >= $calendar['today'];
                $isSelected = $dateKey === $calendar['selected_date'];
                $fullLabel  = \Carbon\Carbon::parse($dateKey)->format('l, F j, Y');
              @endphp

              <button
                type="button"
                class="sched-day {{ $isPast ? 'is-past' : '' }} {{ count($dayShifts) ? 'has-shift' : '' }} {{ count($dayLeaves) ? 'has-leave' : '' }} {{ $isToday ? 'is-today' : '' }} {{ $isSelected ? 'is-selected' : '' }}"
                data-date="{{ $dateKey }}"
                data-label="{{ $fullLabel }}"
                data-editable="{{ $isEditable ? '1' : '0' }}"
                data-past="{{ $isPast ? '1' : '0' }}"
                aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
              >
                <div class="sched-day-top">
                  <span class="sched-day-num">{{ $day }}</span>
                  @if ($isEditable && count($dayLeaves) === 0)
                    <span class="sched-day-add-hint" title="Manage shifts">+</span>
                  @endif
                </div>

                @foreach ($dayLeaves as $leave)
                  <span
                    class="sched-pill sched-pill-leave"
                    title="Approved leave ({{ $leave['date_range'] }}){{ $leave['reason'] !== '' ? ': ' . $leave['reason'] : '' }}"
                  >
                    On leave
                  </span>
                @endforeach

                @foreach ($dayShifts as $shift)
                  <span class="sched-pill sched-pill-shift" title="Scheduled: {{ $shift['range'] }}">
                    Sched {{ $shift['compact'] }}
                  </span>
                @endforeach

                @if ($isPast || $isToday)
                  @foreach ($dayPunches as $punch)
                    <span
                      class="sched-pill sched-pill-punch {{ $punch['is_open'] ? 'is-open' : '' }}"
                      title="Punched: {{ $punch['range'] }}"
                    >
                      Punch {{ $punch['compact'] }}
                    </span>
                  @endforeach

                  @if ($isPast && count($dayShifts) > 0 && count($dayPunches) === 0 && count($dayLeaves) === 0)
                    <span class="sched-pill sched-pill-missed">No punch</span>
                  @endif
                @endif
              </button>
            @endfor
          </div>

          <div class="sched-legend">
            <span class="sched-legend-item">
              <span class="sched-legend-swatch" style="background:#efecff;border-left:2px solid #6554f5"></span>
              Scheduled shift
            </span>
            <span class="sched-legend-item">
              <span class="sched-legend-swatch" style="background:#e0f2fe;border-left:2px solid #0284c7"></span>
              Approved leave
            </span>
            <span class="sched-legend-item">
              <span class="sched-legend-swatch" style="background:#e7f8ef;border-left:2px solid #16a34a"></span>
              Actual time punch
            </span>
            <span class="sched-legend-item">
              <span class="sched-legend-swatch" style="background:#fef6e6;border-left:2px solid #d97706"></span>
              Open shift (in progress / missing out)
            </span>
            <span class="sched-legend-item">
              <span class="sched-legend-swatch" style="background:#fdecec;border-left:2px solid #dc2626"></span>
              Missed scheduled shift
            </span>
          </div>
        </div>

        <aside class="sched-inspector" aria-live="polite">
          <div class="sched-inspector-head">
            <div>
              <span class="sched-inspector-eyebrow">Selected day</span>
              <h3 class="sched-inspector-date" id="sched-selected-label">
                {{ \Carbon\Carbon::parse($calendar['selected_date'])->format('l, F j, Y') }}
              </h3>
            </div>
            <span class="badge" id="sched-day-mode-badge">
              {{ $calendar['selected_date'] < $calendar['today'] ? 'Past · Read-only' : 'Editable' }}
            </span>
          </div>

          <div class="sched-block" id="sched-leave-block" hidden>
            <h4 class="sched-block-title">Approved leave</h4>
            <div id="sched-leave-container"></div>
          </div>

          <div class="sched-block">
            <h4 class="sched-block-title">Scheduled shifts</h4>
            <div id="sched-shifts-container"></div>
          </div>

          <div class="sched-block" id="sched-punches-block">
            <h4 class="sched-block-title">Recorded time punches</h4>
            <div id="sched-punches-container"></div>
          </div>

          <div class="sched-block" id="sched-add-block">
            <h4 class="sched-block-title">Add new shift</h4>
            <div class="sched-leave-lock-note" id="sched-leave-lock-note" hidden>
              Shifts cannot be scheduled on this date because the employee has approved leave.
            </div>
            <form method="POST" action="{{ route('admin.scheduling.shifts.store') }}" class="sched-form-card" id="sched-add-form">
              @csrf
              <input type="hidden" name="employeeID" value="{{ $selectedEmployee->employeeID }}">
              <input type="hidden" name="shift_date" id="sched-add-date" value="{{ $calendar['selected_date'] }}">

              <div class="sched-presets">
                <button type="button" class="sched-preset-btn" data-preset-start="09:00" data-preset-end="17:00">9:00 AM – 5:00 PM</button>
                <button type="button" class="sched-preset-btn" data-preset-start="08:00" data-preset-end="16:00">8:00 AM – 4:00 PM</button>
                <button type="button" class="sched-preset-btn" data-preset-start="13:00" data-preset-end="21:00">1:00 PM – 9:00 PM</button>
              </div>

              <div class="sched-time-row">
                <div class="sched-field">
                  <label for="sched-new-start">Start time</label>
                  <input id="sched-new-start" type="time" name="start_time" value="09:00" required>
                </div>
                <div class="sched-field">
                  <label for="sched-new-end">End time</label>
                  <input id="sched-new-end" type="time" name="end_time" value="17:00" required>
                </div>
              </div>

              <button type="submit" class="button button-primary" style="width:100%">
                Add shift to date
              </button>
            </form>
          </div>
        </aside>
      </div>
    </section>
  @endif
@endsection

@push('scripts')
  @if ($selectedEmployee)
    <script>
      (() => {
        // --- 1. Department + Search Employee Filter ---
        const deptSelect = document.getElementById('sched-dept-filter');
        const searchInput = document.getElementById('sched-emp-search');
        const clearSearchBtn = document.getElementById('sched-search-clear');
        const resetFiltersBtn = document.getElementById('sched-reset-filters');
        const countEl = document.getElementById('sched-emp-count');
        const emptyEl = document.getElementById('sched-emp-empty');
        const empChips = Array.from(document.querySelectorAll('#sched-emp-grid .sched-emp-chip'));
        const monthDeptInput = document.getElementById('sched-month-dept');
        const monthQInput = document.getElementById('sched-month-q');

        function syncFilterParams(deptVal, qVal) {
          if (monthDeptInput) monthDeptInput.value = deptVal;
          if (monthQInput) monthQInput.value = qVal;

          const updateLink = (anchor) => {
            const url = new URL(anchor.href);
            if (deptVal) {
              url.searchParams.set('department', deptVal);
            } else {
              url.searchParams.delete('department');
            }
            if (qVal) {
              url.searchParams.set('q', qVal);
            } else {
              url.searchParams.delete('q');
            }
            anchor.href = url.toString();
          };

          empChips.forEach(updateLink);
          document.querySelectorAll('[data-month-link]').forEach(updateLink);

          const currentUrl = new URL(window.location.href);
          if (deptVal) {
            currentUrl.searchParams.set('department', deptVal);
          } else {
            currentUrl.searchParams.delete('department');
          }
          if (qVal) {
            currentUrl.searchParams.set('q', qVal);
          } else {
            currentUrl.searchParams.delete('q');
          }
          window.history.replaceState({}, '', currentUrl);
        }

        function filterEmployees() {
          if (!deptSelect || !searchInput) return;

          const deptVal = deptSelect.value;
          const qRaw = searchInput.value.trim();
          const qLower = qRaw.toLowerCase();
          let visibleCount = 0;

          empChips.forEach((chip) => {
            const matchesDept = !deptVal || chip.dataset.deptId === deptVal;
            const matchesText = !qLower || (chip.dataset.search || '').includes(qLower);
            const show = matchesDept && matchesText;
            chip.hidden = !show;
            if (show) visibleCount++;
          });

          if (countEl) {
            countEl.textContent = `${visibleCount} ${visibleCount === 1 ? 'employee' : 'employees'}`;
          }
          if (emptyEl) {
            emptyEl.hidden = visibleCount > 0;
          }
          if (clearSearchBtn) {
            clearSearchBtn.hidden = qRaw === '';
          }
          if (resetFiltersBtn) {
            resetFiltersBtn.hidden = deptVal === '' && qRaw === '';
          }

          syncFilterParams(deptVal, qRaw);
        }

        if (deptSelect && searchInput) {
          deptSelect.addEventListener('change', filterEmployees);
          searchInput.addEventListener('input', filterEmployees);

          searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
              e.preventDefault();
              const firstVisible = empChips.find((chip) => !chip.hidden);
              if (firstVisible) {
                window.location.href = firstVisible.href;
              }
            } else if (e.key === 'Escape' && searchInput.value !== '') {
              searchInput.value = '';
              filterEmployees();
            }
          });

          clearSearchBtn?.addEventListener('click', () => {
            searchInput.value = '';
            filterEmployees();
            searchInput.focus();
          });

          resetFiltersBtn?.addEventListener('click', () => {
            deptSelect.value = '';
            searchInput.value = '';
            filterEmployees();
          });

          filterEmployees();
          const activeChip = empChips.find((chip) => chip.classList.contains('is-active'));
          activeChip?.scrollIntoView({ block: 'nearest' });
        }

        // --- 2. Calendar & Day Inspector ---
        const shiftsByDate = @json($shiftsByDate);
        const punchesByDate = @json($punchesByDate);
        const leavesByDate = @json($leavesByDate);
        const todayStr = @json($calendar['today']);
        const employeeActive = @json((bool) $selectedEmployee->isCurrentEmployee);
        const csrfToken = @json(csrf_token());

        const grid = document.getElementById('admin-sched-grid');
        const labelEl = document.getElementById('sched-selected-label');
        const badgeEl = document.getElementById('sched-day-mode-badge');
        const leaveBlock = document.getElementById('sched-leave-block');
        const leaveContainer = document.getElementById('sched-leave-container');
        const shiftsContainer = document.getElementById('sched-shifts-container');
        const punchesBlock = document.getElementById('sched-punches-block');
        const punchesContainer = document.getElementById('sched-punches-container');
        const addBlock = document.getElementById('sched-add-block');
        const addForm = document.getElementById('sched-add-form');
        const leaveLockNote = document.getElementById('sched-leave-lock-note');
        const addDateInput = document.getElementById('sched-add-date');
        const newStartInput = document.getElementById('sched-new-start');
        const newEndInput = document.getElementById('sched-new-end');

        if (!grid) return;

        function buildEditForm(shift) {
          const form = document.createElement('form');
          form.method = 'POST';
          form.action = shift.update_url;
          form.className = 'sched-edit-box';
          form.hidden = true;

          form.innerHTML = `
            <input type="hidden" name="_token" value="${csrfToken}">
            <input type="hidden" name="_method" value="PUT">
            <input type="hidden" name="shift_date" value="${shift.date}">
            <div class="sched-time-row">
              <div class="sched-field">
                <label>Start time</label>
                <input type="time" name="start_time" value="${shift.start_24}" required>
              </div>
              <div class="sched-field">
                <label>End time</label>
                <input type="time" name="end_time" value="${shift.end_24}" required>
              </div>
            </div>
            <div style="display:flex;gap:6px">
              <button type="submit" class="button button-primary" style="padding:5px 10px;font-size:12px">Save</button>
              <button type="button" class="sched-mini-btn" data-cancel-edit>Cancel</button>
            </div>
          `;

          form.querySelector('[data-cancel-edit]').addEventListener('click', () => {
            form.hidden = true;
          });

          return form;
        }

        function renderDay(dateKey, fullLabel) {
          const isPast = dateKey < todayStr;
          const isEditable = employeeActive && dateKey >= todayStr;
          const shifts = shiftsByDate[dateKey] || [];
          const punches = punchesByDate[dateKey] || [];
          const leaves = leavesByDate[dateKey] || [];
          const hasApprovedLeave = leaves.length > 0;

          labelEl.textContent = fullLabel;
          addDateInput.value = dateKey;

          if (!employeeActive) {
            badgeEl.textContent = 'Inactive employee';
          } else if (hasApprovedLeave) {
            badgeEl.textContent = 'Approved leave';
          } else if (isPast) {
            badgeEl.textContent = 'Past · Read-only';
          } else if (dateKey === todayStr) {
            badgeEl.textContent = 'Today · Editable';
          } else {
            badgeEl.textContent = 'Upcoming · Editable';
          }

          // Approved leave section
          leaveContainer.innerHTML = '';
          if (hasApprovedLeave) {
            leaveBlock.hidden = false;
            const list = document.createElement('ul');
            list.className = 'sched-item-list';

            leaves.forEach((leave) => {
              const li = document.createElement('li');
              li.className = 'sched-item-card is-leave';

              const top = document.createElement('div');
              top.className = 'sched-item-row';

              const rangeSpan = document.createElement('span');
              rangeSpan.className = 'sched-item-time';
              rangeSpan.textContent = leave.date_range;

              const statusBadge = document.createElement('span');
              statusBadge.className = 'badge badge-leave';
              statusBadge.textContent = 'Approved';

              top.append(rangeSpan, statusBadge);
              li.appendChild(top);

              const meta = document.createElement('p');
              meta.className = 'sched-item-sub';
              meta.textContent = `Returns ${leave.return_label}${leave.reason ? ' · ' + leave.reason : ''}`;
              li.appendChild(meta);

              list.appendChild(li);
            });

            leaveContainer.appendChild(list);
          } else {
            leaveBlock.hidden = true;
          }

          // Scheduled shifts section
          shiftsContainer.innerHTML = '';
          if (shifts.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'sched-empty-note';
            empty.textContent = 'No shifts scheduled for this date.';
            shiftsContainer.appendChild(empty);
          } else {
            const list = document.createElement('ul');
            list.className = 'sched-item-list';

            shifts.forEach((shift) => {
              const li = document.createElement('li');
              li.className = 'sched-item-card';

              const top = document.createElement('div');
              top.className = 'sched-item-row';

              const timeSpan = document.createElement('span');
              timeSpan.className = 'sched-item-time';
              timeSpan.textContent = shift.range;

              const durBadge = document.createElement('span');
              durBadge.className = 'badge badge-pending';
              durBadge.textContent = shift.duration;

              top.append(timeSpan, durBadge);
              li.appendChild(top);

              if (shift.is_editable) {
                const editForm = buildEditForm(shift);

                const actions = document.createElement('div');
                actions.className = 'sched-item-actions';

                const editBtn = document.createElement('button');
                editBtn.type = 'button';
                editBtn.className = 'sched-mini-btn';
                editBtn.textContent = 'Edit';
                editBtn.addEventListener('click', () => {
                  editForm.hidden = !editForm.hidden;
                });

                const delForm = document.createElement('form');
                delForm.method = 'POST';
                delForm.action = shift.delete_url;
                delForm.style.margin = '0';
                delForm.innerHTML = `
                  <input type="hidden" name="_token" value="${csrfToken}">
                  <input type="hidden" name="_method" value="DELETE">
                  <button type="submit" class="sched-mini-btn is-danger">Delete</button>
                `;
                delForm.addEventListener('submit', (e) => {
                  if (!confirm('Remove this scheduled shift?')) {
                    e.preventDefault();
                  }
                });

                actions.append(editBtn, delForm);
                li.append(actions, editForm);
              }

              list.appendChild(li);
            });

            shiftsContainer.appendChild(list);
          }

          // Recorded time punches section
          if (isPast || dateKey === todayStr || punches.length > 0) {
            punchesBlock.hidden = false;
            punchesContainer.innerHTML = '';

            if (punches.length === 0) {
              const empty = document.createElement('div');
              empty.className = 'sched-empty-note';
              empty.textContent = hasApprovedLeave
                ? 'Employee on approved leave — no punches recorded.'
                : (shifts.length > 0
                    ? 'No time punches recorded against the scheduled shift.'
                    : 'No time punches recorded on this date.');
              punchesContainer.appendChild(empty);
            } else {
              const list = document.createElement('ul');
              list.className = 'sched-item-list';

              punches.forEach((punch) => {
                const li = document.createElement('li');
                li.className = 'sched-item-card';

                const top = document.createElement('div');
                top.className = 'sched-item-row';

                const timeSpan = document.createElement('span');
                timeSpan.className = 'sched-item-time';
                timeSpan.textContent = punch.range;

                const durBadge = document.createElement('span');
                durBadge.className = `badge ${punch.is_open ? 'badge-pending' : 'badge-success'}`;
                durBadge.textContent = punch.duration;

                top.append(timeSpan, durBadge);
                li.appendChild(top);
                list.appendChild(li);
              });

              punchesContainer.appendChild(list);
            }
          } else {
            punchesBlock.hidden = true;
          }

          // Add shift section (locked when approved leave covers this date)
          if (!isEditable) {
            addBlock.hidden = true;
          } else {
            addBlock.hidden = false;
            addForm.hidden = hasApprovedLeave;
            leaveLockNote.hidden = !hasApprovedLeave;
          }
        }

        grid.addEventListener('click', (event) => {
          const btn = event.target.closest('[data-date]');
          if (!btn) return;

          grid.querySelectorAll('.sched-day.is-selected').forEach((el) => {
            el.classList.remove('is-selected');
            el.setAttribute('aria-pressed', 'false');
          });

          btn.classList.add('is-selected');
          btn.setAttribute('aria-pressed', 'true');

          const url = new URL(window.location.href);
          url.searchParams.set('date', btn.dataset.date);
          window.history.replaceState({}, '', url);

          renderDay(btn.dataset.date, btn.dataset.label);
        });

        document.querySelectorAll('[data-preset-start]').forEach((presetBtn) => {
          presetBtn.addEventListener('click', () => {
            newStartInput.value = presetBtn.dataset.presetStart;
            newEndInput.value = presetBtn.dataset.presetEnd;
          });
        });

        const initialBtn = grid.querySelector('.sched-day.is-selected') || grid.querySelector('[data-date]');
        if (initialBtn) {
          renderDay(initialBtn.dataset.date, initialBtn.dataset.label);
        }
      })();
    </script>
  @endif
@endpush