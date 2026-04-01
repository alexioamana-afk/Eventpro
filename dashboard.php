<?php
$pageId = 'dashboard'; $pageTitle = 'Dashboard';
require_once 'includes/header.php';

$db = db();
$totEv  = (int)$db->query("SELECT COUNT(*) FROM events")->fetchColumn();
$totAtt = (int)$db->query("SELECT COUNT(*) FROM attendees")->fetchColumn();
$upcoming = (int)$db->query("SELECT COUNT(*) FROM events WHERE status='upcoming'")->fetchColumn();
$confirmed= (int)$db->query("SELECT COUNT(*) FROM attendees WHERE status='confirmed'")->fetchColumn();
$checkedIn= (int)$db->query("SELECT COUNT(*) FROM attendees WHERE checked_in=1")->fetchColumn();
$revenue  = (float)$db->query("SELECT COALESCE(SUM(e.ticket_price*(SELECT COUNT(*) FROM attendees a WHERE a.event_id=e.id AND a.status='confirmed')),0) FROM events e")->fetchColumn();

$recentEv  = $db->query("SELECT e.*,(SELECT COUNT(*) FROM attendees a WHERE a.event_id=e.id) AS att_cnt FROM events e ORDER BY created_at DESC LIMIT 5")->fetchAll();
$recentAtt = $db->query("SELECT a.*,e.title AS ev_title,e.accent_color FROM attendees a JOIN events e ON a.event_id=e.id ORDER BY a.registered_at DESC LIMIT 6")->fetchAll();
$catStats  = $db->query("SELECT category, COUNT(*) AS cnt FROM events GROUP BY category ORDER BY cnt DESC")->fetchAll();
$maxCat    = max(array_column($catStats,'cnt') ?: [1]);
$monthData = $db->query("SELECT strftime('%b',start_dt) AS mo, COUNT(*) AS cnt FROM events GROUP BY strftime('%Y-%m',start_dt) ORDER BY start_dt LIMIT 6")->fetchAll();
$maxMonth  = max(array_column($monthData,'cnt') ?: [1]);
?>

<!-- KPI Stats -->
<div class="stats-row mb-24">
  <div class="stat">
    <div class="stat-top">
      <div class="stat-emoji">🗓</div>
      <div class="stat-delta delta-up">↑ Active</div>
    </div>
    <div class="stat-num"><?= $totEv ?></div>
    <div class="stat-label">Total Events</div>
  </div>
  <div class="stat">
    <div class="stat-top">
      <div class="stat-emoji">👥</div>
      <div class="stat-delta delta-up">Registered</div>
    </div>
    <div class="stat-num"><?= $totAtt ?></div>
    <div class="stat-label">Total Attendees</div>
  </div>
  <div class="stat">
    <div class="stat-top">
      <div class="stat-emoji">✅</div>
      <div class="stat-delta delta-neutral">Confirmed</div>
    </div>
    <div class="stat-num"><?= $confirmed ?></div>
    <div class="stat-label">Confirmations</div>
  </div>
  <div class="stat">
    <div class="stat-top">
      <div class="stat-emoji">💰</div>
      <div class="stat-delta delta-up">Revenue</div>
    </div>
    <div class="stat-num" style="font-size:22px"><?= number_format($revenue/1000,0) ?>K</div>
    <div class="stat-label">XAF Collected</div>
  </div>
</div>

