<style>
    /* * ==========================================
     * SIDEBAR SPECIFIC STYLING
     * ==========================================
     */
    .sidebar-wrapper {
        background: linear-gradient(180deg, #0A2342 0%, #051324 100%);
        height: 100%;
        min-height: 100vh;
        color: #ecf0f1;
        box-shadow: 2px 0 15px rgba(0,0,0,0.2);
        display: flex;
        flex-direction: column;
        font-family: 'Inter', sans-serif;
        width: 250px;
        transition: all 0.3s ease-in-out;
        z-index: 999;
    }

    .sidebar-brand {
        padding: 25px 15px;
        text-align: center;
        background: rgba(0,0,0,0.2);
        border-bottom: 1px solid rgba(200, 169, 81, 0.1);
        position: relative;
    }
    .brand-text {
        color: #fff;
        font-weight: 800;
        font-size: 24px;
        letter-spacing: 1px;
        margin-top: 10px;
        display: block;
    }
    .brand-sub {
        color: #C8A951;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 2px;
    }

    .sidebar-user {
        padding: 20px;
        border-bottom: 1px solid rgba(255,255,255,0.05);
        display: flex;
        align-items: center;
        gap: 12px;
        background: rgba(255,255,255,0.02);
    }
    .user-avatar {
        width: 40px;
        height: 40px;
        background: #C8A951;
        color: #0A2342;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 18px;
        box-shadow: 0 0 10px rgba(200, 169, 81, 0.3);
        flex-shrink: 0;
    }
    .user-info span {
        display: block;
        font-size: 14px;
        font-weight: 600;
        color: #fff;
    }
    .user-info small {
        color: #94a3b8;
        font-size: 11px;
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .sidebar-menu {
        list-style: none;
        padding: 0;
        margin: 20px 0;
        flex-grow: 1;
        overflow-y: auto;
    }
    .sidebar-menu li { margin-bottom: 5px; }
    .sidebar-link {
        display: flex;
        align-items: center;
        padding: 12px 25px;
        color: #bdc3c7;
        text-decoration: none;
        transition: all 0.3s ease;
        border-left: 4px solid transparent;
        font-size: 14px;
    }
    .sidebar-link i {
        width: 25px;
        font-size: 16px;
        margin-right: 10px;
        text-align: center;
        transition: transform 0.2s;
    }

    .sidebar-link:hover {
        background: rgba(255,255,255,0.05);
        color: #fff;
        text-decoration: none;
    }
    .sidebar-link:hover i {
        transform: translateX(3px);
        color: #C8A951;
    }
    .sidebar-menu li.active .sidebar-link {
        background: linear-gradient(90deg, rgba(200, 169, 81, 0.15) 0%, transparent 100%);
        border-left-color: #C8A951;
        color: #fff;
        font-weight: 600;
    }
    .sidebar-menu li.active .sidebar-link i {
        color: #C8A951;
    }

    .sidebar-footer {
        padding: 20px;
        border-top: 1px solid rgba(255,255,255,0.05);
    }
    .btn-logout {
        background: rgba(231, 76, 60, 0.1);
        color: #ff6b6b;
        border: 1px solid rgba(231, 76, 60, 0.3);
        width: 100%;
        padding: 10px;
        border-radius: 6px;
        transition: all 0.3s;
        text-align: center;
        display: block;
        font-weight: 600;
    }
    .btn-logout:hover {
        background: #e74c3c;
        color: white;
        border-color: #e74c3c;
        text-decoration: none;
    }

    /* MOBILE RESPONSIVENESS */
    .mobile-toggle {
        display: none;
        position: fixed;
        top: 15px;
        left: 15px;
        z-index: 1001;
        background: #0A2342;
        color: #C8A951;
        border: 1px solid #C8A951;
        padding: 8px 12px;
        border-radius: 4px;
        cursor: pointer;
        box-shadow: 0 2px 10px rgba(0,0,0,0.2);
    }
    .sidebar-close {
        display: none;
        position: absolute;
        top: 10px;
        right: 15px;
        background: transparent;
        border: none;
        color: #fff;
        font-size: 20px;
        cursor: pointer;
    }
    .sidebar-overlay {
        display: none;
        position: fixed;
        top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(0,0,0,0.5);
        z-index: 998;
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    @media (max-width: 768px) {
        .mobile-toggle { display: block; }
        .sidebar-wrapper {
            position: fixed;
            top: 0; left: 0; height: 100vh;
            transform: translateX(-100%);
            width: 260px;
            box-shadow: 5px 0 15px rgba(0,0,0,0.3);
        }
        .sidebar-wrapper.active { transform: translateX(0); }
        .sidebar-close { display: block; }
        .sidebar-overlay.active { display: block; opacity: 1; }
        .sidebar-brand { padding: 15px; }
        .brand-text { font-size: 20px; }
    }
</style>

<button class="mobile-toggle" onclick="toggleSidebar()">
    <i class="fa fa-bars"></i>
</button>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<div class="main-sidebar sidebar-wrapper" id="mainSidebar">

    <button class="sidebar-close" onclick="toggleSidebar()">
        <i class="fa fa-times"></i>
    </button>

    <div class="sidebar-brand">
        <img src="{{ asset('images/logo12.png') }}" alt="CMS Logo" style="height: 60px; width: auto; object-fit: contain;">
        <span class="brand-text">CMS</span>
        <span class="brand-sub">Giga Mall Systems</span>
    </div>

    <div class="sidebar-user">
        <div class="user-avatar">
            {{ substr(Auth::user()?->fullname ?? 'U', 0, 1) }}
        </div>
        <div class="user-info">
            <span>{{ Auth::user()?->fullname ?? 'Guest User' }}</span>
            <small>
                @if(auth()->user()?->user_role == 1)
                    <i class="fa fa-shield" title="Admin"></i> Administrator
                @elseif(auth()->user()?->user_role == 2)
                    <i class="fa fa-user-tag" title="Employee"></i> Employee
                @else
                    <i class="fa fa-user" title="Guest"></i> Guest
                @endif
            </small>
        </div>
    </div>

    {{-- --- LOGIC TO DETERMINE USER ACCESS --- --}}
    @php
        $user = auth()->user();

        // Check if user is an Admin AND belongs to the IT Department
        $isITAdmin = $user && $user->user_role == 1 && $user->department && strtolower($user->department->dept_name) === 'it';

        // Check if user is an Admin BUT DOES NOT belong to IT
        $isNonITAdmin = $user && $user->user_role == 1 && (!$user->department || strtolower($user->department->dept_name) !== 'it');

        // Check if user is a standard employee
        $isEmployee = $user && $user->user_role == 2;
    @endphp

    <ul class="sidebar-menu">
        {{-- TASKS --}}
        <li class="{{ Request::is('tasks*') || Request::is('/') ? 'active' : '' }}">
            <a href="{{ route('tasks.index') }}" class="sidebar-link">
                <i class="fa fa-tasks"></i>
                <span>Tasks Board</span>
            </a>
        </li>

        {{-- ADMIN LINKS: ONLY VISIBLE TO IT ADMINS --}}
        @if($isITAdmin)
            <li class="{{ Request::is('admin/admins*') ? 'active' : '' }}">
                <a href="{{ route('admin.manage') }}" class="sidebar-link">
                    <i class="fa fa-cogs"></i>
                    <span>Manage Admins</span>
                </a>
            </li>
            <li class="{{ Request::is('admin/users*') ? 'active' : '' }}">
                <a href="{{ route('admin.manage.users') }}" class="sidebar-link">
                    <i class="fa fa-users"></i>
                    <span>Manage Employees</span>
                </a>
            </li>

            {{-- ADDED: SESSION MANAGER LINK --}}
            <li class="{{ Request::is('admin/sessions*') ? 'active' : '' }}">
                <a href="{{ route('admin.sessions.index') }}" class="sidebar-link">
                    <i class="fa fa-server"></i>
                    <span>Session Manager</span>
                </a>
            </li>
        @endif

        {{-- REPORTS: VISIBLE TO EVERYONE WITH ROLE 1 or 2 --}}
        @if($isITAdmin || $isNonITAdmin || $isEmployee)
            <li class="{{ Request::is('admin/reports*') || Request::is('admin/employee-report*') ? 'active' : '' }}">
                <a href="{{ route('admin.reports.index') }}" class="sidebar-link">
                    <i class="fa fa-bar-chart"></i>
                    <span>System Reports</span>
                </a>
            </li>
        @endif

        {{-- EMPLOYEE PROFILE: VISIBLE TO EMPLOYEES AND NON-IT ADMINS --}}
        @if($isEmployee || $isNonITAdmin)
            <li class="{{ Request::routeIs('profile.show') ? 'active' : '' }}">
                <a href="{{ route('profile.show') }}" class="sidebar-link">
                    <i class="fa fa-id-card"></i>
                    <span>My Profile</span>
                </a>
            </li>
        @endif
    </ul>

    <div class="sidebar-footer">
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-logout">
                <i class="fa fa-sign-out"></i> Logout
            </button>
        </form>
    </div>

</div>

<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('mainSidebar');
        const overlay = document.getElementById('sidebarOverlay');

        sidebar.classList.toggle('active');
        overlay.classList.toggle('active');
    }
</script>
