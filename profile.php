<?php
$pageId = 'profile'; $pageTitle = 'Profile & Requirements';
require_once 'includes/header.php';

$db = db();

/* ── POST handlers ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $act = $_POST['_action'] ?? '';

    if ($act === 'profile') {
        $name  = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $dept  = trim($_POST['department'] ?? '');
        $bio   = trim($_POST['bio'] ?? '');
        $color = trim($_POST['theme_color'] ?? '#C85A2A');
        if (!$name) { flash('err','Name is required.'); }
        else {
            $db->prepare("UPDATE users SET full_name=?,phone=?,department=?,bio=?,theme_color=? WHERE id=?")
               ->execute([$name,$phone,$dept,$bio,$color,$_SESSION['uid']]);
            $_SESSION['name'] = $name;
            flash('ok','Profile updated successfully.');
        }
        header('Location: profile.php'); exit;
    }

    if ($act === 'password') {
        $cur  = $_POST['current'] ?? '';
        $new  = $_POST['new']     ?? '';
        $conf = $_POST['confirm'] ?? '';
        $row  = $db->prepare("SELECT password FROM users WHERE id=?");
        $row->execute([$_SESSION['uid']]);
        $hash = $row->fetchColumn();
        if (!password_verify($cur, $hash)) {
            flash('err','Current password is incorrect.');
        } elseif (strlen($new) < 6) {
            flash('err','New password must be at least 6 characters.');
        } elseif ($new !== $conf) {
            flash('err','New passwords do not match.');
        } else {
            $db->prepare("UPDATE users SET password=? WHERE id=?")
               ->execute([password_hash($new,PASSWORD_DEFAULT),$_SESSION['uid']]);
            flash('ok','Password changed successfully.');
        }
        header('Location: profile.php'); exit;
    }
}

$me = me();
$evCount  = (int)$db->query("SELECT COUNT(*) FROM events WHERE created_by=".$me['id'])->fetchColumn();
$attCount = (int)$db->query("SELECT COUNT(*) FROM attendees")->fetchColumn();
$since    = date('M Y', strtotime($me['created_at']));

$palette = ['#C85A2A','#2D6A4F','#1A5276','#B8860B','#6B3FA0','#7D6608','#117A65','#943126','#1F618D','#884EA0'];

/* Requirements checklist */
$reqs = [
    ['Login Screen / Feature',
     'Authentication with email & password, CSRF protection, session management, password hashing with bcrypt.',
     '🔐', 'index.php', '#1A5276'],
    ['Events Screen / Feature',
     'Browse all events in grid or list view. Filter by status, category, free-text search. Delete with confirmation.',
     '🗓', 'events.php', '#2D6A4F'],
    ['Create Event Screen / Feature',
     'Full creation form with live card preview, emoji picker, color palette, category, capacity, pricing, tags, and edit mode.',
     '⊕', 'create.php', '#C85A2A'],
    ['Attendees Screen / Feature',
     'Register attendees with ticket type, inline status update, check-in toggle, multi-filter search, and remove action.',
     '👥', 'attendees.php', '#6B3FA0'],
    ['Reports Screen / Feature',
     'KPI cards, category performance bars, event/attendee status breakdown, revenue summary, top events, monthly chart.',
     '📊', 'reports.php', '#B8860B'],
    ['Profile / Requirements Screen',
     'Edit profile info & avatar color, change password, view academic details, tech stack, and this requirements checklist.',
     '◉', 'profile.php', '#117A65'],
];
?>

