<?php
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Méthode non autorisée.');
}

csrf_check();
$_SESSION = [];

$cookie = session_get_cookie_params();
setcookie(session_name(), '', time() - 3600, $cookie['path']);
session_destroy();

header('Location: /CampusLink/');
exit;
