<?php
/** GET: filtered, paginated campaigns as JSON {total, html}. */
require __DIR__ . '/../includes/init.php';
json_out(list_campaigns());
