<?php
// add_skill.php – Add a new skill to user profile
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_login();

$uid   = current_user_id();
$msg   = '';
$error = '';

// Fetch all skills from SKILL table for dropdown
$all_skills = $conn->query("SELECT * FROM SKILL ORDER BY Category, Skill_Name")->fetch_all(MYSQLI_ASSOC);

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_existing') {
        // Add existing skill to user
        $skill_id = (int)($_POST['skill_id'] ?? 0);
        $type     = $_POST['type'] ?? '';
        $exp      = floatval($_POST['experience_years'] ?? 0);

        if (!$skill_id || !in_array($type, ['Can Teach', 'Wants to Learn'])) {
            $error = 'Please select a skill and type.';
        } else {
            // Check duplicate
            $chk = $conn->prepare("SELECT US_ID FROM USER_SKILL WHERE User_ID=? AND Skill_ID=? AND Type=?");
            $chk->bind_param('iis', $uid, $skill_id, $type);
            $chk->execute();
            if ($chk->get_result()->num_rows > 0) {
                $error = 'You already have this skill listed with that type.';
            } else {
                $ins = $conn->prepare("INSERT INTO USER_SKILL (User_ID,Skill_ID,Type,Experience_Years) VALUES (?,?,?,?)");
                $ins->bind_param('iisd', $uid, $skill_id, $type, $exp);
                $ins->execute();
                $msg = 'Skill added successfully!';
            }
        }
    } elseif ($action === 'create_new') {
        // Create a brand-new skill and add it
        $skill_name = trim($_POST['skill_name'] ?? '');
        $category   = trim($_POST['category']   ?? '');
        $type       = $_POST['type_new']         ?? '';
        $exp        = floatval($_POST['exp_new'] ?? 0);

        if (!$skill_name || !in_array($type, ['Can Teach', 'Wants to Learn'])) {
            $error = 'Skill name and type are required.';
        } else {
            // Insert into SKILL
            $ins = $conn->prepare("INSERT INTO SKILL (Skill_Name, Category) VALUES (?,?)");
            $ins->bind_param('ss', $skill_name, $category);
            $ins->execute();
            $new_id = $ins->insert_id;

            // Link to USER_SKILL
            $ins2 = $conn->prepare("INSERT INTO USER_SKILL (User_ID,Skill_ID,Type,Experience_Years) VALUES (?,?,?,?)");
            $ins2->bind_param('iisd', $uid, $new_id, $type, $exp);
            $ins2->execute();
            $msg = "New skill '$skill_name' created and added to your profile!";

            // Refresh skills list
            $all_skills = $conn->query("SELECT * FROM SKILL ORDER BY Category, Skill_Name")->fetch_all(MYSQLI_ASSOC);
        }
    }
}

$current_page = 'add_skill';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Add Skill – Swap Lab</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="page-wrapper">
  <?php require_once 'includes/nav.php'; ?>

  <main class="main-content">
    <div class="page-header">
      <h1>+ Add Skill</h1>
      <p>Pick an existing skill from the library or create a new one</p>
    </div>

    <?php if ($msg):   ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">

      <!-- Add from Library -->
      <div class="card">
        <div class="card-title">◈ Add from Skill Library</div>
        <form method="POST">
          <input type="hidden" name="action" value="add_existing">
          <div class="form-group">
            <label>Select Skill</label>
            <select class="form-control" name="skill_id" required>
              <option value="">— Choose a skill —</option>
              <?php
              $cat = '';
              foreach ($all_skills as $sk):
                if ($sk['Category'] !== $cat):
                  if ($cat) echo '</optgroup>';
                  $cat = $sk['Category'];
                  echo '<optgroup label="' . htmlspecialchars($cat) . '">';
                endif;
              ?>
                <option value="<?= $sk['Skill_ID'] ?>"><?= htmlspecialchars($sk['Skill_Name']) ?></option>
              <?php endforeach; if ($cat) echo '</optgroup>'; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Type</label>
            <select class="form-control" name="type" required>
              <option value="Can Teach">Can Teach</option>
              <option value="Wants to Learn">Wants to Learn</option>
            </select>
          </div>
          <div class="form-group">
            <label>Experience Years</label>
            <input class="form-control" type="number" name="experience_years" min="0" max="50" step="0.5" value="0">
          </div>
          <button class="btn btn-primary" type="submit">Add to Profile →</button>
        </form>
      </div>

      <!-- Create New Skill -->
      <div class="card">
        <div class="card-title">✦ Create New Skill</div>
        <form method="POST">
          <input type="hidden" name="action" value="create_new">
          <div class="form-group">
            <label>Skill Name *</label>
            <input class="form-control" type="text" name="skill_name" placeholder="e.g. Rust Programming" required>
          </div>
          <div class="form-group">
            <label>Category</label>
            <input class="form-control" type="text" name="category" placeholder="e.g. Technology">
          </div>
          <div class="form-group">
            <label>Type</label>
            <select class="form-control" name="type_new" required>
              <option value="Can Teach">Can Teach</option>
              <option value="Wants to Learn">Wants to Learn</option>
            </select>
          </div>
          <div class="form-group">
            <label>Experience Years</label>
            <input class="form-control" type="number" name="exp_new" min="0" max="50" step="0.5" value="0">
          </div>
          <button class="btn btn-primary" type="submit">Create & Add →</button>
        </form>
      </div>

    </div>

    <!-- Skill Library Preview -->
    <div class="card" style="margin-top:20px">
      <div class="card-title">📚 Skill Library (<?= count($all_skills) ?> skills)</div>
      <div class="skill-list">
        <?php foreach ($all_skills as $sk): ?>
          <span class="skill-pill"><?= htmlspecialchars($sk['Skill_Name']) ?> <span style="color:var(--text-muted);font-size:.75em"><?= htmlspecialchars($sk['Category']) ?></span></span>
        <?php endforeach; ?>
      </div>
    </div>

  </main>
</div>
</body>
</html>
