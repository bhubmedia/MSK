<?php
// Sends a CV to a signed-in admin. CVs are stored outside the public web and never linked directly.
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require_role('admin', 'staff');

$st = db()->prepare('SELECT cv_file, cv_original, name FROM career_applications WHERE id = ?');
$st->execute([(int)($_GET['id'] ?? 0)]);
$row = $st->fetch();
$path = $row && $row['cv_file'] ? PRIVATE_DIR . '/uploads/cv/' . basename((string)$row['cv_file']) : '';
if (!$path || !is_file($path)) {
    http_response_code(404);
    exit('CV not found.');
}
$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$types = ['pdf' => 'application/pdf', 'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
$nice = preg_replace('/[^A-Za-z0-9._-]+/', '_', 'CV_' . $row['name']) . '.' . $ext;

header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
header('Content-Length: ' . filesize($path));
header('Content-Disposition: attachment; filename="' . $nice . '"');
readfile($path);
