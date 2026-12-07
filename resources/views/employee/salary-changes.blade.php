@extends('layouts.employee')

@section('title', 'Salary changes')
@section('description', 'A clear view of your compensation history.')

@push('styles')
<style>
  .salary-stats {
    margin-bottom: 0;
  }

  .salary-stat-card {
    display: flex;
    flex-direction: column;
    min-width: 0;
    overflow: hidden;
    container-type: inline-size;
  }

  .salary-stat-card p {
    overflow-wrap: anywhere;
  }

  .salary-stat-card .stat-value {
    max-width: 100%;
    margin: 8px 0 8px;
    font-size: clamp(18px, 10cqi, 28px);
    line-height: 1.2;
    font-variant-numeric: tabular-nums;
    overflow-wrap: anywhere;
    word-break: break-word;
  }

  .stat-note {
    display: block;
    max-width: 100%;
    font-size: 12px;
    line-height: 1.45;
    color: var(--muted);
    white-space: normal;
    overflow-wrap: anywhere;
  }

  .salary-stat-card .stat-note {
    margin-top: auto;
  }

  .stat-note.positive {
    color: var(--success);
    font-weight: 500;
  }

  .stat-note.negative {
    color: #c23934;
    font-weight: 500;
  }

  .salary-card {
    min-width: 0;
    overflow: hidden;
  }

  .salary-card .card-heading {
    flex-wrap: wrap;
    gap: 8px 16px;
    margin-bottom: 16px;
  }

  .salary-card .card-heading > div {
    min-width: 0;
    flex: 1 1 200px;
  }

  .salary-card .card-heading h2 {
    margin: 0 0 4px;
    overflow-wrap: anywhere;
  }

  .salary-card .card-heading p {
    margin: 0;
    overflow-wrap: anywhere;
  }

  .salary-card .card-heading .stat-note {
    flex: 0 1 auto;
    max-width: 100%;
  }

  .chart {
    display: block;
    width: 100%;
    height: 190px;
    overflow: hidden;
  }

  .chart-labels {
    display: grid;
    grid-template-columns: repeat(var(--point-count, 2), minmax(0, 1fr));
    gap: 6px;
    margin-top: 8px;
    text-align: center;
    font-size: 11px;
    line-height: 1.3;
    color: var(--muted);
  }

  .chart-labels span {
    min-width: 0;
    overflow-wrap: anywhere;
  }

  .salary-table {
    min-width: 640px;
  }

  .salary-table th {
    padding: 10px 14px;
    font-size: 11px;
  }

  .salary-table td {
    padding: 14px;
    font-size: 13px;
    font-variant-numeric: tabular-nums;
  }

  .salary-table td small {
    display: block;
    margin-top: 3px;
    color: var(--muted);
    font-size: 11px;
  }

  .salary-new {
    font-weight: 600;
    color: var(--text);
  }

  .badge-negative {
    background: #fdecec;
    color: #c23934;
  }

  .badge-neutral {
    background: var(--primary-soft);
    color: var(--primary);
  }

  .empty-row {
    text-align: center;
    padding: 28px 14px;
    color: var(--muted);
    white-space: normal;
  }

  @media (max-width: 1050px) {
    .salary-stats {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .salary-stats .salary-stat-card:first-child {
      grid-column: 1 / -1;
    }
  }

  @media (max-width: 720px) {
    .salary-stats {
      grid-template-columns: minmax(0, 1fr);
    }

    .salary-stats .salary-stat-card:first-child {
      grid-column: auto;
    }
  }
</style>
@endpush

@section('content')
  <div class="stack">
    {{-- Top Current Salary & Summary Cards --}}
    <div class="stats-grid salary-stats">
      <article class="card salary-stat-card">
        <p>Current compensation</p>
        <strong class="stat-value">{{ $currentRateFormatted }}</strong>
        <span class="stat-note">{{ $currentSubnote }}</span>
      </article>

      <article class="card salary-stat-card">
        <p>Latest adjustment</p>
        @if ($latestChange)
          <strong class="stat-value">{{ $latestChange['diff_formatted'] }}</strong>
          <span class="stat-note {{ $latestChange['diff'] >= 0 ? 'positive' : 'negative' }}">
            @if ($latestChange['percent'] !== null)
              {{ $latestChange['diff'] >= 0 ? '↑' : '↓' }}
              {{ number_format(abs($latestChange['percent']), 1) }}% ·
            @endif
            {{ $latestChange['date'] }}
          </span>
        @else
          <strong class="stat-value">—</strong>
          <span class="stat-note">Effective since {{ $effectiveSince }}</span>
        @endif
      </article>

      <article class="card salary-stat-card">
        <p>Recorded updates</p>
        <strong class="stat-value">{{ $totalChanges }}</strong>
        <span class="stat-note">
          {{ $departmentName ? "{$departmentName} · " : '' }}{{ ucfirst($currentType) }}
        </span>
      </article>
    </div>

    {{-- Compensation Trend Chart --}}
    <section class="card salary-card" aria-labelledby="salary-trends-title">
      <div class="card-heading">
        <div>
          <h2 id="salary-trends-title">Compensation trend</h2>
          <p>
            {{ $isMixedTypes
              ? 'Pay progression over time (normalized to annual equivalent)'
              : 'Your compensation progression over time' }}
          </p>
        </div>
        <span class="stat-note">{{ $currentRateFormatted }} current</span>
      </div>

      <svg class="chart" viewBox="0 0 600 190" preserveAspectRatio="none"
           role="img" aria-labelledby="salary-chart-title">
        <title id="salary-chart-title">
          Compensation history from {{ $salaryTrend->first()['date'] }} to {{ $salaryTrend->last()['date'] }}
        </title>

        <g stroke="#e9ecf3" stroke-width="1" vector-effect="non-scaling-stroke">
          <path d="M0 20H600M0 70H600M0 120H600M0 170H600" vector-effect="non-scaling-stroke"/>
        </g>

        <path d="{{ $salaryAreaPath }}" fill="#efecff"/>
        <path d="{{ $salaryLinePath }}" fill="none" stroke="#6554f5" stroke-width="3"
              stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>

        @foreach ($salaryTrend as $point)
          <g>
            <title>{{ $point['date'] }}: {{ $point['formatted'] }} ({{ ucfirst($point['type']) }})</title>
            <line x1="{{ $point['x'] }}" y1="{{ $point['y'] }}"
                  x2="{{ $point['x'] }}" y2="{{ $point['y'] }}"
                  stroke="#6554f5" stroke-width="8" stroke-linecap="round"
                  vector-effect="non-scaling-stroke"/>
          </g>
        @endforeach
      </svg>

      <div class="chart-labels" style="--point-count: {{ $salaryTrend->count() }};" aria-hidden="true">
        @foreach ($salaryTrend as $point)
          <span>{{ $point['label'] }}</span>
        @endforeach
      </div>
    </section>

    {{-- Read-only Compensation Updates Table --}}
    <section class="card salary-card" aria-labelledby="salary-history-title">
      <div class="card-heading">
        <div>
          <h2 id="salary-history-title">Compensation history</h2>
          <p>Effective dates and pay adjustments on your record.</p>
        </div>
        <span class="stat-note">Read-only</span>
      </div>

      <div class="table-scroll" role="region" aria-labelledby="salary-history-title" tabindex="0">
        <table class="salary-table">
          <thead>
            <tr>
              <th scope="col">Effective date</th>
              <th scope="col">Previous rate</th>
              <th scope="col">New rate</th>
              <th scope="col">Change</th>
              <th scope="col">Status</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($salaryHistory as $entry)
              <tr>
                <td>
                  {{ $entry['date'] }}
                  <small>{{ $entry['time'] }}</small>
                </td>
                <td>
                  {{ $entry['old_formatted'] }}
                  <small>{{ ucfirst($entry['old_type']) }}</small>
                </td>
                <td class="salary-new">
                  {{ $entry['new_formatted'] }}
                  <small>{{ ucfirst($entry['new_type']) }}</small>
                </td>
                <td>
                  @if ($entry['same_type'])
                    <span class="badge {{ $entry['diff'] >= 0 ? 'badge-success' : 'badge-negative' }}">
                      {{ $entry['diff_formatted'] }}
                      @if ($entry['percent'] !== null)
                        ({{ $entry['diff'] >= 0 ? '+' : '−' }}{{ number_format(abs($entry['percent']), 1) }}%)
                      @endif
                    </span>
                  @else
                    <span class="badge badge-neutral">
                      {{ $entry['diff_formatted'] }}
                    </span>
                  @endif
                </td>
                <td>
                  @if ($entry['is_scheduled'])
                    <span class="badge badge-pending">Scheduled</span>
                  @else
                    <span class="badge badge-success">Effective</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" class="empty-row">
                  No salary adjustments have been recorded yet. Your current rate is {{ $currentRateFormatted }}.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

    </section>
  </div>
@endsection