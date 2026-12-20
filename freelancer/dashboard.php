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

// Get stats
$stmt = $pdo->prepare("SELECT COUNT(*) FROM projects WHERE freelancer_id = ? AND status = 'active'");
$stmt->execute([$freelancer_id]);
$active_projects = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM projects WHERE freelancer_id = ? AND status = 'completed'");
$stmt->execute([$freelancer_id]);
$completed_projects = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM proposals WHERE freelancer_id = ?");
$stmt->execute([$freelancer_id]);
$total_proposals = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM proposals WHERE freelancer_id = ? AND status = 'pending'");
$stmt->execute([$freelancer_id]);
$pending_proposals = $stmt->fetchColumn();

// Get active projects
$stmt = $pdo->prepare("
    SELECT p.*, u.name as client_name
    FROM projects p
    JOIN users u ON p.client_id = u.id
    WHERE p.freelancer_id = ? AND p.status = 'active'
    ORDER BY p.created_at DESC
");
$stmt->execute([$freelancer_id]);
$active = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get open projects
$stmt = $pdo->prepare("
    SELECT p.*, u.name as client_name,
    (SELECT COUNT(*) FROM proposals WHERE project_id = p.id AND freelancer_id = ?) as already_applied
    FROM projects p
    JOIN users u ON p.client_id = u.id
    WHERE p.status = 'open'
    ORDER BY p.created_at DESC
    LIMIT 3
");
$stmt->execute([$freelancer_id]);
$open_projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Dashboard - Milestone Hub</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f5f5f5; color: #1a1a2e; }

        .topbar {
            background: linear-gradient(135deg, #1a3533, #316461);
            padding: 0 28px; height: 60px;
            display: flex; align-items: center; justify-content: space-between;
            position: fixed; top: 0; left: 0; right: 0; z-index: 100;
            box-shadow: 0 2px 16px rgba(0,0,0,0.15);
        }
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
        .nav-item { display: flex; align-items: center; gap: 10px; padding: 9px 16px; margin: 0 8px 2px; border-radius: 9px; font-size: 13px; color: #666; text-decoration: none; transition: all 0.15s; }
        .nav-item:hover { background: #f0f9f7; color: #316461; }
        .nav-item.active { background: #e8f5f5; color: #316461; font-weight: 500; }
        .n-icon { width: 28px; height: 28px; border-radius: 7px; background: #f5f5f5; display: flex; align-items: center; justify-content: center; font-size: 13px; flex-shrink: 0; }
        .nav-item.active .n-icon { background: #316461; color: #fff; }

        .main { margin-left: 210px; margin-top: 60px; padding: 26px; }

        /* Welcome */
        .welcome {
            background: linear-gradient(135deg, #316461, #47928e);
            border-radius: 14px; padding: 24px 28px; margin-bottom: 22px;
            display: flex; align-items: center; justify-content: space-between;
            position: relative; overflow: hidden;
        }
              .w-title { font-size: 20px; font-weight: 600; color: #fff; margin-bottom: 5px; position: relative; z-index: 1; }
        .w-sub   { font-size: 13px; color: rgba(255,255,255,0.75); position: relative; z-index: 1; }
        .w-btn   { padding: 10px 22px; background: #fff; color: #316461; border-radius: 9px; text-decoration: none; font-size: 13px; font-weight: 600; position: relative; z-index: 1; white-space: nowrap; }

        /* Stats */
        .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 22px; }
        .stat { background: #fff; border-radius: 12px; padding: 18px; border: 1px solid #eee; }
        .stat-val   { font-size: 28px; font-weight: 700; color: #316461; margin-bottom: 3px; }
        .stat-label { font-size: 12px; color: #999; }

        /* Grid */
        .grid-2 { display: grid; grid-template-columns: 1fr 340px; gap: 18px; }

        /* Section */
        .section-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; }
        .section-title { font-size: 14px; font-weight: 600; color: #1a3533; }
        .section-link  { font-size: 12px; color: #47928e; text-decoration: none; font-weight: 500; }

        /* Project card */
        .p-card { background: #fff; border-radius: 12px; padding: 16px 18px; margin-bottom: 12px; border: 1px solid #eee; border-left: 3px solid #47928e; transition: box-shadow 0.2s; }
        .p-card:hover { box-shadow: 0 4px 16px rgba(0,0,0,0.08); }
        .p-title { font-size: 14px; font-weight: 600; color: #1a3533; margin-bottom: 3px; }
        .p-client{ font-size: 12px; color: #999; margin-bottom: 10px; }

        /* Milestone pipeline */
        .pipeline { display: flex; gap: 4px; margin-bottom: 12px; }
        .pip-step { flex: 1; height: 5px; border-radius: 10px; background: #f0f0f0; }
        .pip-step.done     { background: #47928e; }
        .pip-step.current  { background: #f0c040; }
        .pip-step.locked   { background: #ddd; }

        .p-foot { display: flex; align-items: center; justify-content: space-between; }
        .p-budget { font-size: 13px; font-weight: 600; color: #316461; }
        .btn-sm { padding: 6px 14px; border-radius: 7px; font-size: 12px; text-decoration: none; font-weight: 500; }
        .btn-green { background: linear-gradient(135deg, #47928e, #316461); color: #fff; }
        .btn-outline { background: #f5f5f5; color: #444; border: 1px solid #e0e0e0; }

        /* Open projects */
        .o-card { background: #fff; border-radius: 12px; padding: 14px 16px; margin-bottom: 10px; border: 1px solid #eee; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .o-title  { font-size: 13px; font-weight: 600; color: #1a3533; margin-bottom: 3px; }
        .o-budget { font-size: 12px; color: #999; }
        .badge-applied { background: #e8f5f5; color: #316461; font-size: 11px; padding: 4px 10px; border-radius: 20px; white-space: nowrap; }

        /* Empty */
        .empty { text-align: center; padding: 40px 20px; background: #fff; border-radius: 12px; border: 1px solid #eee; }
        .empty-title { font-size: 14px; font-weight: 600; color: #1a3533; margin-bottom: 6px; }
        .empty-sub   { font-size: 13px; color: #999; }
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
    <a href="dashboard.php" class="nav-item active"><div class="n-icon">D</div> Dashboard</a>
    <a href="browse_project.php" class="nav-item"><div class="n-icon">B</div> Browse projects</a>
    <a href="my_proposals.php" class="nav-item"><div class="n-icon">P</div> My proposals</a>
    <a href="update_milestone.php" class="nav-item"><div class="n-icon">M</div> My milestones</a>
    <div class="s-label">Account</div>
    <a href="../logout.php" class="nav-item"><div class="n-icon">L</div> Logout</a>
</div>

<div class="main">

    <div class="welcome">
        <div>
            <div class="w-title">Welcome back, <?= htmlspecialchars($_SESSION['user_name']) ?></div>
            <div class="w-sub">Here is your current work overview</div>
        </div>
        <a href="browse_project.php" class="w-btn">Browse Projects</a>
    </div>

    <div class="stats">
        <div class="stat">
            <div class="stat-val"><?= $active_projects ?></div>
            <div class="stat-label">Active Projects</div>
        </div>
        <div class="stat">
            <div class="stat-val"><?= $completed_projects ?></div>
            <div class="stat-label">Completed</div>
        </div>
        <div class="stat">
            <div class="stat-val"><?= $total_proposals ?></div>
            <div class="stat-label">Proposals Sent</div>
        </div>
        <div class="stat">
            <div class="stat-val"><?= $pending_proposals ?></div>
            <div class="stat-label">Pending Proposals</div>
        </div>
    </div>

    <div class="grid-2">

        <div>
            <div class="section-head">
                <div class="section-title">Active Projects</div>
                <a href="update_milestone.php" class="section-link">View milestones</a>
            </div>

            <?php if(count($active) == 0): ?>
                <div class="empty">
                    <div class="empty-title">No active projects</div>
                    <div class="empty-sub">Browse open projects and send a proposal to get started.</div>
                </div>
            <?php else: ?>
                <?php foreach($active as $project): ?>
                    <?php
                    $ms_stmt = $pdo->prepare("SELECT * FROM milestones WHERE project_id = ? ORDER BY order_number");
                    $ms_stmt->execute([$project['id']]);
                    $milestones = $ms_stmt->fetchAll(PDO::FETCH_ASSOC);
                    ?>
                    <div class="p-card">
                        <div class="p-title"><?= htmlspecialchars($project['title']) ?></div>
                        <div class="p-client">Client: <?= htmlspecialchars($project['client_name']) ?></div>
                        <div class="pipeline">
                            <?php foreach($milestones as $m): ?>
                                <?php
                                $cls = 'locked';
                                if($m['status'] == 'approved')     $cls = 'done';
                                elseif($m['status'] == 'in_progress' || $m['status'] == 'under_review') $cls = 'current';
                                elseif(!$m['is_locked']) $cls = '';
                                ?>
                                <div class="pip-step <?= $cls ?>"></div>
                            <?php endforeach; ?>
                        </div>
                        <div class="p-foot">
                            <div class="p-budget">Rs. <?= number_format($project['total_budget'], 2) ?></div>
                            <a href="update_milestone.php" class="btn-sm btn-green">View Milestones</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div>
            <div class="section-head">
                <div class="section-title">Open Projects</div>
                <a href="browse_project.php" class="section-link">See all</a>
            </div>

            <?php if(count($open_projects) == 0): ?>
                <div class="empty">
                    <div class="empty-title">No open projects</div>
                    <div class="empty-sub">Check back later for new projects.</div>
                </div>
            <?php else: ?>
                <?php foreach($open_projects as $p): ?>
                    <div class="o-card">
                        <div>
                            <div class="o-title"><?= htmlspecialchars($p['title']) ?></div>
                            <div class="o-budget">Rs. <?= number_format($p['total_budget'], 2) ?> &nbsp;·&nbsp; <?= $p['client_name'] ?></div>
                        </div>
                        <?php if($p['already_applied']): ?>
                            <span class="badge-applied">Applied</span>
                        <?php else: ?>
                            <a href="send_proposal.php?project_id=<?= $p['id'] ?>" class="btn-sm btn-green">Apply</a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>
</div>

</body>
</html>