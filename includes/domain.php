<?php
/** Business rules for reports, campaigns, points and notifications. */
declare(strict_types=1);

const REPORT_STATUSES = ['Pending', 'Under Review', 'Assigned', 'In Progress', 'Resolved', 'Rejected'];
/** Which status may follow which. */
const REPORT_FLOW = [
    'Pending' => ['Under Review', 'Assigned', 'Rejected'],
    'Under Review' => ['Assigned', 'Rejected'],
    'Assigned' => ['In Progress', 'Under Review', 'Rejected'],
    'In Progress' => ['Resolved', 'Assigned'],
    'Resolved' => ['In Progress'],
    'Rejected' => ['Under Review'],
];
const PRIORITIES = ['Low', 'Medium', 'High', 'Critical'];
const CAMPAIGN_TYPES = ['Tree Plantation', 'Cleanup', 'Plastic-Free', 'Water Conservation', 'Awareness'];
const ARTICLE_CATEGORIES = ['Community Action', 'Plastic', 'Forests', 'Oceans', 'Recycling', 'Air Quality', 'Climate', 'Water'];
const VOLUNTEER_INTERESTS = ['Cleanup', 'Tree Plantation', 'Recycling', 'Awareness', 'Report verification'];
const AVAILABILITY = ['Weekdays', 'Evenings', 'Weekends', 'Flexible'];
const POINTS = ['report_verified' => 20, 'campaign_joined' => 30, 'cleanup_completed' => 50, 'recycling_verified' => 25];
const LEVELS = [['Green Beginner', 0, 'bi-flower1'], ['Eco Supporter', 100, 'bi-flower2'], ['Nature Guardian', 250, 'bi-tree'], ['Green Champion', 500, 'bi-trophy']];

