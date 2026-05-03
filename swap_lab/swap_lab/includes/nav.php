<?php
// includes/nav.php – Sidebar navigation partial
// Usage: require_once 'includes/nav.php';  (after require auth + db)
// $current_page should be set before including, e.g. $current_page = 'dashboard';
$current_page = $current_page ?? '';
?>
<aside class="sidebar">
  <div class="sidebar-logo">
    <div class="logo-text">⟨ SwapLab ⟩</div>
    <div class="logo-sub">Skill Exchange</div>
  </div>

  <div class="sidebar-user">
    Logged in as<br>
    <strong><?= htmlspecialchars(current_anon_name()) ?></strong>
  </div>

  <div class="nav-section-label">Main</div>
  <a href="dashboard.php" class="nav-link <?= $current_page==='dashboard'?'active':'' ?>">
    <span class="icon">⬡</span> Dashboard
  </a>

  <div class="nav-section-label">Skills</div>
  <a href="skills.php" class="nav-link <?= $current_page==='skills'?'active':'' ?>">
    <span class="icon">◈</span> My Skills
  </a>
  <a href="add_skill.php" class="nav-link <?= $current_page==='add_skill'?'active':'' ?>">
    <span class="icon">+</span> Add Skill
  </a>

  <div class="nav-section-label">Swaps</div>
  <a href="send_request.php" class="nav-link <?= $current_page==='send_request'?'active':'' ?>">
    <span class="icon">⇄</span> Send Request
  </a>
  <a href="view_requests.php" class="nav-link <?= $current_page==='view_requests'?'active':'' ?>">
    <span class="icon">☰</span> View Requests
  </a>

  <div class="nav-section-label">Sessions</div>
  <a href="sessions.php" class="nav-link <?= $current_page==='sessions'?'active':'' ?>">
    <span class="icon">◷</span> Sessions
  </a>
  <a href="feedback.php" class="nav-link <?= $current_page==='feedback'?'active':'' ?>">
    <span class="icon">★</span> Feedback
  </a>

  <div class="sidebar-footer">
    <a href="logout.php">⏻ Logout</a>
  </div>
</aside>
