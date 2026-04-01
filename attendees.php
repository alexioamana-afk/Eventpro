<?php
$pageId = 'attendees'; $pageTitle = 'Attendees';
require_once 'includes/header.php';

$db = db();

/* ── POST actions ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $act = $_POST['_action'] ?? '';

    if ($act === 'add') {
        $ev  = (int)($_POST['event_id'] ?? 0);
        $nm  = trim($_POST['full_name'] ?? '');
        $em  = trim($_POST['email'] ?? '');
        $ph  = trim($_POST['phone'] ?? '');
        $org = trim($_POST['organization'] ?? '');
        $tk  = $_POST['ticket_type'] ?? 'standard';
        $st  = $_POST['status'] ?? 'pending';
        if ($nm && $em && $ev) {
            $db->prepare("INSERT INTO attendees (event_id,full_name,email,phone,organization,ticket_type,status) VALUES (?,?,?,?,?,?,?)")
               ->execute([$ev,$nm,$em,$ph,$org,$tk,$st]);
            flash('ok','Attendee registered successfully.');
        } else flash('err','Name, email and event are required.');
        header('Location: attendees.php'); exit;
    }

    if ($act === 'update') {
        $id = (int)$_POST['att_id'];
        $st = $_POST['status'] ?? 'pending';
        $ci = isset($_POST['checked_in']) ? 1 : 0;
        $db->prepare("UPDATE attendees SET status=?,checked_in=? WHERE id=?")->execute([$st,$ci,$id]);
        flash('ok','Attendee updated.');
        header('Location: attendees.php'); exit;
    }

    if ($act === 'delete') {
        $db->prepare("DELETE FROM attendees WHERE id=?")->execute([(int)$_POST['att_id']]);
        flash('ok','Attendee removed.');
        header('Location: attendees.php'); exit;
    }
}

/* ── Filters ── */
$fEv  = (int)($_GET['event_id'] ?? 0);
$fSt  = $_GET['status'] ?? '';
$fTk  = $_GET['ticket'] ?? '';
$fQ   = trim($_GET['q'] ?? '');

$where=[]; $params=[];
if ($fEv)  { $where[]="a.event_id=?"; $params[]=$fEv; }
if ($fSt)  { $where[]="a.status=?";   $params[]=$fSt; }
if ($fTk)  { $where[]="a.ticket_type=?"; $params[]=$fTk; }
if ($fQ)   { $where[]="(a.full_name LIKE ? OR a.email LIKE ? OR a.organization LIKE ?)";
             $params[]="%$fQ%"; $params[]="%$fQ%"; $params[]="%$fQ%"; }

$sql = "SELECT a.*,e.title AS ev_title,e.accent_color FROM attendees a JOIN events e ON a.event_id=e.id";
if ($where) $sql .= " WHERE ".implode(" AND ",$where);
$sql .= " ORDER BY a.registered_at DESC";
$stmt = $db->prepare($sql); $stmt->execute($params);
$atts = $stmt->fetchAll();

$events = $db->query("SELECT id,title FROM events ORDER BY start_dt DESC")->fetchAll();

/* Stats */
$total = (int)$db->query("SELECT COUNT(*) FROM attendees")->fetchColumn();
$conf  = (int)$db->query("SELECT COUNT(*) FROM attendees WHERE status='confirmed'")->fetchColumn();
$pend  = (int)$db->query("SELECT COUNT(*) FROM attendees WHERE status='pending'")->fetchColumn();
$ci    = (int)$db->query("SELECT COUNT(*) FROM attendees WHERE checked_in=1")->fetchColumn();
?>

