<?php
require_once __DIR__ . '/config.php';

if (empty($_SESSION['user_id'])) {
    header("location: donor_login.php"); exit;
}

$db = pdo();
$db->prepare("DELETE FROM donors WHERE id = ?")->execute([$_SESSION['user_id']]);
session_unset();
session_destroy();
header("location: index.php");
exit;
