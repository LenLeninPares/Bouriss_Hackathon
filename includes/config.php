<?php
define('DB_HOST','localhost'); define('DB_USER','root'); define('DB_PASS',''); define('DB_NAME','scms_db');
define('SITE_NAME','SCMS'); define('SITE_FULL','Student Concern Management System');
define('UPLOAD_DIR',__DIR__.'/../uploads/'); define('UPLOAD_URL','/scms/uploads/');
define('SLA_READ_HOURS',48); define('SLA_SCREEN_HOURS',120);

function db():PDO {
    static $pdo=null;
    if(!$pdo) $pdo=new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    return $pdo;
}
function gen_ticket():string { return 'SCM-'.date('Y').'-'.strtoupper(substr(uniqid(),-6)); }
function audit(int $cid,string $action,string $old='',string $new='',string $notes=''){
    $aid=$_SESSION['user_id']??null; $an=$_SESSION['user_name']??'System'; $ip=$_SERVER['REMOTE_ADDR']??'';
    db()->prepare("INSERT INTO audit_log(concern_id,actor_id,actor_name,action,old_value,new_value,ip_address,notes)VALUES(?,?,?,?,?,?,?,?)")->execute([$cid,$aid,$an,$action,$old,$new,$ip,$notes]);
}
function queue_notif(int $cid,string $recip,string $subj,string $msg){
    db()->prepare("INSERT INTO notifications(concern_id,recipient,subject,message)VALUES(?,?,?,?)")->execute([$cid,$recip,$subj,$msg]);
}
function check_sla(){
    $p=db();
    foreach($p->query("SELECT id,ticket_no,student_email FROM concerns WHERE status IN('Submitted','Routed') AND sla_deadline_read<NOW()")->fetchAll() as $c){
        $p->prepare("UPDATE concerns SET status='Escalated' WHERE id=?")->execute([$c['id']]);
        $p->prepare("INSERT INTO sla_escalations(concern_id,rule)VALUES(?,'SLA_READ')")->execute([$c['id']]);
        audit($c['id'],'SLA_ESCALATE','Active','Escalated','Read SLA breach');
        if($c['student_email']) queue_notif($c['id'],$c['student_email'],'Concern '.$c['ticket_no'].' Escalated','Your concern was escalated: no read within 2 days.');
    }
    foreach($p->query("SELECT id,ticket_no,student_email FROM concerns WHERE status='Read' AND sla_deadline_screening<NOW()")->fetchAll() as $c){
        $p->prepare("UPDATE concerns SET status='Escalated' WHERE id=?")->execute([$c['id']]);
        $p->prepare("INSERT INTO sla_escalations(concern_id,rule)VALUES(?,'SLA_SCREEN')")->execute([$c['id']]);
        audit($c['id'],'SLA_ESCALATE','Read','Escalated','Screening SLA breach');
        if($c['student_email']) queue_notif($c['id'],$c['student_email'],'Concern '.$c['ticket_no'].' Escalated','Your concern was escalated: no screening within 5 days.');
    }
}
function require_auth(array $roles=[]){
    if(session_status()===PHP_SESSION_NONE)session_start();
    if(empty($_SESSION['user_id'])){header('Location:/scms/admin/login.php');exit;}
    if($roles&&!in_array($_SESSION['user_role'],$roles)){http_response_code(403);die('Access denied.');}
}
function h(string $s):string{return htmlspecialchars($s,ENT_QUOTES,'UTF-8');}
function status_badge(string $s):string{
    $m=['Submitted'=>'#6366f1','Routed'=>'#0ea5e9','Read'=>'#8b5cf6','Screened'=>'#f59e0b','Resolved'=>'#10b981','Escalated'=>'#ef4444'];
    $c=$m[$s]??'#94a3b8';
    return "<span style='background:$c;color:#fff;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700;letter-spacing:.5px;'>$s</span>";
}
function urgency_badge(string $u):string{
    $m=['Low'=>'#10b981','Medium'=>'#f59e0b','High'=>'#f97316','Critical'=>'#ef4444'];
    $c=$m[$u]??'#94a3b8';
    return "<span style='background:{$c}22;color:$c;border:1px solid {$c}55;padding:2px 8px;border-radius:20px;font-size:11px;font-weight:600;'>$u</span>";
}