<div class="two-col" style="align-items:start">
<!-- ── Left col ── -->
<div style="display:flex;flex-direction:column;gap:20px">

  <!-- Profile card -->
  <div class="card">
    <div style="padding:28px 24px 0;text-align:center;border-bottom:1px solid var(--border)">
      <div style="width:80px;height:80px;border-radius:50%;background:<?= h($me['theme_color']) ?>;
        display:grid;place-items:center;margin:0 auto 14px;
        font-family:var(--font-head);font-size:30px;font-weight:700;color:#fff;
        box-shadow:0 4px 20px rgba(0,0,0,.15)">
        <?= initials($me['full_name']) ?>
      </div>
      <h2 style="font-family:var(--font-head);font-size:22px;font-weight:500;letter-spacing:-.02em;margin-bottom:4px"><?= h($me['full_name']) ?></h2>
      <p style="color:var(--ink-light);font-size:13px;margin-bottom:6px"><?= h($me['email']) ?></p>
      <span class="badge badge-vip" style="margin-bottom:20px;display:inline-block"><?= h(ucfirst($me['role'])) ?></span>
      <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:0;border-top:1px solid var(--border);margin:0 -24px;padding:0 24px">
        <?php foreach ([
          [$evCount,'Events Created'],[$attCount,'Attendees'],[$since,'Member Since']
        ] as [$v,$l]): ?>
        <div style="padding:16px 8px;text-align:center;border-right:1px solid var(--border)">
          <div style="font-family:var(--font-head);font-size:<?= strlen((string)$v)>6?'14':'20' ?>px;font-weight:700;color:var(--ink);margin-bottom:3px"><?= h((string)$v) ?></div>
          <div style="font-size:10.5px;color:var(--ink-light)"><?= $l ?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div style="padding:22px 24px">
    <form method="POST">
      <?= csrfField() ?>
      <input type="hidden" name="_action" value="profile">
      <div class="form-grid">
        <div class="fg full">
          <label>Full Name</label>
          <input type="text" name="full_name" value="<?= h($me['full_name']) ?>" required>
        </div>
        <div class="fg">
          <label>Email (read-only)</label>
          <input type="email" value="<?= h($me['email']) ?>" disabled style="opacity:.55;cursor:not-allowed">
        </div>
        <div class="fg">
          <label>Phone Number</label>
          <input type="text" name="phone" value="<?= h($me['phone'] ?? '') ?>" placeholder="+237 6XX XXX XXX">
        </div>
        <div class="fg full">
          <label>Department</label>
          <input type="text" name="department" value="<?= h($me['department'] ?? '') ?>" placeholder="e.g. Computer Science">
        </div>
        <div class="fg full">
          <label>Bio</label>
          <textarea name="bio" placeholder="A short bio about yourself…"><?= h($me['bio'] ?? '') ?></textarea>
        </div>
        <div class="fg full">
          <label>Profile Color</label>
          <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
            <?php foreach ($palette as $col): ?>
            <div style="width:28px;height:28px;border-radius:50%;background:<?= $col ?>;cursor:pointer;
              outline:<?= $me['theme_color']===$col?'3px solid var(--ink)':'3px solid transparent' ?>;
              outline-offset:2px;transition:all .18s"
              onclick="selectTheme(this,'<?= $col ?>')"></div>
            <?php endforeach; ?>
          </div>
          <input type="hidden" name="theme_color" id="themeVal" value="<?= h($me['theme_color']) ?>">
        </div>
      </div>
      <div style="margin-top:18px">
        <button type="submit" class="btn btn-rust">✔ Save Profile</button>
      </div>
    </form>
    </div>
  </div>

  <!-- Change password -->
  <div class="card card-pad">
    <div class="card-title" style="margin-bottom:18px">🔒 Change Password</div>
    <form method="POST">
      <?= csrfField() ?>
      <input type="hidden" name="_action" value="password">
      <div class="fg" style="margin-bottom:14px">
        <label>Current Password</label>
        <input type="password" name="current" required placeholder="••••••••" autocomplete="current-password">
      </div>
      <div class="fg" style="margin-bottom:14px">
        <label>New Password</label>
        <input type="password" name="new" required placeholder="Minimum 6 characters" autocomplete="new-password">
      </div>
      <div class="fg" style="margin-bottom:18px">
        <label>Confirm New Password</label>
        <input type="password" name="confirm" required placeholder="Repeat new password" autocomplete="new-password">
      </div>
      <button type="submit" class="btn btn-ghost">Update Password</button>
    </form>
  </div>
</div>

