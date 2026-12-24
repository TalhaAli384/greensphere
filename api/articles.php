<?php
/** GET: filtered, paginated articles as JSON {total, html}. */
require __DIR__ . '/../includes/init.php';
json_out(list_articles());
