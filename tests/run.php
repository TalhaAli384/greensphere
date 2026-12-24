<?php
/**
 * End-to-end tests over HTTP. Creates temporary accounts and removes everything afterwards.
 *   php tests/run.php http://localhost/GreenSphere
 * Use a local copy only. Rate limit records are cleared.
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/../includes/init.php';
$base = rtrim($argv[1] ?? 'http://localhost/GreenSphere', '/');
if (!in_array(parse_url($base, PHP_URL_HOST), ['localhost', '127.0.0.1'], true)) {
    exit("Run these tests against a local copy only.\n");
}
$pass = 0;
$failed = [];
function check(string $what, bool $ok, mixed $detail = ''): void
{
    global $pass, $failed;
    if ($ok) {
        $pass++;
    } else {
        $failed[] = $what . ($detail !== '' ? '  [' . excerpt(is_string($detail) ? strip_tags($detail) : json_encode($detail), 220) . ']' : '');
    }
}
/** A browser: keeps cookies and the CSRF token. */
final class Client
{
    public string $jar;
    public string $csrf = '';
    public int $code = 0;
    public string $body = '';
    public string $head = '';
    public function __construct(private string $base)
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'gs');
    }
    public function handle(string $path, ?array $post = null, bool $ajax = true, bool $csrf = true): CurlHandle
    {
        $h = curl_init($this->base . '/' . $path);
        $headers = $ajax ? ['X-Requested-With: XMLHttpRequest'] : [];
        if ($post !== null) {
            curl_setopt_array($h, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => array_filter($post, static fn($v) => !is_array($v)) + self::flat($post)]);
            if ($csrf) {
                $headers[] = 'X-CSRF-Token: ' . $this->csrf;
            }
        }
        curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_HTTPHEADER => $headers, CURLOPT_TIMEOUT => 20]);
        return $h;
    }
    private static function flat(array $post): array
    {
        $o = [];
        foreach ($post as $k => $v) {
            if (is_array($v)) {
                foreach ($v as $i => $x) {
                    $o["{$k}[$i]"] = $x;
                }
            }
        }
        return $o;
    }
    private function run(CurlHandle $h): string
    {
        $raw = (string) curl_exec($h);
        $this->code = curl_getinfo($h, CURLINFO_RESPONSE_CODE);
        $n = curl_getinfo($h, CURLINFO_HEADER_SIZE);
        $this->head = substr($raw, 0, $n);
        $this->body = substr($raw, $n);
        curl_close($h); // writes the cookie jar
        unset($h);
        return $this->body;
    }
    public function get(string $path, bool $ajax = false): string
    {
        $this->run($this->handle($path, null, $ajax));
        if (preg_match('/<meta name="csrf" content="([a-f0-9]+)"/', $this->body, $m)) {
            $this->csrf = $m[1];
        }
        return $this->body;
    }
    public function post(string $path, array $data, bool $csrf = true): array
    {
        $this->run($this->handle($path, $data, true, $csrf));
        return json_decode($this->body, true) ?? ['ok' => null, 'raw' => $this->body];
    }
    public function login(string $email, string $pw): array
    {
        $this->get('auth/login.php');
        $r = $this->post('auth/login.php', ['email' => $email, 'password' => $pw]);
        $this->get('index.php');
        return $r;
    }
}
$tag = 'test' . bin2hex(random_bytes(3));
$pw = 'Testing123';
$ids = [];
$mail = static fn(string $n): string => "$tag-$n@greensphere.example";
$clean = static function () use ($tag): void {
    $like = "$tag-%";
    foreach (all('SELECT file_path FROM report_images i JOIN environmental_reports r ON r.id=i.report_id JOIN users u ON u.id=r.user_id WHERE u.email LIKE ?', [$like]) as $f) {
        delete_upload($f['file_path']);
    }
    q('DELETE r FROM environmental_reports r JOIN users u ON u.id=r.user_id WHERE u.email LIKE ?', [$like]);
    q('DELETE c FROM campaigns c JOIN users u ON u.id=c.created_by WHERE u.email LIKE ?', [$like]);
    q('DELETE c FROM recycling_centers c JOIN users u ON u.id=c.submitted_by WHERE u.email LIKE ?', [$like]);
    q('DELETE a FROM articles a JOIN users u ON u.id=a.author_id WHERE u.email LIKE ?', [$like]);
    q('DELETE FROM users WHERE email LIKE ?', [$like]);
    q('DELETE FROM contact_messages WHERE email LIKE ?', [$like]);
    q('DELETE FROM newsletter_subscribers WHERE email LIKE ?', [$like]);
    q('DELETE FROM environmental_categories WHERE name LIKE ?', ["$tag%"]);
    q('DELETE FROM notifications WHERE message LIKE ?', ["%$tag%"]);
    q('DELETE FROM rate_limits');
};
register_shutdown_function(static function () use ($clean, &$pass, &$failed): void {
    $clean();
    echo "\n$pass passed, " . count($failed) . " failed\n" . ($failed ? '  - ' . implode("\n  - ", $failed) . "\n" : '');
    exit($failed ? 1 : 0);
});
q('DELETE FROM rate_limits');
foreach (['admin' => 'admin', 'mod' => 'moderator', 'org' => 'organization', 'org2' => 'organization', 'a' => 'user', 'b' => 'user', 'c' => 'user'] as $n => $role) {
    $ids[$n] = save('users', ['name' => "Test $n", 'email' => $mail($n), 'role' => $role, 'status' => 'active', 'organization_name' => $role === 'organization' ? "Org $n" : null, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT)]);
    save('user_points', ['user_id' => $ids[$n]]);
    $$n = new Client($base);
    check("sign in as $n", ($$n->login($mail($n), $pw)['ok'] ?? null) === true, $$n->body);
}
$guest = new Client($base);
if ($failed) {
    echo "Cannot sign in, so the remaining tests were not run. Is the site running at $base?\n";
    exit(1);
}
$pts = static fn(string $n): int => points_of($ids[$n]);
$broken = '/(Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>|Undefined (variable|array key)|could not load this page/i';
$log = ROOT . '/storage/logs/php-error.log';
$log_size = is_file($log) ? filesize($log) : 0;

