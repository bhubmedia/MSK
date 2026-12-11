<?php
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
$user = current_user();
redirect($user ? home_for($user) : '/admin/login.php');
