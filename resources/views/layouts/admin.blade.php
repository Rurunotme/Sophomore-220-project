<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>@yield('title', 'Overview') | Employease</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
  <style>
    :root {
      --primary: #6554f5;
      --primary-light: #efecff;
      --background: #f7f8fc;
      --surface: #ffffff;
      --text: #202c46;
      --muted: #737e94;
      --border: #e9ecf3;
      --success: #20865f;
      --fail: #d63649;
      --radius: 8px;
    }

    * { box-sizing: border-box; }

    body {
      margin: 0;
      background: var(--background);
      color: var(--text);
      font-family: Inter, system-ui, sans-serif;
      font-size: 14px;
    }

    button, input, select { font: inherit; }
    button, select { cursor: pointer; }
    a { color: inherit; text-decoration: none; }
    [hidden] { display: none !important; }

    :focus-visible {
      outline: 3px solid var(--primary);
      outline-offset: 3px;
    }

    .app {
      display: grid;
      grid-template-columns: 216px minmax(0, 1fr);
      min-height: 100vh;
    }

    /* Shared sidebar */
    .sidebar {
      position: sticky;
      top: 0;
      display: flex;
      flex-direction: column;
      height: 100vh;
      padding: 28px 16px 20px;
      background: var(--surface);
      border-right: 1px solid var(--border);
    }

    .brand {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 0 8px;
      font-size: 20px;
      font-weight: 750;
      letter-spacing: -.6px;
    }

    .brand-mark {
      display: grid;
      place-items: center;
      width: 30px;
      height: 30px;
      border-radius: 9px;
      background: var(--primary);
      color: white;
      font-size: 23px;
    }

    .nav-label {
      margin: 44px 12px 12px;
      color: var(--muted);
      font-size: 10px;
      font-weight: 600;
      letter-spacing: 1px;
      text-transform: uppercase;
    }

    .navigation {
      display: grid;
      gap: 8px;
    }

    .nav-link {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 12px;
      border-radius: 7px;
      color: var(--muted);
      font-size: 13px;
    }

    .nav-link:hover { background: var(--background); }

    .nav-link[aria-current="page"] {
      background: var(--primary-light);
      color: var(--primary);
      font-weight: 600;
    }

    .nav-icon {
      width: 18px;
      height: 18px;
      flex-shrink: 0;
      fill: none;
      stroke: currentColor;
      stroke-width: 1.6;
      stroke-linecap: round;
      stroke-linejoin: round;
    }

    .count {
      margin-left: auto;
      padding: 2px 5px;
      border-radius: 4px;
      background: var(--primary-light);
      color: var(--primary);
      font-size: 10px;
    }

    .profile {
      display: flex;
      align-items: center;
      gap: 10px;
    }

    /* Sidebar-only spacing, divider, and mobile hide */
    .sidebar .profile {
      margin-top: auto;
      padding: 20px 8px 0;
      border-top: 1px solid var(--border);
    }

    .avatar {
      display: grid;
      place-items: center;
      flex-shrink: 0;
      width: 34px;
      height: 34px;
      border-radius: 50%;
      background: var(--primary-light);
      color: var(--primary);
      font-size: 11px;
      font-weight: 700;
    }

    img.avatar {
      object-fit: cover;
    }

    .admin-profile-trigger {
      display: inline-grid;
      flex: 0 0 34px;
      place-items: center;
      width: 34px;
      height: 34px;
      padding: 0;
      border: 0;
      border-radius: 50%;
      background: transparent;
    }

    .admin-profile-dialog {
      width: min(380px, calc(100% - 32px));
      max-width: 380px;
      padding: 0;
      border: 0;
      border-radius: 12px;
      color: var(--text);
      box-shadow: 0 18px 50px rgba(24, 35, 56, 0.2);
    }

    .admin-profile-dialog::backdrop {
      background: rgba(24, 35, 56, 0.45);
    }

    .admin-profile-modal {
      padding: 24px;
      text-align: center;
    }

    .admin-profile-modal h2 {
      margin: 0 0 6px;
      font-size: 17px;
    }

    .admin-profile-name {
      color: var(--muted);
      font-size: 12px;
    }

    .admin-profile-preview-wrap {
      position: relative;
      width: 96px;
      height: 96px;
      margin: 18px auto;
    }

    .admin-profile-preview {
      display: grid;
      place-items: center;
      width: 96px;
      height: 96px;
      margin: 0;
      overflow: hidden;
      border-radius: 50%;
      background: var(--primary-light);
      color: var(--primary);
      font-size: 30px;
      font-weight: 600;
    }

    .admin-profile-preview img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .admin-profile-remove {
      position: absolute;
      right: -4px;
      bottom: -4px;
      display: grid;
      place-items: center;
      width: 26px;
      height: 26px;
      padding: 0;
      border: 1px solid #9aa2b1;
      border-radius: 50%;
      color: #d92d20;
      background: #fff;
      font-size: 19px;
      font-weight: 700;
      line-height: 1;
    }

    .admin-profile-file {
      display: block;
      width: 100%;
      margin: 16px 0;
      font-size: 12px;
    }

    .admin-profile-error {
      margin: 8px 0;
      color: #b42332;
      font-size: 12px;
    }

    .admin-profile-cancel,
    .admin-profile-save {
      padding: 8px 16px;
      border: 0;
      border-radius: 6px;
      color: var(--primary);
      background: transparent;
    }

    .admin-profile-save {
      color: #fff;
      background: var(--primary);
    }

    .profile strong { display: block; font-size: 12px; }
    .profile small { color: var(--muted); font-size: 10px; }

    /* Shared header */
    .workspace { min-width: 0; }

    .topbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 20px;
      min-height: 72px;
      padding: 16px 32px;
      background: var(--surface);
      border-bottom: 1px solid var(--border);
    }

    .breadcrumb { color: var(--muted); font-size: 12px; }

    main {
      max-width: 1600px;
      margin: 0 auto;
      padding: 32px;
    }

    .page-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 20px;
      margin-bottom: 28px;
    }

    h1 { margin: 0 0 8px; font-size: 28px; letter-spacing: -.8px; }
    h2 { margin: 0 0 6px; font-size: 15px; }
    p { margin: 0; color: var(--muted); font-size: 12px; line-height: 1.6; }

    .actions { display: flex; flex-wrap: wrap; gap: 10px; }

    .button, .select {
      min-height: 36px;
      padding: 8px 14px;
      border: 1px solid var(--border);
      border-radius: 6px;
      background: white;
      color: var(--text);
      font-size: 12px;
    }

    .button-primary {
      background: var(--primary);
      border-color: var(--primary);
      color: white;
    }

    /* Reusable dashboard elements */
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 20px;
      margin-bottom: 24px;
    }

    .card {
      min-width: 0;
      padding: 22px;
      border: 1px solid var(--border);
      border-radius: var(--radius);
      background: var(--surface);
    }

    .stat-value {
      display: block;
      margin: 8px 0 10px;
      font-size: 29px;
      font-weight: 650;
      letter-spacing: -.8px;
    }

    .stat-note { color: var(--muted); font-size: 11px; }
    .positive { color: var(--success); }
    .negative { color: var(--fail); }

    .content-grid {
      display: grid;
      grid-template-columns: minmax(0, 1.9fr) minmax(280px, 1fr);
      gap: 24px;
    }

    .card-heading {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 16px;
      margin-bottom: 22px;
    }

    .text-link { color: var(--primary); font-size: 12px; }

    .chart {
      display: block;
      width: 100%;
      height: 190px;
      overflow: visible;
    }

    .chart-labels {
      display: grid;
      grid-template-columns: repeat(7, 1fr);
      text-align: center;
    }

    .department-layout {
      display: flex;
      align-items: center;
      justify-content: space-around;
      flex-wrap: wrap;
      gap: 24px;
      margin-top: 28px;
    }

    .donut {
      display: grid;
      place-items: center;
      flex-shrink: 0;
      width: 136px;
      height: 136px;
      border-radius: 50%;
      background: #e6e1ff;
    }

    .donut-center {
      display: grid;
      place-content: center;
      width: 94px;
      height: 94px;
      border-radius: 50%;
      background: white;
      text-align: center;
    }

    .donut-center strong { font-size: 26px; }
    .donut-center span { color: var(--muted); font-size: 10px; }

    .legend {
      display: grid;
      gap: 14px;
      min-width: 130px;
      margin: 0;
    }

    .legend div {
      display: flex;
      justify-content: space-between;
      gap: 18px;
      font-size: 11px;
    }

    .legend dt { color: var(--muted); }
    .legend dd { margin: 0; }

    .table-scroll { overflow-x: auto; }

    table {
      width: 100%;
      border-collapse: collapse;
      text-align: left;
      white-space: nowrap;
      font-size: 12px;
    }

    th, td {
      padding: 15px 10px;
      border-bottom: 1px solid var(--border);
    }

    th {
      color: var(--muted);
      font-size: 10px;
      font-weight: 500;
      text-transform: uppercase;
    }

    tbody tr:last-child td { border-bottom: 0; }

    td small {
      display: block;
      margin-top: 4px;
      color: var(--muted);
      font-size: 10px;
    }

    .badge {
      display: inline-block;
      padding: 4px 7px;
      border-radius: 4px;
      background: #fff3d6;
      color: #855b0a;
      font-size: 10px;
    }

    .activity {
      display: grid;
      gap: 24px;
      margin: 24px 0 0;
      padding: 0;
      list-style: none;
    }

    .activity li {
      padding-left: 12px;
      border-left: 2px solid #c9c1ff;
    }

    .activity time {
      display: block;
      margin-bottom: 6px;
      color: var(--muted);
      font-size: 10px;
      text-transform: uppercase;
    }

    .activity strong { display: block; margin-bottom: 4px; font-size: 12px; }

    .empty-state { padding: 48px 24px; text-align: center; }
    .empty-state p { max-width: 460px; margin: 8px auto 0; }

    .logout-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      min-height: 36px;
      padding: 8px 14px;
      background: white;
      color: #d14b5a;
      border: 1px solid var(--border);
      border-radius: 6px;
      font-size: 12px;
      font-weight: 600;
      transition: all 0.2s ease;
    }

    .logout-btn:hover {
      background: #fff1f2;
      border-color: #f5c2c7;
      color: #b42332;
    }

    .logout-btn:active {
      background: #ffe4e6;
      transform: translateY(1px);
    }

    @media (max-width: 1180px) {
      .stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      .content-grid { grid-template-columns: minmax(0, 1fr); }
    }

    @media (max-width: 720px) {
      .app { grid-template-columns: minmax(0, 1fr); }
      .sidebar { position: static; height: auto; padding: 20px 16px; }
      .nav-label { margin-top: 24px; }
      .navigation { display: flex; overflow-x: auto; margin-top: 12px; }
      .nav-link { flex-shrink: 0; }
      .sidebar .profile { display: none; }
      .topbar { min-height: 56px; padding: 12px 20px; }
      main { padding: 24px 16px; }
      .stats-grid { gap: 12px; }
      .card { padding: 18px; }
    }

    @media (max-width: 380px) {
      .stats-grid { grid-template-columns: minmax(0, 1fr); }
    }
  </style>
  @stack('styles')
