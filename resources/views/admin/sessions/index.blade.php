@extends('app') @section('title', 'Session Manager — Live Active Users')

@section('content')
<div class="container-fluid" style="padding-top: 20px; padding-bottom: 50px;">

    <style>
        :root {
            --giga-blue: #003366;
            --giga-gold: #FFD700;
            --giga-gold-dark: #ccac00;
            --soft-blue: #e6f0fa;
        }

        /* Stats Cards */
        .stat-card {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            padding: 20px;
            border-top: 4px solid var(--giga-blue);
            transition: transform 0.2s;
        }
        .stat-card:hover { transform: translateY(-3px); }
        .stat-card.gold { border-top-color: var(--giga-gold); }
        .stat-card.red { border-top-color: #d9534f; }
        .stat-card.green { border-top-color: #5cb85c; }

        .stat-label { font-size: 12px; font-weight: 600; text-transform: uppercase; color: #777; margin-bottom: 5px; }
        .stat-value { font-size: 32px; font-weight: 700; color: #333; line-height: 1; }

        /* Status Dots */
        .dot { height: 10px; width: 10px; background-color: #bbb; border-radius: 50%; display: inline-block; margin-right: 5px; }
        .dot.online { background-color: #5cb85c; box-shadow: 0 0 5px #5cb85c; animation: pulse 2s infinite; }
        @keyframes pulse { 0% { transform: scale(0.95); opacity: 0.9; } 50% { transform: scale(1.1); opacity: 1; } 100% { transform: scale(0.95); opacity: 0.9; } }

        /* Filter Buttons */
        .filter-btn { background: #fff; border: 1px solid #ddd; color: #555; padding: 6px 15px; border-radius: 20px; font-size: 13px; font-weight: 600; transition: all 0.2s; }
        .filter-btn.active, .filter-btn:hover { background: var(--giga-blue); border-color: var(--giga-blue); color: #fff; }

        /* Table Enhancements */
        .table-sessions { background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .table-sessions thead th { background: var(--soft-blue); color: var(--giga-blue); font-weight: 600; border-bottom: 2px solid var(--giga-blue); text-transform: uppercase; font-size: 12px; }
        .row-anomaly { background-color: #fff3cd !important; border-left: 4px solid #f0ad4e; }
        .row-guest { opacity: 0.7; }

        /* Badges */
        .role-badge { padding: 3px 8px; border-radius: 4px; font-size: 11px; font-weight: bold; }
        .role-admin { background: var(--soft-blue); color: var(--giga-blue); border: 1px solid var(--giga-blue); }
        .role-user { background: #f5f5f5; color: #555; border: 1px solid #ccc; }
        .role-guest { background: #fcf8e3; color: #8a6d3b; border: 1px solid #faebcc; }

        .btn-revoke { background: #fff; color: #d9534f; border: 1px solid #d9534f; font-size: 12px; font-weight: bold; padding: 4px 10px; border-radius: 4px; transition: all 0.2s; }
        .btn-revoke:hover { background: #d9534f; color: #fff; }
    </style>

    <div class="row" style="margin-bottom: 20px;">
        <div class="col-md-8">
            <h2 style="margin-top: 0; color: var(--giga-blue); font-weight: 700;">
                <i class="fa fa-server"></i> Session Manager
            </h2>
            <p class="text-muted">Live active users on the CMS &bull; Last refreshed {{ now()->setTimezone('Asia/Karachi')->format('h:i:s A') }}</p>
        </div>
        <div class="col-md-4 text-right">
            <a href="{{ route('admin.sessions.index') }}" class="btn btn-default" style="border: 2px solid var(--giga-gold); font-weight:bold;">
                <i class="fa fa-refresh"></i> Refresh Dashboard
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fa fa-check-circle"></i> {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fa fa-times-circle"></i> {{ session('error') }}</div>
    @endif

    @if($stats['anomalies'] > 0)
        <div class="alert alert-warning" style="border-left: 5px solid #d9534f;">
            <strong><i class="fa fa-exclamation-triangle"></i> Security Alert: {{ $stats['anomalies'] }} anomaly detected!</strong><br>
            @if($stats['sharing'] > 0) {{ $stats['sharing'] }} user(s) have multiple active sessions (possible account sharing). @endif
            Review the highlighted rows below.
        </div>
    @endif

    <div class="row" style="margin-bottom: 25px;">
        <div class="col-md-2 col-sm-4 col-xs-6 mb-3">
            <div class="stat-card">
                <div class="stat-label">Total Sessions</div>
                <div class="stat-value text-primary">{{ $stats['total'] }}</div>
            </div>
        </div>
        <div class="col-md-2 col-sm-4 col-xs-6 mb-3">
            <div class="stat-card green">
                <div class="stat-label">Online Now</div>
                <div class="stat-value text-success">{{ $stats['online'] }}</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-4 col-xs-6 mb-3">
            <div class="stat-card gold">
                <div class="stat-label">Admin Logins</div>
                <div class="stat-value" style="color: var(--giga-gold-dark);">{{ $stats['admins'] }}</div>
            </div>
        </div>
        <div class="col-md-2 col-sm-4 col-xs-6 mb-3">
            <div class="stat-card">
                <div class="stat-label">Guests</div>
                <div class="stat-value text-muted">{{ $stats['guests'] }}</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-4 col-xs-6 mb-3">
            <div class="stat-card red">
                <div class="stat-label">Anomalies</div>
                <div class="stat-value text-danger">{{ $stats['anomalies'] }}</div>
            </div>
        </div>
    </div>

    <div style="margin-bottom: 15px;">
        <button class="filter-btn active" onclick="filterRows('all', this)">All Users ({{ $stats['total'] }})</button>
        <button class="filter-btn" onclick="filterRows('online', this)">Online Only</button>
        <button class="filter-btn" onclick="filterRows('anomaly', this)"><i class="fa fa-warning text-warning"></i> Anomalies</button>
        <button class="filter-btn" onclick="filterRows('admin', this)">Admins Only</button>
    </div>

    <div class="table-responsive table-sessions">
        <table class="table table-hover" id="sessions-table" style="margin-bottom: 0;">
            <thead>
                <tr>
                    <th>User Details</th>
                    <th>Status / Role</th>
                    <th>Network (IP)</th>
                    <th>Current Activity</th>
                    <th>Device</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sessions as $s)
                    @php
                        $rowClass = '';
                        if ($s['is_sharing'] || $s['is_external_ip']) $rowClass = 'row-anomaly';
                        elseif ($s['is_guest']) $rowClass = 'row-guest';

                        $isSelf = !$s['is_guest'] && $s['user_id'] == auth()->id();
                    @endphp

                    <tr class="{{ $rowClass }}"
                        data-online="{{ $s['is_online'] ? '1' : '0' }}"
                        data-role="{{ $s['user_role'] }}"
                        data-anomaly="{{ ($s['is_sharing'] || $s['is_external_ip']) ? '1' : '0' }}">

                        <td>
                            <strong style="font-size: 15px;">
                                {{ $s['name'] }}
                                @if($isSelf) <span class="label label-info">You</span> @endif
                            </strong><br>
                            @if(!$s['is_guest'])
                                <small class="text-muted"><i class="fa fa-envelope-o"></i> {{ $s['email'] ?? 'ID: #'.$s['user_id'] }}</small>
                            @else
                                <small class="text-muted">Unauthenticated</small>
                            @endif
                        </td>

                        <td>
                            <div style="margin-bottom: 5px;">
                                @if($s['is_guest']) <span class="role-badge role-guest">Guest</span>
                                @elseif($s['user_role'] == 1) <span class="role-badge role-admin">Admin</span>
                                @else <span class="role-badge role-user">Employee</span> @endif
                            </div>

                            <div>
                                <span class="dot {{ $s['is_online'] ? 'online' : '' }}"></span>
                                <small>{{ $s['is_online'] ? 'Online' : 'Idle' }}</small>
                            </div>

                            @if($s['is_sharing'])
                                <span class="label label-warning" style="margin-top:4px; display:inline-block;"><i class="fa fa-clone"></i> {{ $s['session_count'] }} Sessions</span>
                            @endif
                        </td>

                        <td>
                            <code style="background:transparent; color:#333; font-size:13px;">{{ $s['ip_address'] ?? 'Unknown' }}</code><br>
                            @if($s['is_external_ip'])
                                <small class="text-danger"><i class="fa fa-globe"></i> External Network</small>
                            @else
                                <small class="text-muted"><i class="fa fa-wifi"></i> Local Network</small>
                            @endif
                        </td>

                        <td style="max-width: 250px;">
                            <div style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $s['current_url'] }}">
                                <a href="{{ $s['current_url'] }}" target="_blank" class="text-primary">{{ $s['current_url'] }}</a>
                            </div>
                            <small class="text-muted"><strong>Last active:</strong> {{ $s['last_seen'] }}</small>
                        </td>

                        <td>
                            <div>
                                @if($s['device_type'] === 'mobile') <i class="fa fa-mobile fa-lg"></i>
                                @elseif($s['device_type'] === 'tablet') <i class="fa fa-tablet fa-lg"></i>
                                @else <i class="fa fa-desktop"></i> @endif
                                {{ $s['browser'] }}
                            </div>
                            <small class="text-muted">{{ $s['os'] }}</small>
                        </td>

                        <td style="vertical-align: middle;">
                            @if($isSelf)
                                <span class="text-muted small"><i class="fa fa-lock"></i> Current Session</span>
                            @elseif(!$s['is_guest'])
                                <form method="POST" action="{{ route('admin.sessions.revoke', $s['session_id']) }}" onsubmit="return confirm('Force logout this user?');" style="display:inline;">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-revoke"><i class="fa fa-sign-out"></i> Revoke</button>
                                </form>
                                @if($s['is_sharing'])
                                    <form method="POST" action="{{ route('admin.sessions.revoke-all', $s['user_id']) }}" onsubmit="return confirm('Revoke ALL sessions for this user?');" style="display:inline;">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-warning btn-xs" style="margin-left: 5px;" title="Revoke all instances"><i class="fa fa-ban"></i> All</button>
                                    </form>
                                @endif
                            @else
                                <form method="POST" action="{{ route('admin.sessions.revoke', $s['session_id']) }}" style="display:inline;">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-default btn-xs text-muted">Clear</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted" style="padding: 40px;">
                            <i class="fa fa-lock fa-3x" style="color:#eee; margin-bottom:10px;"></i><br>
                            No active sessions found in the database.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
    function filterRows(type, btn) {
        document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');

        const rows = document.querySelectorAll('#sessions-table tbody tr');
        rows.forEach(row => {
            if (type === 'all') row.style.display = '';
            else if (type === 'online') row.style.display = row.dataset.online === '1' ? '' : 'none';
            else if (type === 'anomaly') row.style.display = row.dataset.anomaly === '1' ? '' : 'none';
            else if (type === 'admin') row.style.display = row.dataset.role === '1' ? '' : 'none';
        });
    }
</script>
@endsection
