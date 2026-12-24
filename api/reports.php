<?php
/** GET: filtered, paginated reports as JSON {total, html}. */
require __DIR__ . '/../includes/init.php';
json_out(list_reports());