</head>

<body>
  @php
    $userInitials = collect(explode(' ', trim($user->name)))
      ->filter()
      ->map(fn($name) => strtoupper(substr($name, 0, 1)))
      ->take(2)
      ->join('');
  @endphp

  <!-- Reusable navigation icons -->
  <svg xmlns="http://www.w3.org/2000/svg" width="0" height="0"
       aria-hidden="true" style="position:absolute">
    <defs>
      <symbol id="icon-overview" viewBox="0 0 24 24">
        <rect x="3" y="3" width="7" height="7" rx="1"/>
        <rect x="14" y="3" width="7" height="7" rx="1"/>
        <rect x="3" y="14" width="7" height="7" rx="1"/>
        <rect x="14" y="14" width="7" height="7" rx="1"/>
      </symbol>
      <symbol id="icon-employees" viewBox="0 0 24 24">
        <circle cx="9" cy="8" r="3"/>
        <path d="M3 21v-3a6 6 0 0 1 12 0v3M17 5a3 3 0 0 1 0 6m1 4a5 5 0 0 1 3 5"/>
      </symbol>
      <symbol id="icon-attendance" viewBox="0 0 24 24">
        <rect x="3" y="5" width="18" height="16" rx="2"/>
        <path d="M7 3v4m10-4v4M3 11h18m-13 5 3 3 5-5"/>
      </symbol>
      <symbol id="icon-leave" viewBox="0 0 24 24">
        <rect x="5" y="5" width="14" height="16" rx="2"/>
        <rect x="9" y="3" width="6" height="4" rx="1"/>
        <path d="M9 12h6m-6 4h4"/>
      </symbol>
      <symbol id="icon-payroll" viewBox="0 0 24 24">
        <rect x="3" y="5" width="18" height="14" rx="2"/>
        <path d="M3 10h18m-13 5h3"/>
      </symbol>
    </defs>
  </svg>

  <div class="app">
    <aside class="sidebar">
      <a class="brand" href="{{ route('admin.overview') }}">
        <span class="brand-mark" aria-hidden="true">e</span>
        employease
      </a>

      <p class="nav-label">Workspace</p>

      <nav class="navigation" aria-label="Workspace">
        <a class="nav-link" href="{{ route('admin.overview') }}"
           @if(request()->routeIs('admin.overview')) aria-current="page" @endif>
          <svg class="nav-icon" aria-hidden="true"><use href="#icon-overview"/></svg>
          Overview
        </a>
        <a class="nav-link" href="{{ route('admin.employees') }}"
           @if(request()->routeIs('admin.employees*')) aria-current="page" @endif>
          <svg class="nav-icon" aria-hidden="true"><use href="#icon-employees"/></svg>
          Employees
        </a>
        <a class="nav-link" href="{{ route('admin.attendance') }}"
           @if(request()->routeIs('admin.attendance*')) aria-current="page" @endif>
          <svg class="nav-icon" aria-hidden="true"><use href="#icon-attendance"/></svg>
          Attendance
        </a>
        <a class="nav-link {{ request()->routeIs('admin.scheduling*') ? 'active' : '' }}"
          href="{{ route('admin.scheduling') }}"
          @if(request()->routeIs('admin.scheduling*')) aria-current="page" @endif>
          <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
            <line x1="16" y1="2" x2="16" y2="6"></line>
            <line x1="8" y1="2" x2="8" y2="6"></line>
            <line x1="3" y1="10" x2="21" y2="10"></line>
          </svg>
          Scheduling
        </a>
        <a class="nav-link" href="{{ route('admin.leave-requests') }}"
           @if(request()->routeIs('admin.leave-requests*')) aria-current="page" @endif>
          <svg class="nav-icon" aria-hidden="true"><use href="#icon-leave"/></svg>
          Leave requests
          <span class="count" style='Display:none;'>3</span>
        </a>
        <a class="nav-link" href="{{ route('admin.payroll') }}"
           @if(request()->routeIs('admin.payroll*')) aria-current="page" @endif>
          <svg class="nav-icon" aria-hidden="true"><use href="#icon-payroll"/></svg>
          Payroll
        </a>
      </nav>

      <div class="profile">
        <button
          class="admin-profile-trigger"
          type="button"
          aria-label="Change profile picture"
          data-profile-name="{{ $user->name }}"
          data-upload-url="{{ route('admin.employees.upload-profilePicture', $user->employeeID) }}"
          data-delete-url="{{ route('admin.employees.delete-profilePicture', $user->employeeID) }}"
        >
          <img
            class="avatar"
            src="{{ route('employee.picture', $user->employeeID) }}"
            alt=""
            onerror="this.hidden = true; this.nextElementSibling.hidden = false;"
          >
          <span class="avatar admin-profile-initial" aria-hidden="true" hidden>{{ $userInitials }}</span>
        </button>
        <div>
          <strong>{{ $user->name }}</strong>
          <small>Workspace admin</small>
        </div>
      </div>

      <form id="logoutForm" action="/logout" method="POST">
        @csrf
        <button type="submit" id="logoutBtn" class="logout-btn">
          Logout
        </button>
      </form>
    </aside>

    <div class="workspace">
      <header class="topbar">
        <span class="breadcrumb" id="breadcrumb">@yield('title', 'Overview')</span>
        <button
          class="admin-profile-trigger"
          type="button"
          aria-label="Change profile picture"
          data-profile-name="{{ $user->name }}"
          data-upload-url="{{ route('admin.employees.upload-profilePicture', $user->employeeID) }}"
          data-delete-url="{{ route('admin.employees.delete-profilePicture', $user->employeeID) }}"
        >
          <img
            class="avatar"
            src="{{ route('employee.picture', $user->employeeID) }}"
            alt=""
            onerror="this.hidden = true; this.nextElementSibling.hidden = false;"
          >
          <span class="avatar admin-profile-initial" aria-hidden="true" hidden>{{ $userInitials }}</span>
        </button>
      </header>

      <main id="main-content">
        <!-- SHARED PAGE HEADING -->
        <div class="page-header">
          <div>
            <h1 id="page-title" tabindex="-1">@yield('title', 'Overview')</h1>
            <p id="page-description">@yield('description')</p>
          </div>

          <!-- Page-specific actions -->
          @hasSection('actions')
            <div class="actions">
              @yield('actions')
            </div>
          @endif
        </div>

        <!-- PAGE DATA PANEL -->
        <section aria-labelledby="page-title">
          @yield('content')
        </section>
      </main>
    </div>
  </div>

  <dialog class="admin-profile-dialog" id="admin-profile-dialog" aria-labelledby="admin-profile-title">
    <form id="admin-profile-form" method="POST" enctype="multipart/form-data">
      @csrf
      <div class="admin-profile-modal">
        <h2 id="admin-profile-title">Upload profile picture</h2>
        <p class="admin-profile-name" id="admin-profile-name"></p>
        <div class="admin-profile-preview-wrap">
          <div class="admin-profile-preview">
            <span id="admin-profile-initial" aria-hidden="true"></span>
            <img id="admin-profile-image" alt="" hidden>
          </div>
          <button
            class="admin-profile-remove"
            id="admin-profile-delete"
            type="button"
            aria-label="Remove profile picture"
            title="Remove profile picture"
            hidden
          >&times;</button>
        </div>
        <input
          class="admin-profile-file"
          id="admin-profile-file"
          name="picture"
          type="file"
          accept="image/jpeg,image/png,image/webp"
        >
        <p class="admin-profile-error" id="admin-profile-error" role="status" aria-live="polite" hidden></p>
        <button class="admin-profile-save" id="admin-profile-save" type="button" hidden>Save as profile picture</button>
        <button class="admin-profile-cancel" id="admin-profile-cancel" type="button">Cancel</button>
      </div>
    </form>
  </dialog>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const dialog = document.getElementById('admin-profile-dialog');
      const form = document.getElementById('admin-profile-form');
      const profileName = document.getElementById('admin-profile-name');
      const previewImage = document.getElementById('admin-profile-image');
      const previewInitial = document.getElementById('admin-profile-initial');
      const fileInput = document.getElementById('admin-profile-file');
      const errorMessage = document.getElementById('admin-profile-error');
      const saveButton = document.getElementById('admin-profile-save');
      const deleteButton = document.getElementById('admin-profile-delete');
      const cancelButton = document.getElementById('admin-profile-cancel');
      const profileTriggers = document.querySelectorAll('.admin-profile-trigger');
      let activeTrigger = null;

      function showError(message) {
        errorMessage.textContent = message;
        errorMessage.hidden = false;
      }

      function clearError() {
        errorMessage.textContent = '';
        errorMessage.hidden = true;
      }

      profileTriggers.forEach(function (trigger) {
        trigger.addEventListener('click', function () {
          activeTrigger = trigger;
          profileName.textContent = trigger.dataset.profileName;
          form.action = trigger.dataset.uploadUrl;
          deleteButton.dataset.deleteUrl = trigger.dataset.deleteUrl;
          fileInput.value = '';
          saveButton.hidden = true;
          clearError();

          const image = trigger.querySelector('img');
          const initial = trigger.querySelector('.admin-profile-initial');
          deleteButton.hidden = image.hidden;
          if (!image.hidden) {
            previewImage.src = image.src;
            previewImage.hidden = false;
            previewInitial.hidden = true;
          } else {
            previewInitial.textContent = initial.textContent.trim();
            previewInitial.hidden = false;
            previewImage.hidden = true;
          }

          dialog.showModal();
        });
      });

      fileInput.addEventListener('change', function () {
        const file = fileInput.files[0];
        if (!file) return;

        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
          showError('Please choose a JPG, PNG or WebP image.');
          fileInput.value = '';
          saveButton.hidden = true;
          return;
        }

        if (file.size > 2 * 1024 * 1024) {
          showError('File is too large. Max size is 2MB.');
          fileInput.value = '';
          saveButton.hidden = true;
          return;
        }

        clearError();
        const reader = new FileReader();
        reader.addEventListener('load', function () {
          previewImage.src = reader.result;
          previewImage.hidden = false;
          previewInitial.hidden = true;
          saveButton.hidden = false;
        });
        reader.addEventListener('error', function () {
          showError('The image could not be previewed.');
        });
        reader.readAsDataURL(file);
      });

      saveButton.addEventListener('click', async function () {
        if (!activeTrigger || !fileInput.files[0]) return;

        saveButton.disabled = true;
        try {
          const response = await fetch(form.action, {
            method: 'POST',
            headers: { Accept: 'application/json' },
            body: new FormData(form),
          });
          const result = await response.json();
          if (!response.ok) {
            throw new Error(result.message || 'Upload failed.');
          }

          const imageUrl = new URL(result.url, window.location.origin);
          imageUrl.searchParams.set('v', Date.now().toString());
          profileTriggers.forEach(function (trigger) {
            const image = trigger.querySelector('img');
            image.src = imageUrl.toString();
            image.hidden = false;
            trigger.querySelector('.admin-profile-initial').hidden = true;
          });
          dialog.close();
        } catch (error) {
          showError(error.message || 'Upload failed.');
        } finally {
          saveButton.disabled = false;
        }
      });

      deleteButton.addEventListener('click', async function () {
        if (!activeTrigger || !confirm('Are you sure you want to delete this profile picture?')) return;

        deleteButton.disabled = true;
        try {
          const response = await fetch(deleteButton.dataset.deleteUrl, {
            method: 'DELETE',
            headers: {
              Accept: 'application/json',
              'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
            },
          });
          const result = await response.json();
          if (!response.ok) {
            throw new Error(result.message || 'Could not delete the profile picture.');
          }

          profileTriggers.forEach(function (trigger) {
            trigger.querySelector('img').hidden = true;
            trigger.querySelector('.admin-profile-initial').hidden = false;
          });
          dialog.close();
        } catch (error) {
          showError(error.message || 'Could not delete the profile picture.');
        } finally {
          deleteButton.disabled = false;
        }
      });

      cancelButton.addEventListener('click', function () {
        fileInput.value = '';
        saveButton.hidden = true;
        clearError();
        dialog.close();
      });

      dialog.addEventListener('cancel', function () {
        fileInput.value = '';
        saveButton.hidden = true;
        clearError();
      });
    });
  </script>

  @stack('scripts')
</body>
</html>