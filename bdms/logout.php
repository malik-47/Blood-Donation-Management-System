<?php
require_once __DIR__ . '/config.php';
// logout.php
session_unset();
session_destroy();
header("location: index.php");
exit;
