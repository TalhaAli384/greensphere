<?php
require __DIR__ . '/../includes/init.php';
$u = require_login();
$rows = all(str_replace('SELECT c.*,', 'SELECT c.*, me.attendance,', CAMPAIGN_SELECT) . " JOIN campaign_participants me ON me.campaign_id=c.id AND me.user_id=? AND me.status='Registered' ORDER BY c.start_date DESC", [$u['id']]);
$layout = 'app';
$title = 'My campaigns';
require __DIR__ . '/../includes/header.php';
echo app_head($title, 'Campaigns you have joined.', '<a class="btn btn-primary" href="' . url('campaigns.php') . '">Find campaigns</a>');
echo '<div id="results">' . ($rows ? grid($rows, static fn($c) => ($c['attendance'] === 'Pending' ? '' : '<p class="mb-2">' . badge($c['attendance']) . '</p>') . campaign_card($c)) : empty_state('bi-calendar-heart', 'No campaigns yet', 'Join a campaign to meet people who care about the same place.', 'campaigns.php', 'Browse campaigns')) . '</div>';
require __DIR__ . '/../includes/footer.php';