/* ---------- Notifications and points ---------- */
function notify(?int $user_id, string $icon, string $title, string $message, string $link = '', ?string $preference = null): void
{
    if (!$user_id || ($preference && !val("SELECT `$preference` FROM users WHERE id=?", [$user_id]))) {
        return;
    }
    save('notifications', ['user_id' => $user_id, 'icon' => $icon, 'title' => mb_substr($title, 0, 150), 'message' => mb_substr($message, 0, 500), 'link' => $link ?: null]);
}
/** Awards once per activity; the database unique key makes repeats a no-op. */
function award(int $user_id, string $activity, int $ref, string $description): void
{
    $points = POINTS[$activity];
    $st = q('INSERT IGNORE INTO point_transactions (user_id,activity,reference_id,points,description) VALUES (?,?,?,?,?)', [$user_id, $activity, $ref, $points, mb_substr($description, 0, 255)]);
    if ($st->rowCount() === 1) {
        refresh_points($user_id);
        notify($user_id, 'bi-award', "You earned $points points", $description, 'user/green-impact.php');
    }
}
function revoke(int $user_id, string $activity, int $ref): void
{
    if (q('DELETE FROM point_transactions WHERE user_id=? AND activity=? AND reference_id=?', [$user_id, $activity, $ref])->rowCount()) {
        refresh_points($user_id);
    }
}
function refresh_points(int $user_id): void
{
    q('INSERT INTO user_points (user_id,total_points) SELECT ?, COALESCE(SUM(points),0) FROM point_transactions WHERE user_id=? ON DUPLICATE KEY UPDATE total_points=VALUES(total_points)', [$user_id, $user_id]);
}
function level_for(int $points): array
{
    $i = 0;
    foreach (LEVELS as $k => $l) {
        if ($points >= $l[1]) {
            $i = $k;
        }
    }
    $next = LEVELS[$i + 1] ?? null;
    return ['index' => $i, 'name' => LEVELS[$i][0], 'icon' => LEVELS[$i][2], 'next' => $next,
        'progress' => $next ? (int) floor(100 * ($points - LEVELS[$i][1]) / ($next[1] - LEVELS[$i][1])) : 100];
}
function points_of(int $user_id): int
{
    return (int) val('SELECT total_points FROM user_points WHERE user_id=?', [$user_id]);
}
/** Badges are calculated from verified records, never stored or claimed. */
function badges(int $id): array
{
    $n = one("SELECT
        (SELECT COUNT(*) FROM environmental_reports WHERE user_id=? AND is_verified=1) verified,
        (SELECT COUNT(*) FROM environmental_reports WHERE user_id=? AND status='Resolved') resolved,
        (SELECT COUNT(*) FROM campaign_participants WHERE user_id=? AND attendance='Attended') attended,
        (SELECT COUNT(*) FROM recycling_contributions WHERE user_id=? AND status='Verified') recycled", [$id, $id, $id, $id]);
    $b = static fn($name, $icon, $need, $have, $text) => ['name' => $name, 'icon' => $icon, 'need' => $need, 'have' => (int) $have, 'text' => $text, 'earned' => $have >= $need];
    return [
        $b('First Report', 'bi-megaphone', 1, $n['verified'], 'Have a report verified'),
        $b('Watchful Eye', 'bi-binoculars', 5, $n['verified'], 'Have 5 reports verified'),
        $b('Problem Solver', 'bi-check2-circle', 3, $n['resolved'], 'See 3 of your reports resolved'),
        $b('Team Player', 'bi-people', 1, $n['attended'], 'Attend a campaign'),
        $b('Campaign Regular', 'bi-calendar-heart', 5, $n['attended'], 'Attend 5 campaigns'),
        $b('Loop Closer', 'bi-recycle', 3, $n['recycled'], 'Have 3 recycling contributions verified'),
    ];
}

/* ---------- Reports ---------- */
const REPORT_SELECT = 'SELECT r.*, c.name category, c.icon category_icon, u.name reporter, a.name assignee, a.organization_name assignee_org,
    (SELECT file_path FROM report_images i WHERE i.report_id=r.id ORDER BY i.id LIMIT 1) image
    FROM environmental_reports r JOIN environmental_categories c ON c.id=r.category_id
    LEFT JOIN users u ON u.id=r.user_id LEFT JOIN users a ON a.id=r.assigned_to';

/** Build a WHERE clause from filters. $scope adds fixed conditions. */
function report_where(array $f, array $scope = []): array
{
    $w = $scope ? array_keys($scope) : ['1=1'];
    $p = $scope ? array_merge(...array_values($scope)) : [];
    if (($f['q'] ?? '') !== '') {
        $like = like($f['q']);
        $w[] = '(r.title LIKE ? OR r.tracking_id LIKE ? OR r.city LIKE ? OR CONCAT(COALESCE(r.province,r.country),r.country) LIKE ?)';
        array_push($p, $like, $like, $like, $like);
    }
    if (!empty($f['category'])) {
        $w[] = 'r.category_id=?';
        $p[] = (int) $f['category'];
    }
    foreach (['status' => REPORT_STATUSES, 'priority' => PRIORITIES] as $k => $allowed) {
        if (in_array($f[$k] ?? '', $allowed, true)) {
            $w[] = "r.$k=?";
            $p[] = $f[$k];
        }
    }
    return [implode(' AND ', $w), $p];
}
function like(string $s): string
{
    return '%' . addcslashes($s, '%_\\') . '%';
}
/** @return array{rows:array,total:int,page:int,pages:int} */
function paged(string $select, string $from_count, string $where, array $params, string $order, int $per = 9): array
{
    $total = (int) val("SELECT COUNT(*) FROM $from_count WHERE $where", $params);
    $pages = max(1, (int) ceil($total / $per));
    $page = min(max(1, get_int('page', 1)), $pages);
    $rows = all("$select WHERE $where ORDER BY $order LIMIT $per OFFSET " . ($page - 1) * $per, $params);
    return compact('rows', 'total', 'page', 'pages');
}
function can_see_private(array $report): bool
{
    return is_staff() || (uid() && in_array(uid(), [(int) $report['user_id'], (int) $report['assigned_to']], true));
}
/** Public coordinates are rounded to about one kilometre. */
function blur(mixed $coord): ?float
{
    return $coord === null ? null : round((float) $coord, 2);
}
function new_tracking_id(): string
{
    $abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $id = 'GS-' . date('y') . '-';
        for ($i = 0; $i < 6; $i++) {
            $id .= $abc[random_int(0, 31)];
        }
    } while (val('SELECT 1 FROM environmental_reports WHERE tracking_id=?', [$id]));
    return $id;
}
function log_status(int $id, ?string $old, string $new, ?string $note): void
{
    save('report_status_history', ['report_id' => $id, 'old_status' => $old, 'new_status' => $new, 'note' => $note, 'changed_by' => uid()]);
}
/** People who can be given a report: moderators and approved organizations. */
function assignees(): array
{
    return all("SELECT id, name, organization_name, role FROM users WHERE status='active' AND role IN ('moderator','organization') ORDER BY role, name");
}
/** Move a report to a new status and apply every consequence of that change. */
function change_report_status(int $id, string $new, ?int $assignee, ?string $note): void
{
    tx(static function () use ($id, $new, $assignee, $note): void {
        $r = one('SELECT * FROM environmental_reports WHERE id=? FOR UPDATE', [$id]) ?? abort(404);
        $old = $r['status'];
        if ($new !== $old && !in_array($new, REPORT_FLOW[$old], true)) {
            fail("A report cannot move from $old to $new.");
        }
        $data = ['status' => $new];
        if ($new === 'Assigned') {
            if (!$assignee || !in_array($assignee, array_map('intval', array_column(assignees(), 'id')), true)) {
                fail('Please check the highlighted fields.', ['assigned_to' => 'Choose who will handle this report.']);
            }
            if ($new === $old && $assignee === (int) $r['assigned_to']) {
                fail('This report is already assigned to them.');
            }
            $data['assigned_to'] = $assignee;
        } elseif ($new === $old) {
            fail('Choose a different status.');
        }
        if ($new === 'Rejected' && !$note) {
            fail('Please check the highlighted fields.', ['note' => 'Explain why the report is rejected.']);
        }
        if (in_array($new, ['Rejected', 'Under Review'], true)) {
            $data['is_verified'] = 0;
            $data['assigned_to'] = null;
        } else {
            $data['is_verified'] = 1;
        }
        $data['resolved_at'] = $new === 'Resolved' ? date('Y-m-d H:i:s') : null;
        save('environmental_reports', $data, $id);
        log_status($id, $old, $new, $note);
        if ($r['user_id']) {
            $data['is_verified']
                ? award((int) $r['user_id'], 'report_verified', $id, "Verified report {$r['tracking_id']}")
                : revoke((int) $r['user_id'], 'report_verified', $id);
            notify((int) $r['user_id'], 'bi-arrow-repeat', 'Report status: ' . $new, "\"{$r['title']}\" is now $new." . ($note ? " $note" : ''), 'report-details.php?id=' . $r['tracking_id'], 'notify_reports');
        }
        if ($new === 'Assigned') {
            notify($assignee, 'bi-person-check', 'Report assigned to you', "\"{$r['title']}\" needs your attention.", 'report-details.php?id=' . $r['tracking_id']);
        }
    });
}

