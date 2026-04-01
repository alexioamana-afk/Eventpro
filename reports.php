<?php
$pageId = 'reports'; $pageTitle = 'Reports & Analytics';
require_once 'includes/header.php';

$db = db();

/* ── Aggregates ── */
$totEv   = (int)$db->query("SELECT COUNT(*) FROM events")->fetchColumn();
$totAtt  = (int)$db->query("SELECT COUNT(*) FROM attendees")->fetchColumn();
$conf    = (int)$db->query("SELECT COUNT(*) FROM attendees WHERE status='confirmed'")->fetchColumn();
$pend    = (int)$db->query("SELECT COUNT(*) FROM attendees WHERE status='pending'")->fetchColumn();
$canc    = (int)$db->query("SELECT COUNT(*) FROM attendees WHERE status='cancelled'")->fetchColumn();
$ci      = (int)$db->query("SELECT COUNT(*) FROM attendees WHERE checked_in=1")->fetchColumn();
$free    = (int)$db->query("SELECT COUNT(*) FROM events WHERE ticket_price=0")->fetchColumn();
$paid    = $totEv - $free;
$rev     = (float)$db->query("SELECT COALESCE(SUM(e.ticket_price*(SELECT COUNT(*) FROM attendees a WHERE a.event_id=e.id AND a.status='confirmed')),0) FROM events e")->fetchColumn();
$avgCap  = (float)$db->query("SELECT COALESCE(AVG(NULLIF(capacity,0)),0) FROM events")->fetchColumn();

$confirmRate = $totAtt > 0 ? round($conf/$totAtt*100) : 0;
$ciRate      = $conf > 0   ? round($ci/$conf*100)     : 0;

