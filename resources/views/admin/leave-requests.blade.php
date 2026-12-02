@extends('layouts.admin')

@section('title', 'Leave requests')
@section('description', 'Review employee time-off requests and record decisions.')
@section('actions')
  <span class="button">{{ $pendingCount }} pending</span>
@endsection

@push('styles')
  <style>
    .notice { margin-bottom: 18px; padding: 12px 14px; border-radius: 6px; font-size: 12px; }
    .notice-success { color: #176b4b; background: #e7f5ef; }
    .notice-error { color: #b42332; background: #fff1f2; }
    .notice-error ul { margin: 0; padding-left: 18px; }
    .leave-request-list { display: grid; gap: 14px; }
    .leave-request-card { padding: 18px; border: 1px solid var(--border); border-radius: 8px; background: var(--surface); }
    .leave-request-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; }
    .leave-request-heading h2 { margin-bottom: 5px; }
    .leave-request-details { margin-top: 16px; color: var(--muted); line-height: 1.6; overflow-wrap: anywhere; }
    .leave-request-reason { margin-top: 8px; color: var(--text); white-space: pre-line; }
    .leave-request-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 16px; }
    .button-danger { color: #b42332; }
    .status-approved { background: #e7f5ef; color: #176b4b; }
    .status-denied { background: #fff1f2; color: #b42332; }
    .status-pending { background: #fff3d6; color: #855b0a; }
    @media (max-width: 600px) {
      .leave-request-heading { flex-direction: column-reverse; }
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

  <section class="leave-request-list" aria-label="Employee leave requests">
    @forelse ($leaveRequests as $leaveRequest)
      <article class="leave-request-card">
        <div class="leave-request-heading">
          <div>
            <h2>{{ $leaveRequest->employeeName }}</h2>
            <p>{{ $leaveRequest->employeeEmail }}</p>
          </div>
          <span class="badge status-{{ strtolower($leaveRequest->status) }}">
            {{ $leaveRequest->status }}
          </span>
        </div>

        <div class="leave-request-details">
          <strong>{{ $leaveRequest->leaveType }} leave</strong>
          <span>
            · {{ $leaveRequest->leaveDate->format('M j, Y') }}
            to {{ $leaveRequest->returnDate->format('M j, Y') }}
          </span>
          <p class="leave-request-reason">{{ $leaveRequest->reason }}</p>
        </div>

        @if ($leaveRequest->status === 'Pending')
          <div class="leave-request-actions">
            <form method="POST" action="{{ route('admin.leave-requests.update', $leaveRequest->requestID) }}">
              @csrf
              @method('PATCH')
              <input type="hidden" name="status" value="Approved">
              <button class="button button-primary" type="submit">Approve</button>
            </form>

            <form method="POST" action="{{ route('admin.leave-requests.update', $leaveRequest->requestID) }}">
              @csrf
              @method('PATCH')
              <input type="hidden" name="status" value="Denied">
              <button class="button button-danger" type="submit">Deny</button>
            </form>
          </div>
        @endif
      </article>
    @empty
      <div class="card empty-state">
        <h2>No leave requests</h2>
        <p>Employee requests will appear here when submitted.</p>
      </div>
    @endforelse
  </section>
@endsection
