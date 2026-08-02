<?php
/**
 * CalMate - Entry point
 */
require_once __DIR__ . '/config/config.php';

if (is_logged_in()) {
    header('Location: views/dashboard.php');
} else {
    header('Location: views/login.php');
}
exit;