/* ---------- Campaigns ---------- */
const CAMPAIGN_SELECT = "SELECT c.*, COALESCE(u.organization_name,u.name) organizer,
    (SELECT COUNT(*) FROM campaign_participants p WHERE p.campaign_id=c.id AND p.status='Registered') joined
    FROM campaigns c LEFT JOIN users u ON u.id=c.created_by";

function campaign_phase(array $c): string
{
    $today = date('Y-m-d');
    return $c['status'] !== 'Active' ? $c['status'] : ($today < $c['start_date'] ? 'Upcoming' : ($today > $c['end_date'] ? 'Ended' : 'Ongoing'));
}
function campaign_open(array $c): bool
{
    return $c['status'] === 'Active' && date('Y-m-d') <= $c['end_date'] && $c['joined'] < $c['participant_limit'];
}
function goal_percent(array $c): int
{
    return (int) min(100, floor(100 * $c['goal_current'] / max(1, $c['goal_target'])));
}
/** Staff manage every campaign; organizations manage only their own. */
function managed_campaign(int $id): array
{
    $c = one(CAMPAIGN_SELECT . ' WHERE c.id=?', [$id]) ?? abort(404);
    if (!is_staff() && !(has_role('organization') && (int) $c['created_by'] === uid())) {
        abort(403);
    }
    return $c;
}

/* ---------- Statistics ---------- */
function public_stats(): array
{
    return array_map('intval', one("SELECT
        (SELECT COUNT(*) FROM environmental_reports WHERE is_verified=1) verified,
        (SELECT COUNT(*) FROM environmental_reports WHERE status='Resolved') resolved,
        (SELECT COUNT(*) FROM volunteers) volunteers,
        (SELECT COUNT(*) FROM campaigns WHERE status IN ('Active','Completed')) campaigns,
        (SELECT COUNT(*) FROM recycling_centers WHERE status='Verified') centers,
        (SELECT COUNT(DISTINCT city,country) FROM environmental_reports WHERE status<>'Rejected') cities"));
}
function admin_stats(): array
{
    return array_map('intval', one("SELECT
        (SELECT COUNT(*) FROM users) users,
        (SELECT COUNT(*) FROM environmental_reports) reports,
        (SELECT COUNT(*) FROM environmental_reports WHERE status='Pending') pending,
        (SELECT COUNT(*) FROM environmental_reports WHERE status='Resolved') resolved,
        (SELECT COUNT(*) FROM campaigns WHERE status='Active' AND end_date>=CURDATE()) campaigns,
        (SELECT COUNT(*) FROM volunteers) volunteers,
        (SELECT COUNT(*) FROM recycling_centers) centers,
        (SELECT COUNT(*) FROM articles WHERE status='Published') articles"));
}
function user_stats(int $id): array
{
    return array_map('intval', one("SELECT
        (SELECT COUNT(*) FROM environmental_reports WHERE user_id=?) reports,
        (SELECT COUNT(*) FROM environmental_reports WHERE user_id=? AND status='Resolved') resolved,
        (SELECT COUNT(*) FROM campaign_participants WHERE user_id=? AND status='Registered') campaigns,
        (SELECT COUNT(*) FROM campaign_participants WHERE user_id=? AND attendance='Attended') attended", [$id, $id, $id, $id]))
        + ['points' => points_of($id)];
}
