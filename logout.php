<?php
require_once __DIR__ . '/includes/init.php';
if (is_logged_in()) {
    audit_log('logout', 'user', (int)current_user()['id']);
}
logout_user();
redirect(url('login.php'));
