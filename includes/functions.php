<?php
/** General helpers: output, responses, validation, uploads and rate limiting. */
declare(strict_types=1);

/* ---------- Output ---------- */
function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function url(string $path = ''): string
{
    return BASE_PATH . '/' . ltrim($path, '/');
}
function asset(string $path): string
{
    $file = ROOT . '/assets/' . $path;
    return url('assets/' . $path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}
/** Absolute link for emails. The Host header is trusted only for localhost. */
function absolute_url(string $path): string
{
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $origin = preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $host) ? (IS_HTTPS ? 'https://' : 'http://') . $host : cfg('APP_ORIGIN', 'http://localhost');
    return rtrim($origin, '/') . url($path);
}
function plural(int $n, string $one, ?string $many = null): string
{
    return number_format($n) . ' ' . ($n === 1 ? $one : ($many ?? $one . 's'));
}
function day(?string $d, string $format = 'j M Y'): string
{
    return $d ? date($format, strtotime($d)) : '—';
}
function ago(string $d): string
{
    $s = max(0, time() - strtotime($d));
    foreach ([[86400 * 30, 0, ''], [86400, 86400, 'day'], [3600, 3600, 'hour'], [60, 60, 'minute']] as [$min, $div, $unit]) {
        if ($s >= $min) {
            return $div === 0 ? day($d) : plural(intdiv($s, $div), $unit) . ' ago';
        }
    }
    return 'Just now';
}
function excerpt(string $s, int $len = 120): string
{
    $s = trim((string) preg_replace('/\s+/', ' ', $s));
    return mb_strlen($s) > $len ? rtrim(mb_substr($s, 0, $len)) . '…' : $s;
}
/** Safe subset of formatting for articles: "## heading", "- list", paragraphs. */
function rich_text(string $text): string
{
    $html = '';
    $list = false;
    foreach (preg_split('/\R/', trim($text)) as $line) {
        $line = trim($line);
        $is_item = str_starts_with($line, '- ');
        if ($list && !$is_item) {
            $html .= '</ul>';
            $list = false;
        }
        if ($line === '') {
            continue;
        }
        if ($is_item) {
            $html .= ($list ? '' : '<ul>') . '<li>' . e(substr($line, 2)) . '</li>';
            $list = true;
        } elseif (str_starts_with($line, '## ')) {
            $html .= '<h2>' . e(substr($line, 3)) . '</h2>';
        } else {
            $html .= '<p>' . e($line) . '</p>';
        }
    }
    return $html . ($list ? '</ul>' : '');
}

