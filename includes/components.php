<?php
/** Reusable HTML components. Every dynamic value is escaped here. */
declare(strict_types=1);

function icon(string $name): string
{
    return '<i class="bi ' . e($name) . '" aria-hidden="true"></i>';
}
function img(?string $path, string $fallback = 'hills.jpg'): string
{
    return e(url($path ?: 'assets/images/' . $fallback));
}
const BADGE = [
    'Pending' => ['wait', 'bi-hourglass-split'], 'Under Review' => ['info', 'bi-search'], 'Assigned' => ['info', 'bi-person-check'], 'In Progress' => ['busy', 'bi-gear'],
    'Resolved' => ['good', 'bi-check-circle'], 'Rejected' => ['bad', 'bi-x-circle'], 'Verified' => ['good', 'bi-patch-check'], 'Active' => ['good', 'bi-broadcast'],
    'Ongoing' => ['good', 'bi-broadcast'], 'Upcoming' => ['info', 'bi-calendar-event'], 'Ended' => ['mute', 'bi-calendar-x'], 'Completed' => ['good', 'bi-flag'], 'Cancelled' => ['bad', 'bi-x-circle'],
    'Published' => ['good', 'bi-globe2'], 'Draft' => ['mute', 'bi-pencil'], 'Approved' => ['good', 'bi-check-circle'], 'Suspended' => ['bad', 'bi-slash-circle'],
    'Attended' => ['good', 'bi-check-circle'], 'Absent' => ['bad', 'bi-x-circle'], 'Registered' => ['good', 'bi-check-circle'], 'New' => ['wait', 'bi-envelope'], 'Read' => ['mute', 'bi-envelope-open'], 'Replied' => ['good', 'bi-reply'],
    'Low' => ['mute', 'bi-arrow-down'], 'Medium' => ['info', 'bi-dash'], 'High' => ['wait', 'bi-arrow-up'], 'Critical' => ['bad', 'bi-exclamation-triangle'],
];
function badge(string $s): string
{
    [$c, $i] = BADGE[$s] ?? ['mute', 'bi-dot'];
    return '<span class="tag tag-' . $c . '">' . icon($i) . e($s) . '</span>';
}
function avatar(?array $u, string $class = ''): string
{
    $name = $u['name'] ?? '?';
    return !empty($u['avatar'])
        ? '<img class="avatar ' . $class . '" src="' . img($u['avatar']) . '" alt="">'
        : '<span class="avatar ' . $class . '" aria-hidden="true">' . e(mb_strtoupper(mb_substr($name, 0, 1))) . '</span>';
}
function empty_state(string $icon, string $title, string $text, string $link = '', string $label = ''): string
{
    return '<div class="empty">' . icon($icon) . '<h3>' . e($title) . '</h3><p>' . e($text) . '</p>' . ($link ? '<a class="btn btn-primary" href="' . e(url($link)) . '">' . e($label) . '</a>' : '') . '</div>';
}

