<?php
// send_request.php – Send a swap request to another user
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_login();

$uid   = current_user_id();
$msg   = '';
$error = '';

// Fetch other users (not me)
$users = $conn->prepare("SELECT User_ID, Anon_Name, Department FROM USER WHERE User_ID != ? ORDER BY Anon_Name");
$users->bind_param('i', $uid);
$users->execute();
$other_users = $users->get_result()->fetch_all(MYSQLI_ASSOC);

// My skills I can offer (Can Teach)
$my_teach = $conn->prepare("
    SELECT us.Skill_ID, sk.Skill_Name FROM USER_SKILL us
    JOIN SKILL sk ON sk.Skill_ID = us.Skill_ID
    WHERE us.User_ID=? AND us.Type='Can Teach'
");
$my_teach->bind_param('i', $uid);
$my_teach->execute();
$offer_skills = $my_teach->get_result()->fetch_all(MYSQLI_ASSOC);

// All skills (for requesting)
$all_skills = $conn->query("SELECT * FROM SKILL ORDER BY Skill_Name")->fetch_all(MYSQLI_ASSOC);

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $receiver_id   = (int)($_POST['receiver_id']       ?? 0);
    $req_skill_id  = (int)($_POST['requested_skill_id'] ?? 0);
    $off_skill_id  = (int)($_POST['offered_skill_id']   ?? 0);
    $req_sessions  = (int)($_POST['requested_sessions'] ?? 1);
    $off_sessions  = (int)($_POST['offered_sessions']   ?? 1);

    if (!$receiver_id || !$req_skill_id || !$off_skill_id) {
        $error = 'Please fill in all required fields.';
    } elseif ($receiver_id === $uid) {
        $error = 'You cannot send a request to yourself.';
    } elseif ($req_sessions < 1 || $off_sessions < 1) {
        $error = 'Sessions must be at least 1.';
    } else {
        $ins = $conn->prepare("
            INSERT INTO SWAP_REQUEST
              (Sender_User_ID, Receiver_User_ID, Requested_Skill_ID, Offered_Skill_ID,
               Requested_Total_Sessions, Offered_Total_Sessions, Status)
            VALUES (?,?,?,?,?,?,'Pending')
        ");
        $ins->bind_param('iiiiii', $uid, $receiver_id, $req_skill_id, $off_skill_id, $req_sessions, $off_sessions);
        if ($ins->execute()) {
            $msg = 'Swap request sent successfully!';
        } else {
            $error = 'Failed to send request. Please try again.';
        }
    }
}

$current_page = 'send_request';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Send Swap Request – Swap Lab</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="page-wrapper">
  <?php require_once 'includes/nav.php'; ?>

  <main class="main-content">
    <div class="page-header">
      <h1>⇄ Send Swap Request</h1>
      <p>Propose a skill exchange with another user</p>
    </div>

    <?php if ($msg):   ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <div style="display:grid;grid-template-columns:2fr 1fr;gap:20px">

      <div class="card">
        <div class="card-title">⇄ New Swap Request</div>
        <form method="POST" id="swap-form">

          <div class="form-group">
            <label>Send To (Receiver) *</label>
            <select class="form-control" name="receiver_id" id="receiver_id" required onchange="loadReceiverSkills()">
              <option value="">— Select a user —</option>
              <?php foreach ($other_users as $u): ?>
                <option value="<?= $u['User_ID'] ?>"><?= htmlspecialchars($u['Anon_Name']) ?>
                  <?= $u['Department'] ? '(' . htmlspecialchars($u['Department']) . ')' : '' ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Skill I'm Offering *</label>
              <?php if (empty($offer_skills)): ?>
                <p class="alert alert-error">You need to add skills you "Can Teach" first. <a href="add_skill.php">Add skill →</a></p>
              <?php else: ?>
                <select class="form-control" name="offered_skill_id" required>
                  <option value="">— My teachable skill —</option>
                  <?php foreach ($offer_skills as $sk): ?>
                    <option value="<?= $sk['Skill_ID'] ?>"><?= htmlspecialchars($sk['Skill_Name']) ?></option>
                  <?php endforeach; ?>
                </select>
              <?php endif; ?>
            </div>
            <div class="form-group">
              <label>Skill I'm Requesting *</label>
              <select class="form-control" name="requested_skill_id" id="requested_skill_id" required>
                <option value="">— Select receiver first —</option>
                <?php foreach ($all_skills as $sk): ?>
                  <option value="<?= $sk['Skill_ID'] ?>" class="all-skill"><?= htmlspecialchars($sk['Skill_Name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Sessions I'll Provide</label>
              <input class="form-control" type="number" name="offered_sessions" min="1" max="20" value="3">
              <small style="color:var(--text-muted);font-size:.77rem">How many sessions you'll teach</small>
            </div>
            <div class="form-group">
              <label>Sessions I Want</label>
              <input class="form-control" type="number" name="requested_sessions" min="1" max="20" value="3">
              <small style="color:var(--text-muted);font-size:.77rem">How many sessions you'll receive</small>
            </div>
          </div>

          <button class="btn btn-primary" type="submit" <?= empty($offer_skills)?'disabled':'' ?>>
            Send Request →
          </button>
        </form>
      </div>

      <!-- Receiver info panel -->
      <div class="card" id="receiver-panel" style="opacity:.4">
        <div class="card-title">👤 Receiver Skills</div>
        <div id="receiver-skills-content">
          <p style="color:var(--text-muted);font-size:.85rem">Select a user to see their skills.</p>
        </div>
      </div>

    </div>
  </main>
</div>

<script>
// Preload all user skills as JSON for client-side display
const userSkillsMap = <?php
    $map = [];
    foreach ($other_users as $u) {
        $uid2 = $u['User_ID'];
        $q = $conn->prepare("
            SELECT sk.Skill_Name, us.Type, us.Experience_Years
            FROM USER_SKILL us JOIN SKILL sk ON sk.Skill_ID=us.Skill_ID
            WHERE us.User_ID=?
        ");
        $q->bind_param('i', $uid2);
        $q->execute();
        $map[$uid2] = $q->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    echo json_encode($map);
?>;

function loadReceiverSkills() {
    const receiverId = document.getElementById('receiver_id').value;
    const panel  = document.getElementById('receiver-panel');
    const content = document.getElementById('receiver-skills-content');

    if (!receiverId || !userSkillsMap[receiverId]) {
        panel.style.opacity = '.4';
        content.innerHTML = '<p style="color:var(--text-muted);font-size:.85rem">Select a user to see their skills.</p>';
        return;
    }

    panel.style.opacity = '1';
    const skills = userSkillsMap[receiverId];

    if (!skills.length) {
        content.innerHTML = '<p style="color:var(--text-muted);font-size:.85rem">This user has no skills listed.</p>';
        return;
    }

    let html = '<div style="display:flex;flex-direction:column;gap:8px">';
    skills.forEach(s => {
        const cls = s.Type === 'Can Teach' ? 'badge-teach' : 'badge-learn';
        html += `<div style="font-size:.85rem;display:flex;justify-content:space-between;align-items:center">
            <span>${s.Skill_Name}</span>
            <span class="badge ${cls}" style="font-size:.68rem">${s.Type}</span>
        </div>`;
    });
    html += '</div>';
    content.innerHTML = html;
}
</script>
</body>
</html>
