@extends('layouts.employee')

@section('title', 'My leave')
@section('description', 'Plan time off and follow your leave requests.')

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

    .leave-summary-row {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      margin-bottom: 14px;
    }

    .leave-pill {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 10px;
      border: 1px solid var(--border, #e5e9f0);
      border-radius: 6px;
      background: var(--background, #f7f8fb);
      color: var(--muted, #647084);
      font-size: 12px;
    }

    .leave-pill strong {
      color: var(--text, #182338);
    }

    .request-item-main {
      min-width: 0;
    }

    .request-dates {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 8px;
    }

    .request-meta {
      margin-top: 2px;
      color: var(--muted, #647084);
      font-size: 12px;
    }

    .request-reason {
      margin-top: 6px;
      color: var(--text, #182338);
      font-size: 13px;
      line-height: 1.45;
      overflow-wrap: anywhere;
    }

    .badge-denied {
      background: #fff1f2;
      color: #b42332;
    }

    .badge-active {
      background: var(--primary-light, #efecff);
      color: var(--primary, #6554f5);
    }

    .leave-empty {
      padding: 20px 14px;
      border: 1px dashed var(--border, #e5e9f0);
      border-radius: 8px;
      background: var(--background, #f7f8fb);
      color: var(--muted, #647084);
      font-size: 13px;
      text-align: center;
    }

    .leave-form {
      display: grid;
      gap: 14px;
      margin-top: 14px;
    }

    .leave-date-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 12px;
    }

    .leave-field {
      display: grid;
      gap: 6px;
    }

    .leave-field label {
      color: var(--text, #182338);
      font-size: 12px;
      font-weight: 600;
    }

    .leave-field input,
    .leave-field textarea {
      box-sizing: border-box;
      width: 100%;
      padding: 9px 12px;
      border: 1px solid var(--border, #e5e9f0);
      border-radius: 6px;
      background: var(--surface, #fff);
      color: var(--text, #182338);
      font: inherit;
      font-size: 13px;
    }

    .leave-field textarea {
      min-height: 96px;
      resize: vertical;
    }

    .leave-field input:focus,
    .leave-field textarea:focus {
      outline: 2px solid var(--primary-light, #efecff);
      border-color: var(--primary, #6554f5);
    }

    .leave-field-error {
      color: #b42332;
      font-size: 12px;
    }

    .leave-duration-preview {
      padding: 10px 12px;
      border: 1px solid var(--border, #e5e9f0);
      border-radius: 6px;
      background: var(--background, #f7f8fb);
      color: var(--muted, #647084);
      font-size: 12px;
    }

    .leave-duration-preview strong {
      color: var(--text, #182338);
    }

    .leave-form-actions {
      display: flex;
      justify-content: flex-end;
    }

    @media (max-width: 640px) {
      .leave-date-grid {
        grid-template-columns: 1fr;
      }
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

  <div class="portal-grid">
    <div class="stack">
      <section class="card" aria-labelledby="upcoming-leave-title">
        <div class="card-heading">
          <div>
            <h2 id="upcoming-leave-title">Upcoming leave requests</h2>
            <p>Active and scheduled time off, ordered by start date.</p>
          </div>
        </div>

        <div class="leave-summary-row">
          <span class="leave-pill">
            <strong>{{ $counts['upcoming'] }}</strong> upcoming
          </span>
          <span class="leave-pill">
            <strong>{{ $counts['pending'] }}</strong> pending
          </span>
          <span class="leave-pill">
            <strong>{{ $counts['approved'] }}</strong> approved
          </span>
        </div>

        @if ($upcomingRequests->isEmpty())
          <div class="leave-empty">
            You have no upcoming leave requests. Use the form to request time off.
          </div>
        @else
          <ul class="request-list">
            @foreach ($upcomingRequests as $leave)
              <li>
                <div class="request-item-main">
                  <div class="request-dates">
                    <strong>{{ $leave['date_range'] }}</strong>
                    @if ($leave['is_active'] && $leave['status'] === 'Approved')
                      <span class="badge badge-active">Currently on leave</span>
                    @endif
                  </div>
                  <p class="request-meta">
                    {{ $leave['days'] }} {{ $leave['days'] === 1 ? 'day' : 'days' }}
                    · Returns {{ $leave['return_label'] }}
                  </p>
                  <p class="request-reason">{{ $leave['reason'] }}</p>
                </div>
                <span class="badge {{ $leave['badge_class'] }}">
                  {{ $leave['status'] }}
                </span>
              </li>
            @endforeach
          </ul>
        @endif
      </section>

      @if ($pastRequests->isNotEmpty())
        <section class="card" aria-labelledby="past-leave-title">
          <div class="card-heading">
            <div>
              <h2 id="past-leave-title">Past leave requests</h2>
              <p>Previous requests and their final status.</p>
            </div>
          </div>

          <ul class="request-list">
            @foreach ($pastRequests as $leave)
              <li>
                <div class="request-item-main">
                  <strong>{{ $leave['date_range'] }}</strong>
                  <p class="request-meta">
                    {{ $leave['days'] }} {{ $leave['days'] === 1 ? 'day' : 'days' }}
                    · Returned {{ $leave['return_label'] }}
                  </p>
                  <p class="request-reason">{{ $leave['reason'] }}</p>
                </div>
                <span class="badge {{ $leave['badge_class'] }}">
                  {{ $leave['status'] }}
                </span>
              </li>
            @endforeach
          </ul>
        </section>
      @endif
    </div>

    <div class="stack">
      <section class="card" aria-labelledby="new-leave-title">
        <h2 id="new-leave-title">Request time off</h2>
        <p>Submit new leave dates for manager approval.</p>

        <form class="leave-form" method="POST" action="{{ route('employee.leave.store') }}">
          @csrf

          <div class="leave-date-grid">
            <div class="leave-field">
              <label for="leaveDate">Leave start date</label>
              <input
                id="leaveDate"
                name="leaveDate"
                type="date"
                min="{{ now()->toDateString() }}"
                value="{{ old('leaveDate') }}"
                required
              >
              @error('leaveDate')
                <span class="leave-field-error">{{ $message }}</span>
              @enderror
            </div>

            <div class="leave-field">
              <label for="returnDate">Return to work date</label>
              <input
                id="returnDate"
                name="returnDate"
                type="date"
                min="{{ old('leaveDate', now()->toDateString()) }}"
                value="{{ old('returnDate') }}"
                required
              >
              @error('returnDate')
                <span class="leave-field-error">{{ $message }}</span>
              @enderror
            </div>
          </div>

          <div class="leave-duration-preview" id="leave-duration-preview" hidden></div>

          <div class="leave-field">
            <label for="reason">Reason</label>
            <textarea
              id="reason"
              name="reason"
              maxlength="1000"
              placeholder="e.g., Annual vacation, medical appointment, family event..."
              required
            >{{ old('reason') }}</textarea>
            @error('reason')
              <span class="leave-field-error">{{ $message }}</span>
            @enderror
          </div>

          <div class="leave-form-actions">
            <button class="button button-primary" type="submit">
              Submit leave request
            </button>
          </div>
        </form>
      </section>
    </div>
  </div>

  <script>
    (() => {
      const startInput = document.getElementById('leaveDate');
      const returnInput = document.getElementById('returnDate');
      const preview = document.getElementById('leave-duration-preview');

      if (!startInput || !returnInput || !preview) return;

      function updatePreview() {
        if (startInput.value) {
          returnInput.min = startInput.value;
          if (returnInput.value && returnInput.value < startInput.value) {
            returnInput.value = startInput.value;
          }
        }

        if (!startInput.value || !returnInput.value) {
          preview.hidden = true;
          return;
        }

        const start = new Date(startInput.value + 'T00:00:00');
        const ret = new Date(returnInput.value + 'T00:00:00');
        const diffDays = Math.round((ret - start) / 86400000);
        const days = Math.max(1, diffDays);

        preview.innerHTML = `Requesting <strong>${days} ${days === 1 ? 'day' : 'days'}</strong> off · Status starts as <strong>Pending</strong>`;
        preview.hidden = false;
      }

      startInput.addEventListener('change', updatePreview);
      returnInput.addEventListener('change', updatePreview);
      updatePreview();
    })();
  </script>
@endsection