echo "Pages and access\n";
$article = (int) val("SELECT id FROM articles WHERE status='Published' LIMIT 1");
$draft = (int) val("SELECT id FROM articles WHERE status='Draft' LIMIT 1");
$public = ['index.php', 'about.php', 'reports.php', 'campaigns.php', 'campaign-details.php?id=1', 'report-details.php?id=GS-26-K7M2QX', 'recycling-centers.php', 'map.php', 'articles.php', "article-details.php?id=$article", 'volunteer.php', 'contact.php', 'privacy.php', 'terms.php', 'auth/login.php', 'auth/register.php', 'auth/forgot-password.php'];
$user = array_map(static fn($f) => 'user/' . basename($f), glob(ROOT . '/user/*.php'));
$staff = array_map(static fn($f) => 'admin/' . basename($f), glob(ROOT . '/admin/*.php'));
$admin_only = ['admin/users.php', 'admin/categories.php', 'admin/materials.php', 'admin/messages.php', 'admin/notifications.php', 'admin/settings.php', 'admin/subscribers.php'];
$org_only = ['user/manage-campaigns.php', 'user/participants.php', 'user/assigned-reports.php'];
$links = [];
foreach ($public as $p) {
    $html = $guest->get($p);
    check("guest opens $p", $guest->code === 200 && !preg_match($broken, $html) && str_contains($html, '</html>'), "$guest->code " . substr($html, 0, 150));
    preg_match_all('/(?:href|src)="(\/[^"#]+)/', $html, $m);
    $links += array_flip($m[1]);
}
foreach ([...$user, ...$staff] as $p) {
    $guest->get($p);
    check("guest is sent to sign in from $p", $guest->code === 302 && str_contains($guest->head, 'auth/login.php'), $guest->code);
}
foreach ($user as $p) {
    $html = $a->get($p);
    check("user access to $p", in_array($p, $org_only, true) ? $a->code === 403 : $a->code === 200 && !preg_match($broken, $html) && str_contains($html, '</html>'), "$a->code " . substr($html, 0, 150));
    $html = $org->get($p);
    check("organization access to $p", $org->code === 200 && !preg_match($broken, $html), $org->code);
}
foreach ($staff as $p) {
    $a->get($p);
    $org->get($p);
    check("$p is closed to users and organizations", $a->code === 403 && $org->code === 403, "$a->code $org->code");
    $mod->get($p);
    check("moderator access to $p", $mod->code === (in_array($p, $admin_only, true) ? 403 : 200), $mod->code);
    $html = $admin->get($p);
    check("admin opens $p", $admin->code === 200 && !preg_match($broken, $html) && str_contains($html, '</html>'), "$admin->code " . substr($html, 0, 150));
    preg_match_all('/(?:href|src)="(\/[^"#]+)/', $html, $m);
    $links += array_flip($m[1]);
}
$bad = [];
$origin = preg_replace('#^(https?://[^/]+).*#', '$1', $base);
$mh = curl_multi_init();
$hs = [];
foreach (array_keys($links) as $l) {
    $h = curl_init($origin . html_entity_decode($l));
    curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_NOBODY => true, CURLOPT_COOKIEFILE => $admin->jar, CURLOPT_TIMEOUT => 30]);
    $hs[$l] = $h;
}
foreach (array_chunk($hs, 8, true) as $chunk) {
    foreach ($chunk as $h) {
        curl_multi_add_handle($mh, $h);
    }
    do {
        curl_multi_exec($mh, $run);
        curl_multi_select($mh, 0.2);
    } while ($run);
    foreach ($chunk as $l => $h) {
        if (!in_array(curl_getinfo($h, CURLINFO_RESPONSE_CODE), [200, 302], true)) {
            $bad[] = $l . ' ' . curl_getinfo($h, CURLINFO_RESPONSE_CODE);
        }
    }
}
check('every one of ' . count($links) . ' internal links works', !$bad, $bad);
foreach (['no-such-page.php', 'no/such/page', 'report-details.php?id=NOPE', 'campaign-details.php?id=999999', "article-details.php?id=$draft", 'report-details.php?id=GS-26-A9F3CV', 'campaign-details.php?id=8'] as $p) {
    $guest->get($p);
    check("404 for $p", $guest->code === 404 && str_contains($guest->body, 'leads nowhere'), $guest->code);
}
foreach (['includes/config.php', 'includes/functions.php', 'database/greensphere_db.sql', 'database/create-admin.php', 'storage/logs/mail.log', 'tests/run.php', 'docs/ARCHITECTURE.md', 'README.md', '.gitignore', '.htaccess', 'uploads/reports/'] as $p) {
    $guest->get($p);
    check("$p is not public", $guest->code === 403, $guest->code);
}
$guest->get('setup-admin.php');
check('setup page is closed once an administrator exists', $guest->code === 404, $guest->code);
$guest->get('index.php');
check('security headers', str_contains($guest->head, 'Content-Security-Policy') && str_contains($guest->head, 'nosniff') && stripos($guest->head, 'httponly') === false || stripos($a->head, 'nosniff') !== false);

