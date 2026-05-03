<?php
// skills.php – View & delete my skills
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_login();

$uid   = current_user_id();
$msg   = '';
$error = '';

// Delete user skill
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM USER_SKILL WHERE US_ID=? AND User_ID=?");
    $stmt->bind_param('ii', $del_id, $uid);
    $stmt->execute();
    $msg = 'Skill removed.';
}

// Search / filter
$search = trim($_GET['search'] ?? '');
$filter = $_GET['type'] ?? '';

$sql = "
    SELECT us.*, sk.Skill_Name, sk.Category
    FROM USER_SKILL us JOIN SKILL sk ON sk.Skill_ID = us.Skill_ID
    WHERE us.User_ID = ?
";
$params = [$uid];
$types  = 'i';

if ($search) {
    $sql .= " AND sk.Skill_Name LIKE ?";
    $params[] = "%$search%"; $types .= 's';
}
if ($filter === 'teach' || $filter === 'learn') {
    $type_val = $filter === 'teach' ? 'Can Teach' : 'Wants to Learn';
    $sql .= " AND us.Type = ?";
    $params[] = $type_val; $types .= 's';
}
$sql .= " ORDER BY us.Type, sk.Skill_Name";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$skills = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$current_page = 'skills';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Skills – Swap Lab</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="page-wrapper">
  <?php require_once 'includes/nav.php'; ?>

  <main class="main-content">
    <div class="page-header">
      <h1>◈ My Skills</h1>
      <p>Manage your teachable and learnable skills</p>
    </div>

    <?php if ($msg):   ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <!-- Search & Filter -->
    <form method="GET" class="search-bar" style="flex-wrap:wrap;gap:10px">
      <input class="form-control" name="search" placeholder="Search skills…" value="<?= htmlspecialchars($search) ?>" style="max-width:240px">
      <select class="form-control" name="type" style="max-width:160px">
        <option value="">All types</option>
        <option value="teach" <?= $filter==='teach'?'selected':'' ?>>Can Teach</option>
        <option value="learn" <?= $filter==='learn'?'selected':'' ?>>Wants to Learn</option>
      </select>
      <button class="btn btn-outline" type="submit">Filter</button>
      <a href="add_skill.php" class="btn btn-primary">+ Add Skill</a>
    </form>

    <div class="card">
      <?php if (empty($skills)): ?>
        <p style="color:var(--text-muted)">No skills found. <a href="add_skill.php">Add your first skill →</a></p>
      <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>#</th>
                <th>Skill Name</th>
                <th>Category</th>
                <th>Type</th>
                <th>Experience (yrs)</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($skills as $i => $s): ?>
              <tr>
                <td class="mono" style="color:var(--text-muted)"><?= $i+1 ?></td>
                <td><?= htmlspecialchars($s['Skill_Name']) ?></td>
                <td style="color:var(--text-muted)"><?= htmlspecialchars($s['Category']) ?></td>
                <td><span class="badge <?= $s['Type']==='Can Teach'?'badge-teach':'badge-learn' ?>"><?= $s['Type'] ?></span></td>
                <td class="mono"><?= $s['Experience_Years'] ?></td>
                <td>
                  <a href="skills.php?delete=<?= $s['US_ID'] ?>" class="btn btn-danger btn-sm"
                     onclick="return confirm('Remove this skill?')">Delete</a>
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