/* ---------- Form fields ---------- */
/** @param array{type?:string,value?:mixed,options?:array,hint?:string,attrs?:string,rows?:int,required?:bool,placeholder?:string} $o */
function field(string $name, string $label, array $o = []): string
{
    static $n = 0;
    $id = 'f' . ++$n . '-' . trim($name, '[]');
    $type = $o['type'] ?? 'text';
    $req = $o['required'] ?? true;
    $value = $o['value'] ?? '';
    $attrs = ' id="' . $id . '" name="' . e($name) . '"' . ($req ? ' required' : '') . (isset($o['hint']) ? ' aria-describedby="' . $id . '-h"' : '') . (isset($o['placeholder']) ? ' placeholder="' . e($o['placeholder']) . '"' : '') . ' ' . ($o['attrs'] ?? '');
    if ($type === 'switch') {
        return '<div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" value="1" id="' . $id . '" name="' . e($name) . '"' . ($value ? ' checked' : '') . '><label class="form-check-label" for="' . $id . '">' . e($label) . '</label></div>';
    }
    $h = '<div class="mb-3"><label class="form-label" for="' . $id . '">' . e($label) . ($req ? '' : ' <span class="opt">Optional</span>') . '</label>';
    if ($type === 'select') {
        $h .= "<select class=\"form-select\"$attrs>";
        foreach ($o['options'] as $k => $t) {
            $h .= '<option value="' . e($k) . '"' . ((string) $k === (string) $value ? ' selected' : '') . '>' . e($t) . '</option>';
        }
        $h .= '</select>';
    } elseif ($type === 'textarea') {
        $h .= '<textarea class="form-control" rows="' . ($o['rows'] ?? 4) . "\"$attrs>" . e($value) . '</textarea>';
    } elseif ($type === 'password') {
        $h .= "<div class=\"pw\"><input class=\"form-control\" type=\"password\"$attrs><button type=\"button\" class=\"js-pw\" aria-label=\"Show password\">" . icon('bi-eye') . '</button></div>';
    } else {
        $h .= '<input class="form-control" type="' . $type . '"' . ($type === 'file' ? '' : ' value="' . e($value) . '"') . "$attrs>";
    }
    return $h . (isset($o['hint']) ? '<div class="form-text" id="' . $id . '-h">' . e($o['hint']) . '</div>' : '') . '<div class="invalid-feedback" data-for="' . e(trim($name, '[]')) . '"></div></div>';
}
/** Options where the value and the label are the same. */
function opts(array $list, ?string $first = null): array
{
    return ($first !== null ? ['' => $first] : []) + array_combine($list, $list);
}
function category_options(?string $first = null, bool $all = false): array
{
    return ($first !== null ? ['' => $first] : []) + array_column(all('SELECT id,name FROM environmental_categories' . ($all ? '' : ' WHERE is_active=1') . ' ORDER BY name'), 'name', 'id');
}
function image_field(string $name = 'image', string $label = 'Photo', string $hint = 'JPG or PNG, up to 5 MB.'): string
{
    return field($name, $label, ['type' => 'file', 'required' => false, 'hint' => $hint, 'attrs' => 'accept="image/jpeg,image/png" data-preview data-max="' . MAX_UPLOAD_BYTES . '"']);
}
/** Click-to-place map with latitude and longitude inputs. */
function location_picker(?float $lat = null, ?float $lng = null): string
{
    return '<div class="picker" data-picker><div class="picker-bar"><input type="search" class="form-control" placeholder="Find a place" aria-label="Find a place on the map"><button type="button" class="btn btn-soft js-find">Search</button><button type="button" class="btn btn-soft js-locate">' . icon('bi-crosshair') . ' Use my location</button></div><div class="picker-map" role="application" aria-label="Map. Click to place the marker"></div></div>'
        . '<div class="row g-3 mt-0"><div class="col-sm-6">' . field('latitude', 'Latitude', ['required' => false, 'value' => $lat, 'attrs' => 'inputmode="decimal"']) . '</div><div class="col-sm-6">' . field('longitude', 'Longitude', ['required' => false, 'value' => $lng, 'attrs' => 'inputmode="decimal"']) . '</div></div>';
}
function form_open(string $action, string $class = '', string $extra = ''): string
{
    return '<form method="post" action="' . e(url($action)) . '" class="js-ajax ' . $class . '" enctype="multipart/form-data" novalidate ' . $extra . '>' . csrf_field();
}
function submit(string $label, string $class = 'btn-primary'): string
{
    return '<button type="submit" class="btn ' . $class . '">' . e($label) . '</button>';
}
/** One-button form. Works without JavaScript; asks first when $confirm is set. */
function action_button(string $action, array $data, string $label, string $class = 'btn-soft btn-sm', string $confirm = '', string $icon = ''): string
{
    $h = form_open($action, 'd-inline', $confirm ? 'data-confirm="' . e($confirm) . '"' : '');
    foreach ($data as $k => $v) {
        $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    }
    return $h . '<button type="submit" class="btn ' . $class . '">' . ($icon ? icon($icon) . ' ' : '') . e($label) . '</button></form>';
}
function edit_button(string $modal, array $row, string $label = 'Edit'): string
{
    return '<button type="button" class="btn btn-soft btn-sm" data-bs-toggle="modal" data-bs-target="#' . $modal . '" data-row="' . e(json_encode($row, JSON_UNESCAPED_UNICODE)) . '">' . icon('bi-pencil') . ' ' . e($label) . '</button>';
}
function modal_open(string $id, string $title, string $action, string $size = ''): string
{
    return '<div class="modal fade" id="' . $id . '" tabindex="-1" aria-labelledby="' . $id . '-t" aria-hidden="true"><div class="modal-dialog modal-dialog-scrollable modal-dialog-centered modal-fullscreen-sm-down ' . $size . '">' . form_open($action, 'modal-content js-modal-form')
        . '<input type="hidden" name="id" value=""><div class="modal-header"><h2 class="modal-title h5" id="' . $id . '-t">' . e($title) . '</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body">';
}
function modal_close(string $label = 'Save'): string
{
    return '</div><div class="modal-footer"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">Cancel</button>' . submit($label) . '</div></form></div></div>';
}