echo "Requests and accounts\n";
$a->post('actions/notification-read.php', [], false);
check('POST without CSRF token is refused', $a->code === 419, $a->code);
$a->get('actions/report-create.php');
check('GET on an action is refused', $a->code === 405, $a->code);
foreach (glob(ROOT . '/actions/*.php') as $f) {
    $n = basename($f);
    if (in_array($n, ['contact-create.php', 'newsletter-subscribe.php'], true)) {
        continue;
    }
    $guest->post("actions/$n", []);
    check("guest cannot use $n", $guest->code === 401, $guest->code);
}
foreach (['user-save', 'category-save', 'material-save', 'message-status', 'site-settings', 'notification-send'] as $n) {
    $mod->post("actions/$n.php", []);
    check("moderator cannot use $n", $mod->code === 403, $mod->code);
}
foreach (['center-status', 'contribution-review', 'article-save', 'comment-moderate', 'report-update-status', 'campaign-save', 'admin-delete'] as $n) {
    $a->post("actions/$n.php", ['id' => 1]);
    check("user cannot use $n", $a->code === 403, $a->code);
}
$new = new Client($base);
$new->get('auth/register.php');
$form = ['role' => 'user', 'name' => 'New Person', 'email' => $mail('new'), 'country' => 'Kenya', 'city' => 'Nairobi', 'password' => $pw, 'password_confirm' => $pw, 'terms' => 1];
$r = $new->post('auth/register.php', ['password' => 'short', 'email' => 'nope'] + $form);
check('registration validates', $new->code === 422 && isset($r['errors']['email'], $r['errors']['password']), $r);
$r = $new->post('auth/register.php', ['role' => 'admin'] + $form);
check('nobody can register as admin', $new->code === 422, $r);
$r = $new->post('auth/register.php', $form);
check('registration signs in', ($r['ok'] ?? 0) === true && str_contains($r['redirect'], 'user/dashboard.php'), $r);
check('password is hashed', password_verify($pw, (string) val('SELECT password_hash FROM users WHERE email=?', [$form['email']])));
$new2 = new Client($base);
$new2->get('auth/register.php');
$r = $new2->post('auth/register.php', $form);
check('duplicate email is refused', isset($r['errors']['email']), $r);
$r = $new2->post('auth/register.php', ['role' => 'organization', 'organization_name' => 'Pending Org', 'email' => $mail('porg')] + $form);
check('organization registers', ($r['ok'] ?? 0) === true, $r);
$new2->login($mail('porg'), $pw);
check('pending organization cannot sign in', $new2->code === 200 && !str_contains($new2->body, 'data-user') && $new2->post('auth/login.php', ['email' => $mail('porg'), 'password' => $pw])['ok'] === false);
$r = $new2->post('auth/login.php', ['email' => $mail('a'), 'password' => $pw, 'next' => 'https://evil.example/x.php']);
check('open redirect is ignored', ($r['ok'] ?? 0) === true && !str_contains($r['redirect'], 'evil'), $r);
$bf = new Client($base);
$bf->get('auth/login.php');
for ($i = 0; $i < 5; $i++) {
    $bf->post('auth/login.php', ['email' => $mail('c'), 'password' => 'wrong']);
}
check('wrong password is refused', $bf->code === 401, $bf->code);
$bf->post('auth/login.php', ['email' => $mail('c'), 'password' => $pw]);
check('sign-in is limited after 5 failures', $bf->code === 429, $bf->code);
q('DELETE FROM rate_limits');
$bf->get('auth/forgot-password.php');
$r1 = $bf->post('auth/forgot-password.php', ['email' => $mail('c')]);
$r2 = $bf->post('auth/forgot-password.php', ['email' => $mail('nobody')]);
check('reset form does not reveal accounts', $r1 === $r2 && $r1['ok'] === true, $r1);
check('reset request is stored as a hash', (int) val('SELECT COUNT(*) FROM password_resets WHERE user_id=?', [$ids['c']]) === 1);
$tok = bin2hex(random_bytes(32));
q('UPDATE password_resets SET token_hash=? WHERE user_id=?', [hash('sha256', $tok), $ids['c']]);
check('reset link opens', str_contains($bf->get("auth/forgot-password.php?token=$tok"), 'Choose a new password'));
$r = $bf->post('auth/forgot-password.php', ['token' => $tok, 'password' => 'Changed456', 'password_confirm' => 'Changed456']);
check('password reset works', ($r['ok'] ?? 0) === true, $r);
$c->get('user/dashboard.php');
check('reset signs out other sessions', $c->code === 302, $c->code);
$bf->post('auth/forgot-password.php', ['token' => $tok, 'password' => 'Again7890', 'password_confirm' => 'Again7890']);
check('reset link works once', $bf->code === 410, $bf->code);
check('new password signs in', $c->login($mail('c'), 'Changed456')['ok'] === true);
$r = $b->post('actions/password-change.php', ['current_password' => 'wrong1', 'password' => 'Better789', 'password_confirm' => 'Better789']);
check('password change needs the current one', isset($r['errors']['current_password']), $r);

