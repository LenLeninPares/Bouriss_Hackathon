<?php
session_start();
require_once __DIR__.'/../includes/config.php';
if(!empty($_SESSION['user_id'])){header('Location:/scms/admin/dashboard.php');exit;}

$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $email=trim($_POST['email']??'');
    $pass =$_POST['password']??'';
    if($email&&$pass){
        $stmt=db()->prepare("SELECT * FROM users WHERE email=? AND is_active=1");
        $stmt->execute([$email]);
        $user=$stmt->fetch();
        if($user&&password_verify($pass,$user['password'])){
            $_SESSION['user_id']=$user['id'];
            $_SESSION['user_name']=$user['name'];
            $_SESSION['user_email']=$user['email'];
            $_SESSION['user_role']=$user['role'];
            $_SESSION['user_dept']=$user['department'];
            audit(0,'LOGIN','','','Admin login: '.$user['email']);
            header('Location:/scms/admin/dashboard.php');exit;
        } else { $error='Invalid email or password.'; }
    } else { $error='Please fill in all fields.'; }
}
$page_title='Staff Login';
include __DIR__.'/../includes/header.php';
?>
<div style="min-height:100vh;background:linear-gradient(135deg,var(--navy) 0%,var(--navy3) 60%,#1a3a5c 100%);display:flex;align-items:center;justify-content:center;padding:2rem;">
  <div style="width:100%;max-width:420px;">
    <div style="text-align:center;margin-bottom:2rem;">
      <div style="font-family:'DM Serif Display',serif;font-size:2.2rem;color:var(--gold);margin-bottom:.25rem;"><i class="fa-solid fa-shield-halved"></i> SCMS</div>
      <div style="color:rgba(255,255,255,.6);font-size:.9rem;">Student Concern Management System</div>
    </div>
    <div class="card">
      <div class="card-header" style="background:var(--navy);border-bottom:1px solid rgba(255,255,255,.1);">
        <h3 style="color:var(--gold2);font-family:'DM Serif Display',serif;"><i class="fa fa-lock" style="margin-right:.4rem;"></i> Staff Login</h3>
      </div>
      <div class="card-body">
        <?php if($error): ?>
        <div class="alert alert-danger"><i class="fa fa-circle-exclamation"></i> <?=h($error)?></div>
        <?php endif; ?>
        <form method="POST" data-loading="true">
          <div class="form-group">
            <label class="form-label" for="email">Email Address</label>
            <input type="email" class="form-control" id="email" name="email" value="<?=h($_POST['email']??'')?>" required autofocus>
          </div>
          <div class="form-group">
            <label class="form-label" for="password">Password</label>
            <input type="password" class="form-control" id="password" name="password" required>
          </div>
          <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">
            <i class="fa fa-right-to-bracket"></i> Login
          </button>
        </form>
        <div style="margin-top:1.5rem;padding-top:1rem;border-top:1px solid var(--ivory2);font-size:.8rem;color:var(--muted);">
          <strong>Demo credentials (password: <code>password</code>)</strong><br>
          admin@scms.edu — Super Admin<br>
          academic@scms.edu — Academic Staff<br>
          finance@scms.edu — Finance Staff<br>
          welfare@scms.edu — Welfare Staff
        </div>
      </div>
    </div>
    <div style="text-align:center;margin-top:1rem;">
      <a href="/scms/" style="color:rgba(255,255,255,.5);font-size:.85rem;"><i class="fa fa-arrow-left"></i> Back to Student Portal</a>
    </div>
  </div>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
