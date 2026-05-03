<?php
// dashboard.php – Main dashboard
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_login();

$uid = current_user_id();

// ── Fetch user profile ─────────────────────────────────────────
$stmt = $conn->prepare("SELECT * FROM USER WHERE User_ID = ?");
$stmt->bind_param('i', $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// ── Stats ──────────────────────────────────────────────────────
$stats = [];

// Total skills
$r = $conn->prepare("SELECT COUNT(*) FROM USER_SKILL WHERE User_ID = ?");
$r->bind_param('i', $uid); $r->execute();
$stats['skills'] = $r->get_result()->fetch_row()[0];

// Swap requests (sent + received)
$r = $conn->prepare("SELECT COUNT(*) FROM SWAP_REQUEST WHERE Sender_User_ID=? OR Receiver_User_ID=?");
$r->bind_param('ii', $uid, $uid); $r->execute();
$stats['swaps'] = $r->get_result()->fetch_row()[0];

// Completed sessions
$r = $conn->prepare("
    SELECT COUNT(*) FROM SWAP_SESSION ss
    JOIN SWAP_REQUEST sr ON ss.Request_ID = sr.Request_ID
    WHERE (sr.Sender_User_ID=? OR sr.Receiver_User_ID=?) AND ss.Session_Status='Completed'
");
$r->bind_param('ii', $uid, $uid); $r->execute();
$stats['sessions'] = $r->get_result()->fetch_row()[0];

// Reputation
$stats['rep'] = $user['Reputation_Points'];

// ── Recent requests ────────────────────────────────────────────
$recent = $conn->prepare("
    SELECT sr.*, 
           s.Anon_Name AS sender_name, rec.Anon_Name AS receiver_name,
           sk_req.Skill_Name AS req_skill, sk_off.Skill_Name AS off_skill
    FROM SWAP_REQUEST sr
    JOIN USER s   ON s.User_ID   = sr.Sender_User_ID
    JOIN USER rec ON rec.User_ID = sr.Receiver_User_ID
    JOIN SKILL sk_req ON sk_req.Skill_ID = sr.Requested_Skill_ID
    JOIN SKILL sk_off ON sk_off.Skill_ID = sr.Offered_Skill_ID
    WHERE sr.Sender_User_ID=? OR sr.Receiver_User_ID=?
    ORDER BY sr.Timestamp DESC LIMIT 5
");
$recent->bind_param('ii', $uid, $uid);
$recent->execute();
$requests = $recent->get_result()->fetch_all(MYSQLI_ASSOC);

// ── My Skills ─────────────────────────────────────────────────
$ms = $conn->prepare("
    SELECT us.*, sk.Skill_Name, sk.Category
    FROM USER_SKILL us JOIN SKILL sk ON sk.Skill_ID = us.Skill_ID
    WHERE us.User_ID = ? ORDER BY us.Type
");
$ms->bind_param('i', $uid);
$ms->execute();
$my_skills = $ms->get_result()->fetch_all(MYSQLI_ASSOC);

$current_page = 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard – Swap Lab</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="page-wrapper">
  <?php require_once 'includes/nav.php'; ?>

  <main class="main-content">
    <div class="page-header">
      <h1>Dashboard</h1>
      <p>Welcome back, <strong style="color:var(--accent2)"><?= htmlspecialchars($user['Anon_Name']) ?></strong>
         · <?= htmlspecialchars($user['Department'] ?? 'No dept') ?> · <?= $user['Skill_Level'] ?>
      </p>
    </div>

    <!-- Stats Row -->
    <div class="stats-row">
      <div class="stat-card">
        <div class="stat-value"><?= $stats['skills'] ?></div>
        <div class="stat-label">Skills Listed</div>
      </div>
      <div class="stat-card">
        <div class="stat-value"><?= $stats['swaps'] ?></div>
        <div class="stat-label">Swap Requests</div>
      </div>
      <div class="stat-card">
        <div class="stat-value"><?= $stats['sessions'] ?></div>
        <div class="stat-label">Sessions Done</div>
      </div>
      <div class="stat-card">
        <div class="stat-value"><?= $stats['rep'] ?></div>
        <div class="stat-label">Reputation Pts</div>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">

      <!-- My Skills -->
      <div class="card">
        <div class="card-title">◈ My Skills</div>
        <?php if (empty($my_skills)): ?>
          <p style="color:var(--text-muted);font-size:.88rem">No skills added yet. <a href="add_skill.php">Add one →</a></p>
        <?php else: ?>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Skill</th><th>Type</th><th>Exp (yrs)</th></tr></thead>
              <tbody>
              <?php foreach ($my_skills as $s): ?>
                <tr>
                  <td><?= htmlspecialchars($s['Skill_Name']) ?></td>
                  <td><span class="badge <?= $s['Type']==='Can Teach' ? 'badge-teach' : 'badge-learn' ?>"><?= $s['Type'] ?></span></td>
                  <td><?= $s['Experience_Years'] ?></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <div style="margin-top:12px"><a href="skills.php" class="btn btn-outline btn-sm">Manage Skills →</a></div>
        <?php endif; ?>
      </div>

      <!-- Recent Requests -->
      <div class="card">
        <div class="card-title">⇄ Recent Swap Requests</div>
        <?php if (empty($requests)): ?>
          <p style="color:var(--text-muted);font-size:.88rem">No requests yet. <a href="send_request.php">Send one →</a></p>
        <?php else: ?>
          <?php foreach ($requests as $req): ?>
            <div style="border-bottom:1px solid var(--border);padding:10px 0;font-size:.85rem">
              <div style="display:flex;justify-content:space-between;align-items:center">
                <span>
                  <strong style="color:var(--accent)"><?= htmlspecialchars($req['off_skill']) ?></strong>
                  &nbsp;⇄&nbsp;
                  <strong style="color:var(--accent2)"><?= htmlspecialchars($req['req_skill']) ?></strong>
                </span>
                <span class="badge badge-<?= strtolower($req['Status']) ?>"><?= $req['Status'] ?></span>
              </div>
              <div style="color:var(--text-muted);margin-top:3px">
                <?= htmlspecialchars($req['sender_name']) ?> → <?= htmlspecialchars($req['receiver_name']) ?>
              </div>
            </div>
          <?php endforeach; ?>
          <div style="margin-top:12px"><a href="view_requests.php" class="btn btn-outline btn-sm">All Requests →</a></div>
        <?php endif; ?>
      </div>

    </div>
  </main>
</div>
</body>
</html>
