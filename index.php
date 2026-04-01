<?php
require_once 'includes/helpers.php';
ses();
if (loggedIn()) { header('Location: dashboard.php'); exit; }

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['csrf'] ?? '') !== ($_SESSION['csrf'] ?? 'x')) {
        $err = 'Security token mismatch — please refresh and try again.';
    } else {
        $ok = doLogin($_POST['email'] ?? '', $_POST['password'] ?? '');
        if ($ok) { header('Location: dashboard.php'); exit; }
        else $err = 'Invalid email or password. Please try again.';
    }
}
$token = csrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Sign In · EventPro</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,300;0,9..144,500;0,9..144,700;1,9..144,300;1,9..144,500&family=Figtree:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{
  --cream:#FAF7F2;--cream-mid:#F2EDE4;--cream-deep:#E8E0D4;
  --ink:#1C1814;--ink-mid:#4A4038;--ink-light:#8A7D72;
  --rust:#C85A2A;--rust-light:#E8744A;--rust-pale:#F5DDD4;
  --forest:#2D6A4F;--forest-pale:#D4EBE1;
  --border:rgba(28,24,20,.10);--border-mid:rgba(28,24,20,.16);
  --font-head:'Fraunces',Georgia,serif;
  --font-body:'Figtree',system-ui,sans-serif;
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html,body{height:100%}
body{
  font-family:var(--font-body);
  background:var(--cream);
  color:var(--ink);
  min-height:100vh;
  display:grid;
  grid-template-columns:1fr 1.1fr;
}

/* ── Left brand panel ── */
.brand-panel{
  background:#1C1814;
  display:flex;flex-direction:column;
  padding:48px 52px;
  position:relative;overflow:hidden;
}
.bp-glow-1{
  position:absolute;top:-80px;right:-80px;
  width:320px;height:320px;
  background:radial-gradient(circle,rgba(200,90,42,.3) 0%,transparent 68%);
  pointer-events:none;
}
.bp-glow-2{
  position:absolute;bottom:-60px;left:-40px;
  width:260px;height:260px;
  background:radial-gradient(circle,rgba(45,106,79,.2) 0%,transparent 68%);
  pointer-events:none;
}
.bp-logo{
  display:flex;align-items:center;gap:11px;
  margin-bottom:auto;
}
.bp-mark{
  width:42px;height:42px;background:var(--rust);
  border-radius:10px;display:grid;place-items:center;font-size:20px;
}
.bp-name{
  font-family:var(--font-head);font-size:22px;font-weight:700;
  color:#FAF7F2;letter-spacing:-.02em;
}
.bp-name small{
  display:block;font-family:var(--font-body);
  font-size:9px;font-weight:300;letter-spacing:.16em;
  text-transform:uppercase;color:rgba(250,247,242,.35);
  margin-top:1px;
}
.bp-hero{
  flex:1;display:flex;flex-direction:column;justify-content:center;
  padding:40px 0;
}
.bp-tag{
  display:inline-flex;align-items:center;gap:7px;
  background:rgba(200,90,42,.18);border:1px solid rgba(200,90,42,.3);
  border-radius:20px;padding:5px 13px;
  font-size:11px;font-weight:600;letter-spacing:.06em;
  color:rgba(232,116,74,1);width:fit-content;margin-bottom:28px;
}
.bp-h1{
  font-family:var(--font-head);
  font-size:52px;font-weight:700;
  color:#FAF7F2;line-height:1.05;
  letter-spacing:-.03em;margin-bottom:22px;
}
.bp-h1 em{font-style:italic;color:var(--rust-light)}
.bp-desc{
  font-size:15px;font-weight:300;
  color:rgba(250,247,242,.55);
  line-height:1.7;max-width:380px;margin-bottom:36px;
}
.bp-feats{display:flex;flex-direction:column;gap:12px}
.bp-feat{
  display:flex;align-items:center;gap:12px;
  font-size:13.5px;font-weight:400;
  color:rgba(250,247,242,.65);
}
.feat-dot{
  width:7px;height:7px;border-radius:50%;flex-shrink:0;
}
.bp-foot{
  font-size:11px;font-weight:300;
  color:rgba(250,247,242,.25);letter-spacing:.04em;
}

/* ── Right form panel ── */
.form-panel{
  display:flex;align-items:center;justify-content:center;
  padding:48px 56px;
}
.login-box{width:100%;max-width:400px}
.lb-title{
  font-family:var(--font-head);
  font-size:30px;font-weight:500;
  letter-spacing:-.02em;margin-bottom:6px;
}
.lb-sub{font-size:13.5px;color:var(--ink-light);margin-bottom:32px}
.err-msg{
  background:var(--rust-pale);border:1px solid rgba(200,90,42,.25);
  border-radius:7px;padding:12px 15px;
  font-size:13px;color:#7A2E0A;
  display:flex;align-items:center;gap:9px;margin-bottom:20px;
}
.fg{display:flex;flex-direction:column;gap:6px;margin-bottom:16px}
.fg label{
  font-size:11px;font-weight:700;letter-spacing:.09em;
  text-transform:uppercase;color:var(--ink-mid);
}
.inp-wrap{position:relative}
.inp-ico{
  position:absolute;left:13px;top:50%;transform:translateY(-50%);
  font-size:15px;color:var(--ink-light);pointer-events:none;
}
.fg input{
  font-family:var(--font-body);font-size:14px;
  background:var(--cream);border:1.5px solid var(--border-mid);
  border-radius:7px;color:var(--ink);
  padding:11px 13px 11px 38px;
  width:100%;outline:none;
  transition:border-color .18s,box-shadow .18s,background .18s;
}
.fg input:focus{
  background:#fff;border-color:var(--rust);
  box-shadow:0 0 0 3px rgba(200,90,42,.10);
}
.btn-submit{
  width:100%;background:var(--rust);color:#fff;
  border:none;border-radius:7px;padding:13px;
  font-family:var(--font-body);font-size:15px;font-weight:700;
  cursor:pointer;margin-top:6px;
  transition:background .18s,transform .12s,box-shadow .18s;
  display:flex;align-items:center;justify-content:center;gap:8px;
}
.btn-submit:hover{
  background:var(--rust-light);transform:translateY(-1px);
  box-shadow:0 6px 20px rgba(200,90,42,.35);
}
.demo-box{
  margin-top:22px;padding:16px 18px;
  background:var(--cream-mid);border:1px solid var(--border);
  border-radius:7px;
}
.demo-box h4{
  font-family:var(--font-head);font-size:13px;font-weight:500;
  margin-bottom:8px;color:var(--ink);
}
.demo-row{
  display:flex;justify-content:space-between;align-items:center;
  font-size:12.5px;color:var(--ink-light);margin-bottom:4px;
}
.demo-row strong{font-family:'JetBrains Mono',monospace;font-weight:500;color:var(--ink-mid);font-size:12px}
.fill-btn{
  background:none;border:none;
  color:var(--rust);font-size:11px;font-weight:700;
  cursor:pointer;letter-spacing:.04em;padding:0;
}
@media(max-width:768px){body{grid-template-columns:1fr}.brand-panel{display:none}}
</style>
<link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
</head>
<body>

<!-- Brand Panel -->
<div class="brand-panel">
  <div class="bp-glow-1"></div>
  <div class="bp-glow-2"></div>
  <div class="bp-logo">
    <div class="bp-mark">🗓</div>
    <div class="bp-name">EventPro <small>Management System</small></div>
  </div>
  <div class="bp-hero">
    <div class="bp-tag">✦ Academic Project · AIMS Cameroon</div>
    <h1 class="bp-h1">Manage<br>Events with<br><em>Elegance.</em></h1>
    <p class="bp-desc">A comprehensive event management platform — from creation to attendance, analytics to reporting — built for modern event organizers.</p>
    <div class="bp-feats">
      <div class="bp-feat"><div class="feat-dot" style="background:#C85A2A"></div> Full event lifecycle management</div>
      <div class="bp-feat"><div class="feat-dot" style="background:#2D6A4F"></div> Real-time attendee tracking & check-ins</div>
      <div class="bp-feat"><div class="feat-dot" style="background:#B8860B"></div> Visual analytics & exportable reports</div>
      <div class="bp-feat"><div class="feat-dot" style="background:#1A5276"></div> Secure role-based access control</div>
    </div>
  </div>
  <div class="bp-foot">Student: TIOKOU NJOMOU YAKIN LARSON · BA2B · 2025/2026</div>
</div>

<!-- Form Panel -->
<div class="form-panel">
  <div class="login-box">
    <h2 class="lb-title">Welcome back</h2>
    <p class="lb-sub">Sign in to your EventPro account to continue</p>

    <?php if ($err): ?>
    <div class="err-msg">⚠ <?= h($err) ?></div>
    <?php endif; ?>

    <form method="POST" action="" id="loginForm">
      <input type="hidden" name="csrf" value="<?= h($token) ?>">

      <div class="fg">
        <label for="email">Email Address</label>
        <div class="inp-wrap">
          <span class="inp-ico">✉</span>
          <input type="email" id="email" name="email"
            placeholder="you@example.com"
            value="<?= h($_POST['email'] ?? '') ?>" required autocomplete="email">
        </div>
      </div>

      <div class="fg">
        <label for="password">Password</label>
        <div class="inp-wrap">
          <span class="inp-ico">🔒</span>
          <input type="password" id="password" name="password"
            placeholder="••••••••" required autocomplete="current-password">
        </div>
      </div>

      <button type="submit" class="btn-submit">Sign In →</button>
    </form>

    <div class="demo-box">
      <h4>🔑 Demo Credentials</h4>
      <div class="demo-row">
        <span>Email:</span>
        <strong>larson@aimscam.edu</strong>
      </div>
      <div class="demo-row">
        <span>Password:</span>
        <strong>larson2026</strong>
        <button class="fill-btn" onclick="autofill()">AUTO-FILL</button>
      </div>
    </div>
  </div>
</div>

<script>
function autofill(){
  document.getElementById('email').value='larson@aimscam.edu';
  document.getElementById('password').value='larson2026';
}
</script>
</body>
</html>