echo "Reports\n";
$rep = ['title' => "$tag <script>alert(1)</script>", 'category_id' => 4, 'description' => 'Plastic waste piled beside the drain "for weeks" & growing.', 'country' => 'Kenya', 'city' => 'Nairobi', 'address' => 'Secret Lane 77', 'latitude' => '-1.283456', 'longitude' => '36.817654', 'priority' => 'High'];
$r = $a->post('actions/report-create.php', ['title' => 'x', 'category_id' => 999, 'latitude' => '99', 'priority' => 'Huge'] + $rep);
check('report validates', isset($r['errors']['title'], $r['errors']['category_id'], $r['errors']['latitude'], $r['errors']['priority']), $r);
$jpg = (string) file_get_contents(ROOT . '/assets/images/seedling.jpg');
$tiff = "II*\0\x08\0\0\0\x02\0\x12\x01\x03\0\x01\0\0\0\x06\0\0\0\x25\x88\x04\0\x01\0\0\0\x26\0\0\0\0\0\0\0GPSSECRET-1.283456";
$exif = "Exif\0\0" . $tiff;
$tmp = sys_get_temp_dir() . "/$tag.jpg";
file_put_contents($tmp, substr($jpg, 0, 2) . "\xFF\xE1" . pack('n', strlen($exif) + 2) . $exif . substr($jpg, 2));
$evil = sys_get_temp_dir() . "/$tag-evil.jpg";
file_put_contents($evil, '<?php echo "owned"; ?>');
$r = $a->post('actions/report-create.php', $rep + ['image' => new CURLFile($evil, 'image/jpeg', 'x.jpg')]);
check('fake image is refused', isset($r['errors']['image']), $r);
$r = $a->post('actions/report-create.php', $rep + ['image' => new CURLFile($tmp, 'image/jpeg', '../../x.php')]);
check('report with photo is saved', ($r['ok'] ?? 0) === true, $r);
$row = one('SELECT r.*, i.file_path FROM environmental_reports r JOIN report_images i ON i.report_id=r.id WHERE r.user_id=? ORDER BY r.id DESC LIMIT 1', [$ids['a']]);
check('stored file has a safe random name', (bool) preg_match('#^uploads/reports/[a-f0-9]{32}\.jpg$#', $row['file_path'] ?? ''), $row['file_path'] ?? '');
$saved = (string) file_get_contents(ROOT . '/' . $row['file_path']);
check('GPS data is removed from the photo', !str_contains($saved, 'GPSSECRET') && getimagesizefromstring($saved) !== false);
check('photo rotation is kept', exif_orientation(substr($saved, strpos($saved, "Exif\0\0") + 6)) === 6);
check('tracking ID format', (bool) preg_match('/^GS-\d\d-[A-Z2-9]{6}$/', $row['tracking_id']));
$rid = (int) $row['id'];
$t = $row['tracking_id'];
$html = $guest->get("report-details.php?id=$t");
check('script in a title is escaped', !str_contains($html, '<script>alert(1)') && str_contains($html, '&lt;script&gt;'));
check('public page hides address, exact position and unreviewed photo', !str_contains($html, 'Secret Lane') && !str_contains($html, '1.283456') && str_contains($html, '-1.28,36.82') && !str_contains($html, $row['file_path']));
check('a report without a public photo shows a labelled example', str_contains($html, 'Example photo for'));
check('public page labels it unverified', str_contains($html, 'not been verified'));
check('map API rounds positions', !str_contains($guest->get('api/map.php'), '1.283456') && str_contains($guest->body, '-1.28'));
check('owner sees the address', str_contains($a->get("report-details.php?id=$t"), 'Secret Lane'));
check('another user does not', !str_contains($b->get("report-details.php?id=$t"), 'Secret Lane'));
$b->get("user/submit-report.php?edit=$rid");
check('another user cannot open the edit form', $b->code === 404, $b->code);
$b->post('actions/report-create.php', ['id' => $rid] + $rep);
check('another user cannot edit it', $b->code === 404, $b->code);
$b->post('actions/report-delete.php', ['id' => $rid]);
check('another user cannot delete it', $b->code === 403, $b->code);
$r = $a->post('actions/report-create.php', ['id' => $rid, 'title' => "$tag updated title"] + $rep);
check('owner edits a pending report', ($r['ok'] ?? 0) === true && val('SELECT title FROM environmental_reports WHERE id=?', [$rid]) === "$tag updated title", $r);
$step = static function (Client $who, string $s, array $x = []) use (&$rid): array {
    return $who->post('actions/report-update-status.php', ['id' => $rid, 'status' => $s] + $x);
};
$step($mod, 'Resolved');
check('steps cannot be skipped', $mod->code === 422, $mod->body);
check('review starts', $step($mod, 'Under Review')['ok'] === true, $mod->body);
$a->post('actions/report-create.php', ['id' => $rid] + $rep);
check('owner cannot edit during review', $a->code === 409 || $a->code === 404, $a->code);
check('assigning needs a person', isset($step($mod, 'Assigned')['errors']['assigned_to']), $mod->body);
check('a regular user cannot be assigned', isset($step($mod, 'Assigned', ['assigned_to' => $ids['b']])['errors']['assigned_to']), $mod->body);
check('report is assigned', $step($mod, 'Assigned', ['assigned_to' => $ids['org']])['ok'] === true, $mod->body);
check('verified report earns 20 points', $pts('a') === 20, $pts('a'));
check('photo is public after review', str_contains($guest->get("report-details.php?id=$t"), $row['file_path']));
$step($org2, 'In Progress', ['note' => 'x']);
check('another organization cannot update it', $org2->code === 403, $org2->code);
check('assigned organization sees the address', str_contains($org->get("report-details.php?id=$t"), 'Secret Lane'));
check('organization starts work', $step($org, 'In Progress', ['note' => 'Team sent'])['ok'] === true, $org->body);
check('organization resolves it', $step($org, 'Resolved', ['note' => 'Cleared'])['ok'] === true, $org->body);
check('points are not repeated', $pts('a') === 20, $pts('a'));
check('history has every step', (int) val('SELECT COUNT(*) FROM report_status_history WHERE report_id=?', [$rid]) === 5);
$n = json_decode($a->get('api/notifications.php', true), true);
check('reporter is notified', ($n['unread'] ?? 0) >= 4, $n);
$b->post('actions/report-create.php', $rep);
$rid = (int) val('SELECT MAX(id) FROM environmental_reports WHERE user_id=?', [$ids['b']]);
$step($mod, 'Assigned', ['assigned_to' => $ids['mod']]);
$had = $pts('b');
check('rejecting needs a reason', isset($step($mod, 'Rejected')['errors']['note']), $mod->body);
$step($mod, 'Rejected', ['note' => 'Duplicate']);
check('rejection removes the points', $had === 20 && $pts('b') === 0, [$had, $pts('b')]);
$mod->post('actions/report-create.php', $rep);
$rid = (int) val('SELECT MAX(id) FROM environmental_reports WHERE user_id=?', [$ids['mod']]);
$step($mod, 'Under Review');
check('staff cannot review their own report', $mod->code === 403, $mod->code);
$file = (string) $row['file_path'];
$admin->post('actions/report-delete.php', ['id' => $row['id']]);
check('admin deletes a report, its photo and its points', !is_file(ROOT . "/$file") && $pts('a') === 0, $admin->body);

