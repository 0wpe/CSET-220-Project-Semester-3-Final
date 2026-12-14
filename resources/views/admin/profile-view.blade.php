 @extends('layouts.app')

@section('title', 'Admin Profile')

@section('content')

@include('partials.navbar-admin', ['activePage' => 'profile'])

<style>
    * {
        box-sizing: border-box;
    }

    body {
        margin: 0;
        background: var(--color-background);
        font-family: 'Inter', Arial, sans-serif;
        color: var(--color-text);
    }

    .profile-container {
        width: 100%;
        min-width: 0;
        margin: 0;
        padding: clamp(22px, 3vw, 44px) clamp(18px, 3vw, 55px);
    }

    /* Header */

    .back-link {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        margin-bottom: 24px;
        color: var(--color-primary);
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
    }

    /* The sidebar already links to the dashboard on larger screens. */
    @media (min-width: 768px) {
        .back-link {
            display: none;
        }
    }

    .back-link:hover {
        color: var(--color-primary-dark);
        text-decoration: underline;
    }

    .profile-heading {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        gap: 18px;
        flex-wrap: wrap;
    }

    .workspace-label {
        margin-bottom: 7px;
        color: var(--color-primary);
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .8px;
    }

    .profile-title {
        margin: 0;
        color: var(--color-text);
        font-size: clamp(27px, 2.3vw, 35px);
        font-weight: 650;
        line-height: 1.2;
    }

    .profile-subtitle {
        margin: 8px 0 0;
        color: var(--color-muted);
        font-size: 13px;
    }

    .admin-id-label {
        padding: 9px 13px;
        border: 1px solid var(--color-border);
        border-radius: 9px;
        background: var(--color-surface);
        color: var(--color-muted);
        font-size: 12px;
        font-weight: 600;
    }

    /* Messages */

    .success-message,
    .error-message {
        margin-top: 20px;
        padding: 13px 16px;
        border-radius: 10px;
        font-size: 13px;
        line-height: 1.5;
    }

    .success-message {
        background: var(--color-surface-alt);
        border-left: 4px solid var(--color-primary);
        color: var(--color-primary);
    }

    .error-message {
        background: #FCE8E8;
        border-left: 4px solid #B42318;
        color: #B42318;
    }

    /* Profile overview */

    .employee-card {
        position: relative;
        overflow: hidden;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 20px;
        margin-top: 27px;
        padding: 27px 30px;
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 18px;
        box-shadow: 0 3px 12px var(--color-shadow);
    }

    .employee-header {
        display: flex;
        align-items: center;
        gap: 18px;
        min-width: 0;
    }

    .profile-picture,
    .profile-placeholder {
        width: 82px;
        height: 82px;
        border-radius: 50%;
        flex-shrink: 0;
        background: var(--color-surface-alt);
    }

    .profile-picture {
        object-fit: cover;
        border: 3px solid var(--color-surface-alt);
    }

    .profile-placeholder {
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--color-primary);
        font-size: 25px;
        font-weight: 700;
    }

    .employee-name {
        margin: 0;
        color: var(--color-text);
        font-size: clamp(21px, 2vw, 27px);
        font-weight: 650;
        line-height: 1.3;
        overflow-wrap: anywhere;
    }

    .employee-position {
        margin-top: 6px;
        color: var(--color-muted);
        font-size: 13px;
    }

    .employee-card-footer {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .active-badge {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 12px;
        background: var(--color-surface-alt);
        border-radius: 20px;
        color: var(--color-primary);
        font-size: 11px;
        font-weight: 650;
        white-space: nowrap;
    }

    .active-badge::before {
        content: '';
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: var(--color-primary);
    }

    .employment-type {
        color: var(--color-muted);
        font-size: 12px;
        white-space: nowrap;
    }

    /* Edit profile */

    .profile-actions {
        display: flex;
        justify-content: flex-end;
        margin-top: 18px;
    }

    .edit-profile-toggle {
        min-width: 175px;
        padding: 12px 20px;
        border: 1px solid var(--color-primary);
        border-radius: 9px;
        background: var(--color-primary);
        color: #FFFFFF;
        font-family: inherit;
        font-size: 13px;
        font-weight: 650;
        cursor: pointer;
        transition: background .2s ease;
    }

    .edit-profile-toggle:hover {
        background: var(--color-primary-dark);
    }

    .edit-profile-form {
        margin-top: 17px;
        padding: 25px;
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 16px;
    }

    .edit-profile-form[hidden] {
        display: none;
    }

    .edit-form-heading {
        margin: 0 0 5px;
        color: var(--color-text);
        font-size: 18px;
        font-weight: 650;
    }

    .edit-form-description {
        margin: 0 0 22px;
        color: var(--color-muted);
        font-size: 12px;
    }

    .form-group {
        min-width: 0;
        margin-bottom: 17px;
    }

    .form-row {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }

    .form-group label {
        display: block;
        margin-bottom: 7px;
        color: var(--color-muted);
        font-size: 12px;
        font-weight: 600;
    }

    .form-group input {
        width: 100%;
        min-height: 43px;
        padding: 10px 12px;
        border: 1px solid var(--color-border);
        border-radius: 8px;
        background: var(--color-surface);
        font-family: inherit;
        font-size: 13px;
        color: var(--color-text);
    }

    .form-group input:focus {
        outline: none;
        border-color: var(--color-primary);
        box-shadow: 0 0 0 3px var(--color-shadow);
    }

    .form-group input[type="file"] {
        width:100%; max-width:100%; min-height:44px; padding:9px 11px;
        border:1px solid var(--color-border); border-radius:10px;
        background:var(--color-surface); color:var(--color-text);
        font:12px 'Inter',Arial,sans-serif;
    }
    .form-group input[type="file"]::file-selector-button {
        margin-right:10px; padding:8px 12px; border:0; border-radius:7px;
        background:var(--color-surface-alt); color:var(--color-primary);
        font:650 11px 'Inter',Arial,sans-serif; cursor:pointer;
    }
    .picture-controls { display:flex; align-items:center; flex-wrap:wrap; gap:10px; }
    .remove-picture-button { min-height:40px; padding:9px 14px; border:1px solid rgba(198,91,91,.35); border-radius:9px; background:rgba(198,91,91,.08); color:#C65B5B; font:650 12px 'Inter',Arial,sans-serif; cursor:pointer; }
    .remove-picture-button:hover { background:rgba(198,91,91,.15); }

    .current-picture {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 12px;
        color: var(--color-muted);
        font-size: 12px;
    }

    .current-picture img {
        width: 48px;
        height: 48px;
        border: 2px solid var(--color-surface-alt);
        border-radius: 50%;
        object-fit: cover;
    }

    .save-button {
        min-width: 170px;
        min-height: 44px;
        padding: 11px 20px;
        border: none;
        border-radius: 9px;
        background: var(--color-primary);
        color: #FFFFFF;
        font-family: inherit;
        font-size: 13px;
        font-weight: 650;
        cursor: pointer;
    }

    .save-button:hover {
        background: var(--color-primary-dark);
    }

    /* Information sections */

    .profile-details-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.15fr) minmax(0, .85fr);
        gap: 23px;
        align-items: stretch;
        margin-top: 30px;
    }

    .profile-section {
        min-width: 0;
    }

    .section-heading {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0 0 14px;
        color: var(--color-text);
        font-size: 17px;
        font-weight: 650;
    }

    .section-heading::before {
        content: '';
        width: 4px;
        height: 19px;
        flex-shrink: 0;
        border-radius: 4px;
        background: var(--color-primary);
    }

    .details-card,
    .attendance-card {
        height: calc(100% - 36px);
        min-height: 230px;
        padding: 24px;
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 16px;
    }

    .detail-label,
    .attendance-label {
        margin-bottom: 6px;
        color: var(--color-muted);
        font-size: 11px;
        font-weight: 600;
    }

    .detail-value,
    .attendance-value {
        color: var(--color-text);
        font-size: 13px;
        font-weight: 550;
        overflow-wrap: anywhere;
    }

    .detail-divider {
        height: 1px;
        margin: 18px 0;
        background: var(--color-border);
    }

    .detail-grid,
    .attendance-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
    }

    /* Account information */

    .attendance-card {
        background: var(--color-surface-alt);
        border-color: var(--color-border);
    }

    .account-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 42px;
        height: 42px;
        margin-bottom: 22px;
        border-radius: 12px;
        background: var(--color-surface);
        color: var(--color-primary);
        font-size: 19px;
        font-weight: 700;
    }

    .leave-balance {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-top: 28px;
        padding-top: 18px;
        border-top: 1px solid var(--color-border);
        color: var(--color-muted);
        font-size: 12px;
    }

    .leave-days {
        color: var(--color-primary);
        font-size: 12px;
        font-weight: 650;
        text-align: right;
    }

    /* Appearance preferences */

    .appearance-card {
        padding: 24px;
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 16px;
        box-shadow: 0 3px 12px var(--color-shadow);
    }

    .appearance-description {
        margin: 0 0 18px;
        color: var(--color-muted);
        font-size: 12px;
        line-height: 1.6;
    }

    .appearance-form {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .appearance-form select {
        flex: 1;
        min-width: 0;
        min-height: 43px;
        padding: 10px 12px;
        border: 1px solid var(--color-border);
        border-radius: 8px;
        background: var(--color-surface);
        color: var(--color-text);
        font-family: inherit;
        font-size: 13px;
    }

    .appearance-form select:focus {
        outline: none;
        border-color: var(--color-primary);
        box-shadow: 0 0 0 3px var(--color-shadow);
    }

    .appearance-save {
        min-height: 43px;
        padding: 10px 18px;
        border: 1px solid var(--color-primary);
        border-radius: 9px;
        background: var(--color-primary);
        color: #FFFFFF;
        font-family: inherit;
        font-size: 12px;
        font-weight: 650;
        cursor: pointer;
    }

    .appearance-save:hover {
        background: var(--color-primary-dark);
    }

    /* Leave information */

    .upcoming-leave-card {
        min-height: 75px;
        padding: 17px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 12px;
    }

    .upcoming-leave-date {
        color: var(--color-muted);
        font-size: 12px;
        font-weight: 500;
    }

    .approved-badge {
        padding: 6px 11px;
        background: var(--color-surface-alt);
        border-radius: 20px;
        color: var(--color-primary);
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }

    /* Desktop layout */

    @media (min-width: 1200px) {
        .profile-details-grid {
            gap: 28px;
        }

        .details-card,
        .attendance-card {
            padding: 27px;
        }

        /* Appearance sits under account information so the page fits one screen. */
        .profile-details-grid {
            grid-template-rows: auto 1fr;
        }

        .profile-details-grid > .profile-section:first-child {
            grid-row: 1 / span 2;
        }

        .profile-details-grid .attendance-card {
            height: auto;
            min-height: 0;
        }
    }

    /* Tablet and mobile */

    @media (max-width: 900px) {
        .profile-details-grid {
            grid-template-columns: minmax(0, 1fr);
            gap: 22px;
        }

        .details-card,
        .attendance-card {
            height: auto;
            min-height: 0;
        }

        .profile-details-grid > .profile-section:last-child {
            grid-column: auto;
        }
    }

    @media (max-width: 600px) {
        .profile-container {
            padding: 22px 17px 30px;
        }

        .back-link {
            margin-bottom: 20px;
        }

        .admin-id-label {
            display: none;
        }

        .employee-card {
            align-items: flex-start;
            flex-direction: column;
            padding: 20px;
            margin-top: 22px;
            border-radius: 15px;
        }

        .employee-header {
            gap: 13px;
        }

        .profile-picture,
        .profile-placeholder {
            width: 65px;
            height: 65px;
        }

        .profile-placeholder {
            font-size: 21px;
        }

        .employee-name {
            font-size: 20px;
        }

        .employee-position {
            font-size: 12px;
        }

        .employee-card-footer {
            width: 100%;
            justify-content: space-between;
            padding-top: 14px;
            border-top: 1px solid var(--color-border);
        }

        .profile-actions {
            justify-content: stretch;
        }

        .edit-profile-toggle {
            width: 100%;
        }

        .edit-profile-form {
            padding: 18px;
        }

        .form-row {
            grid-template-columns: minmax(0, 1fr);
            gap: 0;
        }

        .save-button {
            width: 100%;
        }

        .profile-details-grid {
            margin-top: 25px;
        }

        .section-heading {
            font-size: 16px;
        }

        .details-card,
        .attendance-card {
            padding: 19px;
            border-radius: 14px;
        }

        .detail-grid,
        .attendance-grid {
            gap: 17px 12px;
        }

        .detail-value,
        .attendance-value {
            font-size: 12px;
        }

        .leave-balance {
            font-size: 11px;
        }
    }

    @media (max-width: 360px) {
        .profile-container {
            padding-left: 13px;
            padding-right: 13px;
        }

        .employee-name {
            font-size: 18px;
        }

        .employee-header {
            gap: 10px;
        }

        .detail-grid,
        .attendance-grid {
            grid-template-columns: minmax(0, 1fr);
        }

        .upcoming-leave-card {
            align-items: flex-start;
            flex-direction: column;
        }
    }
</style>

<main class="profile-container">

    <a href="{{ url('/admin/dashboard') }}" class="back-link">
        ← Back to dashboard
    </a>

    <header class="profile-heading">
        <div>
            <div class="workspace-label">ACCOUNT SETTINGS</div>

            <h1 class="profile-title">Admin profile</h1>

            <p class="profile-subtitle">
                Manage your administrator account and personal information.
            </p>
        </div>

        <div class="admin-id-label">
            ADMIN-{{ str_pad($admin->admin_id, 3, '0', STR_PAD_LEFT) }}
        </div>
    </header>

    @if(session('success'))
        <div class="success-message">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="error-message">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <!-- Profile overview -->

    <section class="employee-card">

        <div class="employee-header">

            @if($admin->user->profile_picture)
                <img
                    src="{{ asset('storage/' . $admin->user->profile_picture) }}"
                    alt="Admin profile picture"
                    class="profile-picture"
                >
            @else
                <div class="profile-placeholder">
                    {{ strtoupper(substr($admin->user->first_name, 0, 1) . substr($admin->user->last_name, 0, 1)) }}
                </div>
            @endif

            <div>
                <h2 class="employee-name">
                    {{ $admin->user->first_name }}
                    {{ $admin->user->last_name }}
                </h2>

                <div class="employee-position">
                    Administrator
                </div>
            </div>

        </div>

        <div class="employee-card-footer">

            <span class="active-badge">
                Admin account
            </span>

            <span class="employment-type">
                Administrator
            </span>

            <button
                type="button"
                class="edit-profile-toggle"
                id="editProfileButton"
                onclick="toggleEditProfile()"
            >
                Edit Profile
            </button>

        </div>

    </section>

    <!-- Edit profile form -->

    <section id="editProfileSection" hidden>

        <form
            action="{{ route('admin.profile.update') }}"
            method="POST"
            enctype="multipart/form-data"
            class="edit-profile-form"
        >

            @csrf
            @method('PUT')
            <input type="hidden" name="remove_profile_picture" id="remove_profile_picture" value="0">

            <h2 class="edit-form-heading">Edit profile information</h2>

            <p class="edit-form-description">
                Update your personal details and profile picture.
            </p>

            <div class="form-row">

                <div class="form-group">
                    <label for="first_name">First name</label>

                    <input
                        type="text"
                        id="first_name"
                        name="first_name"
                        value="{{ old('first_name', $admin->user->first_name) }}"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="last_name">Last name</label>

                    <input
                        type="text"
                        id="last_name"
                        name="last_name"
                        value="{{ old('last_name', $admin->user->last_name) }}"
                        required
                    >
                </div>

            </div>

            <div class="form-group">
                <label for="email">Email address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email', $admin->user->email) }}"
                    required
                >
            </div>

            <div class="form-group">
                <label for="phone_number">Phone number</label>

                <input
                    type="text"
                    id="phone_number"
                    name="phone_number"
                    value="{{ old('phone_number', $admin->user->phone_number) }}"
                >
            </div>

            <div class="form-group">
                <label for="location">Location</label>

                <input
                    type="text"
                    id="location"
                    name="location"
                    value="{{ old('location', $admin->user->location) }}"
                >
            </div>

            <div class="form-group">

                <label for="profile_picture">Profile picture</label>

                @if($admin->user->profile_picture)
                    <div class="current-picture">
                        <img
                            src="{{ asset('storage/' . $admin->user->profile_picture) }}"
                            alt="Current profile picture"
                        >

                        <span>Current profile picture</span>
                    </div>
                @endif

                <div class="picture-controls">
                    <input type="file" id="profile_picture" name="profile_picture" accept="image/jpeg,image/png,image/jpg,image/webp">
                    @if($admin->user->profile_picture)
                        <button type="button" class="remove-picture-button" onclick="removeAdminProfilePicture()">Remove picture</button>
                    @endif
                </div>

            </div>

            <button type="submit" class="save-button">
                Save Changes
            </button>

        </form>

    </section>

    <!-- Profile information -->

    <div class="profile-details-grid">

        <section class="profile-section">

            <h2 class="section-heading">
                Contact & account information
            </h2>

            <div class="details-card">

                <div>
                    <div class="detail-label">Email address</div>

                    <div class="detail-value">
                        {{ $admin->user->email }}
                    </div>
                </div>

                <div class="detail-divider"></div>

                <div class="detail-grid">

                    <div>
                        <div class="detail-label">Phone number</div>

                        <div class="detail-value">
                            {{ $admin->user->phone_number ?? 'Not provided' }}
                        </div>
                    </div>

                    <div>
                        <div class="detail-label">Location</div>

                        <div class="detail-value">
                            {{ $admin->user->location ?? 'Not provided' }}
                        </div>
                    </div>

                </div>

                <div class="detail-divider"></div>

                <div class="detail-grid">

                    <div>
                        <div class="detail-label">Joined</div>

                        <div class="detail-value">
                            {{ $admin->user->hire_date?->format('F j, Y') ?? 'Not provided' }}
                        </div>
                    </div>

                    <div>
                        <div class="detail-label">Account role</div>

                        <div class="detail-value">
                            {{ $admin->user->role }}
                        </div>
                    </div>

                </div>

                <div class="detail-divider"></div>

                <div class="detail-grid">

                    <div>
                        <div class="detail-label">Admin ID</div>

                        <div class="detail-value">
                            {{ $admin->admin_id }}
                        </div>
                    </div>

                    <div>
                        <div class="detail-label">User ID</div>

                        <div class="detail-value">
                            {{ $admin->user->user_id }}
                        </div>
                    </div>

                </div>

            </div>

        </section>

        <section class="profile-section">

            <h2 class="section-heading">
                Account information
            </h2>

            <div class="attendance-card">

                <div class="account-icon">
                    ✓
                </div>

                <div class="attendance-grid">

                    <div>
                        <div class="attendance-label">
                            Account type
                        </div>

                        <div class="attendance-value">
                            Administrator
                        </div>
                    </div>

                    <div>
                        <div class="attendance-label">
                            Account status
                        </div>

                        <div class="attendance-value">
                            Active
                        </div>
                    </div>

                </div>

            </div>

        </section>

        <!-- Appearance preferences -->

        <section class="profile-section">

            <h2 class="section-heading">
                Appearance
            </h2>

            <div class="appearance-card">

                <p class="appearance-description">
                    Choose how you want Tempo to look. Your preference will be saved to your account.
                </p>

                <form
                    action="{{ route('appearance.update') }}"
                    method="POST"
                    class="appearance-form"
                >

                    @csrf

                    <select name="theme_preference" aria-label="Appearance preference">

                        <option value="light"
                            {{ (auth()->user()->theme_preference ?? 'auto') === 'light' ? 'selected' : '' }}>
                            Light
                        </option>

                        <option value="dark"
                            {{ (auth()->user()->theme_preference ?? 'auto') === 'dark' ? 'selected' : '' }}>
                            Dark
                        </option>

                        <option value="auto"
                            {{ (auth()->user()->theme_preference ?? 'auto') === 'auto' ? 'selected' : '' }}>
                            Automatic
                        </option>

                    </select>

                    <button type="submit" class="appearance-save">
                        Save
                    </button>

                </form>

            </div>

        </section>

    </div>

</main>

<script>
    function removeAdminProfilePicture() {
        if (!confirm('Are you sure you want to remove your profile picture?')) return;
        document.getElementById('remove_profile_picture').value = '1';
        document.getElementById('profile_picture').value = '';
        document.querySelector('.edit-profile-form').requestSubmit();
    }

    function toggleEditProfile() {
        const editSection = document.getElementById('editProfileSection');
        const editButton = document.getElementById('editProfileButton');

        editSection.hidden = !editSection.hidden;

        editButton.textContent = editSection.hidden
            ? 'Edit Profile'
            : 'Cancel Editing';
    }

    @if($errors->any())
        document.addEventListener('DOMContentLoaded', function () {
            document.getElementById('editProfileSection').hidden = false;
            document.getElementById('editProfileButton').textContent = 'Cancel Editing';
        });
    @endif
</script>

@endsection