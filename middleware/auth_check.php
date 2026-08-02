<?php
/**
 * Include this at the top of any page that requires a logged-in user.
 * Usage: require_once __DIR__ . '/../middleware/auth_check.php';
 */
require_once __DIR__ . '/../config/config.php';
require_login();