echo "Campaigns\n";
$camp = ['title' => "$tag campaign", 'type' => 'Cleanup', 'description' => 'We will clean the river bank together and sort the waste.', 'start_date' => date('Y-m-d'), 'end_date' => date('Y-m-d', strtotime('+3 days')), 'country' => 'Kenya', 'city' => 'Nairobi', 'venue' => 'Main bridge', 'participant_limit' => 1, 'goal_target' => 50, 'goal_label' => 'bags collected', 'latitude' => '', 'longitude' => ''];
$r = $org->post('actions/campaign-save.php', ['end_date' => date('Y-m-d', strtotime('-9 days')), 'participant_limit' => 0] + $camp);
check('campaign validates', isset($r['errors']['end_date'], $r['errors']['participant_limit']), $r);
$r = $org->post('actions/campaign-save.php', $camp);
$cid = (int) val('SELECT MAX(id) FROM campaigns WHERE created_by=?', [$ids['org']]);
check('organization campaign waits for approval', ($r['ok'] ?? 0) === true && val('SELECT status FROM campaigns WHERE id=?', [$cid]) === 'Pending', $r);
$a->post('actions/campaign-join.php', ['id' => $cid]);
check('nobody can join before approval', $a->code === 409, $a->code);
$org->post('actions/campaign-status.php', ['id' => $cid, 'do' => 'approve']);
check('organization cannot approve itself', $org->code === 403, $org->code);
check('moderator approves', $mod->post('actions/campaign-status.php', ['id' => $cid, 'do' => 'approve'])['ok'] === true, $mod->body);
$org2->post('actions/campaign-save.php', ['id' => $cid] + $camp);
check('another organization cannot edit it', $org2->code === 403, $org2->code);
$org2->get("user/participants.php?campaign=$cid");
check('another organization cannot see participants', $org2->code === 403, $org2->code);
$org->post('actions/campaign-join.php', ['id' => $cid]);
check('organizer cannot join', $org->code === 409, $org->code);
$mh = curl_multi_init();
$hs = [];
foreach ([$a, $b, $c, $new] as $x) {
    $x->get('index.php');
    $hs[] = $h = $x->handle('actions/campaign-join.php', ['id' => $cid]);
    curl_multi_add_handle($mh, $h);
}
do {
    curl_multi_exec($mh, $run);
    curl_multi_select($mh, 0.1);
} while ($run);
$codes = array_map(static fn($h) => curl_getinfo($h, CURLINFO_RESPONSE_CODE), $hs);
sort($codes);
check('four people race for one place and one gets it', $codes === [200, 409, 409, 409] && (int) val("SELECT COUNT(*) FROM campaign_participants WHERE campaign_id=? AND status='Registered'", [$cid]) === 1, $codes);
$org->post('actions/campaign-save.php', ['id' => $cid, 'participant_limit' => 10] + $camp);
foreach ([$a, $b] as $x) {
    $x->post('actions/campaign-join.php', ['id' => $cid]);
}
$a->post('actions/campaign-join.php', ['id' => $cid]);
check('joining twice is refused', $a->code === 409, $a->code);
check('joining earns 30 points once', $pts('a') === 30, $pts('a'));
$b->post('actions/campaign-leave.php', ['id' => $cid]);
check('leaving removes the points', $pts('b') === 0, $pts('b'));
$b->post('actions/campaign-join.php', ['id' => $cid]);
check('rejoining works', $b->code === 200 && $pts('b') === 30, $b->body);
$pid = (int) val('SELECT id FROM campaign_participants WHERE campaign_id=? AND user_id=?', [$cid, $ids['a']]);
$org2->post('actions/campaign-attendance.php', ['id' => $pid, 'attendance' => 'Attended']);
check('another organization cannot mark attendance', $org2->code === 403, $org2->code);
$org->post('actions/campaign-attendance.php', ['id' => $pid, 'attendance' => 'Attended']);
$org->post('actions/campaign-attendance.php', ['id' => $pid, 'attendance' => 'Attended']);
check('attendance earns 50 points once', $pts('a') === 80, $pts('a'));
$org->post('actions/campaign-attendance.php', ['id' => $pid, 'attendance' => 'Absent']);
check('correcting attendance removes them', $pts('a') === 30, $pts('a'));
$org->post('actions/admin-delete.php', ['type' => 'campaign', 'id' => $cid]);
check('a campaign with volunteers cannot be deleted', $org->code === 409, $org->code);
$org->post('actions/campaign-status.php', ['id' => $cid, 'do' => 'progress', 'goal_current' => 25]);
check('progress is recorded', (int) val('SELECT goal_current FROM campaigns WHERE id=?', [$cid]) === 25, $org->body);
$org->post('actions/campaign-status.php', ['id' => $cid, 'do' => 'complete', 'goal_current' => 55, 'completion_summary' => 'We collected 55 bags together.']);
check('campaign is completed publicly', str_contains($guest->get("campaign-details.php?id=$cid"), '55 bags together'), $org->body);
$c->post('actions/campaign-join.php', ['id' => $cid]);
check('a completed campaign is closed', $c->code === 409, $c->code);

