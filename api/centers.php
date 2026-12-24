<?php
/** GET: filtered, paginated centers as JSON {total, html}. */
require __DIR__ . '/../includes/init.php';
json_out(list_centers());
