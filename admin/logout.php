<?php
/**
 * admin/logout.php - End Factory Owner session
 */
session_start();
unset($_SESSION['admin_id'], $_SESSION['admin_name']);
header('Location: login.php');
exit;