echo "Recycling, articles and administration\n";
$cen = ['name' => "$tag center", 'address' => 'Green Road 5', 'country' => 'Kenya', 'city' => 'Nairobi', 'opening_hours' => 'Daily 9-5', 'email' => '', 'phone' => '', 'latitude' => '-1.29', 'longitude' => '36.82', 'materials' => [1, 3]];
$r = $a->post('actions/center-save.php', $cen);
$zid = (int) val('SELECT MAX(id) FROM recycling_centers WHERE submitted_by=?', [$ids['a']]);
check('suggested center is not public', ($r['ok'] ?? 0) === true && !str_contains($guest->get('api/centers.php'), $tag), $r);
$a->post('actions/center-save.php', ['id' => $zid] + $cen);
check('user cannot edit a center', $a->code === 403, $a->code);
$mod->post('actions/center-status.php', ['id' => $zid, 'status' => 'Verified']);
check('verified center is public', str_contains($guest->get("api/centers.php?q=$tag&material=3"), $tag), $mod->body);
check('material filter works', !str_contains($guest->get("api/centers.php?q=$tag&material=5"), "$tag center"));
$con = ['center_id' => $zid, 'material_id' => 1, 'weight_kg' => '4.5', 'contributed_on' => date('Y-m-d')];
check('center must accept the material', isset($b->post('actions/contribution-create.php', ['material_id' => 5] + $con)['errors']['material_id']), $b->body);
check('contribution is logged', $b->post('actions/contribution-create.php', $con)['ok'] === true, $b->body);
$b->post('actions/contribution-create.php', $con);
check('duplicate contribution is refused', $b->code === 409, $b->code);
$before = $pts('b');
$xid = (int) val('SELECT id FROM recycling_contributions WHERE user_id=?', [$ids['b']]);
$mod->post('actions/contribution-review.php', ['id' => $xid, 'status' => 'Verified']);
$mod->post('actions/contribution-review.php', ['id' => $xid, 'status' => 'Verified']);
check('verified recycling earns 25 points once', $before === 30 && $pts('b') === 55, [$before, $pts('b')]);
$art = ['title' => "$tag article", 'category' => 'Climate', 'excerpt' => 'A short summary for this test article.', 'content' => "## Heading\n- item one\n<img src=x onerror=alert(1)>\n" . str_repeat('Useful text. ', 12), 'status' => 'Draft', 'video_id' => 'https://www.youtube.com/watch?v=abcdefghijk'];
$mod->post('actions/article-save.php', $art);
$aid = (int) val('SELECT MAX(id) FROM articles WHERE author_id=?', [$ids['mod']]);
$guest->get("article-details.php?id=$aid");
check('draft is private', $aid > 0 && $guest->code === 404, $mod->body);
$mod->post('actions/article-save.php', ['id' => $aid, 'status' => 'Published'] + $art);
$html = $guest->get("article-details.php?id=$aid");
check('published article renders safely with video', str_contains($html, '<h2>Heading</h2>') && !str_contains($html, '<img src=x') && str_contains($html, 'youtube-nocookie.com/embed/abcdefghijk'));
$a->post('actions/comment-create.php', ['article_id' => $aid, 'body' => "$tag comment"]);
check('comment waits for approval', !str_contains($guest->get("article-details.php?id=$aid"), "$tag comment") && str_contains($a->get("article-details.php?id=$aid"), 'Awaiting approval'), $a->body);
$mod->post('actions/comment-moderate.php', ['id' => (int) val('SELECT id FROM comments WHERE article_id=?', [$aid]), 'status' => 'Approved']);
check('approved comment is public', str_contains($guest->get("article-details.php?id=$aid"), "$tag comment"));
$mod->post('actions/admin-delete.php', ['type' => 'article', 'id' => $aid]);
check('article is deleted', !val('SELECT 1 FROM articles WHERE id=?', [$aid]), $mod->body);
$admin->post('actions/category-save.php', ['name' => "$tag cat", 'icon' => 'bi-tree', 'is_active' => 1]);
$kid = (int) val('SELECT id FROM environmental_categories WHERE name=?', ["$tag cat"]);
check('category is created', $kid > 0, $admin->body);
$admin->post('actions/admin-delete.php', ['type' => 'category', 'id' => 1]);
check('category in use cannot be deleted', $admin->code === 409, $admin->code);
$admin->post('actions/admin-delete.php', ['type' => 'category', 'id' => $kid]);
check('unused category is deleted', $admin->code === 200, $admin->body);
$admin->post('actions/user-save.php', ['id' => $ids['admin'], 'name' => 'Test admin', 'email' => $mail('admin'), 'role' => 'user', 'status' => 'active']);
check('admin cannot remove their own access', $admin->code === 422, $admin->code);
$admin->post('actions/user-save.php', ['id' => $ids['c'], 'name' => 'Test c', 'email' => $mail('c'), 'role' => 'user', 'status' => 'suspended']);
$c->get('user/dashboard.php');
check('suspension takes effect at once', $c->code === 302, $c->code);
$admin->post('actions/notification-send.php', ['audience' => 'moderator', 'title' => 'Hello', 'message' => "$tag broadcast"]);
check('broadcast reaches moderators only', (int) val('SELECT COUNT(*) FROM notifications WHERE user_id=? AND message=?', [$ids['mod'], "$tag broadcast"]) === 1 && !val('SELECT 1 FROM notifications WHERE user_id=? AND message=?', [$ids['a'], "$tag broadcast"]), $admin->body);
$r = $a->post('actions/volunteer-save.php', ['phone' => '000 111 222', 'interest' => 'Cleanup', 'availability' => 'Weekends']);
check('volunteer registration works', ($r['ok'] ?? 0) === true && (bool) val('SELECT 1 FROM volunteers WHERE user_id=?', [$ids['a']]), $r);
$r = $a->post('actions/profile-update.php', ['name' => 'Test a', 'city' => 'Accra', 'country' => 'Ghana', 'role' => 'admin']);
check('profile update cannot change the role', ($r['ok'] ?? 0) === true && val('SELECT role FROM users WHERE id=?', [$ids['a']]) === 'user', $r);
$guest->get('contact.php');
check('contact form works', $guest->post('actions/contact-create.php', ['name' => 'Tester', 'email' => $mail('x'), 'subject' => 'Hello', 'message' => 'A message for testing.'])['ok'] === true, $guest->body);
check('volunteer appears in the staff list', str_contains($mod->get("admin/volunteers.php?q=$tag"), $mail('a')));
check('newsletter works', $guest->post('actions/newsletter-subscribe.php', ['email' => $mail('x')])['ok'] === true, $guest->body);

