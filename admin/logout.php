<?php
require_once dirname(__FILE__) . '/../includes/functions.php';
if (session_id() === '') {
    @session_start();
}
session_destroy();
header('Location: login.php');
exit;
?>