<!-- Mini stats -->
<div class="stats-row" style="grid-template-columns:repeat(4,1fr);margin-bottom:22px">
  <?php foreach ([
    ['Total','👥',$total,'var(--sapphire)'],
    ['Confirmed','✅',$conf,'var(--forest)'],
    ['Pending','⏳',$pend,'var(--gold)'],
    ['Checked-in','🎫',$ci,'var(--rust)'],
  ] as [$l,$ico,$n,$col]): ?>
  <div class="stat" style="padding:16px 18px">
    <div class="stat-top">
      <div style="font-size:22px"><?= $ico ?></div>
      <div class="stat-delta delta-neutral" style="font-size:10px"><?= $l ?></div>
    </div>
    <div class="stat-num" style="font-size:26px;color:<?= $col ?>"><?= $n ?></div>
  </div>
  <?php endforeach; ?>
</div>

<div class="two-col" style="align-items:start">
<!-- ── List ── -->
<div>
  <!-- Filter bar -->
  <div class="card card-pad mb-20" style="padding:14px 18px">
    <form method="GET" style="display:flex;gap:9px;flex-wrap:wrap;align-items:center">
      <input type="text" name="q" placeholder="Search name, email, org…" value="<?= h($fQ) ?>"
        style="flex:1;min-width:160px;padding:9px 12px;background:var(--cream);border:1.5px solid var(--border-mid);border-radius:7px;font-family:var(--font-body);font-size:13.5px;color:var(--ink);outline:none">
      <select name="event_id" style="padding:9px 12px;border:1.5px solid var(--border-mid);border-radius:7px;background:var(--cream);font-family:var(--font-body);font-size:13px;color:var(--ink);outline:none;min-width:160px">
        <option value="">All Events</option>
        <?php foreach ($events as $ev): ?>
        <option value="<?= $ev['id'] ?>" <?= $fEv==$ev['id']?'selected':'' ?>><?= h($ev['title']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="status" style="padding:9px 12px;border:1.5px solid var(--border-mid);border-radius:7px;background:var(--cream);font-family:var(--font-body);font-size:13px;color:var(--ink);outline:none">
        <option value="">All Statuses</option>
        <?php foreach (['pending','confirmed','cancelled'] as $s): ?>
        <option value="<?= $s ?>" <?= $fSt===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="ticket" style="padding:9px 12px;border:1.5px solid var(--border-mid);border-radius:7px;background:var(--cream);font-family:var(--font-body);font-size:13px;color:var(--ink);outline:none">
        <option value="">All Tickets</option>
        <?php foreach (['standard','vip','student'] as $t): ?>
        <option value="<?= $t ?>" <?= $fTk===$t?'selected':'' ?>><?= ucfirst($t) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-rust btn-sm">Filter</button>
      <?php if ($fEv||$fSt||$fTk||$fQ): ?>
      <a href="attendees.php" class="btn btn-ghost btn-sm">Clear</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="card">
    <div class="card-head">
      <div>
        <div class="card-title"><?= count($atts) ?> Attendee<?= count($atts)!==1?'s':'' ?></div>
        <?php if ($fQ||$fEv||$fSt||$fTk): ?>
        <div class="card-subtitle">Showing filtered results</div>
        <?php endif; ?>
      </div>
    </div>
    <?php if ($atts): ?>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr>
          <th>Attendee</th><th>Event</th><th>Ticket</th>
          <th>Status</th><th>Check-in</th><th>Registered</th><th></th>
        </tr></thead>
        <tbody>
        <?php foreach ($atts as $a): ?>
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:10px">
              <div class="avatar-sm" style="background:<?= h($a['accent_color']) ?>"><?= initials($a['full_name']) ?></div>
              <div>
                <div class="tbl-name"><?= h($a['full_name']) ?></div>
                <div class="tbl-sub"><?= h($a['email']) ?></div>
                <?php if ($a['organization']): ?>
                <div class="tbl-sub"><?= h($a['organization']) ?></div>
                <?php endif; ?>
              </div>
            </div>
          </td>
          <td class="text-sm" style="max-width:130px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--ink-mid)"><?= h($a['ev_title']) ?></td>
          <td><?= statusBadge($a['ticket_type']) ?></td>
          <td>
            <form method="POST" id="sf<?= $a['id'] ?>">
              <?= csrfField() ?>
              <input type="hidden" name="_action" value="update">
              <input type="hidden" name="att_id" value="<?= $a['id'] ?>">
              <input type="hidden" name="checked_in" value="<?= $a['checked_in'] ?>" id="ci<?= $a['id'] ?>">
              <select name="status" onchange="this.form.submit()"
                style="padding:4px 8px;border:1.5px solid var(--border-mid);border-radius:6px;font-family:var(--font-body);font-size:12px;background:var(--cream);color:var(--ink);outline:none;cursor:pointer">
                <?php foreach (['pending','confirmed','cancelled'] as $s): ?>
                <option value="<?= $s ?>" <?= $a['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
              </select>
            </form>
          </td>
          <td>
            <label style="cursor:pointer;display:flex;align-items:center;gap:5px">
              <input type="checkbox" <?= $a['checked_in']?'checked':'' ?>
                onchange="toggleCI(<?= $a['id'] ?>,this.checked)"
                style="width:15px;height:15px;accent-color:var(--forest);cursor:pointer">
              <span class="text-xs" style="color:<?= $a['checked_in']?'var(--forest)':'var(--ink-light)' ?>"><?= $a['checked_in']?'Yes':'No' ?></span>
            </label>
          </td>
          <td class="text-xs text-muted"><?= fdate($a['registered_at'],'j M Y') ?></td>
          <td>
            <form method="POST" style="display:inline">
              <?= csrfField() ?>
              <input type="hidden" name="_action" value="delete">
              <input type="hidden" name="att_id" value="<?= $a['id'] ?>">
              <button type="submit" class="btn btn-danger btn-xs"
                data-confirm="Remove <?= h($a['full_name']) ?> from this event?">✕</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
    <div class="empty-state">
      <div class="es-icon">👥</div>
      <h3>No attendees found</h3>
      <p>Adjust your filters or register a new attendee.</p>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- ── Register form ── -->
<div class="card" style="position:sticky;top:80px">
  <div class="card-head">
    <div class="card-title">Register Attendee</div>
  </div>
  <div style="padding:20px 22px">
  <form method="POST">
    <?= csrfField() ?>
    <input type="hidden" name="_action" value="add">
    <div class="fg" style="margin-bottom:14px">
      <label>Full Name *</label>
      <input type="text" name="full_name" placeholder="Amina Oumarou" required>
    </div>
    <div class="fg" style="margin-bottom:14px">
      <label>Email Address *</label>
      <input type="email" name="email" placeholder="amina@example.cm" required>
    </div>
    <div class="fg" style="margin-bottom:14px">
      <label>Phone Number</label>
      <input type="text" name="phone" placeholder="+237 6XX XXX XXX">
    </div>
    <div class="fg" style="margin-bottom:14px">
      <label>Organization</label>
      <input type="text" name="organization" placeholder="AIMS Cameroon">
    </div>
    <div class="fg" style="margin-bottom:14px">
      <label>Event *</label>
      <select name="event_id" required>
        <option value="">— Select an event —</option>
        <?php foreach ($events as $ev): ?>
        <option value="<?= $ev['id'] ?>"><?= h($ev['title']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:18px">
      <div class="fg">
        <label>Ticket Type</label>
        <select name="ticket_type">
          <option value="standard">Standard</option>
          <option value="vip">VIP</option>
          <option value="student">Student</option>
        </select>
      </div>
      <div class="fg">
        <label>Status</label>
        <select name="status">
          <option value="pending">Pending</option>
          <option value="confirmed">Confirmed</option>
        </select>
      </div>
    </div>
    <button type="submit" class="btn btn-rust" style="width:100%">+ Register Attendee</button>
  </form>
  </div>
</div>
</div>

<script>
function toggleCI(id, checked) {
  const frm = document.getElementById('sf' + id);
  const ciInput = document.getElementById('ci' + id);
  ciInput.value = checked ? 1 : 0;
  const select = frm.querySelector('[name=status]');
  if (checked && select.value === 'pending') select.value = 'confirmed';
  frm.submit();
}
</script>

<?php require_once 'includes/footer.php'; ?>