/* ---------- Page pieces ---------- */
function page_hero(string $title, string $text, string $image, string $extra = ''): string
{
    return '<header class="page-hero" style="--img:url(\'' . e(url("assets/images/$image")) . '\')"><div class="container"><h1>' . e($title) . '</h1><p>' . e($text) . '</p>' . $extra . '</div></header>';
}
function app_head(string $title, string $text = '', string $buttons = ''): string
{
    return '<div class="app-head"><div><h1>' . e($title) . '</h1>' . ($text ? '<p>' . e($text) . '</p>' : '') . '</div><div class="app-head-actions">' . $buttons . '</div></div>';
}
function stat_card(string $icon, string $label, int $value, string $key = '', string $link = ''): string
{
    $t = $link ? 'a href="' . e(url($link)) . '"' : 'div';
    return "<$t class=\"stat\"><span class=\"stat-ico\">" . icon($icon) . '</span><span class="stat-num" data-count="' . $value . '"' . ($key ? ' data-stat="' . $key . '"' : '') . '>' . number_format($value) . '</span><span class="stat-lab">' . e($label) . '</span></' . ($link ? 'a' : 'div') . '>';
}
function progress(int $pct, string $label): string
{
    return '<div class="bar" role="progressbar" aria-valuenow="' . $pct . '" aria-valuemin="0" aria-valuemax="100" aria-label="' . e($label) . '"><span style="--w:' . $pct . '%"></span></div>';
}
function pagination(array $res): string
{
    if ($res['pages'] < 2) {
        return '';
    }
    $q = $_GET;
    unset($q['partial']);
    $link = static function (int $p, string $text, bool $on = false, string $label = '') use ($q): string {
        return '<li class="page-item' . ($on ? ' active' : '') . '"><a class="page-link" data-page="' . $p . '" href="?' . e(http_build_query(['page' => $p] + $q)) . '"' . ($label ? ' aria-label="' . $label . '"' : '') . ($on ? ' aria-current="page"' : '') . '>' . $text . '</a></li>';
    };
    $h = $res['page'] > 1 ? $link($res['page'] - 1, icon('bi-chevron-left'), false, 'Previous page') : '';
    for ($i = max(1, $res['page'] - 2); $i <= min($res['pages'], $res['page'] + 2); $i++) {
        $h .= $link($i, (string) $i, $i === $res['page']);
    }
    $h .= $res['page'] < $res['pages'] ? $link($res['page'] + 1, icon('bi-chevron-right'), false, 'Next page') : '';
    return '<nav aria-label="Pages"><ul class="pagination">' . $h . '</ul></nav>';
}

/* ---------- Cards ---------- */
/** Stand-in pictures by category, always labelled as examples. */
const CATEGORY_IMAGES = [1 => 'refinery.jpg', 2 => 'ocean-plastic.jpg', 3 => 'land-waste.jpg', 4 => 'beach-plastic.jpg', 5 => 'forest-trees.jpg', 6 => 'overflowing-bin.jpg', 7 => 'traffic.jpg'];

