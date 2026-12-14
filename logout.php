<?php
declare(strict_types=1);
require_once __DIR__ . '/config/auth.php';

auth_clear_cookie();
flash_set('success', 'Anda telah keluar dari sistem.');
redirect(base_url('login.php'));