/* ---------- Requests and responses ---------- */
function is_ajax(): bool
{
    return strcasecmp($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '', 'XMLHttpRequest') === 0;
}
function get_str(string $key): string
{
    $v = $_GET[$key] ?? '';
    return is_string($v) ? trim(mb_substr($v, 0, 150)) : '';
}
function get_int(string $key, int $default = 0): int
{
    return max(0, (int) filter_var($_GET[$key] ?? $default, FILTER_VALIDATE_INT));
}
function json_out(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}
/** Accept only a local relative path as a post-login destination. */
function safe_next(string $next, string $fallback): string
{
    return preg_match('#^[a-z0-9][a-z0-9/_-]*\.php(\?[^\s\\\\]*)?$#i', $next) ? $next : $fallback;
}
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = compact('type', 'message');
}
function back_path(): string
{
    $p = parse_url($_SERVER['HTTP_REFERER'] ?? '');
    $host = ($p['host'] ?? '') . (isset($p['port']) ? ':' . $p['port'] : '');
    if ($p && $host === ($_SERVER['HTTP_HOST'] ?? '') && str_starts_with($p['path'] ?? '', BASE_PATH . '/')) {
        return substr($p['path'], strlen(BASE_PATH) + 1) . (isset($p['query']) ? '?' . $p['query'] : '');
    }
    return 'index.php';
}
/** Successful action. AJAX callers get JSON, plain forms get a redirect. */
function ok(string $message, ?string $to = null, array $extra = []): never
{
    if (is_ajax()) {
        if ($to !== null) {
            flash('success', $message);
        }
        json_out(['ok' => true, 'message' => $message, 'redirect' => $to === null ? null : url($to)] + $extra);
    }
    flash('success', $message);
    redirect($to ?? back_path());
}
function fail(string $message, array $errors = [], int $code = 422): never
{
    if (is_ajax()) {
        json_out(['ok' => false, 'message' => $message, 'errors' => $errors], $code);
    }
    flash('error', trim($message . ' ' . implode(' ', $errors)));
    redirect(back_path());
}
function abort(int $code): never
{
    $text = [403 => 'You do not have permission to do that.', 404 => 'We could not find that.'][$code] ?? 'Something went wrong. Please try again.';
    if (is_ajax()) {
        json_out(['ok' => false, 'message' => $text], $code);
    }
    http_response_code($code);
    $error_code = $code;
    require ROOT . '/includes/views/error.php';
    exit;
}
/** First line of every file in actions/. */
function action(string ...$roles): array
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        abort(405);
    }
    $u = require_login(...$roles);
    check_csrf();
    return $u;
}
function check_csrf(): void
{
    if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0 && str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/')) {
        fail('That upload is too large. Images can be up to 5 MB.', [], 413);
    }
    if (!csrf_valid()) {
        fail('Your session expired. Refresh the page and try again.', [], 419);
    }
}

/* ---------- Validation ---------- */
final class Input
{
    public array $errors = [];
    public function __construct(private array $src)
    {
    }
    private function raw(string $k): string
    {
        $v = $this->src[$k] ?? '';
        return is_string($v) ? trim(str_replace("\r\n", "\n", $v)) : '';
    }
    public function text(string $k, string $label, int $min, int $max): string
    {
        $v = $this->raw($k);
        $n = mb_strlen($v);
        if ($n === 0 && $min > 0) {
            $this->errors[$k] = "Enter $label.";
        } elseif ($n < $min) {
            $this->errors[$k] = ucfirst($label) . " must be at least $min characters.";
        } elseif ($n > $max) {
            $this->errors[$k] = ucfirst($label) . " must be $max characters or fewer.";
        }
        return $v;
    }
    public function optional(string $k, string $label, int $max): ?string
    {
        return $this->text($k, $label, 0, $max) ?: null;
    }
    public function email(string $k = 'email', bool $required = true): ?string
    {
        $v = mb_strtolower($this->raw($k));
        if ($v === '' && !$required) {
            return null;
        }
        if (!filter_var($v, FILTER_VALIDATE_EMAIL) || strlen($v) > 190) {
            $this->errors[$k] = 'Enter an email address like name@example.com.';
        }
        return $v;
    }
    public function choice(string $k, string $label, array $allowed): string
    {
        $v = $this->raw($k);
        if (!in_array($v, array_map('strval', $allowed), true)) {
            $this->errors[$k] = "Choose $label.";
        }
        return $v;
    }
    public function int(string $k, string $label, int $min, int $max): int
    {
        $v = filter_var($this->raw($k), FILTER_VALIDATE_INT);
        if ($v === false || $v < $min || $v > $max) {
            $this->errors[$k] = ucfirst($label) . " must be a whole number from $min to $max.";
        }
        return (int) $v;
    }
    public function date(string $k, string $label): string
    {
        $v = $this->raw($k);
        $d = DateTime::createFromFormat('!Y-m-d', $v);
        if (!$d || $d->format('Y-m-d') !== $v) {
            $this->errors[$k] = "Enter $label.";
        }
        return $v;
    }
    /** @return array{0:?float,1:?float} */
    public function coords(): array
    {
        $la = $this->raw('latitude');
        $lo = $this->raw('longitude');
        if ($la === '' && $lo === '') {
            return [null, null];
        }
        if (!is_numeric($la) || !is_numeric($lo) || abs((float) $la) > 90 || abs((float) $lo) > 180) {
            $this->errors['latitude'] = 'Enter both a latitude (-90 to 90) and a longitude (-180 to 180).';
            return [null, null];
        }
        return [round((float) $la, 6), round((float) $lo, 6)];
    }
    public function password(string $k = 'password'): string
    {
        $v = is_string($this->src[$k] ?? null) ? $this->src[$k] : '';
        // bcrypt only reads the first 72 bytes
        if (mb_strlen($v) < 8 || strlen($v) > 72 || !preg_match('/\p{L}/u', $v) || !preg_match('/\d/', $v)) {
            $this->errors[$k] = 'Use 8 to 72 characters with at least one letter and one number.';
        } elseif ($v !== ($this->src[$k . '_confirm'] ?? '')) {
            $this->errors[$k . '_confirm'] = 'The passwords do not match.';
        }
        return $v;
    }
    /** Country, province (Pakistan only) and city. */
    public function place(bool $required = true): array
    {
        $min = $required ? 2 : 0;
        $country = $this->text('country', 'the country', $min, 80);
        $country = strcasecmp($country, 'pakistan') === 0 ? 'Pakistan' : $country;
        $city = $this->text('city', 'the city or town', $min, 80);
        $province = null;
        if ($country === 'Pakistan' && ($required || $this->raw('province') !== '')) {
            $province = $this->choice('province', 'a province or region', PROVINCES);
        }
        return ['country' => $country ?: null, 'province' => $province, 'city' => $city ?: null];
    }
    public function bool(string $k): int
    {
        return empty($this->src[$k]) ? 0 : 1;
    }
    public function check(): void
    {
        if ($this->errors) {
            fail('Please check the highlighted fields.', $this->errors);
        }
    }
}
function post_id(string $k = 'id'): int
{
    return max(0, (int) filter_var($_POST[$k] ?? 0, FILTER_VALIDATE_INT));
}

