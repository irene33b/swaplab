<?php
// view_requests.php – View all swap requests (sent & received) + update status
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_login();

$uid   = current_user_id();
$msg   = '';
$error = '';

// ── Status Update ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $req_id    = (int)$_POST['request_id'];
    $new_status = $_POST['new_status'] ?? '';
    $allowed    = ['Accepted','Rejected','Ongoing','Completed'];

    if (in_array($new_status, $allowed)) {
        // Only receiver can accept/reject; both parties can mark ongoing/completed
        $stmt = $conn->prepare("
            UPDATE SWAP_REQUEST SET Status=?
            WHERE Request_ID=?
              AND (Sender_User_ID=? OR Receiver_User_ID=?)
        ");
        $stmt->bind_param('siii', $new_status, $req_id, $uid, $uid);
        $stmt->execute();

        // Auto-generate sessions when status moves to Accepted/Ongoing
        if (in_array($new_status, ['Accepted','Ongoing'])) {
            // Get session counts
            $sr = $conn->prepare("SELECT Requested_Total_Sessions, Offered_Total_Sessions FROM SWAP_REQUEST WHERE Request_ID=?");
            $sr->bind_param('i', $req_id); $sr->execute();
            $rdata = $sr->get_result()->fetch_assoc();
            $total = max($rdata['Requested_Total_Sessions'], $rdata['Offered_Total_Sessions']);

            // Check existing sessions
            $existing = $conn->prepare("SELECT COUNT(*) FROM SWAP_SESSION WHERE Request_ID=?");
            $existing->bind_param('i', $req_id); $existing->execute();
            $exist_count = $existing->get_result()->fetch_row()[0];

            if ($exist_count === 0 && $total > 0) {
                $ins_sess = $conn->prepare("INSERT INTO SWAP_SESSION (Request_ID, Session_Number, Session_Status) VALUES (?,?,'Scheduled')");
                for ($i = 1; $i <= $total; $i++) {
                    $ins_sess->bind_param('ii', $req_id, $i);
                    $ins_sess->execute();
                }
            }
        }

        // Update reputation on completion
        if ($new_status === 'Completed') {
            $conn->prepare("UPDATE USER SET Reputation_Points = Reputation_Points + 10 WHERE User_ID=?")->bind_param('i',$uid) && true;
            $upd = $conn->prepare("UPDATE USER SET Reputation_Points = Reputation_Points + 10 WHERE User_ID=?");
            $upd->bind_param('i', $uid); $upd->execute();
        }

        $msg = "Status updated to $new_status.";
    }
}

// Delete request (sender only, if pending)
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $del = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM SWAP_REQUEST WHERE Request_ID=? AND Sender_User_ID=? AND Status='Pending'");
    $stmt->bind_param('ii', $del, $uid);
    $stmt->execute();
    $msg = 'Request deleted.';
}

// Filter
$filter_tab = $_GET['tab'] ?? 'all';
$status_f   = $_GET['status'] ?? '';

$where_parts = ["(sr.Sender_User_ID=? OR sr.Receiver_User_ID=?)"];
$params = [$uid, $uid];
$types  = 'ii';

if ($filter_tab === 'sent') {
    $where_parts = ["sr.Sender_User_ID=?"]; $params = [$uid]; $types = 'i';
}
if ($filter_tab === 'received') {
    $where_parts = ["sr.Receiver_User_ID=?"]; $params = [$uid]; $types = 'i';
}
if ($status_f) {
    $where_parts[] = "sr.Status=?"; $params[] = $status_f; $types .= 's';
}

