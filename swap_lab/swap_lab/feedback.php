<?php
// feedback.php – Submit and view feedback/ratings
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_login();

$uid        = current_user_id();
$msg        = '';
$error      = '';
$session_id = isset($_GET['session_id']) ? (int)$_GET['session_id'] : 0;

// ── Submit Feedback ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_feedback'])) {
    $sess_id  = (int)$_POST['session_id'];
    $feedback = trim($_POST['feedback'] ?? '');
    $rating   = (int)$_POST['rating'];

    if ($rating < 1 || $rating > 5) {
        $error = 'Please select a rating between 1 and 5.';
    } elseif (!$feedback) {
        $error = 'Please write some feedback.';
    } else {
        // Verify user is part of this session's swap
        $chk = $conn->prepare("
            SELECT ss.Session_ID FROM SWAP_SESSION ss
            JOIN SWAP_REQUEST sr ON sr.Request_ID = ss.Request_ID
            WHERE ss.Session_ID=? AND (sr.Sender_User_ID=? OR sr.Receiver_User_ID=?)
        ");
        $chk->bind_param('iii', $sess_id, $uid, $uid);
        $chk->execute();
        if (!$chk->get_result()->num_rows) {
            $error = 'Unauthorized.';
        } else {
            $upd = $conn->prepare("UPDATE SWAP_SESSION SET Feedback=?, Rating=?, Session_Status='Completed' WHERE Session_ID=?");
            $upd->bind_param('sii', $feedback, $rating, $sess_id);
            $upd->execute();

            // Boost reputation of the other party
            $get_req = $conn->prepare("
                SELECT sr.Sender_User_ID, sr.Receiver_User_ID
                FROM SWAP_SESSION ss JOIN SWAP_REQUEST sr ON sr.Request_ID=ss.Request_ID
                WHERE ss.Session_ID=?
            ");
            $get_req->bind_param('i', $sess_id);
            $get_req->execute();
            $rrow = $get_req->get_result()->fetch_assoc();
            $other = ($rrow['Sender_User_ID'] == $uid) ? $rrow['Receiver_User_ID'] : $rrow['Sender_User_ID'];
            $rep_upd = $conn->prepare("UPDATE USER SET Reputation_Points = Reputation_Points + ? WHERE User_ID=?");
            $pts = $rating * 2;
            $rep_upd->bind_param('ii', $pts, $other);
            $rep_upd->execute();

            $msg = 'Feedback submitted! Reputation points awarded.';
            $session_id = 0;
        }
    }
}

// ── Load session for feedback form ────────────────────────────
$selected_session = null;
if ($session_id) {
    $sq = $conn->prepare("
        SELECT ss.*, sr.Request_ID,
               s.Anon_Name AS sender_name, rec.Anon_Name AS receiver_name,
               sk_req.Skill_Name AS req_skill, sk_off.Skill_Name AS off_skill
        FROM SWAP_SESSION ss
        JOIN SWAP_REQUEST sr ON sr.Request_ID = ss.Request_ID
        JOIN USER s   ON s.User_ID   = sr.Sender_User_ID
        JOIN USER rec ON rec.User_ID = sr.Receiver_User_ID
        JOIN SKILL sk_req ON sk_req.Skill_ID = sr.Requested_Skill_ID
        JOIN SKILL sk_off ON sk_off.Skill_ID = sr.Offered_Skill_ID
        WHERE ss.Session_ID=? AND (sr.Sender_User_ID=? OR sr.Receiver_User_ID=?)
    ");
    $sq->bind_param('iii', $session_id, $uid, $uid);
    $sq->execute();
    $selected_session = $sq->get_result()->fetch_assoc();
}

// ── All completed sessions with ratings ───────────────────────
$rated = $conn->prepare("
    SELECT ss.*, sr.Request_ID,
           s.Anon_Name AS sender_name, rec.Anon_Name AS receiver_name,
           sk_req.Skill_Name AS req_skill, sk_off.Skill_Name AS off_skill
    FROM SWAP_SESSION ss
    JOIN SWAP_REQUEST sr ON sr.Request_ID = ss.Request_ID
    JOIN USER s   ON s.User_ID   = sr.Sender_User_ID
    JOIN USER rec ON rec.User_ID = sr.Receiver_User_ID
    JOIN SKILL sk_req ON sk_req.Skill_ID = sr.Requested_Skill_ID
    JOIN SKILL sk_off ON sk_off.Skill_ID = sr.Offered_Skill_ID
    WHERE (sr.Sender_User_ID=? OR sr.Receiver_User_ID=?) AND ss.Rating IS NOT NULL
    ORDER BY ss.Session_ID DESC
");
$rated->bind_param('ii', $uid, $uid);
$rated->execute();
$rated_sessions = $rated->get_result()->fetch_all(MYSQLI_ASSOC);

// Sessions awaiting feedback
$pending_fb = $conn->prepare("
    SELECT ss.Session_ID, ss.Session_Number, sr.Request_ID,
           sk_req.Skill_Name AS req_skill, sk_off.Skill_Name AS off_skill
    FROM SWAP_SESSION ss
    JOIN SWAP_REQUEST sr ON sr.Request_ID = ss.Request_ID
    JOIN SKILL sk_req ON sk_req.Skill_ID = sr.Requested_Skill_ID
    JOIN SKILL sk_off ON sk_off.Skill_ID = sr.Offered_Skill_ID
    WHERE (sr.Sender_User_ID=? OR sr.Receiver_User_ID=?)
      AND ss.Rating IS NULL AND ss.Session_Status != 'Cancelled'
    ORDER BY ss.Session_ID DESC
");
$pending_fb->bind_param('ii', $uid, $uid);
$pending_fb->execute();
$pending_sessions = $pending_fb->get_result()->fetch_all(MYSQLI_ASSOC);

$current_page = 'feedback';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Feedback – Swap Lab</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="page-wrapper">
  <?php require_once 'includes/nav.php'; ?>

  <main class="main-content">
    <div class="page-header">
      <h1>★ Feedback & Ratings</h1>
      <p>Rate your sessions and help build community reputation</p>
    </div>

    <?php if ($msg):   ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">

      <!-- Feedback Form -->
      <div>
        <?php if ($selected_session): ?>
          <div class="card">
            <div class="card-title">★ Submit Feedback</div>
            <div style="font-size:.85rem;color:var(--text-muted);margin-bottom:16px">
              Session #<?= $selected_session['Session_Number'] ?> ·
              <?= htmlspecialchars($selected_session['off_skill']) ?> ⇄ <?= htmlspecialchars($selected_session['req_skill']) ?>
            </div>
            <form method="POST">
              <input type="hidden" name="session_id" value="<?= $selected_session['Session_ID'] ?>">
              <div class="form-group">
                <label>Your Rating</label>
                <div class="rating-input" style="justify-content:flex-start">
                  <?php for ($i=5;$i>=1;$i--): ?>
                    <input type="radio" name="rating" id="star<?= $i ?>" value="<?= $i ?>" required>
                    <label for="star<?= $i ?>">★</label>
                  <?php endfor; ?>
                </div>
              </div>
              <div class="form-group">
                <label>Feedback</label>
                <textarea class="form-control" name="feedback" rows="4"
                  placeholder="How was the session? What did you learn? How can the other person improve?" required></textarea>
              </div>
              <button class="btn btn-primary" name="submit_feedback" value="1" type="submit">Submit Feedback →</button>
              <a href="feedback.php" class="btn btn-outline" style="margin-left:8px">Cancel</a>
            </form>
          </div>
        <?php else: ?>
          <!-- Sessions awaiting feedback -->
          <div class="card">
            <div class="card-title">⏳ Awaiting Feedback (<?= count($pending_sessions) ?>)</div>
            <?php if (empty($pending_sessions)): ?>
              <p style="color:var(--text-muted);font-size:.88rem">All sessions have been rated. 🎉</p>
            <?php else: ?>
              <?php foreach ($pending_sessions as $ps): ?>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--border)">
                  <div style="font-size:.85rem">
                    <strong>Session #<?= $ps['Session_Number'] ?></strong> · Request #<?= $ps['Request_ID'] ?><br>
                    <span style="color:var(--text-muted)"><?= htmlspecialchars($ps['off_skill']) ?> ⇄ <?= htmlspecialchars($ps['req_skill']) ?></span>
                  </div>
                  <a href="feedback.php?session_id=<?= $ps['Session_ID'] ?>" class="btn btn-primary btn-sm">Rate →</a>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Recent Ratings -->
      <div class="card">
        <div class="card-title">🏆 Rated Sessions (<?= count($rated_sessions) ?>)</div>
        <?php if (empty($rated_sessions)): ?>
          <p style="color:var(--text-muted);font-size:.88rem">No rated sessions yet.</p>
        <?php else: ?>
          <?php foreach ($rated_sessions as $r): ?>
            <div style="border-bottom:1px solid var(--border);padding:12px 0">
              <div style="display:flex;justify-content:space-between;align-items:flex-start">
                <div>
                  <div style="font-size:.85rem;font-weight:700">
                    <?= htmlspecialchars($r['off_skill']) ?> ⇄ <?= htmlspecialchars($r['req_skill']) ?>
                  </div>
                  <div style="font-size:.78rem;color:var(--text-muted);margin-top:2px">
                    <?= htmlspecialchars($r['sender_name']) ?> ↔ <?= htmlspecialchars($r['receiver_name']) ?>
                    · Session #<?= $r['Session_Number'] ?>
                  </div>
                </div>
                <span class="stars" style="font-size:.9rem"><?= str_repeat('★', $r['Rating']) ?><?= str_repeat('☆', 5-$r['Rating']) ?></span>
              </div>
              <?php if ($r['Feedback']): ?>
                <div style="font-size:.82rem;color:var(--text-muted);margin-top:6px;font-style:italic;background:var(--surface2);padding:8px 10px;border-radius:4px">
                  "<?= htmlspecialchars(substr($r['Feedback'],0,120)) ?><?= strlen($r['Feedback'])>120?'…':'' ?>"
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

    </div>
  </main>
</div>
</body>
</html>
