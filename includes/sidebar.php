<?php
$u = user();
$dir = basename(dirname($_SERVER['SCRIPT_NAME']));
$here = $dir . '/' . basename($_SERVER['SCRIPT_NAME']);
$unread = (int) val('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0', [$u['id']]);
if ($dir === 'admin') {
    $admin = $u['role'] === 'admin';
    $menu = [
        ['admin/dashboard.php', 'bi-grid-1x2', 'Dashboard', true], ['admin/analytics.php', 'bi-bar-chart', 'Analytics', true],
        ['admin/reports.php', 'bi-megaphone', 'Reports', true], ['admin/campaigns.php', 'bi-calendar-event', 'Campaigns', true],
        ['admin/participants.php', 'bi-people', 'Participants', true], ['admin/volunteers.php', 'bi-person-heart', 'Volunteers', true], ['admin/recycling-centers.php', 'bi-recycle', 'Recycling centers', true],
        ['admin/contributions.php', 'bi-bag-check', 'Recycling claims', true], ['admin/articles.php', 'bi-journal-text', 'Articles', true],
        ['admin/comments.php', 'bi-chat-left-text', 'Comments', true], ['admin/users.php', 'bi-person-gear', 'Users', $admin],
        ['admin/categories.php', 'bi-tags', 'Categories', $admin], ['admin/materials.php', 'bi-box-seam', 'Materials', $admin],
        ['admin/notifications.php', 'bi-send', 'Send notification', $admin], ['admin/messages.php', 'bi-envelope', 'Contact messages', $admin],
        ['admin/subscribers.php', 'bi-envelope-paper', 'Subscribers', $admin], ['admin/settings.php', 'bi-sliders', 'System settings', $admin], ['user/profile.php', 'bi-person', 'My profile', true],
    ];
} else {
    $org = $u['role'] === 'organization';
    $menu = [
        ['user/dashboard.php', 'bi-grid-1x2', 'Dashboard', true], ['user/assigned-reports.php', 'bi-clipboard-check', 'Assigned reports', $org],
        ['user/manage-campaigns.php', 'bi-calendar-plus', 'Manage campaigns', $org], ['user/reports.php', 'bi-megaphone', 'My reports', true],
        ['user/submit-report.php', 'bi-plus-circle', 'Submit report', true], ['campaigns.php', 'bi-calendar-event', 'Campaigns', true],
        ['user/campaigns.php', 'bi-calendar-check', 'My campaigns', true], ['user/recycling.php', 'bi-recycle', 'Recycling centers', true],
        ['user/notifications.php', 'bi-bell', 'Notifications', true], ['user/green-impact.php', 'bi-award', 'Green impact', true],
        ['user/profile.php', 'bi-person', 'Profile', true], ['user/settings.php', 'bi-gear', 'Settings', true],
        ['admin/dashboard.php', 'bi-shield-check', 'Staff panel', is_staff()],
    ];
}
?>
<aside class="side" id="side" aria-label="Dashboard menu">
  <a class="brand" href="<?= url('index.php') ?>"><img src="<?= asset('icons/logo.svg') ?>" alt="" width="32" height="32"><span>GreenSphere</span></a>
  <nav>
    <?php foreach ($menu as [$path, $ico, $text, $show]): if ($show): ?>
    <a href="<?= url($path) ?>" title="<?= $text ?>"<?= $here === $path ? ' class="on" aria-current="page"' : '' ?>><?= icon($ico) ?><span><?= $text ?></span></a>
    <?php endif; endforeach ?>
  </nav>
  <form method="post" action="<?= url('auth/logout.php') ?>"><?= csrf_field() ?><button type="submit" title="Sign out"><?= icon('bi-box-arrow-left') ?><span>Sign out</span></button></form>
</aside>
<div class="side-shade js-side"></div>
<div class="app-wrap">
  <header class="topbar">
    <button type="button" class="icon-btn js-side" aria-label="Toggle menu" aria-controls="side"><?= icon('bi-layout-sidebar') ?></button>
    <a class="top-link" href="<?= url('index.php') ?>"><?= icon('bi-arrow-up-right') ?> View site</a>
    <div class="dropdown ms-auto">
      <button type="button" class="icon-btn js-bell" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications"><?= icon('bi-bell') ?><span class="dot js-unread"<?= $unread ? '' : ' hidden' ?>><?= $unread ?></span></button>
      <div class="dropdown-menu dropdown-menu-end bell"><div class="js-bell-list"><div class="skel"></div><div class="skel"></div></div><a class="bell-all" href="<?= url('user/notifications.php') ?>">See all notifications</a></div>
    </div>
    <a class="me" href="<?= url('user/profile.php') ?>"><?= avatar($u) ?><span><?= e($u['name']) ?><small><?= e(ucfirst($u['role'])) ?></small></span></a>
  </header>
  <main id="main" class="app-main">
