<?php
require __DIR__ . '/_boot.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) { $_SESSION = []; session_destroy(); }
go(BASE . '/admin/login.php');