foreach ([[$a, 'a'], [$b, 'b'], [$org, 'org']] as [$who, $n]) {
    foreach ($user as $p) {
        if ($n !== 'org' && in_array($p, $org_only, true)) {
            continue;
        }
        $html = $who->get($p);
        check("$p works for an account with history ($n)", $who->code === 200 && !preg_match($broken, $html), $who->code);
    }
}
check('admin lists show their own subtitle', str_contains($admin->get('admin/comments.php'), '<p>Comments are public only after approval.</p>'));

check('subscriber appears in the admin list', str_contains($admin->get('admin/subscribers.php'), $mail('x')));
q("UPDATE volunteers SET skills='=HYPERLINK(1)' WHERE user_id=?", [$ids['a']]);
$csv = $admin->get('api/export.php?type=volunteers');
check('CSV export works and is safe for Excel', str_contains($admin->head, 'text/csv') && str_contains($csv, $mail('a')) && str_contains($csv, "'=HYPERLINK"), $csv);
$mod->get('api/export.php?type=volunteers');
check('CSV export is for administrators only', $mod->code === 403, $mod->code);
$sid = (int) val('SELECT id FROM newsletter_subscribers WHERE email=?', [$mail('x')]);
$admin->post('actions/admin-delete.php', ['type' => 'subscriber', 'id' => $sid]);
check('subscriber is removed', !val('SELECT 1 FROM newsletter_subscribers WHERE id=?', [$sid]), $admin->body);