/** The reporter's photo once reviewed, otherwise an example for the category, otherwise its icon. */
function report_picture(array $r): string
{
    if ($r['image'] && ($r['is_verified'] || can_see_private($r))) {
        return '<img loading="lazy" src="' . img($r['image']) . '" alt="">';
    }
    $example = CATEGORY_IMAGES[(int) $r['category_id']] ?? null;
    return $example
        ? '<img loading="lazy" src="' . img("assets/images/$example") . '" alt=""><span class="example">Example photo</span>'
        : '<span class="card-noimg">' . icon($r['category_icon']) . '</span>';
}
function report_card(array $r): string
{
    return '<article class="card-x"><a class="card-img" href="' . e(url('report-details.php?id=' . $r['tracking_id'])) . '" tabindex="-1" aria-hidden="true">'
        . report_picture($r) . '</a><div class="card-in"><div class="tags">' . badge($r['status'])
        . ($r['is_verified'] ? '' : '<span class="tag tag-mute">Unverified</span>') . '</div><h3><a href="' . e(url('report-details.php?id=' . $r['tracking_id'])) . '">' . e($r['title']) . '</a></h3><p>' . e(excerpt($r['description'], 95)) . '</p>'
        . '<footer><span>' . icon('bi-geo-alt') . e(place($r)) . '</span><span>' . e(ago($r['created_at'])) . '</span></footer></div></article>';
}
function campaign_card(array $c): string
{
    $left = $c['participant_limit'] - $c['joined'];
    return '<article class="card-x"><a class="card-img" href="' . e(url('campaign-details.php?id=' . $c['id'])) . '" tabindex="-1" aria-hidden="true"><img loading="lazy" src="' . img($c['image'], 'seedling.jpg') . '" alt=""></a><div class="card-in"><div class="tags">' . badge(campaign_phase($c)) . '<span class="tag tag-mute">' . e($c['type']) . '</span></div>'
        . '<h3><a href="' . e(url('campaign-details.php?id=' . $c['id'])) . '">' . e($c['title']) . '</a></h3><p>' . icon('bi-calendar3') . ' ' . e(day($c['start_date'], 'j M') . ($c['start_date'] !== $c['end_date'] ? ' – ' . day($c['end_date']) : day($c['start_date'], ' Y'))) . '<br>' . icon('bi-geo-alt') . ' ' . e(place($c)) . '</p>'
        . '<div class="goal"><span><b>' . number_format((int) $c['goal_current']) . '</b> of ' . number_format((int) $c['goal_target']) . ' ' . e($c['goal_label']) . '</span><span>' . goal_percent($c) . '%</span></div>' . progress(goal_percent($c), 'Campaign goal')
        . '<footer><span>' . icon('bi-people') . plural((int) $c['joined'], 'volunteer') . '</span><span>' . ($c['status'] !== 'Active' ? '' : ($left > 0 ? plural($left, 'place') . ' left' : 'Full')) . '</span></footer></div></article>';
}
function article_card(array $a): string
{
    return '<article class="card-x"><a class="card-img" href="' . e(url('article-details.php?id=' . $a['id'])) . '" tabindex="-1" aria-hidden="true"><img loading="lazy" src="' . img($a['image'], 'forest-lake.jpg') . '" alt=""></a><div class="card-in"><div class="tags"><span class="tag tag-mute">' . e($a['category']) . '</span></div><h3><a href="' . e(url('article-details.php?id=' . $a['id'])) . '">' . e($a['title']) . '</a></h3><p>' . e($a['excerpt']) . '</p><footer><span>' . e(day($a['published_at'])) . '</span><span>' . max(1, (int) round(str_word_count($a['content']) / 200)) . ' min read</span></footer></div></article>';
}
function center_card(array $c): string
{
    $tags = '';
    foreach (array_filter(explode('|', (string) $c['materials'])) as $m) {
        $tags .= '<span class="tag tag-mute">' . e($m) . '</span>';
    }
    return '<article class="card-x center-card"><div class="card-in"><h3>' . e($c['name']) . '</h3><p>' . e($c['description']) . '</p><ul class="facts"><li>' . icon('bi-geo-alt') . e($c['address'] . ', ' . place($c, true)) . '</li><li>' . icon('bi-clock') . e($c['opening_hours']) . '</li>'
        . ($c['phone'] ? '<li>' . icon('bi-telephone') . '<a href="tel:' . e(preg_replace('/[^\d+]/', '', $c['phone'])) . '">' . e($c['phone']) . '</a></li>' : '') . ($c['email'] ? '<li>' . icon('bi-envelope') . '<a href="mailto:' . e($c['email']) . '">' . e($c['email']) . '</a></li>' : '') . '</ul><div class="tags">' . $tags . '</div></div></article>';
}
const CENTER_SELECT = "SELECT c.*, (SELECT GROUP_CONCAT(m.name ORDER BY m.name SEPARATOR '|') FROM recycling_center_materials x JOIN recycling_materials m ON m.id=x.material_id WHERE x.center_id=c.id) materials FROM recycling_centers c";

function grid(array $rows, callable $card): string
{
    $h = '<div class="row g-4">';
    foreach ($rows as $r) {
        $h .= '<div class="col-md-6 col-xl-4">' . $card($r) . '</div>';
    }
    return $h . '</div>';
}

