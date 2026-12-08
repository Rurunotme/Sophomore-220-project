@extends('layouts.employee')

@section('title', 'My attendance')
@section('description', 'Keep track of your time and attendance.')
@section('date-label', now()->format('l, F j, Y'))

@section('content')
@php
    $fmt = fn (int $m) => intdiv($m, 60) . 'h ' . ($m % 60) . 'm';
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

  <section class="card">
    <div class="card-heading">
      <div>
        <h2>Attendance history</h2>
        <p>Your clock-in and clock-out records.</p>
      </div>
      <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap">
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
@endpush