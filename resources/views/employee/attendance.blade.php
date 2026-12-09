@extends('layouts.employee')

@section('title', 'My attendance')
@section('description', 'Keep track of your time and attendance.')
@section('date-label', now()->format('l, F j, Y'))

@push('styles')
  <style>
    .shift-section {
      margin-bottom: 24px;
    }

    .shift-layout {
      display: grid;
      grid-template-columns: minmax(0, 1.55fr) minmax(260px, 1fr);
      gap: 20px;
      align-items: start;
      margin-top: 14px;
    }

    .shift-cal-nav {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
    }

    .shift-cal-month {
      min-width: 132px;
      text-align: center;
      font-size: 13px;
      font-weight: 600;
      color: var(--text, #182338);
    }

    .shift-cal-weekdays,
    .shift-cal-grid {
      display: grid;
      grid-template-columns: repeat(7, minmax(0, 1fr));
      gap: 6px;
    }

    .shift-cal-weekdays {
      margin-bottom: 6px;
      text-align: center;
      font-size: 11px;
      font-weight: 600;
      color: var(--muted, #647084);
      text-transform: uppercase;
      letter-spacing: 0.03em;
    }

    .shift-day-empty {
      min-height: 54px;
      border-radius: 8px;
      background: var(--background, #f7f8fb);
      opacity: 0.45;
    }

    .shift-day {
      position: relative;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: space-between;
      min-height: 54px;
      padding: 7px 4px;
      border: 1px solid var(--border, #e5e9f0);
      border-radius: 8px;
      background: var(--surface, #ffffff);
      color: var(--text, #182338);
      font: inherit;
      font-size: 13px;
      font-weight: 500;
      cursor: pointer;
      transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
    }

    .shift-day:hover {
      border-color: var(--primary, #6554f5);
      background: var(--background, #f7f8fb);
    }

    .shift-day.has-shift {
      background: #f8f7ff;
      border-color: #d6d0fc;
    }

    .shift-day.is-today .shift-day-num {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 22px;
      height: 22px;
      border-radius: 999px;
      background: var(--text, #182338);
      color: #ffffff;
      font-size: 12px;
      font-weight: 600;
    }

    .shift-day.is-selected {
      border-color: var(--primary, #6554f5);
      background: var(--primary-light, #efecff);
      box-shadow: 0 0 0 2px rgba(101, 84, 245, 0.18);
    }

    .shift-day-icon {
      display: inline-flex;
      align-items: center;
      gap: 2px;
      color: var(--primary, #6554f5);
      font-size: 10px;
      font-weight: 700;
      line-height: 1;
    }

    .shift-day-icon svg {
      width: 13px;
      height: 13px;
      stroke: currentColor;
      fill: none;
      stroke-width: 2;
      stroke-linecap: round;
      stroke-linejoin: round;
    }

    .shift-detail-panel {
      padding: 16px;
      border: 1px solid var(--border, #e5e9f0);
      border-radius: 10px;
      background: var(--background, #f7f8fb);
    }

    .shift-detail-eyebrow {
      font-size: 11px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: var(--muted, #647084);
    }

    .shift-detail-date {
      margin: 4px 0 12px;
      font-size: 15px;
      font-weight: 600;
      color: var(--text, #182338);
    }

    .shift-slot-list {
      display: grid;
      gap: 8px;
      margin: 0;
      padding: 0;
      list-style: none;
    }

    .shift-slot-item {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      padding: 10px 12px;
      border: 1px solid var(--border, #e5e9f0);
      border-radius: 8px;
      background: var(--surface, #ffffff);
    }

    .shift-slot-time {
      font-size: 13px;
      font-weight: 600;
      color: var(--text, #182338);
    }

    .shift-slot-duration {
      font-size: 12px;
      font-weight: 500;
      color: var(--primary, #6554f5);
      background: var(--primary-light, #efecff);
      padding: 3px 8px;
      border-radius: 999px;
      white-space: nowrap;
    }

    .shift-none-note {
      padding: 14px 12px;
      border: 1px dashed var(--border, #e5e9f0);
      border-radius: 8px;
      background: var(--surface, #ffffff);
      color: var(--muted, #647084);
      font-size: 13px;
    }

    .shift-legend {
      display: flex;
      align-items: center;
      gap: 14px;
      margin-top: 12px;
      font-size: 12px;
      color: var(--muted, #647084);
    }

    .shift-legend-item {
      display: inline-flex;
      align-items: center;
      gap: 5px;
    }

    .next-shift-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
    }

    .next-shift-value {
      display: block;
      margin: 6px 0 4px;
      font-size: 18px;
      font-weight: 700;
      color: var(--text, #182338);
      line-height: 1.25;
    }

    @media (max-width: 820px) {
      .shift-layout {
        grid-template-columns: 1fr;
      }
    }
  </style>
@endpush

@section('content')
@php
    $fmt = fn (int $m) => intdiv($m, 60) . 'h ' . ($m % 60) . 'm';
    $initialDateObj = \Carbon\Carbon::parse($calendar['selected_date']);
    $initialShifts  = $shiftsByDate[$calendar['selected_date']] ?? [];
@endphp

  @if (session('status'))
    <div class="starter-note" style="margin:0 0 18px;color:var(--success)">{{ session('status') }}</div>
  @endif
  @if (session('error'))
    <div class="starter-note" style="margin:0 0 18px;color:#b42332">{{ session('error') }}</div>
  @endif
  @if ($errors->any())
    <div class="starter-note" style="margin:0 0 18px;color:#b42332">{{ $errors->first() }}</div>
  @endif

  <div class="stats-grid">
    <article class="card">
      <p>Today's status</p>
      @if ($openPunch)
        <strong class="stat-value">Clocked in</strong>
        <p>Since {{ \Carbon\Carbon::parse($openPunch->punchIn)->format('g:i A') }}</p>
      @else
        <strong class="stat-value">Clocked out</strong>
        <p>{{ $fmt($todayMinutes) }} worked today</p>
      @endif
    </article>

    <article class="card">
      <p>This week</p>
      <strong class="stat-value">{{ $fmt($weekMinutes) }}</strong>
      <p>Since {{ now()->startOfWeek()->format('M j') }}</p>
    </article>

    <article class="card">
      <p>This month</p>
      <strong class="stat-value">{{ $fmt($monthMinutes) }}</strong>
      <p>{{ now()->format('F Y') }}</p>
    </article>

    <article class="card" aria-label="Next scheduled shift">
      <div class="next-shift-header">
        <p style="margin:0">Next shift</p>
        @if ($nextShift)
          <span class="badge {{ $nextShift['is_active'] ? 'badge-success' : 'badge-pending' }}">
            {{ $nextShift['status_label'] }}
          </span>
        @endif
      </div>

      @if ($nextShift)
        <strong class="next-shift-value">{{ $nextShift['date_label'] }}</strong>
        <p>{{ $nextShift['time_range'] }} · {{ $nextShift['duration'] }}</p>
      @else
        <strong class="next-shift-value">None scheduled</strong>
        <p>No upcoming shifts on file</p>
      @endif
    </article>
  </div>

  <section class="card" style="margin-bottom:24px">
    <div class="clock-row">
      <div>
        <strong class="clock-value" id="elapsed">{{ $openPunch ? '00:00:00' : '--:--:--' }}</strong>
        <p>{{ $openPunch ? 'Time on the clock' : 'Not currently clocked in' }}</p>
      </div>

      @if ($openPunch)
        <form method="POST" action="{{ route('employee.clock-out') }}">
          @csrf
          <button type="submit" class="button button-primary">Clock out</button>
        </form>
      @else
        <form method="POST" action="{{ route('employee.clock-in') }}">
          @csrf
          <button type="submit" class="button button-primary">Clock in</button>
        </form>
      @endif
    </div>
  </section>

  <section class="card shift-section" aria-labelledby="shift-calendar-heading">
    <div class="card-heading">
      <div>
        <h2 id="shift-calendar-heading">Shift schedule</h2>
        <p>Select a highlighted date to view your scheduled shift hours.</p>
      </div>

      <div class="shift-cal-nav">
        <a
          class="button"
          href="{{ route('employee.attendance', ['month' => $calendar['prev_month'], 'from' => $from, 'to' => $to]) }}"
          aria-label="Previous month"
        >←</a>
        <span class="shift-cal-month">{{ $calendar['label'] }}</span>
        <a
          class="button"
          href="{{ route('employee.attendance', ['month' => $calendar['next_month'], 'from' => $from, 'to' => $to]) }}"
          aria-label="Next month"
        >→</a>
        @if ($calendar['month'] !== now()->format('Y-m'))
          <a
            class="button"
            href="{{ route('employee.attendance', ['month' => now()->format('Y-m'), 'from' => $from, 'to' => $to]) }}"
          >Today</a>
        @endif
      </div>
    </div>

    <div class="shift-layout">
      <div>
        <div class="shift-cal-weekdays" aria-hidden="true">
          <span>Sun</span>
          <span>Mon</span>
          <span>Tue</span>
          <span>Wed</span>
          <span>Thu</span>
          <span>Fri</span>
          <span>Sat</span>
        </div>

        <div class="shift-cal-grid" id="shift-calendar-grid">
          @for ($blank = 0; $blank < $calendar['leading_empty']; $blank++)
            <div class="shift-day-empty" aria-hidden="true"></div>
          @endfor

          @for ($day = 1; $day <= $calendar['days_in_month']; $day++)
            @php
              $dateKey    = $calendar['month'] . '-' . str_pad((string) $day, 2, '0', STR_PAD_LEFT);
              $dayShifts  = $shiftsByDate[$dateKey] ?? [];
              $hasShift   = count($dayShifts) > 0;
              $isToday    = $dateKey === $calendar['today'];
              $isSelected = $dateKey === $calendar['selected_date'];
              $fullLabel  = \Carbon\Carbon::parse($dateKey)->format('l, F j, Y');
            @endphp
            <button
              type="button"
              class="shift-day {{ $hasShift ? 'has-shift' : '' }} {{ $isToday ? 'is-today' : '' }} {{ $isSelected ? 'is-selected' : '' }}"
              data-shift-date="{{ $dateKey }}"
              data-shift-label="{{ $fullLabel }}"
              aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
              aria-label="{{ $fullLabel }}{{ $hasShift ? ' — ' . count($dayShifts) . ' scheduled shift' : ' — No shift scheduled' }}"
            >
              <span class="shift-day-num">{{ $day }}</span>

              @if ($hasShift)
                <span class="shift-day-icon" title="Shift scheduled">
                  <svg viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"></circle>
                    <polyline points="12 7 12 12 15 14"></polyline>
                  </svg>
                  @if (count($dayShifts) > 1)
                    <span>{{ count($dayShifts) }}</span>
                  @endif
                </span>
              @else
                <span style="height:13px" aria-hidden="true"></span>
              @endif
            </button>
          @endfor
        </div>

        <div class="shift-legend">
          <span class="shift-legend-item">
            <span class="shift-day-icon">
              <svg viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="12" r="9"></circle>
                <polyline points="12 7 12 12 15 14"></polyline>
              </svg>
            </span>
            Scheduled shift ({{ $calendar['shift_count'] }} this month)
          </span>
        </div>
      </div>

      <div class="shift-detail-panel" aria-live="polite">
        <span class="shift-detail-eyebrow">Selected date</span>
        <div class="shift-detail-date" id="shift-selected-date">
          {{ $initialDateObj->format('l, F j, Y') }}
        </div>

        <div id="shift-selected-body">
          @if (count($initialShifts) > 0)
            <ul class="shift-slot-list">
              @foreach ($initialShifts as $slot)
                <li class="shift-slot-item">
                  <span class="shift-slot-time">{{ $slot['range'] }}</span>
                  <span class="shift-slot-duration">{{ $slot['duration'] }}</span>
                </li>
              @endforeach
            </ul>
          @else
            <div class="shift-none-note">No shift scheduled for this date.</div>
          @endif
        </div>
      </div>
    </div>
  </section>

  <section class="card">
    <div class="card-heading">
      <div>
        <h2>Attendance history</h2>
        <p>Your clock-in and clock-out records.</p>
      </div>
      <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap">
        <input type="hidden" name="month" value="{{ $calendar['month'] }}">
        <input type="date" name="from" value="{{ $from }}" class="button">
        <input type="date" name="to" value="{{ $to }}" class="button">
        <button type="submit" class="button">Apply</button>
      </form>
    </div>

    <div class="table-scroll">
      <table aria-label="Attendance history">
        <thead>
          <tr>
            <th scope="col">Date</th>
            <th scope="col">In</th>
            <th scope="col">Out</th>
            <th scope="col">Hours</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($punches as $p)
            @php
              $in  = \Carbon\Carbon::parse($p->punchIn);
              $out = $p->punchout ? \Carbon\Carbon::parse($p->punchout) : null;
            @endphp
            <tr>
              <td>{{ $in->format('M j, Y') }}</td>
              <td>{{ $in->format('g:i A') }}</td>
              <td>{{ $out ? $out->format('g:i A') : 'In progress' }}</td>
              <td>{{ $out ? $fmt((int) round($in->diffInSeconds($out) / 60)) : '—' }}</td>
            </tr>
          @empty
            <tr><td colspan="4">No attendance records in this range.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="card-footer" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
      <p>Showing {{ $punches->firstItem() ?? 0 }}–{{ $punches->lastItem() ?? 0 }} of {{ $punches->total() }}</p>
      <div style="display:flex;gap:8px">
        @if ($punches->onFirstPage())
          <span class="button" style="opacity:.5">← Previous</span>
        @else
          <a class="button" href="{{ $punches->previousPageUrl() }}">← Previous</a>
        @endif
        @if ($punches->hasMorePages())
          <a class="button" href="{{ $punches->nextPageUrl() }}">Next →</a>
        @else
          <span class="button" style="opacity:.5">Next →</span>
        @endif
      </div>
    </div>
  </section>
@endsection

@push('scripts')
  @if ($openPunch)
  <script>
    const start = {{ \Carbon\Carbon::parse($openPunch->punchIn)->timestamp * 1000 }};
    const el = document.getElementById('elapsed');
    function tick() {
      const s = Math.max(0, Math.floor((Date.now() - start) / 1000));
      el.textContent = [Math.floor(s / 3600), Math.floor((s % 3600) / 60), s % 60]
        .map(n => String(n).padStart(2, '0')).join(':');
    }
    tick();
    setInterval(tick, 1000);
  </script>
  @endif

  <script>
    (() => {
      const shiftsByDate = @json($shiftsByDate);
      const grid = document.getElementById('shift-calendar-grid');
      const dateHeading = document.getElementById('shift-selected-date');
      const detailBody = document.getElementById('shift-selected-body');

      if (!grid || !dateHeading || !detailBody) return;

      grid.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-shift-date]');
        if (!btn) return;

        grid.querySelectorAll('.shift-day.is-selected').forEach((el) => {
          el.classList.remove('is-selected');
          el.setAttribute('aria-pressed', 'false');
        });

        btn.classList.add('is-selected');
        btn.setAttribute('aria-pressed', 'true');

        const dateKey = btn.dataset.shiftDate;
        const label = btn.dataset.shiftLabel;
        const shifts = shiftsByDate[dateKey] || [];

        dateHeading.textContent = label;

        if (shifts.length === 0) {
          detailBody.innerHTML = '<div class="shift-none-note">No shift scheduled for this date.</div>';
          return;
        }

        const list = document.createElement('ul');
        list.className = 'shift-slot-list';

        shifts.forEach((shift) => {
          const item = document.createElement('li');
          item.className = 'shift-slot-item';

          const timeSpan = document.createElement('span');
          timeSpan.className = 'shift-slot-time';
          timeSpan.textContent = shift.range;

          const durSpan = document.createElement('span');
          durSpan.className = 'shift-slot-duration';
          durSpan.textContent = shift.duration;

          item.append(timeSpan, durSpan);
          list.appendChild(item);
        });

        detailBody.innerHTML = '';
        detailBody.appendChild(list);
      });
    })();
  </script>
@endpush