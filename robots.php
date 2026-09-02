<?php
require_once __DIR__ . '/includes/config.php';
aeo_send_text(aeo_robots_txt(), 'robots.txt');
