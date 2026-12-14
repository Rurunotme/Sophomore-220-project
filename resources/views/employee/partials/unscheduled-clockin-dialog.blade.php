@once
  @push('styles')
    <style>
      .clockin-dialog {
        width: min(430px, calc(100% - 32px));
        max-width: 430px;
        padding: 0;
        border: 1px solid var(--border, #e5e9f0);
        border-radius: var(--radius, 10px);
        background: var(--surface, #ffffff);
        color: var(--text, #182338);
        box-shadow: 0 18px 44px rgba(32, 44, 70, 0.18);
      }

      .clockin-dialog::backdrop {
        background: rgba(24, 35, 56, 0.4);
      }

      .clockin-dialog-body {
        display: grid;
        gap: 14px;
        padding: 22px;
      }

      .clockin-dialog-header {
        display: flex;
        align-items: flex-start;
        gap: 12px;
      }

      .clockin-dialog-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        width: 36px;
        height: 36px;
        border-radius: 8px;
        background: #fef6e6;
        color: #d97706;
      }

      .clockin-dialog-icon svg {
        width: 20px;
        height: 20px;
        stroke: currentColor;
        fill: none;
        stroke-width: 2;
        stroke-linecap: round;
        stroke-linejoin: round;
      }

      .clockin-dialog-title {
        margin: 0;
        font-size: 16px;
        font-weight: 600;
        color: var(--text, #182338);
      }

      .clockin-dialog-desc {
        margin: 4px 0 0;
        font-size: 13px;
        line-height: 1.5;
        color: var(--muted, #647084);
      }

      .clockin-dialog-note {
        padding: 10px 12px;
        border: 1px solid var(--border, #e5e9f0);
        border-radius: 8px;
        background: var(--background, #f7f8fb);
        font-size: 12px;
        color: var(--text, #182338);
      }

      .clockin-dialog-actions {
        display: flex;
        justify-content: flex-end;
        gap: 8px;
        padding-top: 14px;
        border-top: 1px solid var(--border, #e5e9f0);
      }
    </style>
  @endpush
@endonce

<dialog
  id="unscheduled-clockin-dialog"
  class="clockin-dialog"
  aria-labelledby="unscheduled-dialog-title"
  aria-describedby="unscheduled-dialog-desc"
>
  <div class="clockin-dialog-body">
    <div class="clockin-dialog-header">
      <span class="clockin-dialog-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24">
          <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
          <line x1="12" y1="9" x2="12" y2="13"></line>
          <line x1="12" y1="17" x2="12.01" y2="17"></line>
        </svg>
      </span>
      <div>
        <h2 class="clockin-dialog-title" id="unscheduled-dialog-title">Unscheduled clock-in</h2>
        <p class="clockin-dialog-desc" id="unscheduled-dialog-desc">
          You do not have a shift scheduled for today ({{ now()->format('l, M j, Y') }}). Are you sure you want to clock in?
        </p>
      </div>
    </div>

    <div class="clockin-dialog-note">
      @if ($nextShift)
        Next scheduled shift: <strong>{{ $nextShift['date_label'] }}</strong> ({{ $nextShift['time_range'] }})
      @else
        You currently have no upcoming shifts scheduled.
      @endif
    </div>

    <div class="clockin-dialog-actions">
      <button type="button" class="button" id="unscheduled-cancel-btn">Cancel</button>
      <button type="button" class="button button-primary" id="unscheduled-confirm-btn">Clock in anyway</button>
    </div>
  </div>
</dialog>

@once
  @push('scripts')
    <script>
      (() => {
        const form = document.getElementById('clock-in-form');
        const dialog = document.getElementById('unscheduled-clockin-dialog');
        const confirmedInput = document.getElementById('unscheduled-confirmed-input');
        const cancelBtn = document.getElementById('unscheduled-cancel-btn');
        const confirmBtn = document.getElementById('unscheduled-confirm-btn');

        if (!form || !dialog || !confirmedInput || !cancelBtn || !confirmBtn) return;

        const openDialog = () => {
          if (typeof dialog.showModal === 'function') {
            if (!dialog.open) dialog.showModal();
          } else {
            dialog.setAttribute('open', '');
          }
        };

        const closeDialog = () => {
          if (typeof dialog.close === 'function') {
            if (dialog.open) dialog.close();
          } else {
            dialog.removeAttribute('open');
          }
        };

        form.addEventListener('submit', (event) => {
          const isScheduledToday = form.dataset.scheduledToday === '1';
          if (!isScheduledToday && confirmedInput.value !== '1') {
            event.preventDefault();
            openDialog();
          }
        });

        cancelBtn.addEventListener('click', closeDialog);

        dialog.addEventListener('click', (event) => {
          if (event.target === dialog) {
            closeDialog();
          }
        });

        confirmBtn.addEventListener('click', () => {
          confirmBtn.disabled = true;
          confirmedInput.value = '1';
          form.submit();
        });

        @if (session('confirm_unscheduled_clockin'))
          openDialog();
        @endif
      })();
    </script>
  @endpush
@endonce