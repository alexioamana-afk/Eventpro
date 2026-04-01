<?php
$pageId = 'events'; $pageTitle = 'Events';
require_once 'includes/header.php';

$db = db();

/* ── Delete ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    csrfCheck();
    $db->prepare("DELETE FROM events WHERE id=?")->execute([(int)$_POST['delete_id']]);
    flash('ok', 'Event deleted successfully.');
    header('Location: events.php'); exit;
}

/* ── Filters ── */
$fStatus = $_GET['status'] ?? '';
$fCat    = $_GET['cat']    ?? '';
$fQ      = trim($_GET['q'] ?? '');
$fView   = $_GET['view']   ?? 'grid';

$where=[]; $params=[];
if ($fStatus) { $where[]="e.status=?";      $params[]=$fStatus; }
if ($fCat)    { $where[]="e.category=?";    $params[]=$fCat; }
if ($fQ)      { $where[]="e.title LIKE ?";  $params[]="%$fQ%"; }

$sql = "SELECT e.*,(SELECT COUNT(*) FROM attendees a WHERE a.event_id=e.id) AS att_cnt FROM events e";
if ($where) $sql .= " WHERE ".implode(" AND ",$where);
$sql .= " ORDER BY e.start_dt DESC";
$stmt = $db->prepare($sql); $stmt->execute($params);
$events = $stmt->fetchAll();

