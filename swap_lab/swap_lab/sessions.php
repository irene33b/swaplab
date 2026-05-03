<?php
// sessions.php – Session Tracking
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_login();

$uid    = current_user_id();
$msg    = '';
$error  = '';
$req_id = isset($_GET['request_id']) ? (int)$_GET['request_id'] : 0;

// ── Update Session ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_session'])) {
    $sess_id = (int)$_POST['session_id'];
    $date    = $_POST['date']           ?? '';
    $dur     = (int)($_POST['duration'] ?? 0);
    $status  = $_POST['session_status'] ?? 'Scheduled';

    $upd = $conn->prepare("
        UPDATE SWAP_SESSION SET Date=?, Duration=?, Session_Status=?
        WHERE Session_ID=?
    ");
    $upd->bind_param('sisi', $date, $dur, $status, $sess_id);
    $upd->execute();
    $msg = 'Session updated.';
}

// ── Build query ────────────────────────────────────────────────
if ($req_id) {
    // Verify user has access to this request
    $check = $conn->prepare("SELECT Request_ID FROM SWAP_REQUEST WHERE Request_ID=? AND (Sender_User_ID=? OR Receiver_User_ID=?)");
    $check->bind_param('iii', $req_id, $uid, $uid);
    $check->execute();
    if (!$check->get_result()->num_rows) {
        die('<div class="alert alert-error">Access denied.</div>');
    }

    $sessions_q = $conn->prepare("SELECT ss.*, sr.Status AS req_status,
           s.Anon_Name AS sender_name, rec.Anon_Name AS receiver_name,
           sk_req.Skill_Name AS req_skill, sk_off.Skill_Name AS off_skill
    FROM SWAP_SESSION ss
    JOIN SWAP_REQUEST sr ON sr.Request_ID = ss.Request_ID
    JOIN USER s   ON s.User_ID   = sr.Sender_User_ID
    JOIN USER rec ON rec.User_ID = sr.Receiver_User_ID
    JOIN SKILL sk_req ON sk_req.Skill_ID = sr.Requested_Skill_ID
    JOIN SKILL sk_off ON sk_off.Skill_ID = sr.Offered_Skill_ID
    WHERE ss.Request_ID=? ORDER BY ss.Session_Number");
    $sessions_q->bind_param('i', $req_id);
} else {
    // All sessions for this user
    $sessions_q = $conn->prepare("
        SELECT ss.*, sr.Status AS req_status,
               s.Anon_Name AS sender_name, rec.Anon_Name AS receiver_name,
               sk_req.Skill_Name AS req_skill, sk_off.Skill_Name AS off_skill
        FROM SWAP_SESSION ss
        JOIN SWAP_REQUEST sr ON sr.Request_ID = ss.Request_ID
        JOIN USER s   ON s.User_ID   = sr.Sender_User_ID
        JOIN USER rec ON rec.User_ID = sr.Receiver_User_ID
        JOIN SKILL sk_req ON sk_req.Skill_ID = sr.Requested_Skill_ID
        JOIN SKILL sk_off ON sk_off.Skill_ID = sr.Offered_Skill_ID
        WHERE sr.Sender_User_ID=? OR sr.Receiver_User_ID=?
        ORDER BY ss.Request_ID, ss.Session_Number
    ");
    $sessions_q->bind_param('ii', $uid, $uid);
}
$sessions_q->execute();
$sessions = $sessions_q->get_result()->fetch_all(MYSQLI_ASSOC);

$current_page = 'sessions';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sessions – Swap Lab</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    .session-edit-form { display:none; background:var(--surface2); border:1px solid var(--border); border-radius:6px; padding:14px; margin-top:10px; }
    .session-edit-form.open { display:block; }
  </style>
</head>
<body>
<div class="page-wrapper">
  <?php require_once 'includes/nav.php'; ?>

  <main class="main-content">
    <div class="page-header">
      <h1>◷ Sessions</h1>
      <p>Track your skill exchange sessions<?= $req_id ? " for Request #$req_id" : '' ?></p>
    </div>

    <?php if ($req_id): ?>
      <a href="sessions.php" class="btn btn-outline btn-sm" style="margin-bottom:16px">← All Sessions</a>
    <?php endif; ?>

    <?php if ($msg):   ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <?php if (empty($sessions)): ?>
      <div class="card">
        <p style="color:var(--text-muted)">No sessions found. Sessions are created automatically when a swap request is accepted.</p>
      </div>
    <?php else: ?>

      <?php
      // Group by request_id
      $grouped = [];
      foreach ($sessions as $sess) {
          $grouped[$sess['Request_ID']][] = $sess;
      }
      ?>

      <?php foreach ($grouped as $rid => $sess_list): ?>
        <?php $first = $sess_list[0]; ?>
        <div class="card">
          <div class="card-title">
            ⇄ Request #<?= $rid ?>
            &nbsp;<span style="color:var(--text)">
              <?= htmlspecialchars($first['off_skill']) ?> ⇄ <?= htmlspecialchars($first['req_skill']) ?>
            </span>
            &nbsp;<span class="badge badge-<?= strtolower($first['req_status']) ?>"><?= $first['req_status'] ?></span>
          </div>
          <div style="font-size:.82rem;color:var(--text-muted);margin-bottom:14px">
            <?= htmlspecialchars($first['sender_name']) ?> ↔ <?= htmlspecialchars($first['receiver_name']) ?>
          </div>

          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Session</th>
                  <th>Date</th>
                  <th>Duration</th>
                  <th>Status</th>
                  <th>Rating</th>
                  <th>Feedback</th>
                  <th>Edit</th>
                </tr>
              </thead>
              <tbody>
              <?php foreach ($sess_list as $s): ?>
                <tr>
                  <td class="mono">#<?= $s['Session_Number'] ?></td>
                  <td><?= $s['Date'] ? date('d M Y', strtotime($s['Date'])) : '<span style="color:var(--text-muted)">TBD</span>' ?></td>
                  <td><?= $s['Duration'] ? $s['Duration'].' min' : '—' ?></td>
                  <td>
                    <?php
                    $sc = ['Scheduled'=>'badge-pending','Completed'=>'badge-completed','Cancelled'=>'badge-rejected'];
                    ?>
                    <span class="badge <?= $sc[$s['Session_Status']] ?? '' ?>"><?= $s['Session_Status'] ?></span>
                  </td>
                  <td>
                    <?php if ($s['Rating']): ?>
                      <span class="stars"><?= str_repeat('★', $s['Rating']) ?><?= str_repeat('☆', 5-$s['Rating']) ?></span>
                    <?php else: echo '—'; endif; ?>
                  </td>
                  <td style="max-width:160px;font-size:.82rem;color:var(--text-muted)">
                    <?= $s['Feedback'] ? htmlspecialchars(substr($s['Feedback'],0,60)).(strlen($s['Feedback'])>60?'…':'') : '—' ?>
                  </td>
                  <td>
                    <button class="btn btn-outline btn-sm" onclick="toggleEdit(<?= $s['Session_ID'] ?>)">Edit</button>
                    <?php if (!$s['Rating']): ?>
                      <a href="feedback.php?session_id=<?= $s['Session_ID'] ?>" class="btn btn-outline btn-sm">Rate</a>
                    <?php endif; ?>
                  </td>
                </tr>
                <tr>
                  <td colspan="7" style="padding:0">
                    <div id="edit-<?= $s['Session_ID'] ?>" class="session-edit-form">
                      <form method="POST">
                        <input type="hidden" name="session_id" value="<?= $s['Session_ID'] ?>">
                        <div class="form-row">
                          <div class="form-group">
                            <label>Date</label>
                            <input class="form-control" type="date" name="date" value="<?= htmlspecialchars($s['Date'] ?? '') ?>">
                          </div>
                          <div class="form-group">
                            <label>Duration (mins)</label>
                            <input class="form-control" type="number" name="duration" min="15" max="480" step="15" value="<?= $s['Duration'] ?? 60 ?>">
                          </div>
                          <div class="form-group">
                            <label>Status</label>
                            <select class="form-control" name="session_status">
                              <?php foreach (['Scheduled','Completed','Cancelled'] as $st): ?>
                                <option <?= $s['Session_Status']===$st?'selected':'' ?>><?= $st ?></option>
                              <?php endforeach; ?>
                            </select>
                          </div>
                        </div>
                        <button class="btn btn-primary btn-sm" name="update_session" value="1" type="submit">Save</button>
                        <button class="btn btn-outline btn-sm" type="button" onclick="toggleEdit(<?= $s['Session_ID'] ?>)">Cancel</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </main>
</div>

<script>
function toggleEdit(id) {
  const el = document.getElementById('edit-'+id);
  el.classList.toggle('open');
}
</script>
</body>
</html>