<!-- ── Right col ── -->
<div style="display:flex;flex-direction:column;gap:20px">

  <!-- Student info -->
  <div class="card" style="background:linear-gradient(135deg,#FAF7F2 0%,#F2EDE4 100%);border-color:rgba(200,90,42,.15)">
    <div style="padding:20px 22px;border-bottom:1px solid rgba(200,90,42,.12)">
      <div style="display:flex;align-items:center;gap:12px;margin-bottom:2px">
        <div style="font-size:28px">🎓</div>
        <div>
          <div style="font-family:var(--font-head);font-size:17px;font-weight:500">Academic Information</div>
          <div class="text-xs text-muted">AIMS Cameroon · BA2B · 2025/2026</div>
        </div>
      </div>
    </div>
    <div style="padding:18px 22px;display:flex;flex-direction:column;gap:10px">
      <?php $info = [
        ['Student',     'TIOKOU NJOMOU YAKIN LARSON', '👤'],
        ['Institution', 'African Inst. of Computer Sciences Cameroon (Paul Biya Centre)', '🏛️'],
        ['Class',       'BA2B — Academic Year 2025/2026', '📚'],
        ['Supervisor',  'MR. TCHOUA', '👨‍🏫'],
        ['Project',     'Event Management System — PHP / SQLite / XAMPP', '💻'],
      ]; ?>
      <?php foreach ($info as [$lbl,$val,$ico]): ?>
      <div style="display:flex;align-items:flex-start;gap:11px;padding:11px 13px;background:rgba(255,255,255,.7);border-radius:8px">
        <span style="font-size:16px;width:20px;flex-shrink:0"><?= $ico ?></span>
        <div>
          <div style="font-size:9.5px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--ink-light);margin-bottom:2px"><?= $lbl ?></div>
          <div style="font-size:13px;font-weight:500;color:var(--ink)"><?= h($val) ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Requirements checklist -->
  <div class="card">
    <div class="card-head">
      <div>
        <div class="card-title">Requirements Checklist</div>
        <div class="card-subtitle">All 6 activities implemented ✔</div>
      </div>
      <div style="width:32px;height:32px;border-radius:50%;background:var(--forest-pale);
        display:grid;place-items:center;font-weight:800;font-size:13px;color:var(--forest)">6/6</div>
    </div>
    <div style="padding:8px 0">
      <?php foreach ($reqs as $i=>[$title,$desc,$ico,$href,$col]): ?>
      <div style="display:flex;align-items:flex-start;gap:13px;padding:14px 22px;
        border-bottom:<?= $i<count($reqs)-1?'1px solid var(--border)':'none' ?>">
        <div style="width:38px;height:38px;border-radius:9px;background:<?= $col ?>18;
          display:grid;place-items:center;font-size:18px;flex-shrink:0"><?= $ico ?></div>
        <div style="flex:1;min-width:0">
          <div style="display:flex;align-items:center;gap:8px;margin-bottom:3px">
            <span style="font-size:13.5px;font-weight:700;color:var(--ink)"><?= h($title) ?></span>
            <span style="font-size:14px;color:var(--forest)">✔</span>
          </div>
          <div style="font-size:12px;color:var(--ink-light);line-height:1.5"><?= h($desc) ?></div>
          <a href="<?= h($href) ?>" style="font-size:11px;color:<?= $col ?>;font-weight:700;text-decoration:none;margin-top:4px;display:inline-block;letter-spacing:.02em">View screen →</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Tech stack -->
  <div class="card card-pad">
    <div class="card-title" style="margin-bottom:14px">🛠 Technology Stack</div>
    <?php $stack=[
      ['PHP 8+',           'Backend logic, routing, sessions, CSRF protection', '#C85A2A'],
      ['SQLite via PDO',   'Embedded relational database — no MySQL needed',   '#1A5276'],
      ['XAMPP (Apache)',   'Local development server environment',             '#2D6A4F'],
      ['HTML5 / CSS3',     'Semantic markup, CSS variables, responsive grid',  '#B8860B'],
      ['Vanilla JS',       'Live form preview, interactive UI, check-in toggle','#6B3FA0'],
      ['Fraunces + Figtree','Editorial typography pair via Google Fonts',       '#943126'],
      ['JetBrains Mono',   'Monospace font for data and code display',         '#117A65'],
    ]; ?>
    <div style="display:flex;flex-direction:column;gap:7px">
    <?php foreach ($stack as [$name,$desc,$col]): ?>
    <div style="display:flex;align-items:center;gap:10px;padding:9px 12px;background:var(--cream);border-radius:7px">
      <div style="width:7px;height:7px;border-radius:50%;background:<?= $col ?>;flex-shrink:0"></div>
      <div style="font-size:12.5px;font-weight:700;min-width:130px;color:var(--ink)"><?= h($name) ?></div>
      <div style="font-size:11.5px;color:var(--ink-light)"><?= h($desc) ?></div>
    </div>
    <?php endforeach; ?>
    </div>
  </div>
</div>
</div>

<script>
function selectTheme(el, color) {
  document.querySelectorAll('[onclick*=selectTheme]').forEach(e=>e.style.outlineColor='transparent');
  el.style.outlineColor='var(--ink)';
  document.getElementById('themeVal').value = color;
}
</script>

<?php require_once 'includes/footer.php'; ?>