$cats = $db->query("SELECT DISTINCT category FROM events ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);

$emojiMap=['conference'=>'🏛️','workshop'=>'🔧','hackathon'=>'💻','seminar'=>'📚','festival'=>'🎭','forum'=>'🚀','bootcamp'=>'📊','masterclass'=>'🎨'];
function evEmoji(string $cat): string {
    global $emojiMap;
    return $emojiMap[strtolower($cat)] ?? '🎯';
}
?>

<!-- Filter bar -->
<div class="card card-pad mb-20" style="padding:14px 18px">
  <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <input type="hidden" name="view" value="<?= h($fView) ?>">
    <div style="flex:1;min-width:180px;position:relative">
      <span style="position:absolute;left:11px;top:50%;transform:translateY(-50%);font-size:14px;pointer-events:none">🔍</span>
      <input type="text" name="q" placeholder="Search events…" value="<?= h($fQ) ?>"
        style="width:100%;background:var(--cream);border:1.5px solid var(--border-mid);border-radius:7px;padding:9px 12px 9px 34px;font-family:var(--font-body);font-size:13.5px;color:var(--ink);outline:none">
    </div>
    <select name="status" style="padding:9px 12px;border:1.5px solid var(--border-mid);border-radius:7px;background:var(--cream);font-family:var(--font-body);font-size:13.5px;color:var(--ink);outline:none;min-width:140px">
      <option value="">All Statuses</option>
      <?php foreach (['upcoming','ongoing','completed','cancelled'] as $s): ?>
      <option value="<?= $s ?>" <?= $fStatus===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="cat" style="padding:9px 12px;border:1.5px solid var(--border-mid);border-radius:7px;background:var(--cream);font-family:var(--font-body);font-size:13.5px;color:var(--ink);outline:none;min-width:150px">
      <option value="">All Categories</option>
      <?php foreach ($cats as $c): ?>
      <option value="<?= h($c) ?>" <?= $fCat===$c?'selected':'' ?>><?= h($c) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-rust btn-sm">Filter</button>
    <?php if ($fStatus || $fCat || $fQ): ?>
    <a href="events.php" class="btn btn-ghost btn-sm">Clear</a>
    <?php endif; ?>
    <!-- View toggle -->
    <div style="display:flex;border:1.5px solid var(--border-mid);border-radius:7px;overflow:hidden;margin-left:auto">
      <a href="?<?= http_build_query(array_merge($_GET,['view'=>'grid'])) ?>"
        style="padding:7px 12px;font-size:13px;text-decoration:none;<?= $fView!=='list'?'background:var(--rust);color:#fff':'color:var(--ink-light)' ?>">⊞</a>
      <a href="?<?= http_build_query(array_merge($_GET,['view'=>'list'])) ?>"
        style="padding:7px 12px;font-size:13px;text-decoration:none;<?= $fView==='list'?'background:var(--rust);color:#fff':'color:var(--ink-light)' ?>">☰</a>
    </div>
  </form>
</div>

<div class="flex-between mb-20">
  <div>
    <span style="font-family:var(--font-head);font-size:18px;font-weight:500"><?= count($events) ?> Event<?= count($events)!==1?'s':'' ?></span>
    <?php if ($fQ||$fStatus||$fCat): ?><span class="text-muted text-sm" style="margin-left:8px">· filtered</span><?php endif; ?>
  </div>
  <a href="create.php" class="btn btn-rust">⊕ Create Event</a>
</div>

<?php if (!$events): ?>
<div class="card"><div class="empty-state">
  <div class="es-icon">🗓</div>
  <h3>No events found</h3>
  <p>Try adjusting your filters or create your first event.</p>
  <a href="create.php" class="btn btn-rust">⊕ Create Event</a>
</div></div>
<?php elseif ($fView === 'list'): ?>
<!-- LIST VIEW -->
<div class="card">
  <div class="table-wrap">
    <table class="tbl">
      <thead><tr><th>Event</th><th>Category</th><th>Status</th><th>Date</th><th>Venue</th><th>Capacity</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($events as $e): ?>
      <tr>
        <td>
          <div style="display:flex;align-items:center;gap:10px">
            <div style="width:36px;height:36px;border-radius:8px;background:<?= h($e['accent_color']) ?>;display:grid;place-items:center;font-size:18px;flex-shrink:0">
              <?= $e['cover_emoji'] ?: evEmoji($e['category']) ?>
            </div>
            <div>
              <div class="tbl-name"><?= h($e['title']) ?></div>
              <div class="tbl-sub font-mono"><?= moneyFmt((float)$e['ticket_price']) ?></div>
            </div>
          </div>
        </td>
        <td class="text-sm text-muted"><?= h($e['category']) ?></td>
        <td><?= statusBadge($e['status']) ?></td>
        <td class="text-xs text-muted"><?= fdate($e['start_dt'],'j M Y') ?></td>
        <td class="text-sm text-muted"><?= h($e['venue'] ?: '—') ?></td>
        <td class="font-mono text-sm"><?= $e['att_cnt'] ?><?= $e['capacity']>0?' / '.$e['capacity']:'' ?></td>
        <td>
          <div class="flex-gap">
            <a href="create.php?edit=<?= $e['id'] ?>" class="btn btn-ghost btn-xs">Edit</a>
            <form method="POST" style="display:inline">
              <?= csrfField() ?>
              <input type="hidden" name="delete_id" value="<?= $e['id'] ?>">
              <button type="submit" class="btn btn-danger btn-xs"
                data-confirm="Delete '<?= h($e['title']) ?>'? This will also remove all attendees.">Delete</button>
            </form>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php else: ?>
<!-- GRID VIEW -->
<div class="ev-grid">
<?php foreach ($events as $e):
  $pct = $e['capacity'] > 0 ? min(100, round($e['att_cnt']/$e['capacity']*100)) : null;
  $emoji = $e['cover_emoji'] ?: evEmoji($e['category']);
?>
<div class="ev-card">
  <div class="ev-cover" style="background:<?= h($e['accent_color']) ?>">
    <span style="position:relative;z-index:1"><?= $emoji ?></span>
  </div>
  <div class="ev-body">
    <div class="ev-cat"><?= h($e['category']) ?></div>
    <div class="ev-title"><?= h($e['title']) ?></div>
    <div class="ev-meta">
      <div class="ev-meta-row"><span class="ev-meta-ico">📅</span><?= fdate($e['start_dt'],'D j M Y, g:i A') ?></div>
      <div class="ev-meta-row"><span class="ev-meta-ico">📍</span><?= h(($e['venue'] ?: 'TBD').($e['city']?', '.$e['city']:'')) ?></div>
      <?php if ($e['capacity'] > 0): ?>
      <div style="margin-top:6px">
        <div style="display:flex;justify-content:space-between;font-size:11px;color:var(--ink-light);margin-bottom:4px">
          <span><?= $e['att_cnt'] ?> registered</span><span><?= $pct ?>%</span>
        </div>
        <div class="prog-track" style="height:4px">
          <div class="prog-fill" style="width:<?= $pct ?>%;background:<?= h($e['accent_color']) ?>"></div>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="ev-foot">
    <div>
      <?= statusBadge($e['status']) ?>
      <span class="font-mono text-xs" style="margin-left:6px;color:var(--ink-light)"><?= moneyFmt((float)$e['ticket_price']) ?></span>
    </div>
    <div class="ev-actions">
      <a href="create.php?edit=<?= $e['id'] ?>" class="btn btn-ghost btn-xs">✎ Edit</a>
      <form method="POST" style="display:inline">
        <?= csrfField() ?>
        <input type="hidden" name="delete_id" value="<?= $e['id'] ?>">
        <button type="submit" class="btn btn-danger btn-xs"
          data-confirm="Delete '<?= h($e['title']) ?>'?">✕</button>
      </form>
    </div>
  </div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
