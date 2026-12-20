<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../includes/db.php';
session_start();

if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'freelancer'){
    header("Location: ../index.php");
    exit();
}

$freelancer_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT pr.*, p.title as project_title, p.description as project_desc,
    p.total_budget, p.status as project_status, u.name as client_name
    FROM proposals pr
    JOIN projects p ON pr.project_id = p.id
    JOIN users u ON p.client_id = u.id
    WHERE pr.freelancer_id = ?
    ORDER BY pr.created_at DESC
");
$stmt->execute([$freelancer_id]);
$proposals = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total    = count($proposals);
$pending  = 0; $accepted = 0; $rejected = 0;
foreach($proposals as $p){
    if($p['status']=='pending')  $pending++;
    if($p['status']=='accepted') $accepted++;
    if($p['status']=='rejected') $rejected++;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Proposals - Milestone Hub</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f5f5f5; color: #1a1a2e; }

        .topbar { background: linear-gradient(135deg, #1a3533, #316461); padding: 0 28px; height: 60px; display: flex; align-items: center; justify-content: space-between; position: fixed; top: 0; left: 0; right: 0; z-index: 100; box-shadow: 0 2px 16px rgba(0,0,0,0.15); }
        .topbar-left { display: flex; align-items: center; gap: 10px; }
        .logo-mark { width: 32px; height: 32px; border-radius: 8px; background: rgba(255,255,255,0.15); display: flex; align-items: center; justify-content: center; font-size: 15px; font-weight: 700; color: #fff; }
        .logo-name { font-size: 15px; font-weight: 600; color: #fff; }
        .logo-tag  { font-size: 10px; color: rgba(255,255,255,0.55); }
        .topbar-right { display: flex; align-items: center; gap: 14px; }
        .t-name { font-size: 13px; font-weight: 500; color: #fff; }
        .t-role { font-size: 11px; color: rgba(255,255,255,0.55); }
        .t-avatar { width: 34px; height: 34px; border-radius: 50%; background: rgba(255,255,255,0.2); display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 600; color: #fff; }
        .t-logout { padding: 6px 14px; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); border-radius: 7px; color: #fff; font-size: 12px; text-decoration: none; }

        .sidebar { width: 210px; background: #fff; position: fixed; top: 60px; left: 0; bottom: 0; padding: 20px 0; overflow-y: auto; border-right: 1px solid #eee; }
        .s-label { font-size: 10px; font-weight: 600; color: #bbb; text-transform: uppercase; letter-spacing: 1px; padding: 0 20px; margin: 16px 0 6px; }
        .nav-item { display: flex; align-items: center; gap: 10px; padding: 9px 16px; margin: 0 8px 2px; border-radius: 9px; font-size: 13px; color: #666; text-decoration: none; }
        .nav-item:hover { background: #f0f9f7; color: #316461; }
        .nav-item.active { background: #e8f5f5; color: #316461; font-weight: 500; }
        .n-icon { width: 28px; height: 28px; border-radius: 7px; background: #f5f5f5; display: flex; align-items: center; justify-content: center; font-size: 13px; flex-shrink: 0; }
        .nav-item.active .n-icon { background: #316461; color: #fff; }

        .main { margin-left: 210px; margin-top: 60px; padding: 26px; max-width: 900px; }

        .page-header { margin-bottom: 22px; }
        .page-title { font-size: 20px; font-weight: 700; color: #1a3533; }
        .page-sub   { font-size: 13px; color: #999; margin-top: 3px; }

        /* Stats */
        .stats { display: grid; grid-template-columns: repeat(4,1fr); gap: 12px; margin-bottom: 22px; }
        .stat { background: #fff; border-radius: 11px; padding: 16px; border: 1px solid #eee; }
        .stat-val   { font-size: 26px; font-weight: 700; margin-bottom: 3px; }
        .stat-label { font-size: 12px; color: #999; }
        .sv-total   { color: #316461; }
        .sv-pending { color: #92400E; }
        .sv-accepted{ color: #316461; }
        .sv-rejected{ color: #B91C1C; }

        /* Proposal cards */
        .proposal-card { background: #fff; border-radius: 12px; padding: 18px 20px; margin-bottom: 14px; border: 1px solid #eee; border-left: 3px solid #ddd; }
        .proposal-card.pending  { border-left-color: #f0c040; }
        .proposal-card.accepted { border-left-color: #47928e; }
        .proposal-card.rejected { border-left-color: #e57373; opacity: 0.85; }

        .card-head { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 8px; }
        .p-title  { font-size: 15px; font-weight: 600; color: #1a3533; margin-bottom: 3px; }
        .p-client { font-size: 12px; color: #999; }

        .badge { display: inline-block; font-size: 11px; font-weight: 500; padding: 4px 12px; border-radius: 20px; flex-shrink: 0; }
        .b-pending  { background: #FEF3C7; color: #92400E; }
        .b-accepted { background: #e8f5f5; color: #316461; }
        .b-rejected { background: #FEE2E2; color: #B91C1C; }

        .p-meta { display: flex; gap: 16px; margin-bottom: 10px; }
        .meta-item { font-size: 12px; color: #888; }
        .meta-item strong { color: #1a3533; }

        .p-msg { font-size: 13px; color: #555; line-height: 1.6; background: #f8f8f8; padding: 10px 14px; border-radius: 8px; margin-bottom: 10px; border-left: 2px solid #e0e0e0; }

        .status-note { font-size: 12px; padding: 8px 14px; border-radius: 8px; margin-bottom: 10px; }
        .note-accepted { background: #e8f5f5; color: #316461; }
        .note-rejected { background: #FEE2E2; color: #B91C1C; }

        .card-foot { display: flex; align-items: center; justify-content: space-between; padding-top: 10px; border-top: 1px solid #f5f5f5; }
        .p-date { font-size: 11px; color: #bbb; }
        .btn-sm { padding: 6px 14px; border-radius: 7px; font-size: 12px; text-decoration: none; font-weight: 500; }
        .btn-green   { background: linear-gradient(135deg,#47928e,#316461); color: #fff; }
        .btn-outline { background: #f5f5f5; color: #444; }

        .att-link { display: inline-flex; align-items: center; gap: 5px; font-size: 12px; color: #316461; background: #e8f5f5; padding: 5px 12px; border-radius: 6px; text-decoration: none; margin-bottom: 10px; }

        .empty { text-align: center; padding: 60px; background: #fff; border-radius: 12px; border: 1px solid #eee; }
        .empty-title { font-size: 16px; font-weight: 600; color: #1a3533; margin-bottom: 8px; }
        .empty-sub   { font-size: 13px; color: #999; margin-bottom: 20px; }
        .btn-browse  { display: inline-block; padding: 10px 24px; background: linear-gradient(135deg,#47928e,#316461); color: #fff; border-radius: 9px; font-size: 13px; text-decoration: none; font-weight: 500; }
    </style>
</head>
<body>

<div class="topbar">
    <div class="topbar-left">
        <div class="logo-mark">M</div>
        <div>
            <div class="logo-name">Milestone Hub</div>
            <div class="logo-tag">Project Management</div>
        </div>
    </div>
    <div class="topbar-right">
        <div style="text-align:right">
            <div class="t-name"><?= htmlspecialchars($_SESSION['user_name']) ?></div>
            <div class="t-role">Freelancer</div>
        </div>
        <div class="t-avatar"><?= strtoupper(substr($_SESSION['user_name'],0,1)) ?></div>
        <a href="../logout.php" class="t-logout">Logout</a>
    </div>
</div>

<div class="sidebar">
    <div class="s-label">Menu</div>
    <a href="dashboard.php" class="nav-item"><div class="n-icon">D</div> Dashboard</a>
    <a href="browse_project.php" class="nav-item"><div class="n-icon">B</div> Browse projects</a>
    <a href="my_proposals.php" class="nav-item active"><div class="n-icon">P</div> My proposals</a>
    <a href="update_milestone.php" class="nav-item"><div class="n-icon">M</div> My milestones</a>
    <div class="s-label">Account</div>
    <a href="../logout.php" class="nav-item"><div class="n-icon">L</div> Logout</a>
</div>

<div class="main">
    <div class="page-header">
        <div class="page-title">My Proposals</div>
        <div class="page-sub">Track all proposals you have sent</div>
    </div>

    <div class="stats">
        <div class="stat"><div class="stat-val sv-total"><?= $total ?></div><div class="stat-label">Total Sent</div></div>
        <div class="stat"><div class="stat-val sv-pending"><?= $pending ?></div><div class="stat-label">Pending</div></div>
        <div class="stat"><div class="stat-val sv-accepted"><?= $accepted ?></div><div class="stat-label">Accepted</div></div>
        <div class="stat"><div class="stat-val sv-rejected"><?= $rejected ?></div><div class="stat-label">Rejected</div></div>
    </div>

    <?php if($total == 0): ?>
        <div class="empty">
            <div class="empty-title">No proposals sent yet</div>
            <div class="empty-sub">Browse open projects and send your first proposal.</div>
            <a href="browse_project.php" class="btn-browse">Browse Projects</a>
        </div>
    <?php else: ?>
        <?php foreach($proposals as $proposal): ?>
            <div class="proposal-card <?= $proposal['status'] ?>">
                <div class="card-head">
                    <div>
                        <div class="p-title"><?= htmlspecialchars($proposal['project_title']) ?></div>
                        <div class="p-client">Client: <?= htmlspecialchars($proposal['client_name']) ?></div>
                    </div>
                    <span class="badge b-<?= $proposal['status'] ?>"><?= ucfirst($proposal['status']) ?></span>
                </div>

                <div class="p-meta">
                    <div class="meta-item">Budget: <strong>Rs. <?= number_format($proposal['total_budget'],2) ?></strong></div>
                    <div class="meta-item">Project: <strong><?= ucfirst($proposal['project_status']) ?></strong></div>
                </div>

                <div class="p-msg">"<?= htmlspecialchars($proposal['message']) ?>"</div>

                <?php if($proposal['attachment']): ?>
                    <a href="../uploads/<?= $proposal['attachment'] ?>" target="_blank" class="att-link">View attachment</a>
                <?php endif; ?>

                <?php if($proposal['status']=='accepted'): ?>
                    <div class="status-note note-accepted">Your proposal was accepted. Go to My Milestones to start working.</div>
                <?php elseif($proposal['status']=='rejected'): ?>
                    <div class="status-note note-rejected">Your proposal was not selected this time. Keep applying!</div>
                <?php endif; ?>

                <div class="card-foot">
                    <div class="p-date">Submitted <?= date('d M Y h:i A', strtotime($proposal['created_at'])) ?></div>
                    <?php if($proposal['status']=='accepted'): ?>
                        <a href="update_milestone.php" class="btn-sm btn-green">Go to Milestones</a>
                    <?php elseif($proposal['status']=='pending'): ?>
                        <span style="font-size:12px;color:#92400E;font-style:italic">Waiting for client response</span>
                    <?php else: ?>
                        <a href="browse_project.php" class="btn-sm btn-outline">Browse More</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

</body>
</html>