<?php
$pageId = 'create'; $pageTitle = 'Create Event';
require_once 'includes/header.php';

$db = db();
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;

/* Load for editing */
$ev = [
    'title'=>'','description'=>'','category'=>'Workshop','venue'=>'','city'=>'',
    'start_dt'=>'','end_dt'=>'','capacity'=>'','ticket_price'=>'',
    'status'=>'upcoming','accent_color'=>'#C85A2A','cover_emoji'=>'🎯','tags'=>''
];
if ($editId) {
    $s = $db->prepare("SELECT * FROM events WHERE id=?");
    $s->execute([$editId]);
    $found = $s->fetch();
    if ($found) { $ev = $found; $pageTitle = 'Edit Event'; }
}

/* Handle submit */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['_submit'])) {
    csrfCheck();
    $d = [
        'title'       => trim($_POST['title'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'category'    => trim($_POST['category'] ?? 'Workshop'),
        'venue'       => trim($_POST['venue'] ?? ''),
        'city'        => trim($_POST['city'] ?? ''),
        'start_dt'    => trim($_POST['start_dt'] ?? ''),
        'end_dt'      => trim($_POST['end_dt'] ?? '') ?: null,
        'capacity'    => max(0,(int)($_POST['capacity'] ?? 0)),
        'ticket_price'=> max(0,(float)($_POST['ticket_price'] ?? 0)),
        'status'      => trim($_POST['status'] ?? 'upcoming'),
        'accent_color'=> trim($_POST['accent_color'] ?? '#C85A2A'),
        'cover_emoji' => trim($_POST['cover_emoji'] ?? '🎯'),
        'tags'        => trim($_POST['tags'] ?? ''),
    ];
    if (!$d['title'] || !$d['start_dt']) {
        flash('err','Title and start date/time are required.');
        header('Location: create.php'.($editId?"?edit=$editId":'')); exit;
    }

    $pid = (int)($_POST['edit_id'] ?? 0);
    if ($pid) {
        $sql = "UPDATE events SET title=:title,description=:description,category=:category,
                venue=:venue,city=:city,start_dt=:start_dt,end_dt=:end_dt,
                capacity=:capacity,ticket_price=:ticket_price,status=:status,
                accent_color=:accent_color,cover_emoji=:cover_emoji,tags=:tags
                WHERE id=:id";
        $d[':id'] = $pid;
        // rename keys for named binding
        $bind = [];
        foreach ($d as $k=>$v) $bind[':'.(ltrim($k,':'))] = $v;
        $bind[':id'] = $pid;
        $db->prepare($sql)->execute($bind);
        flash('ok','Event updated successfully.');
    } else {
        $sql = "INSERT INTO events (title,description,category,venue,city,start_dt,end_dt,capacity,ticket_price,status,accent_color,cover_emoji,tags,created_by)
                VALUES (:title,:description,:category,:venue,:city,:start_dt,:end_dt,:capacity,:ticket_price,:status,:accent_color,:cover_emoji,:tags,:uid)";
        $d[':uid'] = $_SESSION['uid'];
        $bind = [];
        foreach ($d as $k=>$v) $bind[':'.(ltrim($k,':'))] = $v;
        $bind[':uid'] = $_SESSION['uid'];
        $db->prepare($sql)->execute($bind);
        flash('ok','Event created successfully! 🎉');
    }
    header('Location: events.php'); exit;
}

$sdVal = $ev['start_dt'] ? date('Y-m-d\TH:i', strtotime($ev['start_dt'])) : '';
$edVal = $ev['end_dt']   ? date('Y-m-d\TH:i', strtotime($ev['end_dt']))   : '';
$palette = ['#C85A2A','#2D6A4F','#1A5276','#B8860B','#6B3FA0','#7D6608','#117A65','#943126','#1F618D','#884EA0'];
$emojis  = ['🎯','🏛️','🔧','💻','📚','🎭','🚀','📊','🎨','📷','🎵','🏆','🌍','✨','🎪'];
$categories = ['Workshop','Conference','Seminar','Hackathon','Festival','Forum','Expo','Bootcamp','Masterclass','Concert','Sports','Other'];
?>

<style>
.color-pick{display:flex;gap:8px;flex-wrap:wrap}
.color-swatch{
  position:relative;cursor:pointer;
  width:30px;height:30px;border-radius:50%;
  outline:3px solid transparent;outline-offset:2px;
  transition:outline-color .18s,transform .18s;
}
.color-swatch:hover{transform:scale(1.1)}
.color-swatch.selected{outline-color:var(--ink)}
.color-swatch input{position:absolute;opacity:0;width:0;height:0}
.emoji-grid{display:flex;flex-wrap:wrap;gap:6px}
.emoji-opt{
  width:36px;height:36px;display:grid;place-items:center;
  font-size:20px;cursor:pointer;border-radius:7px;
  border:2px solid transparent;transition:border-color .15s,background .15s;
}
.emoji-opt:hover{background:var(--cream-mid)}
.emoji-opt.selected{border-color:var(--rust);background:var(--rust-pale)}
.preview-card{
  background:#fff;border:1px solid var(--border);border-radius:var(--radius);
  overflow:hidden;box-shadow:var(--shadow-md);
}
.preview-cover{
  height:90px;display:flex;align-items:center;justify-content:center;
  font-size:40px;transition:background .3s;position:relative;
}
.preview-cover::after{
  content:'';position:absolute;inset:0;
  background:linear-gradient(160deg,rgba(255,255,255,.08),rgba(0,0,0,.15));
}
.preview-body{padding:14px 16px}
.preview-title{
  font-family:var(--font-head);font-size:16px;font-weight:500;
  margin-bottom:6px;color:var(--ink);min-height:22px;
}
.preview-meta{font-size:11.5px;color:var(--ink-light);line-height:1.7}
</style>

<div class="flex-between mb-20">
  <span></span>
  <a href="events.php" class="btn btn-ghost btn-sm">← Back to Events</a>
</div>

<div class="two-col">
<!-- ── FORM ── -->
<div class="card">
  <div class="card-head">
    <div>
      <div class="card-title"><?= $editId ? 'Edit Event' : 'New Event' ?></div>
      <div class="card-subtitle"><?= $editId ? 'Update the event details below' : 'Fill in the details for your new event' ?></div>
    </div>
  </div>
  <div style="padding:22px 24px">
  <form method="POST" action="create.php<?= $editId?"?edit=$editId":'' ?>" id="evForm">
    <?= csrfField() ?>
    <input type="hidden" name="_submit" value="1">
    <?php if ($editId): ?><input type="hidden" name="edit_id" value="<?= $editId ?>"><?php endif; ?>

    <div class="form-grid" style="margin-bottom:18px">
      <div class="fg full">
        <label>Event Title *</label>
        <input type="text" name="title" id="pTitle" required placeholder="e.g. Tech Summit Cameroon 2026" value="<?= h($ev['title']) ?>">
      </div>
      <div class="fg">
        <label>Category</label>
        <select name="category" id="pCat">
          <?php foreach ($categories as $c): ?>
          <option value="<?= $c ?>" <?= $ev['category']===$c?'selected':'' ?>><?= $c ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="fg">
        <label>Status</label>
        <select name="status" id="pStatus">
          <?php foreach (['upcoming','ongoing','completed','cancelled'] as $s): ?>
          <option value="<?= $s ?>" <?= $ev['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="fg">
        <label>Start Date & Time *</label>
        <input type="datetime-local" name="start_dt" id="pStart" required value="<?= h($sdVal) ?>">
      </div>
      <div class="fg">
        <label>End Date & Time</label>
        <input type="datetime-local" name="end_dt" value="<?= h($edVal) ?>">
      </div>
      <div class="fg">
        <label>Venue / Location</label>
        <input type="text" name="venue" id="pVenue" placeholder="e.g. Palais des Congrès" value="<?= h($ev['venue']) ?>">
      </div>
      <div class="fg">
        <label>City</label>
        <input type="text" name="city" placeholder="e.g. Yaoundé" value="<?= h($ev['city']) ?>">
      </div>
      <div class="fg">
        <label>Capacity (0 = unlimited)</label>
        <input type="number" name="capacity" min="0" value="<?= (int)$ev['capacity'] ?>">
      </div>
      <div class="fg">
        <label>Ticket Price (XAF · 0 = Free)</label>
        <input type="number" name="ticket_price" min="0" step="100" value="<?= (float)$ev['ticket_price'] ?>">
      </div>
      <div class="fg full">
        <label>Description</label>
        <textarea name="description" placeholder="Describe the event, agenda, speakers…"><?= h($ev['description']) ?></textarea>
      </div>
      <div class="fg">
        <label>Tags (comma-separated)</label>
        <input type="text" name="tags" placeholder="e.g. AI, Tech, Students" value="<?= h($ev['tags']) ?>">
      </div>

      <div class="fg full">
        <label>Cover Emoji</label>
        <div class="emoji-grid" id="emojiGrid">
          <?php foreach ($emojis as $em): ?>
          <div class="emoji-opt <?= $ev['cover_emoji']===$em?'selected':'' ?>"
               data-emoji="<?= h($em) ?>"
               onclick="selectEmoji(this,'<?= h($em) ?>')"><?= $em ?></div>
          <?php endforeach; ?>
        </div>
        <input type="hidden" name="cover_emoji" id="emojiVal" value="<?= h($ev['cover_emoji']) ?>">
      </div>

      <div class="fg full">
        <label>Accent Color</label>
        <div class="color-pick">
          <?php foreach ($palette as $col): ?>
          <div class="color-swatch <?= $ev['accent_color']===$col?'selected':'' ?>"
               style="background:<?= $col ?>"
               onclick="selectColor(this,'<?= $col ?>')">
            <input type="radio" name="accent_color" value="<?= $col ?>"
              <?= $ev['accent_color']===$col?'checked':'' ?>>
          </div>
          <?php endforeach; ?>
          <input type="color" id="customColor" value="<?= h($ev['accent_color']) ?>"
            style="width:30px;height:30px;border-radius:50%;border:none;padding:0;cursor:pointer;overflow:hidden"
            onchange="selectColor(null,this.value,this)">
        </div>
        <input type="hidden" name="accent_color" id="accentVal" value="<?= h($ev['accent_color']) ?>">
        <div class="hint">Choose a color that represents this event's theme</div>
      </div>
    </div>

    <div style="display:flex;gap:10px;padding-top:4px">
      <button type="submit" class="btn btn-rust">
        <?= $editId ? '✔ Save Changes' : '⊕ Create Event' ?>
      </button>
      <a href="events.php" class="btn btn-ghost">Cancel</a>
    </div>
  </form>
  </div>
</div>

<!-- ── PREVIEW ── -->
<div style="position:sticky;top:80px;display:flex;flex-direction:column;gap:16px">
  <div class="preview-card">
    <div class="preview-cover" id="prevCover" style="background:<?= h($ev['accent_color']) ?>">
      <span id="prevEmoji" style="position:relative;z-index:1"><?= h($ev['cover_emoji'] ?: '🎯') ?></span>
    </div>
    <div class="preview-body">
      <div style="font-size:10px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:var(--ink-light);margin-bottom:7px" id="prevCat"><?= h($ev['category']) ?></div>
      <div class="preview-title" id="prevTitle"><?= $ev['title'] ? h($ev['title']) : '<span style="color:var(--ink-light);font-style:italic;font-size:14px">Event title…</span>' ?></div>
      <div class="preview-meta">
        <div id="prevDate">📅 <span id="prevDateVal"><?= $sdVal ? fdate($ev['start_dt'],'D j M Y') : 'Pick a date' ?></span></div>
        <div>📍 <span id="prevVenue"><?= $ev['venue'] ? h($ev['venue']) : 'Venue TBD' ?></span></div>
        <div style="margin-top:6px" id="prevBadge"><?= statusBadge($ev['status']) ?></div>
      </div>
    </div>
  </div>

  <div class="card card-pad">
    <div class="card-title" style="font-size:14px;margin-bottom:12px">💡 Tips</div>
    <div style="font-size:12.5px;color:var(--ink-light);line-height:1.8">
      • Use a clear, descriptive title<br>
      • Set capacity to track fill rate<br>
      • Pick an emoji that matches the vibe<br>
      • Free events attract more registrations<br>
      • Add tags for better searchability
    </div>
  </div>
</div>
</div>

<script>
/* Color picker */
function selectColor(el, val, src) {
  document.querySelectorAll('.color-swatch').forEach(s=>s.classList.remove('selected'));
  if (el) el.classList.add('selected');
  document.getElementById('accentVal').value = val;
  document.getElementById('prevCover').style.background = val;
  if (!src) document.getElementById('customColor').value = val;
}
/* Emoji picker */
function selectEmoji(el, em) {
  document.querySelectorAll('.emoji-opt').forEach(e=>e.classList.remove('selected'));
  el.classList.add('selected');
  document.getElementById('emojiVal').value = em;
  document.getElementById('prevEmoji').textContent = em;
}

/* Live preview */
const badge = {
  upcoming:'<span class="badge badge-upcoming">Upcoming</span>',
  ongoing:'<span class="badge badge-ongoing">Ongoing</span>',
  completed:'<span class="badge badge-completed">Completed</span>',
  cancelled:'<span class="badge badge-cancelled">Cancelled</span>',
};
function updatePreview() {
  const title = document.querySelector('[name=title]').value;
  const cat   = document.querySelector('[name=category]').value;
  const venue = document.querySelector('[name=venue]').value;
  const start = document.querySelector('[name=start_dt]').value;
  const st    = document.querySelector('[name=status]').value;

  const t = document.getElementById('prevTitle');
  t.innerHTML = title || '<span style="color:var(--ink-light);font-style:italic;font-size:14px">Event title…</span>';
  document.getElementById('prevCat').textContent = cat;
  document.getElementById('prevVenue').textContent = venue || 'Venue TBD';
  document.getElementById('prevBadge').innerHTML = badge[st] || '';
  if (start) {
    const d = new Date(start);
    document.getElementById('prevDateVal').textContent = d.toLocaleDateString('en-GB',{weekday:'short',day:'numeric',month:'short',year:'numeric'});
  }
}
['title','category','venue','start_dt','status'].forEach(n => {
  document.querySelector(`[name=${n}]`)?.addEventListener('input', updatePreview);
  document.querySelector(`[name=${n}]`)?.addEventListener('change', updatePreview);
});
</script>

<?php require_once 'includes/footer.php'; ?>