/* ---------- Rate limiting ---------- */
function rate_hit(string $name, string $who = ''): void
{
    q('INSERT INTO rate_limits (bucket) VALUES (?)', [rate_key($name, $who)]);
    if (random_int(1, 50) === 1) {
        q('DELETE FROM rate_limits WHERE created_at < NOW() - INTERVAL 1 DAY');
    }
}
function rate_key(string $name, string $who): string
{
    return hash('sha256', $name . '|' . ($who ?: CLIENT_IP));
}
function rate_check(string $name, int $max, int $minutes, string $who = ''): void
{
    $n = (int) val('SELECT COUNT(*) FROM rate_limits WHERE bucket=? AND created_at > NOW() - INTERVAL ? MINUTE', [rate_key($name, $who), $minutes]);
    if ($n >= $max) {
        fail("Too many attempts. Please wait $minutes minutes and try again.", [], 429);
    }
}
function throttle(string $name, int $max, int $minutes, string $who = ''): void
{
    rate_check($name, $max, $minutes, $who);
    rate_hit($name, $who);
}

/* ---------- Image uploads ---------- */
/** Validate and store one image. Returns its path, or null when none was sent. */
function upload_image(string $field, string $folder, bool $required = false): ?string
{
    $f = $_FILES[$field] ?? null;
    if (!$f || is_array($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) {
        if ($required) {
            fail('Please check the highlighted fields.', [$field => 'Choose an image.']);
        }
        return null;
    }
    $bad = static fn(string $m) => fail('The image could not be uploaded.', [$field => $m]);
    if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'] > MAX_UPLOAD_BYTES) {
        $bad('Images can be up to 5 MB.');
    }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        $bad('The upload was interrupted. Please try again.');
    }
    // The type is read from the file contents; the name and claimed type are ignored.
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png'][$mime] ?? null;
    $size = $ext ? @getimagesize($f['tmp_name']) : false;
    if (!$size || $size[0] < 1 || $size[0] * $size[1] > 50_000_000) {
        $bad('Use a JPG or PNG photo.');
    }
    $data = strip_metadata((string) file_get_contents($f['tmp_name']), $ext);
    if ($data === null) {
        $bad('This image file is damaged. Please choose another.');
    }
    $path = "uploads/$folder/" . bin2hex(random_bytes(16)) . ".$ext";
    if (file_put_contents(ROOT . '/' . $path, $data) === false) {
        throw new RuntimeException("Cannot write to $path");
    }
    return $path;
}
/** Photos from phones often embed exact GPS coordinates, so metadata is removed. */
function strip_metadata(string $d, string $ext): ?string
{
    $len = strlen($d);
    if ($ext === 'png') {
        $out = substr($d, 0, 8);
        for ($i = 8; $i + 12 <= $len; $i += $n + 12) {
            $n = unpack('N', substr($d, $i, 4))[1];
            $type = substr($d, $i + 4, 4);
            if ($i + $n + 12 > $len) {
                return null;
            }
            if (!in_array($type, ['eXIf', 'tEXt', 'iTXt', 'zTXt'], true)) {
                $out .= substr($d, $i, $n + 12);
            }
            if ($type === 'IEND') {
                return $out;
            }
        }
        return null;
    }
    $out = "\xFF\xD8";
    for ($i = 2; $i + 4 <= $len; $i += $n + 2) {
        if ($d[$i] !== "\xFF") {
            return null;
        }
        $m = ord($d[$i + 1]);
        if ($m === 0xDA) {
            return $out . substr($d, $i);
        }
        $n = unpack('n', substr($d, $i + 2, 2))[1];
        $seg = substr($d, $i, $n + 2);
        if ($m === 0xE1 && substr($seg, 4, 6) === "Exif\0\0") {
            // Keep only the rotation flag so portrait photos stay upright
            $o = exif_orientation(substr($seg, 10));
            if ($o > 1) {
                $out .= "\xFF\xE1\x00\x22Exif\0\0MM\x00\x2A\x00\x00\x00\x08\x00\x01\x01\x12\x00\x03\x00\x00\x00\x01\x00" . chr($o) . "\x00\x00\x00\x00\x00\x00";
            }
        } elseif (!in_array($m, [0xE1, 0xED, 0xFE], true)) {
            $out .= $seg;
        }
    }
    return null;
}
function exif_orientation(string $t): int
{
    if (strlen($t) < 14) {
        return 1;
    }
    [$s, $l] = str_starts_with($t, 'II') ? ['v', 'V'] : ['n', 'N'];
    $o = unpack($l, substr($t, 4, 4))[1];
    if ($o + 2 > strlen($t)) {
        return 1;
    }
    $count = unpack($s, substr($t, $o, 2))[1];
    for ($i = 0; $i < $count && $o + 14 + $i * 12 <= strlen($t); $i++) {
        $entry = substr($t, $o + 2 + $i * 12, 12);
        if (unpack($s, $entry)[1] === 0x0112) {
            $v = unpack($s, substr($entry, 8, 2))[1];
            return $v >= 1 && $v <= 8 ? $v : 1;
        }
    }
    return 1;
}
/** Only files inside uploads/ are ever removed; bundled demo images are kept. */
function delete_upload(?string $path): void
{
    if ($path && preg_match('#^uploads/[a-z]+/[a-f0-9]{32}\.(jpg|png)$#', $path) && is_file(ROOT . '/' . $path)) {
        unlink(ROOT . '/' . $path);
    }
}

/* ---------- Settings ---------- */
function setting(string $name, string $default = ''): string
{
    static $all = null;
    $all ??= array_column(all('SELECT name, value FROM settings'), 'value', 'name');
    return $all[$name] ?? $default;
}
