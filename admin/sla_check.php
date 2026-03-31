<?php
require_once __DIR__.'/../includes/config.php';
require_auth(['superadmin','admin']);
check_sla();
$_SESSION['flash']='SLA check completed. Overdue concerns have been escalated.';
header('Location:/scms/admin/dashboard.php'); exit;