<div class="two-col mb-24">
  <!-- Recent Events -->
  <div class="card">
    <div class="card-head">
      <div>
        <div class="card-title">Recent Events</div>
        <div class="card-subtitle"><?= $totEv ?> events total</div>
      </div>
      <a href="events.php" class="btn btn-ghost btn-sm">View all →</a>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr>
          <th>Event</th><th>Status</th><th>Attendees</th><th>Date</th>
        </tr></thead>
        <tbody>
        <?php foreach ($recentEv as $e): ?>
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:9px">
              <div style="width:6px;height:32px;border-radius:3px;background:<?= h($e['accent_color']) ?>;flex-shrink:0"></div>
              <div>
                <div class="tbl-name"><?= h($e['title']) ?></div>
                <div class="tbl-sub"><?= h($e['category']) ?> · <?= h($e['city'] ?: 'TBD') ?></div>
              </div>
            </div>
          </td>
          <td><?= statusBadge($e['status']) ?></td>
          <td>
            <span class="font-mono text-sm"><?= $e['att_cnt'] ?><?= $e['capacity'] > 0 ? '/'.$e['capacity'] : '' ?></span>
          </td>
          <td class="text-xs text-muted"><?= fdate($e['start_dt'],'j M Y') ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$recentEv): ?>
        <tr><td colspan="4"><div class="empty-state" style="padding:30px"><p>No events yet.</p></div></td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Category chart + quick stats -->
  <div style="display:flex;flex-direction:column;gap:16px">
    <div class="card card-pad">
      <div class="card-title" style="margin-bottom:16px">Events by Category</div>
      <?php
      $catColors=['#C85A2A','#2D6A4F','#1A5276','#B8860B','#6B3FA0','#7D6608'];
      foreach ($catStats as $i=>$cs):
        $pct = round($cs['cnt']/$maxCat*100);
      ?>
      <div class="prog-wrap" style="margin-bottom:13px">
        <div class="prog-row">
          <span style="display:flex;align-items:center;gap:7px">
            <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:<?= $catColors[$i%count($catColors)] ?>"></span>
            <span style="font-size:12.5px;font-weight:500"><?= h($cs['category']) ?></span>
          </span>
          <span class="font-mono"><?= $cs['cnt'] ?></span>
        </div>
        <div class="prog-track">
          <div class="prog-fill" style="width:<?= $pct ?>%;background:<?= $catColors[$i%count($catColors)] ?>"></div>
        </div>
      </div>
      <?php endforeach; ?>
      <?php if (!$catStats): ?><p class="text-muted text-sm">No data yet.</p><?php endif; ?>
    </div>

    <div class="card card-pad">
      <div class="card-title" style="margin-bottom:14px">Quick Metrics</div>
      <div style="display:flex;flex-direction:column;gap:10px">
        <?php $metrics = [
          ['Upcoming Events', $upcoming, 'var(--sapphire)'],
          ['Check-ins Today', $checkedIn, 'var(--forest)'],
          ['Confirmation Rate', $totAtt > 0 ? round($confirmed/$totAtt*100).'%' : '—', 'var(--rust)'],
          ['Avg. per Event', $totEv > 0 ? round($totAtt/$totEv) : 0, 'var(--gold)'],
        ]; ?>
        <?php foreach ($metrics as [$lbl,$val,$col]): ?>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:9px 12px;background:var(--cream);border-radius:6px">
          <span class="text-sm" style="color:var(--ink-mid)"><?= h($lbl) ?></span>
          <span style="font-family:var(--font-mono);font-weight:500;color:<?= $col ?>"><?= h((string)$val) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<!-- Recent Registrations -->
<div class="card mb-24">
  <div class="card-head">
    <div>
      <div class="card-title">Recent Registrations</div>
      <div class="card-subtitle">Latest attendee sign-ups across all events</div>
    </div>
    <a href="attendees.php" class="btn btn-ghost btn-sm">Manage →</a>
  </div>
  <div class="table-wrap">
    <table class="tbl">
      <thead><tr>
        <th>Attendee</th><th>Event</th><th>Ticket</th><th>Status</th><th>Date</th>
      </tr></thead>
      <tbody>
      <?php foreach ($recentAtt as $a): ?>
      <tr>
        <td>
          <div style="display:flex;align-items:center;gap:10px">
            <div class="avatar-sm" style="background:<?= h($a['accent_color']) ?>"><?= initials($a['full_name']) ?></div>
            <div>
              <div class="tbl-name"><?= h($a['full_name']) ?></div>
              <div class="tbl-sub"><?= h($a['email']) ?></div>
            </div>
          </div>
        </td>
        <td class="text-sm text-muted"><?= h($a['ev_title']) ?></td>
        <td><?= statusBadge($a['ticket_type']) ?></td>
        <td><?= statusBadge($a['status']) ?></td>
        <td class="text-xs text-muted"><?= fdate($a['registered_at'],'j M Y') ?></td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$recentAtt): ?>
      <tr><td colspan="5"><div class="empty-state" style="padding:30px"><p>No registrations yet.</p></div></td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($monthData): ?>
<!-- Monthly bar chart -->
<div class="card card-pad">
  <div class="flex-between mb-20">
    <div class="card-title">Monthly Event Activity</div>
    <span class="text-xs text-muted">Last <?= count($monthData) ?> months</span>
  </div>
  <div class="chart-bars" style="height:120px">
    <?php foreach ($monthData as $i=>$m): ?>
    <div class="bar-col">
      <div class="bar-val"><?= $m['cnt'] ?></div>
      <div class="bar" style="height:<?= round($m['cnt']/$maxMonth*90) ?>px;background:<?= $i===count($monthData)-1?'var(--rust)':'var(--cream-deep)' ?>"></div>
      <div class="bar-lbl"><?= h($m['mo']) ?></div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
