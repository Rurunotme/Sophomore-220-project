@extends('layouts.admin')

@section('title', 'Employees')
@section('description', 'Manage your people and employee information.')

@section('actions')
  <button class="button button-primary" id="open-create-employee-dialog" type="button">
    + Add employee
  </button>
@endsection

@push('styles')
  <style>
    .employee-create-error {
      padding: 10px 12px;
      border: 1px solid #f5c2c7;
      border-radius: 6px;
      background: #fff1f2;
      color: var(--fail);
      font-size: 12px;
    }

    .employee-directory {
      overflow: hidden;
      border: 1px solid #e5e9f0;
      border-radius: 8px;
      background: #fff;
    }

    .employee-filters {
      display: grid;
      grid-template-columns: minmax(180px, 1fr) repeat(5, minmax(110px, 130px));
      align-items: center;
      gap: 8px;
      padding: 12px;
      border-bottom: 1px solid #e5e9f0;
    }

    .employee-search,
    .employee-filter {
      width: 100%;
      height: 28px;
      padding: 0 9px;
      border: 1px solid #e5e9f0;
      border-radius: 6px;
      background: #fff;
      color: #182338;
      font: inherit;
      font-size: 10px;
    }

    .employee-search::placeholder {
      color: #182338;
      opacity: 1;
    }

    .employee-filter {
      color: #344054;
    }

    .employee-search:focus-visible,
    .employee-filter:focus-visible {
      outline: none;
    }

    .employee-table-scroll {
      overflow-x: auto;
    }

    .employee-table {
      width: 100%;
      min-width: 800px;
      border-collapse: collapse;
      text-align: left;
      white-space: normal;
      font-size: 10px;
    }

    .employee-table th {
      height: 29px;
      padding: 0 12px;
      background: #f7f8fb;
      color: #647084;
      font-size: 8px;
      font-weight: 500;
      text-transform: uppercase;
    }

    .employee-table td {
      height: 44px;
      padding: 7px 12px;
      border-bottom: 1px solid #e9ecf3;
      color: #182338;
      vertical-align: middle;
    }

    .employee-table tbody tr:last-child td {
      border-bottom: 0;
    }

    .employee-person {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .employee-avatar {
      display: inline-flex;
      flex: 0 0 30px;
      align-items: center;
      justify-content: center;
      width: 30px;
      height: 30px;
      padding: 0;
      border: 0;
      border-radius: 50%;
      overflow: hidden;
      background: #eeeaff;
      color: #6554f5;
      font-size: 10px;
      font-weight: 600;
      cursor: pointer;
    }

    .employee-avatar img {
      display: block;
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .employee-profile-dialog {
      width: min(380px, calc(100% - 32px));
      max-width: 380px;
      padding: 0;
      border: 0;
      border-radius: 12px;
      color: #182338;
      box-shadow: 0 18px 50px rgba(24, 35, 56, 0.2);
    }

    .employee-profile-dialog::backdrop {
      background: rgba(24, 35, 56, 0.45);
    }

    .employee-profile-modal {
      padding: 24px;
      text-align: center;
    }

    .employee-profile-modal h2 {
      margin: 0 0 6px;
      font-size: 17px;
    }

    .employee-profile-name {
      color: #737e94;
      font-size: 12px;
    }

    .employee-profile-preview {
      display: grid;
      place-items: center;
      width: 96px;
      height: 96px;
      margin: 0;
      overflow: hidden;
      border-radius: 50%;
      background: #eeeaff;
      color: #6554f5;
      font-size: 30px;
      font-weight: 600;
    }

    .employee-profile-preview-wrap {
      position: relative;
      width: 96px;
      height: 96px;
      margin: 18px auto;
    }

    .employee-profile-preview-remove {
      position: absolute;
      right: -4px;
      bottom: -4px;
      display: none;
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
      cursor: pointer;
    }

    .employee-profile-preview-wrap:has(#employee-profile-image:not([hidden])) .employee-profile-preview-remove {
      display: grid;
    }

    .employee-profile-preview img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .employee-profile-file {
      display: block;
      width: 100%;
      margin: 16px 0;
      font-size: 12px;
    }

    .employee-profile-error {
      margin: 8px 0;
      color: #b42332;
      font-size: 12px;
    }

    .employee-profile-cancel,
    .employee-profile-save {
      padding: 8px 16px;
      color: #6554f5;
      border: 0;
      background: none;
      border-radius: 6px;
      cursor: pointer;
    }

    .employee-profile-save {
      color: #fff;
      background: #6554f5;
    }

    .employee-profile-cancel:hover {
      background: #f0ecff;
    }

    .employee-person-details {
      min-width: 0;
    }

    .employee-person-name {
      display: block;
      margin-bottom: 3px;
      font-size: 10px;
      font-weight: 500;
    }

    .employee-person-email,
    .employee-joined {
      display: block;
      color: #737e94;
      font-size: 9px;
    }

    .employee-status {
      display: inline-block;
      padding: 3px 7px;
      border-radius: 4px;
      font-size: 9px;
      line-height: 1.2;
    }

    .employee-status-active {
      background: #e7f5ef;
      color: #237d61;
    }

    .employee-status-leave {
      background: #fff3d6;
      color: #845b12;
    }

    .employee-status-inactive {
      background: #f0f2f5;
      color: #647084;
    }

    .employee-status-absent {
      background: #fdeaea;
      color: #b42332;
    }

    .employee-row-actions {
      color: #647084;
      font-size: 15px;
      text-align: center;
    }

    .employee-pagination {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      min-height: 50px;
      padding: 8px 12px;
      border-top: 1px solid #e9ecf3;
    }

    .employee-pagination-summary {
      color: #737e94;
      font-size: 9px;
    }

    .employee-pagination-controls {
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .employee-page-link {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 26px;
      height: 27px;
      padding: 0 9px;
      border: 1px solid #e5e9f0;
      border-radius: 5px;
      background: #fff;
      color: #182338;
      font-size: 10px;
    }

    .employee-page-link-current {
      border-color: #6554f5;
      background: #6554f5;
      color: #fff;
    }

    .employee-page-link-disabled {
      color: #98a2b3;
      cursor: default;
    }

    .employee-empty-state {
      padding: 28px 14px;
      color: #647084;
      font-size: 11px;
      text-align: center;
    }

    .employee-visually-hidden {
      position: absolute;
      width: 1px;
      height: 1px;
      padding: 0;
      margin: -1px;
      overflow: hidden;
      clip: rect(0, 0, 0, 0);
      white-space: nowrap;
      border: 0;
    }

    .employee-edit {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 28px;
      height: 28px;
      padding: 0;
      border: 1px solid transparent;
      border-radius: 6px;
      background: transparent;
      color: var(--muted);
      font-size: 14px;
      line-height: 1;
      transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .employee-edit:hover {
      border-color: var(--border);
      background: var(--primary-light);
      color: var(--primary);
    }

    .employee-edit-dialog {
      width: min(440px, calc(100% - 32px));
      padding: 0;
      border: 1px solid var(--border);
      border-radius: var(--radius);
      background: var(--surface);
      color: var(--text);
      box-shadow: 0 18px 44px rgba(32, 44, 70, 0.18);
    }

    .employee-edit-dialog::backdrop {
      background: rgba(32, 44, 70, 0.4);
    }

    .employee-edit-form {
      display: grid;
      gap: 16px;
      padding: 22px;
    }

    .employee-edit-header {
      padding-bottom: 14px;
      border-bottom: 1px solid var(--border);
    }

    .employee-radio-group {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 10px;
      margin: 0;
      padding: 0;
      border: 0;
    }

    .employee-radio-group legend {
      margin-bottom: 8px;
      padding: 0;
      color: var(--muted);
      font-size: 11px;
      font-weight: 600;
    }

    .employee-radio-option {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 9px 12px;
      border: 1px solid var(--border);
      border-radius: 6px;
      background: var(--surface);
      color: var(--text);
      font-size: 12px;
      font-weight: 500;
      cursor: pointer;
      transition: border-color 0.15s ease, background 0.15s ease, color 0.15s ease;
    }

    .employee-radio-option input {
      margin: 0;
      accent-color: var(--primary);
    }

    .employee-radio-option:hover {
      background: var(--background);
    }

    .employee-radio-option:has(input:checked) {
      border-color: var(--primary);
      background: var(--primary-light);
      color: var(--primary);
    }

    .employee-inactive-note {
      padding: 10px 12px;
      border: 1px solid var(--border);
      border-radius: 6px;
      background: var(--background);
    }

    .reset-filter {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      justify-self: start;
      height: 24px;
      padding: 0 8px;
      border: 1px solid #e5e9f0;
      border-radius: 6px;
      background: #fff;
      color: #344054;
      font-size: 9px;
      font-weight: 500;
      text-decoration: none;
    }

    .reset-filter:hover {
      border-color: #cfd5df;
      background: #f7f8fb;
    }

    .employee-edit-fieldset {
      display: grid;
      gap: 12px;
      margin: 0;
      padding: 0;
      border: 0;
    }

    .employee-edit-fieldset:disabled {
      opacity: 0.55;
    }

    .employee-delete-profile {
      width: fit-content;
      justify-self: start;
      padding: 9px 12px;
      border: 1px solid #b42332; 
      border-radius: 6px;
      color: #fff;
      background: #b42332;
      font: inherit;
      font-size: 12px;
      font-weight: 600;
      cursor: pointer;
    }

    .employee-delete-profile:hover {
      border-color: #912018;
      background: #912018;
    }

    .employee-field {
      display: grid;
      gap: 5px;
    }

    .employee-field label {
      color: var(--text);
      font-size: 11px;
      font-weight: 600;
    }

    .employee-field input,
    .employee-field .select {
      box-sizing: border-box;
      width: 100%;
    }

    .employee-field input {
      min-height: 36px;
      padding: 8px 14px;
      border: 1px solid var(--border);
      border-radius: 6px;
      background: var(--surface);
      color: var(--text);
      font-size: 12px;
    }

    .employee-field input:disabled,
    .employee-field .select:disabled {
      background: var(--background);
      color: var(--muted);
      cursor: not-allowed;
    }

    .employee-edit-actions {
      justify-content: flex-end;
      padding-top: 14px;
      border-top: 1px solid var(--border);
    }

    .employee-edit-actions .button:hover {
      background: var(--background);
    }

    .employee-edit-actions .button-primary:hover {
      border-color: #5343e0;
      background: #5343e0;
    }
    
    .employee-attendance-dash {
      color: #98a2b3;
      font-size: 11px;
    }

    .employee-row-inactive {
      background: #fafbfc;
    }

    .employee-row-inactive .employee-person-name,
    .employee-row-inactive td {
      color: #647084;
    }

    .employee-row-inactive .employee-avatar {
      opacity: 0.65;
    }

    .employee-avatar:disabled {
      cursor: not-allowed;
    }

    .employee-profile-upload {
      display: grid;
      justify-items: center;
      gap: 6px;
      margin: 16px 0;
    }

    .employee-profile-upload-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      min-height: 36px;
      padding: 8px 16px;
      border: 1px solid var(--border);
      border-radius: 6px;
      background: var(--primary-light);
      color: var(--primary);
      font-size: 12px;
      font-weight: 600;
      cursor: pointer;
      transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .employee-profile-upload-btn:hover {
      border-color: var(--primary);
      background: var(--primary);
      color: #fff;
    }

    .employee-profile-upload:has(input:focus-visible) .employee-profile-upload-btn {
      outline: 2px solid var(--primary);
      outline-offset: 2px;
    }

    .employee-profile-filename {
      max-width: 100%;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
      color: var(--muted);
      font-size: 11px;
    }

    .employee-profile-actions {
      display: flex;
      justify-content: center;
      gap: 8px;
      margin-top: 16px;
      padding-top: 14px;
      border-top: 1px solid var(--border);
    }

    .employee-profile-actions .button:hover {
      background: var(--background);
    }

    .employee-profile-actions .button-primary:hover {
      border-color: #5343e0;
      background: #5343e0;
    }

    .employee-warning-banner {
      padding: 10px 12px;
      border: 1px solid #f5c2c7;
      border-radius: 6px;
      background: #fff1f2;
      color: #b42332;
      font-size: 12px;
      line-height: 1.5;
    }

    .button-danger {
      border-color: #b42332;
      background: #b42332;
      color: #fff;
    }

    .employee-edit-actions .button-danger:hover {
      border-color: #912018;
      background: #912018;
      color: #fff;
    }

    @media (max-width: 680px) {
      .employee-filters {
        grid-template-columns: minmax(0, 1fr) minmax(120px, 0.6fr);
      }

      .employee-search-wrap {
        grid-column: 1 / -1;
      }
    }

    @media (min-width: 681px) and (max-width: 900px) {
      .employee-filters {
        grid-template-columns: repeat(3, minmax(0, 1fr));
      }

      .employee-search-wrap {
        grid-column: 1 / -1;
      }
    }

    @media (max-width: 480px) {
      .employee-pagination {
        align-items: flex-start;
        flex-direction: column;
      }

      .employee-filter {
        outline:none;
    }
}
  </style>
@endpush
@push('scripts')
  <script>
    // Profile ----------------------------------------------------------------------------
    document.addEventListener('DOMContentLoaded', function () {
      let clickedProfile; // the profile you clicked
      let originalProfile; // the profile set before you upload a new profile 
      const profileName = document.getElementById('employee-profile-name'); // employee's name

      // Previewing profiles -----
      const previewImage = document.getElementById('employee-profile-image'); // image uploaded
      const previewInitial = document.getElementById('employee-profile-initial'); // employee's initial as a pfp
      // Uploading profiles + messages -----
      const dialog = document.getElementById('employee-profile-dialog'); // button to upload images
      const fileInput = document.getElementById('employee-profile-file'); // file uploaded
      const errorMessage = document.getElementById('employee-profile-error'); // message
      const saveProfileButton = document.getElementById('employee-profile-save'); // save profile
      const deleteProfilePictureButton = document.getElementById('employee-profile-delete');
      const uploadForm = document.getElementById('uploadForm');
      const fileNameLabel = document.getElementById('employee-profile-filename');
      const defaultFileHint = 'JPG, PNG, or WebP · Max 2MB';
      // Show error messages ----
      function showMessage(message) {
        errorMessage.textContent = message;
        errorMessage.hidden = false;
      }
      
      document.querySelectorAll('.employee-avatar').forEach(function (profile) {
        profile.addEventListener('click', function () {
          clickedProfile = this; // profile clicked
          originalProfile = profile.innerHTML; // current profile that's set is the original
          profileName.textContent = profile.dataset.employeeName;
          uploadForm.action = profile.dataset.uploadUrl;
          deleteProfilePictureButton.dataset.deleteUrl = profile.dataset.deleteUrl;
          fileInput.value = '';
          fileNameLabel.textContent = defaultFileHint;
          saveProfileButton.hidden = true;
          deleteProfilePictureButton.hidden = !profile.querySelector('img');
          errorMessage.textContent = '';
          errorMessage.hidden = true;

          const currentImage = profile.querySelector('img');
          if (currentImage) {
            previewImage.src = currentImage.src;
            previewImage.hidden = false;
            previewInitial.hidden = true;
          } else {
            previewImage.hidden = true;
            previewInitial.textContent = profile.textContent.trim();
            previewInitial.hidden = false;
          }

          dialog.showModal();
        });
      });

      // Deleting profile picture -------------------------------
      deleteProfilePictureButton.addEventListener('click', async function () {
        // Confirmation before deleting profile
        if (!confirm("Are you sure you want to delete this profile picture?")) {
        return;
        }
        deleteProfilePictureButton.disabled = true;
        try {
          const response = await fetch(deleteProfilePictureButton.dataset.deleteUrl, {
            method: 'DELETE', headers: {'Accept': 'application/json',
              'X-CSRF-TOKEN': uploadForm.querySelector('input[name="_token"]').value,
            },
          });
          const result = await response.json();

          if (!response.ok) {
            throw new Error(result.message || 'Could not delete the profile picture.');
            return
          }

          const initial = clickedProfile.dataset.employeeName.trim().charAt(0).toUpperCase();
          clickedProfile.textContent = initial;
          originalProfile = clickedProfile.innerHTML;
          previewInitial.textContent = initial;
          previewImage.hidden = true;
          previewInitial.hidden = false;
          fileInput.value = '';
          saveProfileButton.hidden = true;
          deleteProfilePictureButton.hidden = true;
          dialog.close();
          window.location.reload();
        } catch (error) {
          showMessage(error.message || 'Could not delete the profile picture.');
        } finally {
          deleteProfilePictureButton.disabled = false;
        }
      });

      // Event listener for checking image ----------------------------------------------
      fileInput.addEventListener('change', function () {
        const file = fileInput.files[0]; // current file
        const maxProfileSize = 2 * 1024 * 1024; // max file size
        const allowedImageType = ['image/jpeg', 'image/png', 'image/webp']; // allowed types of images
        if (!file) {
          return;
        }   

        saveProfileButton.hidden = true;
        errorMessage.hidden = true;

        // checks image type
        if (!allowedImageType.includes(file.type)) {
          showMessage('Please choose a JPG, PNG or WebP image.');
          fileInput.value = '';
          fileNameLabel.textContent = defaultFileHint;
          return;
        }

        // checks file size
        if (file.size > maxProfileSize) {
          showMessage('File is too large. Max size is 2MB.');
          fileInput.value = '';
          fileNameLabel.textContent = defaultFileHint;
          return;
        }

        
        fileNameLabel.textContent = file.name;
        const reader = new FileReader();
        reader.addEventListener('load', async function () {
          previewImage.src = reader.result;
          saveProfileButton.hidden = false;
          previewImage.hidden = false;
          previewInitial.hidden = true;

          const avatarImage = document.createElement('img');
          avatarImage.src = reader.result;
          avatarImage.alt = '';
          clickedProfile.replaceChildren(avatarImage);
          showMessage('Profile picture preview');
        });
        reader.addEventListener('error', function () {
          showMessage('The image could not be previewed.');
        });
        reader.readAsDataURL(file);
      });

      saveProfileButton.addEventListener('click', async function () {
        const file = fileInput.files[0];
        saveProfileButton.disabled = true;
      if (!file|| !clickedProfile) {
        return;
      }

        try {
          // request upload pf
          const response = await fetch(uploadForm.action, {
            method: 'POST', headers: { 'Accept': 'application/json' },
            body: new FormData(uploadForm) });
          const result = await response.json();
          // failed upload
          if (!response.ok) {
            throw new Error(result.message || 'Upload failed.');
          }

          const imageUrl = new URL(result.url, window.location.origin);
          imageUrl.searchParams.set('v', Date.now().toString());
          clickedProfile.querySelector('img').src = imageUrl.toString();
          originalProfile = clickedProfile.innerHTML;
          showMessage('Profile picture saved.');
          dialog.close();
        } catch (error) {
          showMessage(error.message || 'Upload failed.');
        } finally {
          saveProfileButton.disabled = false;
        }
      });

      // checks for cancelled button getting clicked
      document.getElementById('employee-profile-cancel').addEventListener('click', function () {
        if (clickedProfile) {
          clickedProfile.innerHTML = originalProfile; // reverts profile back to original
        }
        saveProfileButton.hidden = true;
        dialog.close();
      });


      // checks for cancelled button getting clicked
      dialog.addEventListener('cancel', function () {
        if (clickedProfile) {
          clickedProfile.innerHTML = originalProfile;
        }
        saveProfileButton.hidden = true;
      });

      // Edit Employee Profile --------------------------------------------------------------
      const editDialog = document.getElementById('employee-edit-dialog');
      const editForm = document.getElementById('employee-edit-form');
      const adminWarningDialog = document.getElementById('admin-edit-warning-dialog');
      const adminWarningName = document.getElementById('admin-warning-name');
      const adminWarningCancel = document.getElementById('admin-warning-cancel');
      const adminWarningConfirm = document.getElementById('admin-warning-confirm');

      if (editDialog && editForm) {
        const activeRadio = document.getElementById('edit-status-active');
        const inactiveRadio = document.getElementById('edit-status-inactive');
        const inactiveNote = editForm.querySelector('[data-inactive-note]');

        const nameInput = document.getElementById('edit-name');
        const emailInput = document.getElementById('edit-email');
        const phoneInput = document.getElementById('edit-phone');
        const deptSelect = document.getElementById('edit-department');
        const roleInput = document.getElementById('edit-role');
        const cancelEditButton = editForm.querySelector('[data-close-edit-dialog], #employee-edit-cancel');

        let editingAdmin = false;
        let adminWarningConfirmed = false;

        function syncEditableState() {
          const isActive = activeRadio.checked;
          if (inactiveNote) inactiveNote.hidden = isActive;
        }

        document.querySelectorAll('.employee-edit').forEach(function (button) {
          button.addEventListener('click', function () {
            editForm.action = button.dataset.uploadUrl || button.dataset.updateUrl || '';

            if (nameInput) nameInput.value = button.dataset.employeeName || '';
            if (emailInput) emailInput.value = button.dataset.employeeEmail || '';
            if (phoneInput) phoneInput.value = button.dataset.employeePhone || '';
            if (deptSelect) deptSelect.value = button.dataset.departmentId || '';
            if (roleInput) roleInput.value = button.dataset.roleId || '';

            editingAdmin = button.dataset.roleId === '1';
            adminWarningConfirmed = false;

            const isActive = button.dataset.active === '1';
            activeRadio.checked = isActive;
            inactiveRadio.checked = !isActive;
            syncEditableState();

            editDialog.showModal();
          });
        });

        editForm.addEventListener('submit', function (event) {
          if (editingAdmin && !adminWarningConfirmed && adminWarningDialog) {
            event.preventDefault();
            if (adminWarningName) {
              adminWarningName.textContent = nameInput ? nameInput.value.trim() || 'this admin' : 'this admin';
            }
            adminWarningDialog.showModal();
          }
        });

        if (adminWarningCancel && adminWarningDialog) {
          adminWarningCancel.addEventListener('click', function () {
            adminWarningDialog.close();
          });
        }

        if (adminWarningConfirm && adminWarningDialog) {
          adminWarningConfirm.addEventListener('click', function () {
            adminWarningConfirmed = true;
            adminWarningDialog.close();
            editForm.requestSubmit();
          });
        }

        activeRadio.addEventListener('change', syncEditableState);
        inactiveRadio.addEventListener('change', syncEditableState);

        if (cancelEditButton) {
          cancelEditButton.addEventListener('click', function () {
            editDialog.close();
          });
        }
      }

      // Create Employee --------------------------------------------------------------------
      const createDialog = document.getElementById('employee-create-dialog');
      const createForm = document.getElementById('employee-create-form');
      const openCreateButton = document.getElementById('open-create-employee-dialog');

      if (createDialog && createForm && openCreateButton) {
        const cancelCreateButton = createForm.querySelector('[data-close-create-dialog]');

        openCreateButton.addEventListener('click', function () {
          createForm.reset();
          createDialog.showModal();
        });

        if (cancelCreateButton) {
          cancelCreateButton.addEventListener('click', function () {
            createDialog.close();
          });
        }

        // Re-open automatically if server-side validation failed (e.g., duplicate email)
        if (createForm.querySelector('.employee-create-error')) {
          createDialog.showModal();
        }
      }

    });
  </script>

@endpush
@section('content')
  <section class="employee-directory" aria-label="Employee directory">
    <form class="employee-filters" method="GET" action="{{ route('admin.employees') }}">
      <div class="employee-search-wrap">
        <label class="employee-visually-hidden" for="employee-search">Search by name or email</label>
        <input
          class="employee-search" id="employee-search" name="search"
          type="search" value="{{ request('search') }}" placeholder="Search by name or email...">
      </div>

      <!-- Filter by department ------------------------------------------------  -->
      <label class="employee-visually-hidden" for="department-filter">Filter by department</label>
      <select class="employee-filter" id="department-filter" name="department" onchange="this.form.submit()">
        <option value="">Department: All</option>
        @foreach ($departments as $department)
          <option
            value="{{ $department->departmentID }}"
            @selected((string) request('department') === (string) $department->departmentID)>
            {{ $department->departmentName }}
          </option>
        @endforeach
      </select>

      <!-- Filter by designation ------------------------------------------------  -->
      <label class="employee-visually-hidden" for="designation-filter">Filter by designation</label>
      <select class="employee-filter" id="designation-filter" name="designation" onchange="this.form.submit()">
        <option value="">Designation: All</option>
        @foreach ($roles as $role)
          <option
            value="{{ $role->roleID }}"
            @selected((string) request('designation') === (string) $role->roleID)>
            {{ $role->title }}
          </option>
        @endforeach
      </select>

       <!-- Filter by salary ------------------------------------------------  -->
      <label class="employee-visually-hidden" for="salary-filter">Filter by salary</label>
      <select class="employee-filter" id="salary-filter" name="salary" aria-label="Salary filter" onchange="this.form.submit()">
        <option value="" @selected(request('salary') === '')>Salary: All</option>
        <option value="under_25000" @selected(request('salary') === 'under_25000')>Under $25,000</option>
        <option value="25000_49999" @selected(request('salary') === '25000_49999')>$25,000 - $49,999</option>
        <option value="50000_74999" @selected(request('salary') === '50000_74999')>$50,000 - $74,999</option>
        <option value="75000_plus" @selected(request('salary') === '75000_plus')>$75,000 and over</option>
      </select>

       <!-- Filter by attendance ------------------------------------------------  -->
      <label class="employee-visually-hidden" for="attendance-filter">Filter by attendance</label>
      <select class="employee-filter" id="attendance-filter" name="attendance" aria-label="Attendance filter" onchange="this.form.submit()">
        <option value="" @selected(request('attendance') === '')>Attendance: All</option>
        <option value="present" @selected(request('attendance') === 'present')>Present</option>
        <option value="absent" @selected(request('attendance') === 'absent')>Absent</option>
        <option value="leave" @selected(request('attendance') === 'leave')>On leave</option>
      </select>

      <label class="employee-visually-hidden" for="status-filter">Filter by employment status</label>
      <select class="employee-filter" id="status-filter" name="status" onchange="this.form.submit()">
        <option value="">Status: All</option>
        <option value="active" @selected(request('status') === 'active')>Active</option>
        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
      </select>

      <!-- Reset button ------------------------------------------------  -->
      <a class="reset-filter" href="{{ route('admin.employees') }}">Reset</a>
    </form>
      <!-- Employees ------------------------------------------------  -->
    <div id="employee-list-container">
    @if ($employees->isEmpty())
      <div class="employee-empty-state">
        <p>No employee records were found.</p>
      </div>
    @else
      <div class="employee-table-scroll">
        <table class="employee-table">
          <caption class="employee-visually-hidden">Employee directory</caption>
          <thead>
            <tr>
              <th scope="col">Employee</th>
              <th scope="col">Department</th>
              <th scope="col">Designation</th>
              <th scope="col">Account</th>
              <th scope="col">Attendance</th>
              <th scope="col">Joined</th>
              <th scope="col"><span class="employee-visually-hidden">Actions</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($employees as $employee)
              <tr @class(['employee-row-inactive' => !$employee->isCurrentEmployee])>
                <td>
                  <div class="employee-person">
                    <button
                      class="employee-avatar"
                      type="button"
                      @disabled(!$employee->isCurrentEmployee)
                      aria-label="Preview profile picture for {{ $employee->name }}"
                      data-employee-name="{{ $employee->name }}"
                      data-upload-url="{{ route('admin.employees.upload-profilePicture', $employee->employeeID) }}"
                      data-delete-url="{{ route('admin.employees.delete-profilePicture', $employee->employeeID) }}"
                    >
                      @if ($employee->profilePictureID)
                        <img src="{{ route('employee.picture', $employee->employeeID) }}" alt="">
                      @else
                        {{ strtoupper(substr($employee->name, 0, 1)) }}
                      @endif
                    </button>
                    <div class="employee-person-details">
                      <span class="employee-person-name">{{ $employee->name }}</span>
                      <span class="employee-person-email">{{ $employee->email }}</span>
                    </div>
                  </div>
                </td>
                <td>{{ $employee->departmentName ?? 'Not assigned' }}</td>
                <td>{{ $employee->designation ?? 'Not assigned' }}</td>
                <td>
                  @if ($employee->isCurrentEmployee)
                    <span class="employee-status employee-status-active">Active</span>
                  @else
                    <span class="employee-status employee-status-inactive">Inactive</span>
                  @endif
                </td>
                <td>
                  @if (!$employee->isCurrentEmployee || (int) $employee->roleID === 1)
                    <span class="employee-attendance-dash">—</span>
                  @elseif ($employee->hasPunchedToday)
                    <span class="employee-status employee-status-active">Present</span>
                  @elseif ($employee->onLeave)
                    <span class="employee-status employee-status-leave">On leave</span>
                  @else
                    <span class="employee-status employee-status-absent">Absent</span>
                  @endif
                </td>
                <td class="employee-joined">
                  {{ $employee->created_at ? \Carbon\Carbon::parse($employee->created_at)->format('M j, Y') : 'Not recorded' }}
                </td>
                <td class="employee-row-actions">
                  <button
                    class="employee-edit"
                    type="button"
                    aria-label="Edit employee information for {{ $employee->name }}"
                    data-upload-url="{{ route('admin.employees.edit-profile', $employee->employeeID) }}"
                    data-employee-name="{{ $employee->name }}"
                    data-employee-email="{{ $employee->email }}"
                    data-employee-phone="{{ $employee->phone ?? '' }}"
                    data-department-id="{{ $employee->departmentID ?? '' }}"
                    data-role-id="{{ $employee->roleID ?? '' }}"
                    data-active="{{ $employee->isCurrentEmployee ? '1' : '0' }}"
                  >
                    &#8226;&#8226;&#8226;
                  </button>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <footer class="employee-pagination">
        <span class="employee-pagination-summary">
          Showing {{ $employees->firstItem() ?? 0 }}–{{ $employees->lastItem() ?? 0 }}
          of {{ $employees->total() }} employees
        </span>
        <nav class="employee-pagination-controls" aria-label="Employee pages">
          @if ($employees->onFirstPage())
            <span class="employee-page-link employee-page-link-disabled" aria-disabled="true">&larr; Previous</span>
          @else
            <a class="employee-page-link" href="{{ $employees->previousPageUrl() }}">&larr; Previous</a>
          @endif

          @php
            $firstPage = max(1, $employees->currentPage() - 1);
            $lastPage = min($employees->lastPage(), $employees->currentPage() + 1);
          @endphp
          @for ($page = $firstPage; $page <= $lastPage; $page++)
            @if ($page === $employees->currentPage())
              <span class="employee-page-link employee-page-link-current" aria-current="page">{{ $page }}</span>
            @else
              <a class="employee-page-link" href="{{ $employees->url($page) }}">{{ $page }}</a>
            @endif
          @endfor

          @if ($employees->hasMorePages())
            <a class="employee-page-link" href="{{ $employees->nextPageUrl() }}">Next &rarr;</a>
          @else
            <span class="employee-page-link employee-page-link-disabled" aria-disabled="true">Next &rarr;</span>
          @endif
        </nav>
      </footer>
    @endif
    </div>
    <dialog class="employee-profile-dialog" id="employee-profile-dialog" aria-labelledby="employee-profile-title">
      <form id="uploadForm" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="employee-profile-modal">
          <h2 id="employee-profile-title">Upload profile picture</h2>
          <p class="name" id="employee-profile-name"></p>
          <!-- Previewing profile ----------------------------- -->
          <div class="employee-profile-preview-wrap">
            <div class="employee-profile-preview">
              <span id="employee-profile-initial" aria-hidden="true"></span>
              <img id="employee-profile-image" alt="" hidden>
            </div>
            <button
              class="employee-profile-preview-remove"
              id="employee-profile-delete" type="button" aria-label="Remove profile picture" title="Remove profile picture"
            >&times;</button>
          </div>
          <!-- Upload profile ----------------------------- -->
          <div class="employee-profile-upload">
            <input
              class="employee-visually-hidden"
              id="employee-profile-file"
              name="picture"
              type="file"
              accept="image/jpeg,image/png,image/webp"
            >
            <label class="employee-profile-upload-btn" for="employee-profile-file">
              Choose photo
            </label>
            <span class="employee-profile-filename" id="employee-profile-filename">
              JPG, PNG, or WebP · Max 2MB
            </span>
          </div>

          <p class="employee-profile-error" id="employee-profile-error" role="status" aria-live="polite" hidden></p>

          <div class="employee-profile-actions">
            <button class="button" id="employee-profile-cancel" type="button">Cancel</button>
            <button class="button button-primary" id="employee-profile-save" type="button" hidden>
              Save photo
            </button>
          </div>
        </div>
      </form>
    </dialog>

    <dialog class="employee-edit-dialog" id="employee-edit-dialog" aria-labelledby="employee-edit-title">
      <form class="employee-edit-form" id="employee-edit-form" method="POST" action="">
        @csrf

        <div class="employee-edit-header">
          <h2 id="employee-edit-title">Edit employee</h2>
          <p id="employee-edit-subtitle"></p>
        </div>

        <fieldset class="employee-radio-group">
          <legend>Employment status</legend>

          <label class="employee-radio-option">
            <input type="radio" name="isCurrentEmployee" value="1" id="edit-status-active">
            Active
          </label>

          <label class="employee-radio-option">
            <input type="radio" name="isCurrentEmployee" value="0" id="edit-status-inactive">
            Inactive
          </label>
        </fieldset>

        <fieldset class="employee-edit-fieldset" data-edit-fields>
          <div class="employee-field">
            <label for="edit-name">Full name</label>
            <input id="edit-name" name="name" type="text" required>
          </div>

          <div class="employee-field">
            <label for="edit-email">Email</label>
            <input id="edit-email" name="email" type="email" required>
          </div>

          <div class="employee-field">
            <label for="edit-phone">Phone</label>
            <input id="edit-phone" name="phone" type="text" maxlength="20" required>
          </div>

          <div class="employee-field">
            <label for="edit-department">Department</label>
            <select class="select" id="edit-department" name="departmentID" required>
              @foreach ($departments as $department)
                <option value="{{ $department->departmentID }}">
                  {{ $department->departmentName }}
                </option>
              @endforeach
            </select>
          </div>

          <div class="employee-field">
            <label for="edit-role">Role</label>
            <select class="select" id="edit-role" name="roleID" required>
              @foreach ($roles as $role)
                <option value="{{ $role->roleID }}">{{ $role->title }}</option>
              @endforeach
            </select>
          </div>
        </fieldset>

        <div class="actions employee-edit-actions">
          <button class="button" type="button" data-close-edit-dialog>Cancel</button>
          <button class="button button-primary" type="submit">Save changes</button>
        </div>
      </form>
    </dialog>

    <dialog class="employee-edit-dialog" id="admin-edit-warning-dialog" aria-labelledby="admin-warning-title">
      <div class="employee-edit-form">
        <div class="employee-edit-header">
          <h2 id="admin-warning-title">Confirm admin changes</h2>
          <p>You are about to modify another workspace admin account.</p>
        </div>

        <div class="employee-warning-banner">
          Changing <strong id="admin-warning-name"></strong>'s role, status, or details may affect their admin access to Employease.
        </div>

        <div class="actions employee-edit-actions">
          <button class="button" type="button" id="admin-warning-cancel">Go back</button>
          <button class="button button-danger" type="button" id="admin-warning-confirm">Yes, save changes</button>
        </div>
      </div>
    </dialog>

    <dialog class="employee-edit-dialog" id="employee-create-dialog" aria-labelledby="employee-create-title">
      <form class="employee-edit-form" id="employee-create-form" method="POST" action="{{ route('admin.employees.store') }}">
        @csrf
        <input type="hidden" name="_form" value="create">

        <div class="employee-edit-header">
          <h2 id="employee-create-title">Add employee</h2>
          <p>Create a new employee account and assign their role.</p>
        </div>

        @if ($errors->any() && old('_form') === 'create')
          <p class="employee-create-error" role="alert">{{ $errors->first() }}</p>
        @endif

        <div class="employee-edit-fieldset">
          <div class="employee-field">
            <label for="create-name">Full name</label>
            <input id="create-name" name="name" type="text" maxlength="255" value="{{ old('_form') === 'create' ? old('name') : '' }}" required>
          </div>

          <div class="employee-field">
            <label for="create-email">Email</label>
            <input id="create-email" name="email" type="email" maxlength="255" value="{{ old('_form') === 'create' ? old('email') : '' }}" required>
          </div>

          <div class="employee-field">
            <label for="create-phone">Phone</label>
            <input id="create-phone" name="phone" type="text" maxlength="20" value="{{ old('_form') === 'create' ? old('phone') : '' }}" required>
          </div>

          <div class="employee-field">
            <label for="create-password">Password</label>
            <input id="create-password" name="password" type="password" minlength="8" autocomplete="new-password" required>
          </div>

          <div class="employee-field">
            <label for="create-department">Department</label>
            <select class="select" id="create-department" name="departmentID" required>
              @foreach ($departments as $department)
                <option
                  value="{{ $department->departmentID }}"
                  @selected(old('_form') === 'create' && (string) old('departmentID') === (string) $department->departmentID)>
                  {{ $department->departmentName }}
                </option>
              @endforeach
            </select>
          </div>



          <div class="employee-field">
            <label for="create-role">Role</label>
            <select class="select" id="create-role" name="roleID" required>
              @foreach ($roles as $role)
                <option
                  value="{{ $role->roleID }}"
                  @selected(old('_form') === 'create' && (string) old('roleID') === (string) $role->roleID)>
                  {{ $role->title }}
                </option>
              @endforeach
            </select>
          </div>
        </div>

        <div class="actions employee-edit-actions">
          <button class="button" type="button" data-close-create-dialog>Cancel</button>
          <button class="button button-primary" type="submit">Create employee</button>
        </div>
      </form>
    </dialog>
  </section>
@endsection
  