echo "Search and analytics\n";
$inj = rawurlencode("' OR 1=1 -- ");
foreach (['reports', 'campaigns', 'centers', 'articles'] as $x) {
    $r = json_decode($guest->get("api/$x.php?q=$inj"), true);
    check("SQL injection has no effect on $x", ($r['total'] ?? null) === 0, $r);
}
$r = json_decode($guest->get('api/reports.php?category=4&status=Resolved'), true);
check('report filters match the database', $r['total'] === (int) val("SELECT COUNT(*) FROM environmental_reports WHERE category_id=4 AND status='Resolved'"), $r['total']);
$p1 = json_decode($guest->get('api/reports.php?page=1'), true)['html'];
$p2 = json_decode($guest->get('api/reports.php?page=2'), true)['html'];
check('pagination changes the list', $p1 !== $p2 && str_contains($p1, 'data-page="2"'));
foreach (['Pakistan', ...PROVINCES] as $area) {
    $r = json_decode($guest->get('api/reports.php?area=' . rawurlencode($area)), true);
    $n = (int) ($area === 'Pakistan' ? val("SELECT COUNT(*) FROM environmental_reports WHERE country='Pakistan' AND status<>'Rejected'") : val("SELECT COUNT(*) FROM environmental_reports WHERE country='Pakistan' AND province=? AND status<>'Rejected'", [$area]));
    check("area filter: $area", ($r['total'] ?? -1) === $n && $n > 0, [$r['total'] ?? null, $n]);
    foreach (['campaigns', 'centers'] as $x) {
        check("$area filter on $x", is_int(json_decode($guest->get("api/$x.php?area=" . rawurlencode($area)), true)['total'] ?? null), $guest->body);
    }
}
$r = json_decode($guest->get('api/map.php?area=Pakistan'), true)['points'];
check('Pakistan map stays inside Pakistan', count($r) > 30 && !array_filter($r, static fn($x) => $x['lat'] < 23 || $x['lat'] > 37.5 || $x['lng'] < 60 || $x['lng'] > 78), count($r));
$pkr = ['country' => 'pakistan', 'city' => 'Lahore', 'title' => "$tag Lahore report"] + $rep;
check('a Pakistan report needs a province', isset($b->post('actions/report-create.php', $pkr)['errors']['province']), $b->body);
check('an unknown province is refused', isset($b->post('actions/report-create.php', ['province' => 'Nowhere'] + $pkr)['errors']['province']), $b->body);
$b->post('actions/report-create.php', ['province' => 'Punjab'] + $pkr);
check('a Pakistan report is saved with its province', val('SELECT CONCAT(country, province) FROM environmental_reports WHERE title=?', ["$tag Lahore report"]) === 'PakistanPunjab', $b->body);
check('all provinces have cities', (int) val('SELECT COUNT(DISTINCT province) FROM locations') === count(PROVINCES));
$guest->get('api/reports.php?q[]=x&category[]=1&page=-5');
check('malformed filters are ignored', $guest->code === 200, $guest->code);
$sets = 'by_category,monthly,by_status,by_city,by_province,participation,registrations';
$a->get("api/analytics.php?sets=$sets");
check('analytics are closed to users', $a->code === 403, $a->code);
$r = json_decode($admin->get("api/analytics.php?sets=$sets&from=2000-01-01"), true);
$total = (int) val('SELECT COUNT(*) FROM environmental_reports');
check('chart totals match the database', array_sum($r['by_category']['values']) === $total && array_sum($r['by_status']['values']) === $total, [$total, $r['by_status']]);
$r = json_decode($admin->get('api/analytics.php?sets=by_status&category=2'), true);
check('category filter applies to charts', array_sum($r['by_status']['values']) === (int) val("SELECT COUNT(*) FROM environmental_reports WHERE category_id=2 AND created_at>=?", [date('Y-m-01', strtotime('first day of -7 months'))]), $r);
$a->post('auth/logout.php', []);
$a->get('user/dashboard.php');
check('sign out works', $a->code === 302, $a->code);
clearstatcache();
$errors = is_file($log) ? substr((string) file_get_contents($log), $log_size) : '';
check('no PHP errors were logged', trim($errors) === '', $errors);
@unlink($tmp);
@unlink($evil);