/* ── Category stats ── */
$catStats = $db->query("
    SELECT category,
           COUNT(*) AS ev_cnt,
           SUM((SELECT COUNT(*) FROM attendees a WHERE a.event_id=e.id)) AS att_cnt,
           SUM((SELECT COUNT(*) FROM attendees a WHERE a.event_id=e.id AND a.status='confirmed')) AS conf_cnt
    FROM events e GROUP BY category ORDER BY att_cnt DESC")->fetchAll();
$maxAtt = max(array_column($catStats,'att_cnt') ?: [1]);

/* ── Top 6 events by attendance ── */
$topEv = $db->query("
    SELECT e.title, e.category, e.status, e.accent_color, e.capacity, e.cover_emoji,
           (SELECT COUNT(*) FROM attendees a WHERE a.event_id=e.id) AS tot,
           (SELECT COUNT(*) FROM attendees a WHERE a.event_id=e.id AND a.status='confirmed') AS conf
    FROM events e ORDER BY tot DESC LIMIT 6")->fetchAll();

/* ── Status dist ── */
$evStatDist = $db->query("SELECT status, COUNT(*) AS cnt FROM events GROUP BY status")->fetchAll();
$attStatDist = [
    ['status'=>'confirmed','cnt'=>$conf,'color'=>'#2D6A4F'],
    ['status'=>'pending',  'cnt'=>$pend,'color'=>'#B8860B'],
    ['status'=>'cancelled','cnt'=>$canc,'color'=>'#C85A2A'],
];

/* ── Ticket type distribution ── */
$tkDist = $db->query("SELECT ticket_type, COUNT(*) AS cnt FROM attendees GROUP BY ticket_type ORDER BY cnt DESC")->fetchAll();

/* ── Monthly activity (all events) ── */
$monthly = $db->query("
    SELECT strftime('%Y-%m',start_dt) AS ym,
           strftime('%b %Y',start_dt) AS label,
           COUNT(*) AS cnt
    FROM events GROUP BY ym ORDER BY ym LIMIT 8")->fetchAll();
$maxMo = max(array_column($monthly,'cnt') ?: [1]);

$catColors = ['#C85A2A','#2D6A4F','#1A5276','#B8860B','#6B3FA0','#7D6608','#117A65','#943126'];
?>

<!-- KPI Row -->
<div class="stats-row mb-24">
  <div class="stat">
    <div class="stat-top"><div style="font-size:24px">🗓</div><div class="stat-delta delta-up">Total</div></div>
    <div class="stat-num"><?= $totEv ?></div>
    <div class="stat-label">Events Created</div>
  </div>
  <div class="stat">
    <div class="stat-top"><div style="font-size:24px">👥</div><div class="stat-delta delta-up">Registered</div></div>
    <div class="stat-num"><?= $totAtt ?></div>
    <div class="stat-label">Total Attendees</div>
  </div>
  <div class="stat">
    <div class="stat-top"><div style="font-size:24px">✅</div><div class="stat-delta delta-neutral"><?= $confirmRate ?>%</div></div>
    <div class="stat-num"><?= $conf ?></div>
    <div class="stat-label">Confirmed</div>
  </div>
  <div class="stat">
    <div class="stat-top"><div style="font-size:24px">💰</div><div class="stat-delta delta-up">Earned</div></div>
    <div class="stat-num" style="font-size:20px"><?= number_format($rev) ?></div>
    <div class="stat-label">XAF Revenue</div>
  </div>
</div>

<div class="two-col mb-24">
  <!-- Category breakdown -->
  <div class="card">
    <div class="card-head">
      <div class="card-title">Performance by Category</div>
      <span class="text-xs text-muted"><?= count($catStats) ?> categories</span>
    </div>
    <div style="padding:16px 22px">
      <?php foreach ($catStats as $i => $cs):
        $pct = $maxAtt > 0 ? round($cs['att_cnt']/$maxAtt*100) : 0;
        $col = $catColors[$i % count($catColors)];
      ?>
      <div style="margin-bottom:18px">
        <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:6px">
          <div style="display:flex;align-items:center;gap:8px">
            <div class="dot" style="background:<?= $col ?>"></div>
            <span style="font-size:13.5px;font-weight:600"><?= h($cs['category']) ?></span>
            <span class="text-xs text-muted"><?= $cs['ev_cnt'] ?> event<?= $cs['ev_cnt']>1?'s':'' ?></span>
          </div>
          <div style="font-family:var(--font-mono);font-size:12px;color:var(--ink-mid)">
            <?= $cs['att_cnt'] ?> att · <?= $cs['conf_cnt'] ?> conf
          </div>
        </div>
        <div class="prog-track" style="height:7px">
          <div class="prog-fill" style="width:<?= $pct ?>%;background:<?= $col ?>"></div>
        </div>
      </div>
      <?php endforeach; ?>
      <?php if (!$catStats): ?><p class="text-muted text-sm">No events yet.</p><?php endif; ?>
    </div>
  </div>

  <!-- Attendee & Event stats -->
  <div style="display:flex;flex-direction:column;gap:16px">
    <!-- Attendee status donut-style -->
    <div class="card card-pad">
      <div class="card-title" style="margin-bottom:16px">Attendee Status</div>
      <?php foreach ($attStatDist as $as):
        $pct = $totAtt > 0 ? round($as['cnt']/$totAtt*100) : 0;
      ?>
      <div style="margin-bottom:13px">
        <div style="display:flex;justify-content:space-between;margin-bottom:5px;font-size:13px">
          <span style="display:flex;align-items:center;gap:7px">
            <div class="dot" style="background:<?= $as['color'] ?>"></div>
            <?= ucfirst(h($as['status'])) ?>
          </span>
          <span class="font-mono"><?= $as['cnt'] ?> <span class="text-muted">(<?= $pct ?>%)</span></span>
        </div>
        <div class="prog-track" style="height:8px">
          <div class="prog-fill" style="width:<?= $pct ?>%;background:<?= $as['color'] ?>"></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Event status -->
    <div class="card card-pad">
      <div class="card-title" style="margin-bottom:14px">Event Status Distribution</div>
      <?php
      $evStatColors=['upcoming'=>'#1A5276','ongoing'=>'#B8860B','completed'=>'#2D6A4F','cancelled'=>'#C0392B'];
      foreach ($evStatDist as $esd):
        $pct = $totEv > 0 ? round($esd['cnt']/$totEv*100) : 0;
        $col = $evStatColors[$esd['status']] ?? '#8A7D72';
      ?>
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;gap:10px">
        <?= statusBadge($esd['status']) ?>
        <div class="prog-track" style="flex:1;height:6px">
          <div class="prog-fill" style="width:<?= $pct ?>%;background:<?= $col ?>"></div>
        </div>
        <span class="font-mono text-xs" style="width:40px;text-align:right"><?= $esd['cnt'] ?> (<?= $pct ?>%)</span>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Key rates -->
    <div class="card card-pad">
      <div class="card-title" style="margin-bottom:14px">Key Rates</div>
      <?php $rates = [
        ['Confirmation Rate', $confirmRate, '#2D6A4F'],
        ['Check-in Rate',     $ciRate,     '#1A5276'],
        ['Paid Events',       $totEv>0?round($paid/$totEv*100):0, '#B8860B'],
        ['Avg Capacity',      (int)$avgCap.' seats', '#C85A2A'],
      ]; ?>
      <?php foreach ($rates as [$label,$val,$col]): ?>
      <div style="display:flex;justify-content:space-between;padding:8px 10px;background:var(--cream);border-radius:6px;margin-bottom:7px">
        <span class="text-sm" style="color:var(--ink-mid)"><?= $label ?></span>
        <span style="font-family:var(--font-mono);font-weight:600;color:<?= $col ?>"><?= is_int($val)||is_float($val) ? $val.'%' : $val ?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Top Events -->
<div class="card mb-24">
  <div class="card-head">
    <div class="card-title">Top Events by Attendance</div>
    <a href="events.php" class="btn btn-ghost btn-sm">View all →</a>
  </div>
  <?php if ($topEv): ?>
  <div class="table-wrap">
    <table class="tbl">
      <thead><tr>
        <th>#</th><th>Event</th><th>Category</th><th>Status</th>
        <th>Registered</th><th>Confirmed</th><th>Fill Rate</th>
      </tr></thead>
      <tbody>
      <?php foreach ($topEv as $r => $e):
        $fp = $e['capacity'] > 0 ? min(100, round($e['tot']/$e['capacity']*100)) : null;
        $cp = $e['tot'] > 0 ? round($e['conf']/$e['tot']*100) : 0;
      ?>
      <tr>
        <td>
          <div style="width:26px;height:26px;border-radius:50%;background:<?= $r<3?'var(--rust)':'var(--cream-deep)' ?>;
            display:grid;place-items:center;font-family:var(--font-head);font-size:12px;font-weight:700;
            color:<?= $r<3?'#fff':'var(--ink-light)' ?>">
            <?= $r+1 ?>
          </div>
        </td>
        <td>
          <div style="display:flex;align-items:center;gap:10px">
            <div style="width:8px;height:32px;border-radius:3px;background:<?= h($e['accent_color']) ?>"></div>
            <span class="tbl-name"><?= h($e['title']) ?></span>
          </div>
        </td>
        <td class="text-sm text-muted"><?= h($e['category']) ?></td>
        <td><?= statusBadge($e['status']) ?></td>
        <td>
          <span class="font-mono" style="font-weight:600"><?= $e['tot'] ?></span>
          <?php if ($e['capacity']>0): ?><span class="text-xs text-muted"> / <?= $e['capacity'] ?></span><?php endif; ?>
        </td>
        <td>
          <span class="font-mono" style="color:var(--forest)"><?= $e['conf'] ?></span>
          <span class="text-xs text-muted"> (<?= $cp ?>%)</span>
        </td>
        <td style="min-width:120px">
          <?php if ($fp !== null): ?>
          <div style="display:flex;align-items:center;gap:7px">
            <div class="prog-track" style="flex:1;height:5px">
              <div class="prog-fill" style="width:<?= $fp ?>%;background:<?= h($e['accent_color']) ?>"></div>
            </div>
            <span class="font-mono text-xs"><?= $fp ?>%</span>
          </div>
          <?php else: ?><span class="text-xs text-muted">Unlimited</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
  <div class="empty-state" style="padding:40px"><div class="es-icon">📊</div><h3>No event data yet</h3></div>
  <?php endif; ?>
</div>

<!-- Ticket type + Monthly chart -->
<div class="two-col">
  <div class="card card-pad">
    <div class="card-title" style="margin-bottom:16px">Monthly Event Activity</div>
    <?php if ($monthly): ?>
    <div class="chart-bars" style="height:130px">
      <?php foreach ($monthly as $i=>$mo): ?>
      <div class="bar-col">
        <div class="bar-val"><?= $mo['cnt'] ?></div>
        <div class="bar" style="height:<?= round($mo['cnt']/$maxMo*100) ?>px;background:<?= $i===count($monthly)-1?'var(--rust)':'var(--cream-deep)' ?>"></div>
        <div class="bar-lbl" style="font-size:9px"><?= h($mo['label']) ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?><p class="text-muted text-sm">No data yet.</p><?php endif; ?>
  </div>

  <div class="card card-pad">
    <div class="card-title" style="margin-bottom:16px">Ticket Type Breakdown</div>
    <?php
    $tkColors=['standard'=>'#1A5276','vip'=>'#6B3FA0','student'=>'#2D6A4F'];
    foreach ($tkDist as $tk):
      $pct = $totAtt > 0 ? round($tk['cnt']/$totAtt*100) : 0;
      $col = $tkColors[$tk['ticket_type']] ?? '#8A7D72';
    ?>
    <div style="margin-bottom:16px">
      <div style="display:flex;justify-content:space-between;margin-bottom:6px">
        <span style="display:flex;align-items:center;gap:7px;font-size:13px;font-weight:600">
          <div class="dot" style="background:<?= $col ?>"></div>
          <?= ucfirst(h($tk['ticket_type'])) ?>
        </span>
        <span class="font-mono text-sm"><?= $tk['cnt'] ?> (<?= $pct ?>%)</span>
      </div>
      <div class="prog-track" style="height:9px">
        <div class="prog-fill" style="width:<?= $pct ?>%;background:<?= $col ?>"></div>
      </div>
    </div>
    <?php endforeach; ?>
    <?php if (!$tkDist): ?><p class="text-muted text-sm">No attendees yet.</p><?php endif; ?>

    <div class="divider"></div>
    <div class="card-title" style="font-size:14px;margin-bottom:12px">Revenue Summary</div>
    <?php
    $revStats = $db->query("
        SELECT e.category,
               SUM(e.ticket_price*(SELECT COUNT(*) FROM attendees a WHERE a.event_id=e.id AND a.status='confirmed')) AS rev
        FROM events e
        WHERE e.ticket_price > 0
        GROUP BY e.category ORDER BY rev DESC LIMIT 4")->fetchAll();
    foreach ($revStats as $i=>$rs): ?>
    <div style="display:flex;justify-content:space-between;padding:7px 10px;background:var(--cream);border-radius:6px;margin-bottom:6px">
      <span class="text-sm" style="color:var(--ink-mid)"><?= h($rs['category']) ?></span>
      <span class="font-mono text-sm" style="color:var(--rust)"><?= number_format((float)$rs['rev']) ?> XAF</span>
    </div>
    <?php endforeach; ?>
    <?php if (!$revStats): ?><p class="text-muted text-xs">No paid events yet.</p><?php endif; ?>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