/* ---------- Listings shared by pages and api/ ---------- */
function list_reports(): array
{
    [$w, $p] = report_where(['q' => get_str('q'), 'category' => get_int('category'), 'status' => get_str('status'), 'priority' => get_str('priority')], ["r.status<>'Rejected'" => [], area_where('r')[0] => area_where('r')[1]]);
    $res = paged(REPORT_SELECT, 'environmental_reports r', $w, $p, get_str('sort') === 'oldest' ? 'r.created_at' : 'r.created_at DESC');
    return listing($res, 'report', 'report_card', empty_state('bi-search', 'No reports match', 'Try a different category, status or place.'));
}
function list_campaigns(): array
{
    [$aw, $p] = area_where('c');
    $w = ["c.status IN ('Active','Completed')", $aw];
    if (($s = get_str('q')) !== '') {
        $w[] = '(c.title LIKE ? OR c.city LIKE ? OR CONCAT(COALESCE(c.province,c.country),c.country) LIKE ?)';
        array_push($p, like($s), like($s), like($s));
    }
    if (in_array(get_str('type'), CAMPAIGN_TYPES, true)) {
        $w[] = 'c.type=?';
        $p[] = get_str('type');
    }
    $phase = ['upcoming' => "c.status='Active' AND c.start_date>CURDATE()", 'ongoing' => "c.status='Active' AND CURDATE() BETWEEN c.start_date AND c.end_date", 'completed' => "c.status='Completed'"][get_str('phase')] ?? null;
    if ($phase) {
        $w[] = $phase;
    }
    $res = paged(CAMPAIGN_SELECT, 'campaigns c', implode(' AND ', $w), $p, "c.status='Completed', c.start_date");
    return listing($res, 'campaign', 'campaign_card', empty_state('bi-calendar-x', 'No campaigns match', 'Try another type or place.'));
}
function list_centers(): array
{
    [$aw, $p] = area_where('c');
    $w = ["c.status='Verified'", $aw];
    if (($s = get_str('q')) !== '') {
        $w[] = '(c.name LIKE ? OR c.city LIKE ? OR CONCAT(COALESCE(c.province,c.country),c.country) LIKE ? OR c.address LIKE ?)';
        array_push($p, like($s), like($s), like($s), like($s));
    }
    if ($m = get_int('material')) {
        $w[] = 'EXISTS (SELECT 1 FROM recycling_center_materials x WHERE x.center_id=c.id AND x.material_id=?)';
        $p[] = $m;
    }
    $res = paged(CENTER_SELECT, 'recycling_centers c', implode(' AND ', $w), $p, 'c.name');
    return listing($res, 'center', 'center_card', empty_state('bi-recycle', 'No centers match', 'Try another material or city, or suggest a center.'));
}
function list_articles(): array
{
    $w = ["a.status='Published'"];
    $p = [];
    if (($s = get_str('q')) !== '') {
        $w[] = '(a.title LIKE ? OR a.excerpt LIKE ? OR a.content LIKE ?)';
        array_push($p, like($s), like($s), like($s));
    }
    if (in_array(get_str('category'), ARTICLE_CATEGORIES, true)) {
        $w[] = 'a.category=?';
        $p[] = get_str('category');
    }
    $res = paged('SELECT a.* FROM articles a', 'articles a', implode(' AND ', $w), $p, 'a.published_at DESC', 6);
    return listing($res, 'article', 'article_card', empty_state('bi-journal-x', 'No articles match', 'Try a different word or topic.'));
}
function listing(array $res, string $noun, callable $card, string $empty): array
{
    return ['total' => $res['total'], 'html' => '<p class="count" role="status">' . plural($res['total'], $noun) . '</p>' . ($res['rows'] ? grid($res['rows'], $card) : $empty) . pagination($res)];
}

/** WHERE clause for admin lists: text search over $cols plus exact-match filters. */
function admin_where(array $cols, array $exact = []): array
{
    $w = ['1=1'];
    $p = [];
    if (($s = get_str('q')) !== '') {
        $w[] = '(' . implode(' OR ', array_map(static fn($c) => "$c LIKE ?", $cols)) . ')';
        array_push($p, ...array_fill(0, count($cols), like($s)));
    }
    foreach ($exact as $param => [$col, $allowed]) {
        if (in_array(get_str($param), $allowed, true)) {
            $w[] = "$col=?";
            $p[] = get_str($param);
        }
    }
    return [implode(' AND ', $w), $p];
}
function two(string $main, string $sub): string
{
    return '<b>' . e($main) . '</b><small>' . e($sub) . '</small>';
}
function delete_button(string $type, int $id, string $warning): string
{
    return action_button('actions/admin-delete.php', ['type' => $type, 'id' => $id], 'Delete', 'btn-danger-soft btn-sm', $warning);
}
function add_button(string $modal, string $label): string
{
    return '<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#' . $modal . '">' . icon('bi-plus-lg') . ' ' . e($label) . '</button>';
}
