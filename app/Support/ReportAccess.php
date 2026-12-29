<?php

namespace App\Support;

class ReportAccess
{
    // Reports the administrator can allow, one by one. Add future reports here.
    public const REPORTS = [
        'view reports' => ['Summary reports page', 'Counts, purposes, busy hours and the unserved analysis.'],
        'view visitor records' => ['Visitor records and follow-up list', 'Search any visitor, open their timeline, see the follow-up list.'],
        'export reports' => ['CSV downloads', 'Download reports and records as CSV files.'],
        'view all workload' => ["All receptionists' workload", 'Without this, the person sees only their own figure.'],
        'view guard attendance' => ['Guard attendance report', 'Every security officer\'s duties: date, clock-in and clock-out, shift, time worked and present or absent.'],
        'view feedback insights' => ['Visitor feedback insights', 'Scores, trends, weak points and comments from visitors, for the areas the person may see.'],
    ];

    // Which area's data the person may see in reports and records, and who may serve Rig visitors.
    public const AREAS = [
        'view standard house data' => ['Standard House data', 'Reports and records of Standard House visitors.'],
        'view sample house data' => ['Sample House data', 'Reports and records of Sample House (Testing) visitors.'],
        'view rig data' => ['Rig data', 'Reports and records of Rig visitors.'],
        'view all areas' => ['Who is on site: all areas', 'The on-site overview for every area (Standard House, Sample House, Rig). Without this, the person sees only their own area.'],
        'serve rig visitors' => ['Serve Rig visitors at reception', 'Shows a separate "Rig visitors" group on this receptionist\'s dashboard.'],
    ];

    // Staff laptop pages. Check-in at Entry is not listed here: it comes with the Entry Officer role.
    public const STAFF = [
        'manage staff devices' => ['Manage employees and staff devices', 'The employee list, staff device registration and stickers.'],
        'approve device requests' => ['Approve staff device requests', 'Decide requests from Entry when a UNBS device was not checked out.'],
        'view gadgets report' => ['Walk-in gadgets report', 'See personal gadgets registered at Entry with a pre-printed sticker.'],
    ];

    // Belongings and arms left at the Main Gate.
    public const GATE = [
        'verify gate items' => ['Verify items left at the gate', 'The Items to verify screen: approve belongings and arms left at the gate.'],
        'view gate items report' => ['Gate items accountability report', 'Who left arms and belongings, who collected them, and who verified the records.'],
        'view vip visits' => ['View VIP visits', 'See the names and movements of VIPs. Others see only a VIP count.'],
        'manage vip visitors' => ['Register and check out VIP visitors', 'Register a VIP visit and check VIPs out at any checkpoint. Names show only with "View VIP visits".'],
        'approve guard access' => ['Approve guard access requests', 'Decide requests from security guards who need a checkpoint they are not deployed at. A person with this is never limited by deployment.'],
    ];

    // How a person's screen behaves.
    public const SCREENS = [
        'use kiosk mode' => ['Kiosk mode', 'Shows the Kiosk mode switch: large touch layout and on-screen keyboard.'],
    ];

    // Every permission name managed by the User access screen.
    public static function all(): array
    {
        return array_keys(self::REPORTS + self::AREAS + self::STAFF + self::GATE + self::SCREENS);
    }
}