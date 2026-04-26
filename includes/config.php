<?php
define('DB_HOST','localhost');
define('DB_USER','root');
define('DB_PASS','');
define('DB_NAME','scms_db');
define('SITE_NAME','SCMS');
define('UPLOAD_DIR',__DIR__.'/../uploads/');
define('UPLOAD_URL','/scms/uploads/');
define('SLA_READ_HOURS',48);
define('SLA_SCREEN_HOURS',120);

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',
                DB_USER, DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            die('<div style="font-family:sans-serif;padding:2rem;background:#fee2e2;color:#7f1d1d;border-radius:8px;margin:2rem;">
                <strong>Database Connection Failed</strong><br>
                '.$e->getMessage().'<br><br>
                Check your DB credentials in <code>includes/config.php</code>
            </div>');
        }
    }
    return $pdo;
}

function gen_ticket(): string {
    return 'SCM-'.date('Y').'-'.strtoupper(substr(uniqid(), -6));
}

// Safe audit — no FK constraint on audit_log.concern_id so concern_id=0 is fine
function audit(int $cid, string $action, string $old = '', string $new = '', string $notes = '') {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $actor_id   = $_SESSION['user_id']   ?? null;
    $actor_name = $_SESSION['user_name'] ?? 'System';
    $ip         = $_SERVER['REMOTE_ADDR'] ?? '';
    $cid_val    = $cid > 0 ? $cid : null; // NULL instead of 0 to avoid issues
    try {
        db()->prepare(
            "INSERT INTO audit_log (concern_id,actor_id,actor_name,action,old_value,new_value,ip_address,notes)
             VALUES (?,?,?,?,?,?,?,?)"
        )->execute([$cid_val, $actor_id, $actor_name, $action, $old, $new, $ip, $notes]);
    } catch (Exception $e) {
        // Don't crash the app if audit fails
        error_log('Audit log error: '.$e->getMessage());
    }
}

function queue_notif(int $cid, string $recip, string $subj, string $msg) {
    try {
        db()->prepare(
            "INSERT INTO notifications (concern_id,recipient,subject,message) VALUES (?,?,?,?)"
        )->execute([$cid, $recip, $subj, $msg]);
    } catch (Exception $e) {
        error_log('Notification queue error: '.$e->getMessage());
    }
}

function check_sla() {
    $p = db();
    // Auto-escalate if >2 days not read
    $stmt = $p->query(
        "SELECT id,ticket_no,student_email FROM concerns
         WHERE status IN ('Submitted','Routed') AND sla_deadline_read < NOW()"
    );
    foreach ($stmt->fetchAll() as $c) {
        $p->prepare("UPDATE concerns SET status='Escalated', updated_at=NOW() WHERE id=?")->execute([$c['id']]);
        $p->prepare("INSERT INTO sla_escalations (concern_id,rule) VALUES (?,'SLA_READ')")->execute([$c['id']]);
        audit($c['id'], 'SLA_ESCALATE', 'Active', 'Escalated', 'Auto: read SLA breach');
        if ($c['student_email'])
            queue_notif($c['id'], $c['student_email'], 'Concern '.$c['ticket_no'].' Escalated',
                'Your concern was escalated because it was not reviewed within 2 days.');
    }
    // Auto-escalate if >5 days not screened
    $stmt2 = $p->query(
        "SELECT id,ticket_no,student_email FROM concerns
         WHERE status='Read' AND sla_deadline_screening < NOW()"
    );
    foreach ($stmt2->fetchAll() as $c) {
        $p->prepare("UPDATE concerns SET status='Escalated', updated_at=NOW() WHERE id=?")->execute([$c['id']]);
        $p->prepare("INSERT INTO sla_escalations (concern_id,rule) VALUES (?,'SLA_SCREEN')")->execute([$c['id']]);
        audit($c['id'], 'SLA_ESCALATE', 'Read', 'Escalated', 'Auto: screening SLA breach');
        if ($c['student_email'])
            queue_notif($c['id'], $c['student_email'], 'Concern '.$c['ticket_no'].' Escalated',
                'Your concern was escalated because it was not screened within 5 days.');
    }
}

function require_auth(array $roles = []) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['user_id'])) {
        header('Location: /scms/admin/login.php');
        exit;
    }
    if ($roles && !in_array($_SESSION['user_role'], $roles)) {
        http_response_code(403);
        die('<div style="font-family:sans-serif;padding:2rem;">Access denied. Insufficient role.</div>');
    }
}

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function status_badge(string $s): string {
    $map = [
        'Submitted' => '#6366f1', 'Routed'   => '#0ea5e9',
        'Read'      => '#8b5cf6', 'Screened' => '#f59e0b',
        'Resolved'  => '#10b981', 'Escalated'=> '#ef4444',
    ];
    $c = $map[$s] ?? '#94a3b8';
    return "<span style='background:{$c};color:#fff;padding:3px 10px;border-radius:20px;"
         . "font-size:11px;font-weight:700;letter-spacing:.5px;white-space:nowrap;'>{$s}</span>";
}

function urgency_badge(string $u): string {
    $map = ['Low'=>'#10b981','Medium'=>'#f59e0b','High'=>'#f97316','Critical'=>'#ef4444'];
    $c   = $map[$u] ?? '#94a3b8';
    return "<span style='background:{$c}22;color:{$c};border:1px solid {$c}55;"
         . "padding:2px 8px;border-radius:20px;font-size:11px;font-weight:600;white-space:nowrap;'>{$u}</span>";
}
