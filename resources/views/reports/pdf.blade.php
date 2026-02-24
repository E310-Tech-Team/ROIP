<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Reach4Christ Impact Report</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; color: #333; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #006400; padding-bottom: 10px; }
        .header h1 { color: #006400; margin: 0; font-size: 24px; }
        .header p { color: #666; margin: 5px 0 0; }
        .section-title { color: #006400; border-bottom: 1px solid #D4AF37; padding-bottom: 5px; margin-top: 25px; margin-bottom: 10px; font-size: 14px; font-weight: bold; }
        .stats-grid { width: 100%; margin-bottom: 20px; }
        .stat-box { float: left; width: 23%; background: #f8f9fa; border: 1px solid #ddd; padding: 10px; margin-right: 2%; text-align: center; border-radius: 5px; }
        .stat-value { font-size: 18px; font-weight: bold; color: #006400; display: block; margin-top: 5px; }
        .stat-label { font-size: 10px; text-transform: uppercase; color: #777; }
        .clearfix { clear: both; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        th { background-color: #006400; color: #fff; padding: 8px; text-align: left; font-size: 10px; }
        td { border-bottom: 1px solid #eee; padding: 8px; font-size: 10px; }
        tr:nth-child(even) { background-color: #f9f9f9; }
        .footer { position: fixed; bottom: 0; left: 0; right: 0; font-size: 9px; text-align: center; color: #999; border-top: 1px solid #eee; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Reach4Christ Impact Report</h1>
        <p>Generated on {{ now()->format('F d, Y H:i A') }}</p>
    </div>

    <!-- Summary Stats -->
    <div class="stats-grid">
        <div class="stat-box">
            <span class="stat-label">Totals Souls</span>
            <span class="stat-value">{{ number_format($stats['total_souls']) }}</span>
        </div>
        <div class="stat-box">
            <span class="stat-label">Total Outreaches</span>
            <span class="stat-value">{{ number_format($stats['total_sessions']) }}</span>
        </div>
        <div class="stat-box">
            <span class="stat-label">Attendance</span>
            <span class="stat-value">{{ number_format($stats['total_attendance']) }}</span>
        </div>
        <div class="stat-box" style="margin-right: 0;">
            <span class="stat-label">Rededications</span>
            <span class="stat-value">{{ number_format($stats['total_rededications']) }}</span>
        </div>
        <div class="clearfix"></div>
    </div>

    <!-- Initiative Breakdown -->
    <div class="section-title">Initiative Performance Breakdown</div>
    <table>
        <thead>
            <tr>
                <th>Initiative Name</th>
                <th style="text-align: right;">Sessions</th>
                <th style="text-align: right;">Total Attendance</th>
                <th style="text-align: right;">Souls Saved</th>
            </tr>
        </thead>
        <tbody>
            @foreach($initiativeStats as $stat)
                <tr>
                    <td>{{ $stat->name }}</td>
                    <td style="text-align: right;">{{ number_format($stat->sessions ?? 0) }}</td>
                    <td style="text-align: right;">{{ number_format($stat->attendance) }}</td>
                    <td style="text-align: right; font-weight: bold; color: #006400;">{{ number_format($stat->souls) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Recent Sessions -->
    <div class="section-title">Latest 50 Outreach Sessions</div>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Initiative</th>
                <th>Location</th>
                <th>Light Bearer</th>
                <th style="text-align: right;">Souls</th>
            </tr>
        </thead>
        <tbody>
            @foreach($recentSessions as $session)
                <tr>
                    <td>{{ $session->created_at->format('Y-m-d') }}</td>
                    <td>{{ $session->initiative->name }}</td>
                    <td>
                        {{ $session->location->name ?? 'N/A' }}
                        <br><span style="color: #999; font-size: 8px;">{{ $session->reportState->name ?? $session->location->state->name ?? '' }}</span>
                    </td>
                    <td>
                        {{ $session->user->name ?? 'N/A' }}
                        @if($session->user)
                            <br><span style="color:#666;">{{ $session->user->email ?? '' }}</span>
                            <br><span style="color:#666;">{{ $session->user->phone ?? '' }}</span>
                            <br><span style="color:#999;">Type: {{ $session->user->account_type ?? '' }}</span>
                            <br><span style="color:#999;">State: {{ $session->user->state_of_residence ?? '' }}</span>
                            @if(!empty($session->user->denomination))
                                <br><span style="color:#999;">Denomination: {{ $session->user->denomination }}</span>
                            @endif
                            @if(!empty($session->user->organization_name))
                                <br><span style="color:#999;">Org: {{ $session->user->organization_name }}</span>
                            @endif
	                            <br><span style="color:#999;">
	                                RCCG: {{ ($session->user->is_rccg_member ?? false) ? 'Yes' : 'No' }}
	                                @if($session->user->is_rccg_member)
	                                    @if(trim(($session->user->rccgRegion?->name ?? '') . ' / ' . ($session->user->rccgProvince?->name ?? ''), ' /') !== '')
	                                        ({{ trim(($session->user->rccgRegion?->name ?? '') . ' / ' . ($session->user->rccgProvince?->name ?? ''), ' /') }})
	                                    @endif
	                                @endif
	                            </span>
	                        @endif
	                    </td>
                    <td style="text-align: right; font-weight: bold;">{{ $session->souls_saved }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Confidential Report - Generated by Reach4Christ Platform
    </div>
</body>
</html>
