@extends('layouts.employee')

@section('title', 'My leave')
@section('description', 'Submit time-off requests and track their status.')
@section('date-label', now()->format('F j, Y'))

@push('styles')
  <style>
    .leave-form { display: grid; gap: 18px; }
    .leave-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
    .leave-field { display: grid; gap: 7px; color: var(--text); font-size: 12px; font-weight: 500; }
    .leave-control {
      width: 100%;
      min-height: 40px;
      padding: 9px 11px;
      border: 1px solid var(--border);
      border-radius: 6px;
      background: white;
      color: var(--text);
    }
    textarea.leave-control { min-height: 96px; resize: vertical; }
    .field-error { color: #b42332; font-size: 11px; font-weight: 400; }
    .notice { margin-bottom: 18px; padding: 12px 14px; border-radius: 6px; font-size: 12px; }
    .notice-success { color: var(--success); background: var(--success-soft); }
    .notice-error { color: #b42332; background: #fff1f2; }
    .notice-error ul { margin: 0; padding-left: 18px; }
    .request-reason { margin-top: 8px; white-space: pre-line; overflow-wrap: anywhere; }
    @media (max-width: 600px) {
      .leave-form-grid { grid-template-columns: minmax(0, 1fr); }
    }
  </style>
@endpush

@section('content')
  @if (session('status'))
    <div class="notice notice-success" role="status">{{ session('status') }}</div>
  @endif

  @if ($errors->any())
    <div class="notice notice-error" role="alert">
      <ul>
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <div class="portal-grid">
    <section class="card">
      <div class="card-heading">
        <div>
          <h2>Request time off</h2>
          <p>Requests are sent to an administrator for review.</p>
        </div>
      </div>

      <form class="leave-form" method="POST" action="{{ route('employee.leave.store') }}">
        @csrf

        <label class="leave-field" for="leave_type">
          Leave type
          <select class="leave-control" id="leave_type" name="leave_type" required>
            <option value="">Select a leave type</option>
            @foreach (['Annual', 'Sick', 'Personal', 'Other'] as $type)
              <option value="{{ $type }}" @selected(old('leave_type') === $type)>{{ $type }}</option>
            @endforeach
          </select>
          @error('leave_type') <span class="field-error">{{ $message }}</span> @enderror
        </label>

        <div class="leave-form-grid">
          <label class="leave-field" for="leave_date">
            First day away
            <input
              class="leave-control"
              id="leave_date"
              name="leave_date"
              type="date"
              min="{{ today()->toDateString() }}"
              value="{{ old('leave_date') }}"
              required
            >
            @error('leave_date') <span class="field-error">{{ $message }}</span> @enderror
          </label>

          <label class="leave-field" for="return_date">
            Return to work
            <input
              class="leave-control"
              id="return_date"
              name="return_date"
              type="date"
              min="{{ today()->addDay()->toDateString() }}"
              value="{{ old('return_date') }}"
              required
            >
            @error('return_date') <span class="field-error">{{ $message }}</span> @enderror
          </label>
        </div>

        <label class="leave-field" for="reason">
          Reason
          <textarea
            class="leave-control"
            id="reason"
            name="reason"
            maxlength="2000"
            required
          >{{ old('reason') }}</textarea>
          @error('reason') <span class="field-error">{{ $message }}</span> @enderror
        </label>

        <div>
          <button class="button button-primary" type="submit">Submit request</button>
        </div>
      </form>
    </section>

    <section class="card">
      <div class="card-heading">
        <div>
          <h2>My requests</h2>
          <p>Review the status and details of your time off.</p>
        </div>
      </div>

      @forelse ($leaveRequests as $leaveRequest)
        <article class="card" style="margin-bottom: 14px;">
          <div class="card-heading">
            <div>
              <h2>{{ $leaveRequest->leaveType }} leave</h2>
              <p>
                {{ $leaveRequest->leaveDate->format('M j, Y') }}
                to
                {{ $leaveRequest->returnDate->format('M j, Y') }}
              </p>
            </div>
            <span class="badge {{ $leaveRequest->status === 'Approved' ? 'badge-success' : ($leaveRequest->status === 'Denied' ? 'badge-denied' : 'badge-pending') }}">
              {{ $leaveRequest->status }}
            </span>
          </div>
          <p class="request-reason">{{ $leaveRequest->reason }}</p>
        </article>
      @empty
        <div class="empty-state">
          <h2>No requests yet</h2>
          <p>Your submitted leave requests will appear here.</p>
        </div>
      @endforelse
    </section>
  </div>
@endsection
