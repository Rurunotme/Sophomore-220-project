@if (session('status'))
  <div class="notice notice-success" role="status">{{ session('status') }}</div>
@endif

@if (session('error'))
  <div class="notice notice-error" role="alert">{{ session('error') }}</div>
@endif

<div class="clock-actions">
  @if ($activePunch)
    <form method="POST" action="{{ route('employee.attendance.clock-out') }}">
      @csrf
      <button class="button button-primary" type="submit">Clock out</button>
    </form>
  @else
    <form method="POST"
          action="{{ route('employee.attendance.clock-in') }}"
          data-early-clock-in-form
          data-scheduled-start="{{ $scheduledStart->toIso8601String() }}"
          data-scheduled-shift="{{ $scheduledShiftLabel }}">
      @csrf
      <input type="hidden" name="early_confirmation" value="0">
      <button class="button button-primary" type="submit">Clock in</button>
    </form>
  @endif
</div>

@once
  @push('scripts')
    <script>
      document.querySelectorAll('[data-early-clock-in-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
          const scheduledStart = new Date(form.dataset.scheduledStart);
          if (Number.isNaN(scheduledStart.getTime()) || new Date() >= scheduledStart) {
            return;
          }

          const message = `Are you sure you want to clock in early? Your scheduled shift is ${form.dataset.scheduledShift}.`;
          if (!window.confirm(message)) {
            event.preventDefault();
            return;
          }

          form.querySelector('[name="early_confirmation"]').value = '1';
        });
      });
    </script>
  @endpush
@endonce
