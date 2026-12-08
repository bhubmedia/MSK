<?php
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
redirect(current_user() ? '/admin/enquiries.php' : '/admin/login.php');
