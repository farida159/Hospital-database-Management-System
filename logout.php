<?php
// logout.php
session_start();
require_once 'auth.php';
logout();
header('Location: login.php');
exit();
?>