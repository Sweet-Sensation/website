<?php
require_once __DIR__ . '/../private/vendor/autoload.php';

use App\Database;
use App\Auth;

// Load environment variables
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../private/');
$dotenv->load();

$db = new Database();
$auth = new Auth($db);

$auth->logout();
header('Location: index.php');
exit;
