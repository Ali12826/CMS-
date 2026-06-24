<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SessionManagerController extends Controller
{
    /**
     * Display the Live Active Users Dashboard.
     * Joins sessions table with users table and decodes each payload.
     */
    public function index()
    {
        $rawSessions = DB::table('sessions')
            ->leftJoin('tbl_admin', 'sessions.user_id', '=', 'tbl_admin.user_id')
            ->select(
                'sessions.id as session_id',
                'sessions.user_id',
                'sessions.ip_address',
                'sessions.user_agent',
                'sessions.payload',
                'sessions.last_activity',
                'tbl_admin.fullname as db_name' // Fixed table and column name
                // 'tbl_admin.email' // Removed unless you know tbl_admin has an email column
            )
            ->orderByDesc('sessions.last_activity')
            ->get();

        $sessions      = [];
        $sharingFlags  = [];   // user_id => count of sessions
        $anomalies     = 0;

        // First pass: count sessions per user to detect sharing
        foreach ($rawSessions as $s) {
            if ($s->user_id) {
                $sharingFlags[$s->user_id] = ($sharingFlags[$s->user_id] ?? 0) + 1;
            }
        }

        // Second pass: build full session data
        foreach ($rawSessions as $s) {
            $payload = $this->decodePayload($s->payload);

            $isGuest    = is_null($s->user_id);
            $isSharing  = !$isGuest && ($sharingFlags[$s->user_id] ?? 1) > 1;
            // Fixed timezone for accurate "Last Seen"
            $lastSeen   = Carbon::createFromTimestamp($s->last_activity, 'Asia/Karachi')->diffForHumans();
            $lastSeenTs = $s->last_activity;
            $isOnline   = (time() - $s->last_activity) < 300; // within 5 min = online
            $currentUrl = $payload['_previous']['url'] ?? ($payload['_previous']['route'] ?? 'Unknown');
            $currentRoute = $payload['_previous']['route'] ?? null;
            $sessionName  = $payload['name'] ?? $s->db_name ?? 'Guest';
            $userRole     = $payload['user_role'] ?? null;
            $deptId       = $payload['user_dept_id'] ?? null;
            $loginTime    = null;
            $sessionAge   = null;

            if (isset($payload['login_time'])) {
                try {
                    $lt = $payload['login_time'];
                    if (is_object($lt) && isset($lt->date)) {
                        $loginTime  = Carbon::parse($lt->date)->format('H:i:s \U\T\C');
                        $sessionAge = Carbon::parse($lt->date)->diffForHumans();
                    }
                } catch (\Exception $e) {}
            }

            // Parse user-agent into human-readable form
            $browserInfo = $this->parseUserAgent($s->user_agent);

            // Detect external IP (non-192.168 / non-10. / non-172.)
            $isExternalIp = !$this->isPrivateIp($s->ip_address);

            if ($isSharing || $isExternalIp) {
                $anomalies++;
            }

            $sessions[] = [
                'session_id'   => $s->session_id,
                'user_id'      => $s->user_id,
                'name'         => $sessionName,
                'ip_address'   => $s->ip_address,
                'is_external_ip'=> $isExternalIp,
                'is_guest'     => $isGuest,
                'is_online'    => $isOnline,
                'is_sharing'   => $isSharing,
                'session_count'=> $sharingFlags[$s->user_id] ?? 0,
                'user_role'    => $userRole,
                'dept_id'      => $deptId,
                'current_url'  => $currentUrl,
                'current_route'=> $currentRoute,
                'last_seen'    => $lastSeen,
                'last_seen_ts' => $lastSeenTs,
                'login_time'   => $loginTime,
                'session_age'  => $sessionAge,
                'browser'      => $browserInfo['browser'],
                'os'           => $browserInfo['os'],
                'device_type'  => $browserInfo['device'],
                'raw_agent'    => $s->user_agent,
            ];
        }

        $stats = [
            'total'     => count($sessions),
            'online'    => collect($sessions)->where('is_online', true)->count(),
            'admins'    => collect($sessions)->where('user_role', 1)->count(),
            'guests'    => collect($sessions)->where('is_guest', true)->count(),
            'anomalies' => $anomalies,
            'sharing'   => collect($sessions)->where('is_sharing', true)->pluck('user_id')->unique()->count(),
        ];

        return view('admin.sessions.index', compact('sessions', 'stats'));
    }

    /**
     * Force-logout a user by deleting their session row.
     * Equivalent to instantly invalidating their session server-side.
     */
    public function revoke(Request $request, $sessionId)
    {
        $session = DB::table('sessions')->where('id', $sessionId)->first();

        if (!$session) {
            return back()->with('error', 'Session not found — it may have already expired.');
        }

        // Safety: prevent admins from revoking their own session
        if ($session->user_id === auth()->id()) {
            return back()->with('error', 'You cannot revoke your own active session.');
        }

        DB::table('sessions')->where('id', $sessionId)->delete();

        // Optional: log this security action
        // activity()->log("Admin revoked session {$sessionId} for user_id {$session->user_id}");

        return back()->with('success', 'Session revoked — the user has been logged out instantly.');
    }

    /**
     * Revoke ALL sessions for a specific user_id.
     * Useful when account sharing is detected.
     */
    public function revokeAll(Request $request, $userId)
    {
        if ($userId == auth()->id()) {
            return back()->with('error', 'You cannot revoke your own sessions.');
        }

        $count = DB::table('sessions')->where('user_id', $userId)->count();
        DB::table('sessions')->where('user_id', $userId)->delete();

        return back()->with('success', "All {$count} session(s) for user #{$userId} have been revoked.");
    }

    /**
     * Decode a Laravel session payload.
     * Laravel stores sessions as base64(serialize(array)).
     *
     * @param  string $payload  The raw payload from DB
     * @return array            Decoded session data
     */
    private function decodePayload(string $payload): array
    {
        try {
            $decoded = base64_decode($payload);
            // PHP's unserialize handles the nested Carbon objects etc.
            $data = @unserialize($decoded);
            return is_array($data) ? $data : [];
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Parse a User-Agent string into browser, OS, and device type.
     * Lightweight — no external library required.
     */
    private function parseUserAgent(?string $ua): array
    {
        if (!$ua) return ['browser' => 'Unknown', 'os' => 'Unknown', 'device' => 'desktop'];

        $browser = 'Unknown';
        $os      = 'Unknown';
        $device  = 'desktop';

        // Browser detection (order matters — Chrome must be before Safari)
        if (str_contains($ua, 'Chrome') && !str_contains($ua, 'Edg') && !str_contains($ua, 'OPR')) {
            preg_match('/Chrome\/([\d.]+)/', $ua, $m);
            $browser = 'Chrome ' . (isset($m[1]) ? explode('.', $m[1])[0] : '');
        } elseif (str_contains($ua, 'Firefox')) {
            preg_match('/Firefox\/([\d.]+)/', $ua, $m);
            $browser = 'Firefox ' . (isset($m[1]) ? explode('.', $m[1])[0] : '');
        } elseif (str_contains($ua, 'Safari') && !str_contains($ua, 'Chrome')) {
            preg_match('/Version\/([\d.]+)/', $ua, $m);
            $browser = 'Safari ' . (isset($m[1]) ? explode('.', $m[1])[0] : '');
        } elseif (str_contains($ua, 'Edg')) {
            $browser = 'Edge';
        }

        // OS detection
        if (str_contains($ua, 'Windows NT'))  $os = 'Windows';
        elseif (str_contains($ua, 'Mac OS X')) $os = 'macOS';
        elseif (str_contains($ua, 'Android'))  $os = 'Android';
        elseif (str_contains($ua, 'Linux'))    $os = 'Linux';
        elseif (str_contains($ua, 'iPhone') || str_contains($ua, 'iPad')) $os = 'iOS';

        // Device type
        if (str_contains($ua, 'Mobile') || str_contains($ua, 'Android'))  $device = 'mobile';
        elseif (str_contains($ua, 'iPad') || str_contains($ua, 'Tablet')) $device = 'tablet';

        return compact('browser', 'os', 'device');
    }

    /**
     * Check whether an IP address is in a private/local range.
     */
    private function isPrivateIp(?string $ip): bool
    {
        if (!$ip) return true;
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) === false;
    }
}

