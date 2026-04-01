<?php
/* Expects: $pageId, $pageTitle */
require_once __DIR__ . '/helpers.php';
guard();
$me = me();
$flashOk  = flash('ok');
$flashErr = flash('err');

$nav = [
    ['id'=>'dashboard', 'href'=>'dashboard.php', 'icon'=>'⬡', 'label'=>'Dashboard'],
    ['id'=>'events',    'href'=>'events.php',    'icon'=>'◈', 'label'=>'Events'],
    ['id'=>'create',    'href'=>'create.php',    'icon'=>'⊕', 'label'=>'Create Event'],
    ['id'=>'attendees', 'href'=>'attendees.php', 'icon'=>'◎', 'label'=>'Attendees'],
    ['id'=>'reports',   'href'=>'reports.php',   'icon'=>'◫', 'label'=>'Reports'],
    ['id'=>'profile',   'href'=>'profile.php',   'icon'=>'◉', 'label'=>'Profile'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($pageTitle) ?> · EventPro</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,300;0,9..144,500;0,9..144,700;1,9..144,300;1,9..144,500&family=Figtree:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
/* ══════════════════════════════════════════════════
   DESIGN SYSTEM — Warm Editorial Light Theme
   ══════════════════════════════════════════════════ */
:root {
  --cream:      #FAF7F2;
  --cream-mid:  #F2EDE4;
  --cream-deep: #E8E0D4;
  --ink:        #1C1814;
  --ink-mid:    #4A4038;
  --ink-light:  #8A7D72;
  --rust:       #C85A2A;
  --rust-light: #E8744A;
  --rust-pale:  #F5DDD4;
  --forest:     #2D6A4F;
  --forest-pale:#D4EBE1;
  --gold:       #B8860B;
  --gold-pale:  #FDF3C8;
  --sapphire:   #1A5276;
  --sapphire-pale:#D4E6F1;
  --border:     rgba(28,24,20,.10);
  --border-mid: rgba(28,24,20,.16);
  --shadow-sm:  0 1px 3px rgba(28,24,20,.08), 0 1px 2px rgba(28,24,20,.05);
  --shadow-md:  0 4px 16px rgba(28,24,20,.10), 0 2px 6px rgba(28,24,20,.06);
  --shadow-lg:  0 12px 40px rgba(28,24,20,.12), 0 4px 12px rgba(28,24,20,.08);
  --radius:     12px;
  --radius-sm:  7px;
  --radius-lg:  20px;
  --sidebar-w:  240px;
  --font-head:  'Fraunces', Georgia, serif;
  --font-body:  'Figtree', system-ui, sans-serif;
  --font-mono:  'JetBrains Mono', monospace;
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html{font-size:15px;scroll-behavior:smooth}
body{
  font-family:var(--font-body);
  background:var(--cream);
  color:var(--ink);
  min-height:100vh;
  display:flex;
  line-height:1.55;
}

/* ── Scrollbar ── */
::-webkit-scrollbar{width:5px;height:5px}
::-webkit-scrollbar-track{background:transparent}
::-webkit-scrollbar-thumb{background:var(--cream-deep);border-radius:4px}

/* ══ SIDEBAR ══════════════════════════════════════ */
.sidebar{
  width:var(--sidebar-w);
  background:#1C1814;
  display:flex;
  flex-direction:column;
  position:fixed;
  inset:0 auto 0 0;
  z-index:200;
  overflow:hidden;
}
.sidebar::before{
  content:'';
  position:absolute;
  top:-60px;right:-60px;
  width:200px;height:200px;
  background:radial-gradient(circle,rgba(200,90,42,.25) 0%,transparent 70%);
  pointer-events:none;
}
.s-brand{
  padding:28px 22px 20px;
  border-bottom:1px solid rgba(255,255,255,.07);
}
.s-logo{
  display:flex;align-items:center;gap:10px;
  text-decoration:none;
}
.s-logo-mark{
  width:34px;height:34px;
  background:var(--rust);
  border-radius:8px;
  display:grid;place-items:center;
  font-size:17px;
  flex-shrink:0;
}
.s-logo-text{
  font-family:var(--font-head);
  font-size:18px;font-weight:700;
  color:#FAF7F2;
  letter-spacing:-.01em;
}
.s-logo-sub{
  font-family:var(--font-body);
  font-size:9px;font-weight:300;
  color:rgba(250,247,242,.4);
  letter-spacing:.14em;
  text-transform:uppercase;
  margin-top:1px;
}
.s-nav{
  flex:1;
  padding:18px 12px;
  overflow-y:auto;
}
.s-section{
  font-size:9px;font-weight:600;
  letter-spacing:.14em;text-transform:uppercase;
  color:rgba(250,247,242,.28);
  padding:12px 10px 6px;
}
.s-link{
  display:flex;align-items:center;gap:11px;
  padding:10px 12px;
  border-radius:var(--radius-sm);
  text-decoration:none;
  color:rgba(250,247,242,.55);
  font-size:13.5px;font-weight:500;
  margin-bottom:2px;
  transition:background .18s,color .18s;
  position:relative;
}
.s-link:hover{background:rgba(250,247,242,.07);color:rgba(250,247,242,.9)}
.s-link.active{
  background:rgba(200,90,42,.18);
  color:#FAF7F2;
}
.s-link.active::before{
  content:'';
  position:absolute;left:0;top:50%;transform:translateY(-50%);
  width:3px;height:55%;
  background:var(--rust);
  border-radius:0 3px 3px 0;
}
.s-icon{
  font-size:17px;line-height:1;
  width:20px;text-align:center;
  flex-shrink:0;
}
.s-foot{
  padding:14px;
  border-top:1px solid rgba(255,255,255,.07);
}
.s-user{
  display:flex;align-items:center;gap:10px;
  padding:10px;
  border-radius:var(--radius-sm);
  background:rgba(250,247,242,.05);
}
.s-avatar{
  width:34px;height:34px;border-radius:50%;
  background:var(--rust);
  display:grid;place-items:center;
  font-family:var(--font-head);
  font-size:12px;font-weight:700;
  color:#FAF7F2;flex-shrink:0;
}
.s-uname{font-size:12px;font-weight:600;color:#FAF7F2;line-height:1.2;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.s-urole{font-size:10px;color:rgba(250,247,242,.4);margin-top:1px}
.s-logout{
  background:none;border:none;cursor:pointer;
  color:rgba(250,247,242,.35);font-size:14px;padding:4px;
  border-radius:5px;transition:color .18s;
  flex-shrink:0;
}
.s-logout:hover{color:var(--rust)}

/* ══ MAIN ════════════════════════════════════════ */
.main{
  margin-left:var(--sidebar-w);
  flex:1;display:flex;flex-direction:column;
  min-height:100vh;
}
.topbar{
  background:var(--cream);
  border-bottom:1px solid var(--border);
  padding:14px 32px;
  display:flex;align-items:center;justify-content:space-between;
  position:sticky;top:0;z-index:100;
  backdrop-filter:blur(8px);
}
.topbar-left h1{
  font-family:var(--font-head);
  font-size:22px;font-weight:500;
  color:var(--ink);letter-spacing:-.02em;
}
.topbar-left .breadcrumb{
  font-size:11px;color:var(--ink-light);margin-bottom:2px;
  letter-spacing:.03em;
}
.topbar-right{display:flex;align-items:center;gap:10px}
.content{padding:28px 32px;flex:1}

/* ══ FLASH ═══════════════════════════════════════ */
.flash{
  display:flex;align-items:center;gap:10px;
  padding:13px 18px;border-radius:var(--radius-sm);
  margin-bottom:22px;font-size:13.5px;font-weight:500;
  animation:flashIn .3s ease;
}
@keyframes flashIn{from{opacity:0;transform:translateY(-6px)}to{opacity:1;transform:translateY(0)}}
.flash-ok {background:var(--forest-pale);color:var(--forest);border:1px solid rgba(45,106,79,.2)}
.flash-err{background:var(--rust-pale);color:#8B3210;border:1px solid rgba(200,90,42,.2)}
.flash-icon{font-size:16px}

/* ══ BUTTONS ═════════════════════════════════════ */
.btn{
  display:inline-flex;align-items:center;gap:7px;
  padding:9px 18px;border-radius:var(--radius-sm);
  font-family:var(--font-body);font-size:13.5px;font-weight:600;
  cursor:pointer;border:none;text-decoration:none;
  transition:all .18s;white-space:nowrap;line-height:1;
}
.btn-rust{background:var(--rust);color:#fff}
.btn-rust:hover{background:var(--rust-light);transform:translateY(-1px);box-shadow:0 4px 14px rgba(200,90,42,.35)}
.btn-ghost{background:transparent;color:var(--ink-mid);border:1.5px solid var(--border-mid)}
.btn-ghost:hover{background:var(--cream-mid);border-color:var(--cream-deep)}
.btn-forest{background:var(--forest);color:#fff}
.btn-forest:hover{background:#256045;transform:translateY(-1px)}
.btn-danger{background:#fff0ee;color:#8B3210;border:1.5px solid rgba(200,90,42,.2)}
.btn-danger:hover{background:var(--rust-pale);border-color:rgba(200,90,42,.4)}
.btn-sm{padding:7px 13px;font-size:12.5px}
.btn-xs{padding:5px 10px;font-size:11.5px}

/* ══ CARDS ═══════════════════════════════════════ */
.card{
  background:#fff;
  border:1px solid var(--border);
  border-radius:var(--radius);
  box-shadow:var(--shadow-sm);
}
.card-pad{padding:22px 24px}
.card-head{
  display:flex;align-items:center;justify-content:space-between;
  padding:18px 24px;
  border-bottom:1px solid var(--border);
}
.card-title{
  font-family:var(--font-head);
  font-size:16px;font-weight:500;
  color:var(--ink);letter-spacing:-.01em;
}
.card-subtitle{font-size:12px;color:var(--ink-light);margin-top:2px}

/* ══ STAT CARDS ══════════════════════════════════ */
.stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:24px}
.stat{
  background:#fff;border:1px solid var(--border);
  border-radius:var(--radius);padding:20px 22px;
  box-shadow:var(--shadow-sm);
  transition:transform .2s,box-shadow .2s;
}
.stat:hover{transform:translateY(-2px);box-shadow:var(--shadow-md)}
.stat-top{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:12px}
.stat-emoji{font-size:28px;line-height:1}
.stat-delta{
  font-size:11px;font-weight:600;padding:3px 8px;
  border-radius:20px;letter-spacing:.02em;
}
.delta-up{background:var(--forest-pale);color:var(--forest)}
.delta-neutral{background:var(--gold-pale);color:var(--gold)}
.stat-num{
  font-family:var(--font-head);
  font-size:34px;font-weight:700;
  color:var(--ink);letter-spacing:-.03em;line-height:1;
}
.stat-label{font-size:12px;color:var(--ink-light);margin-top:5px;font-weight:500}

/* ══ TABLE ═══════════════════════════════════════ */
.table-wrap{overflow-x:auto}
.tbl{width:100%;border-collapse:collapse}
.tbl th{
  font-size:10.5px;font-weight:700;
  letter-spacing:.1em;text-transform:uppercase;
  color:var(--ink-light);
  padding:11px 16px;
  border-bottom:1px solid var(--border);
  text-align:left;white-space:nowrap;
  background:var(--cream);
}
.tbl td{
  padding:13px 16px;
  border-bottom:1px solid var(--border);
  font-size:13.5px;vertical-align:middle;
}
.tbl tr:last-child td{border-bottom:none}
.tbl tbody tr{transition:background .12s}
.tbl tbody tr:hover td{background:var(--cream)}
.tbl-name{font-weight:600;color:var(--ink)}
.tbl-sub{font-size:11.5px;color:var(--ink-light);margin-top:2px}

/* ══ BADGES ══════════════════════════════════════ */
.badge{
  display:inline-flex;align-items:center;
  padding:3px 9px;border-radius:20px;
  font-size:10.5px;font-weight:700;
  letter-spacing:.04em;text-transform:uppercase;white-space:nowrap;
}
.badge-upcoming {background:var(--sapphire-pale);color:var(--sapphire)}
.badge-ongoing  {background:var(--gold-pale);color:var(--gold)}
.badge-completed{background:var(--forest-pale);color:var(--forest)}
.badge-cancelled{background:#fce4e4;color:#8B1A1A}
.badge-pending  {background:var(--gold-pale);color:#7D6608}
.badge-confirmed{background:var(--forest-pale);color:var(--forest)}
.badge-vip      {background:#F3E8FF;color:#5B21B6}
.badge-standard {background:var(--cream-mid);color:var(--ink-mid)}
.badge-student  {background:var(--sapphire-pale);color:var(--sapphire)}
.badge-default  {background:var(--cream-mid);color:var(--ink-mid)}

/* ══ FORMS ═══════════════════════════════════════ */
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:18px}
.fg{display:flex;flex-direction:column;gap:6px}
.fg.full{grid-column:1/-1}
.fg label{
  font-size:11px;font-weight:700;
  letter-spacing:.09em;text-transform:uppercase;
  color:var(--ink-mid);
}
.fg input,.fg select,.fg textarea{
  font-family:var(--font-body);font-size:14px;
  background:var(--cream);
  border:1.5px solid var(--border-mid);
  border-radius:var(--radius-sm);
  color:var(--ink);padding:10px 13px;width:100%;
  outline:none;transition:border-color .18s,box-shadow .18s,background .18s;
}
.fg input:focus,.fg select:focus,.fg textarea:focus{
  background:#fff;
  border-color:var(--rust);
  box-shadow:0 0 0 3px rgba(200,90,42,.10);
}
.fg textarea{resize:vertical;min-height:90px}
.fg select option{background:#fff}
.fg .hint{font-size:11px;color:var(--ink-light);margin-top:2px}

/* ══ EVENT CARDS ═════════════════════════════════ */
.ev-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:18px}
.ev-card{
  background:#fff;border:1px solid var(--border);
  border-radius:var(--radius);overflow:hidden;
  box-shadow:var(--shadow-sm);
  transition:transform .2s,box-shadow .2s;
}
.ev-card:hover{transform:translateY(-3px);box-shadow:var(--shadow-lg)}
.ev-cover{
  height:110px;display:flex;
  align-items:center;justify-content:center;
  font-size:44px;position:relative;overflow:hidden;
}
.ev-cover::after{
  content:'';position:absolute;inset:0;
  background:linear-gradient(160deg,rgba(255,255,255,.08) 0%,rgba(0,0,0,.18) 100%);
}
.ev-body{padding:16px 18px}
.ev-cat{font-size:9.5px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:var(--ink-light);margin-bottom:7px}
.ev-title{font-family:var(--font-head);font-size:16px;font-weight:500;line-height:1.3;margin-bottom:10px;color:var(--ink)}
.ev-meta{display:flex;flex-direction:column;gap:5px;margin-bottom:13px}
.ev-meta-row{display:flex;align-items:center;gap:7px;font-size:12px;color:var(--ink-light)}
.ev-meta-ico{font-size:13px;width:16px;text-align:center}
.ev-foot{
  display:flex;align-items:center;justify-content:space-between;
  padding:12px 18px;border-top:1px solid var(--border);
  background:var(--cream);
}
.ev-price{font-family:var(--font-mono);font-size:12px;font-weight:500;color:var(--ink-mid)}
.ev-actions{display:flex;gap:6px}

/* ══ PROGRESS BAR ════════════════════════════════ */
.prog-wrap{margin-bottom:4px}
.prog-row{display:flex;justify-content:space-between;font-size:11px;color:var(--ink-light);margin-bottom:5px}
.prog-track{height:5px;background:var(--cream-deep);border-radius:3px;overflow:hidden}
.prog-fill{height:100%;border-radius:3px;transition:width .6s ease}

/* ══ CHART BARS (CSS) ════════════════════════════ */
.chart-bars{display:flex;gap:8px;align-items:flex-end;height:110px;padding-bottom:4px}
.bar-col{flex:1;display:flex;flex-direction:column;align-items:center;gap:4px}
.bar-val{font-family:var(--font-mono);font-size:10px;color:var(--ink-light)}
.bar{width:100%;border-radius:4px 4px 0 0;min-height:3px;transition:height .5s ease}
.bar-lbl{font-size:9.5px;color:var(--ink-light);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%;text-align:center}

/* ══ MISC UTILITIES ══════════════════════════════ */
.two-col{display:grid;grid-template-columns:2fr 1fr;gap:20px;align-items:start}
.three-col{display:grid;grid-template-columns:repeat(3,1fr);gap:18px}
.flex-between{display:flex;align-items:center;justify-content:space-between}
.flex-gap{display:flex;align-items:center;gap:10px}
.mb-20{margin-bottom:20px}
.mb-24{margin-bottom:24px}
.text-muted{color:var(--ink-light)}
.text-sm{font-size:12.5px}
.text-xs{font-size:11px}
.font-mono{font-family:var(--font-mono)}
.divider{height:1px;background:var(--border);margin:20px 0}
.pill{
  display:inline-flex;align-items:center;gap:5px;
  padding:4px 10px;border-radius:20px;
  font-size:11px;font-weight:600;
  background:var(--cream-mid);color:var(--ink-mid);
}
.avatar-sm{
  width:32px;height:32px;border-radius:50%;
  display:grid;place-items:center;
  font-family:var(--font-head);font-size:11px;font-weight:700;
  color:#fff;flex-shrink:0;
}
.empty-state{
  text-align:center;padding:60px 20px;
}
.empty-state .es-icon{font-size:52px;margin-bottom:14px;opacity:.4}
.empty-state h3{font-family:var(--font-head);font-size:20px;font-weight:500;margin-bottom:8px;color:var(--ink)}
.empty-state p{font-size:13.5px;color:var(--ink-light);margin-bottom:20px}
.dot{width:8px;height:8px;border-radius:50%;display:inline-block}

@media(max-width:900px){
  .sidebar{transform:translateX(-100%)}
  .main{margin-left:0}
  .stats-row{grid-template-columns:1fr 1fr}
  .form-grid,.two-col,.three-col{grid-template-columns:1fr}
}
</style>
</head>
<body>

<!-- ═══ SIDEBAR ═══════════════════════════════════════ -->
<aside class="sidebar">
  <div class="s-brand">
    <a href="dashboard.php" class="s-logo">
      <div class="s-logo-mark">🗓</div>
      <div>
        <div class="s-logo-text">EventPro</div>
        <div class="s-logo-sub">Management System</div>
      </div>
    </a>
  </div>

  <nav class="s-nav">
    <div class="s-section">Navigation</div>
    <?php foreach ($nav as $n): ?>
    <a href="<?= h($n['href']) ?>" class="s-link <?= $pageId === $n['id'] ? 'active' : '' ?>">
      <span class="s-icon"><?= $n['icon'] ?></span>
      <?= h($n['label']) ?>
    </a>
    <?php endforeach; ?>
  </nav>

  <div class="s-foot">
    <div class="s-user">
      <div class="s-avatar"><?= initials($me['full_name']) ?></div>
      <div style="flex:1;min-width:0">
        <div class="s-uname"><?= h(explode(' ', $me['full_name'])[0]) ?></div>
        <div class="s-urole"><?= h(ucfirst($me['role'])) ?></div>
      </div>
      <form method="POST" action="logout.php">
        <?= csrfField() ?>
        <button class="s-logout" type="submit" title="Logout">↪</button>
      </form>
    </div>
  </div>
</aside>

<!-- ═══ MAIN ══════════════════════════════════════════ -->
<main class="main">
  <div class="topbar">
    <div class="topbar-left">
      <div class="breadcrumb">EventPro · <?= h($pageTitle) ?></div>
      <h1><?= h($pageTitle) ?></h1>
    </div>
    <div class="topbar-right">
      <span class="text-xs text-muted"><?= date('l, j F Y') ?></span>
      <a href="create.php" class="btn btn-rust btn-sm">⊕ New Event</a>
    </div>
  </div>

  <div class="content">
    <?php if ($flashOk): ?>
    <div class="flash flash-ok"><span class="flash-icon">✔</span><?= h($flashOk) ?></div>
    <?php endif; ?>
    <?php if ($flashErr): ?>
    <div class="flash flash-err"><span class="flash-icon">✕</span><?= h($flashErr) ?></div>
    <?php endif; ?>
