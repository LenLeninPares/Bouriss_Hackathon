<?php
require_once __DIR__.'/../includes/config.php';
require_auth(['superadmin','admin']);
check_sla();
header('Location: /scms/admin/dashboard.php');
exit;