$sql = "
    SELECT sr.*, 
           s.Anon_Name AS sender_name, rec.Anon_Name AS receiver_name,
           sk_req.Skill_Name AS req_skill, sk_off.Skill_Name AS off_skill
    FROM SWAP_REQUEST sr
    JOIN USER s   ON s.User_ID   = sr.Sender_User_ID
    JOIN USER rec ON rec.User_ID = sr.Receiver_User_ID
    JOIN SKILL sk_req ON sk_req.Skill_ID = sr.Requested_Skill_ID
    JOIN SKILL sk_off ON sk_off.Skill_ID = sr.Offered_Skill_ID
    WHERE " . implode(' AND ', $where_parts) . "
    ORDER BY sr.Timestamp DESC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$current_page = 'view_requests';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Swap Requests – Swap Lab</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="page-wrapper">
  <?php require_once 'includes/nav.php'; ?>

  <main class="main-content">
    <div class="page-header">
      <h1>☰ Swap Requests</h1>
      <p>Manage all your incoming and outgoing swap requests</p>
    </div>

    <?php if ($msg):   ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <!-- Filter Tabs -->
    <div style="display:flex;gap:10px;margin-bottom:18px;flex-wrap:wrap">
      <?php foreach (['all'=>'All','sent'=>'Sent','received'=>'Received'] as $k=>$v): ?>
        <a href="?tab=<?= $k ?>" class="btn <?= $filter_tab===$k?'btn-primary':'btn-outline' ?> btn-sm"><?= $v ?></a>
      <?php endforeach; ?>
      <span style="flex:1"></span>
      <form method="GET" style="display:flex;gap:8px">
        <input type="hidden" name="tab" value="<?= htmlspecialchars($filter_tab) ?>">
        <select class="form-control" name="status" style="max-width:150px">
          <option value="">All statuses</option>
          <?php foreach (['Pending','Accepted','Ongoing','Completed','Rejected'] as $s): ?>
            <option <?= $status_f===$s?'selected':'' ?>><?= $s ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn btn-outline btn-sm" type="submit">Filter</button>
      </form>
      <a href="send_request.php" class="btn btn-primary btn-sm">+ New Request</a>
    </div>

    <div class="card">
      <?php if (empty($requests)): ?>
        <p style="color:var(--text-muted)">No requests found.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>#ID</th>
                <th>From → To</th>
                <th>Offering</th>
                <th>Requesting</th>
                <th>Sessions</th>
                <th>Status</th>
                <th>Date</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($requests as $req): ?>
              <tr>
                <td class="mono" style="color:var(--text-muted)">#<?= $req['Request_ID'] ?></td>
                <td>
                  <span style="color:var(--accent)"><?= htmlspecialchars($req['sender_name']) ?></span>
                  <span style="color:var(--text-muted)"> → </span>
                  <span style="color:var(--accent2)"><?= htmlspecialchars($req['receiver_name']) ?></span>
                  <?php if ($req['Sender_User_ID'] == $uid): ?>
                    <span class="badge badge-pending" style="font-size:.65rem;padding:1px 6px;margin-left:4px">you sent</span>
                  <?php else: ?>
                    <span class="badge badge-accepted" style="font-size:.65rem;padding:1px 6px;margin-left:4px">incoming</span>
                  <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($req['off_skill']) ?></td>
                <td><?= htmlspecialchars($req['req_skill']) ?></td>
                <td class="mono"><?= $req['Offered_Total_Sessions'] ?> / <?= $req['Requested_Total_Sessions'] ?></td>
                <td><span class="badge badge-<?= strtolower($req['Status']) ?>"><?= $req['Status'] ?></span></td>
                <td style="color:var(--text-muted);font-size:.8rem"><?= date('d M Y', strtotime($req['Timestamp'])) ?></td>
                <td>
                  <div style="display:flex;gap:6px;flex-wrap:wrap">
                    <!-- Status Update Form -->
                    <?php
                    $allowed_transitions = [];
                    if ($req['Receiver_User_ID'] == $uid && $req['Status'] === 'Pending') {
                        $allowed_transitions = ['Accepted','Rejected'];
                    }
                    if (in_array($req['Status'], ['Accepted']) && ($req['Sender_User_ID']==$uid || $req['Receiver_User_ID']==$uid)) {
                        $allowed_transitions[] = 'Ongoing';
                    }
                    if ($req['Status'] === 'Ongoing') {
                        $allowed_transitions[] = 'Completed';
                    }
                    foreach ($allowed_transitions as $t):
                        $cls = $t==='Rejected'?'btn-danger':'btn-outline';
                    ?>
                    <form method="POST" style="display:inline">
                      <input type="hidden" name="request_id" value="<?= $req['Request_ID'] ?>">
                      <input type="hidden" name="new_status" value="<?= $t ?>">
                      <button class="btn <?= $cls ?> btn-sm" name="update_status" value="1"
                              onclick="return confirm('Mark as <?= $t ?>?')"><?= $t ?></button>
                    </form>
                    <?php endforeach; ?>

                    <a href="sessions.php?request_id=<?= $req['Request_ID'] ?>" class="btn btn-outline btn-sm">Sessions</a>

                    <!-- Delete if sender + pending -->
                    <?php if ($req['Sender_User_ID'] == $uid && $req['Status'] === 'Pending'): ?>
                      <a href="view_requests.php?delete=<?= $req['Request_ID'] ?>" class="btn btn-danger btn-sm"
                         onclick="return confirm('Delete this request?')">✕</a>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </main>
</div>
</body>
</html>
