<?php
require_once __DIR__.'/../includes/config.php';
require_auth(['superadmin','admin']);
check_sla();

// Trigger bell refresh for superadmin after SLA check
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'superadmin') {
  // Clear old superadmin notifs and regenerate
  db()->exec("DELETE FROM admin_notifications WHERE is_read=0");
  check_admin_notifications();
}
header('Location: /scms/admin/dashboard.php');
exit;
