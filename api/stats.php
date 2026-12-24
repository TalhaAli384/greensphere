<?php
/** GET ?scope=user|admin: dashboard numbers. */
require __DIR__ . '/../includes/init.php';
if (get_str('scope') === 'admin') {
    require_login(...STAFF);
    json_out(['stats' => admin_stats()]);
}
json_out(['stats' => user_stats((int) require_login()['id'])]);
