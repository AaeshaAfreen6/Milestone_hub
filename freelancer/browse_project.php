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
$search = trim($_GET['search'] ?? '');

$query = "
    SELECT p.*, u.name as client_name,
    (SELECT COUNT(*) FROM proposals WHERE project_id = p.id) as proposal_count,
    (SELECT COUNT(*) FROM proposals WHERE project_id = p.id AND freelancer_id = ?) as already_applied
    FROM projects p
    JOIN users u ON p.client_id = u.id
    WHERE p.status = 'open'
";
$params = [$freelancer_id];

if(!empty($search)){
    $query .= " AND p.title LIKE ?";
    $params[] = "%$search%";
}

$query .= " ORDER BY p.created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Browse Projects - Milestone Hub</title>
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
        .nav-item { display: flex; align-items: center; gap: 10px; padding: 9px 16px; margin: 0 8px 2px; border-radius: 9px; font-size: 13px; color: #666; text-decoration: none; transition: all 0.15s; }
        .nav-item:hover { background: #f0f9f7; color: #316461; }
        .nav-item.active { background: #e8f5f5; color: #316461; font-weight: 500; }
        .n-icon { width: 28px; height: 28px; border-radius: 7px; background: #f5f5f5; display: flex; align-items: center; justify-content: center; font-size: 13px; flex-shrink: 0; }
        .nav-item.active .n-icon { background: #316461; color: #fff; }

        .main { margin-left: 210px; margin-top: 60px; padding: 26px; }

        .page-header { margin-bottom: 20px; }
        .page-title { font-size: 20px; font-weight: 700; color: #1a3533; }
        .page-sub   { font-size: 13px; color: #999; margin-top: 3px; }

        /* Search */
        .search-bar { background: #fff; border-radius: 11px; padding: 12px 16px; margin-bottom: 18px; display: flex; align-items: center; gap: 10px; border: 1px solid #eee; }
        .search-bar input { flex: 1; border: none; outline: none; font-size: 14px; color: #1a1a2e; font-family: inherit; background: transparent; }
        .search-bar button { padding: 7px 18px; background: linear-gradient(135deg, #47928e, #316461); border: none; border-radius: 7px; color: #fff; font-size: 13px; cursor: pointer; font-family: inherit; }

        .result-count { font-size: 13px; color: #999; margin-bottom: 14px; }
        .result-count span { font-weight: 600; color: #316461; }

        /* Project cards */
        .project-card { background: #fff; border-radius: 12px; padding: 20px; margin-bottom: 14px; border: 1px solid #eee; transition: box-shadow 0.2s; }
        .project-card:hover { box-shadow: 0 4px 16px rgba(0,0,0,0.08); }

        .card-head { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 8px; }
        .p-title  { font-size: 15px; font-weight: 600; color: #1a3533; margin-bottom: 3px; }
        .p-client { font-size: 12px; color: #999; }
        .p-desc   { font-size: 13px; color: #555; line-height: 1.6; margin-bottom: 14px; }

        .badge-open { background: #e8f5f5; color: #316461; font-size: 11px; font-weight: 500; padding: 4px 12px; border-radius: 20px; }

        .meta-row { display: flex; gap: 20px; margin-bottom: 12px; }
        .meta-item { font-size: 12px; color: #888; }
        .meta-item strong { color: #1a3533; font-weight: 600; }

        /* Milestone pills */
        .ms-pills { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 14px; }
        .ms-pill  { background: #e8f5f5; color: #316461; font-size: 11px; font-weight: 500; padding: 4px 12px; border-radius: 20px; }

        .card-foot { display: flex; align-items: center; justify-content: space-between; padding-top: 12px; border-top: 1px solid #f5f5f5; }
        .p-budget { font-size: 14px; font-weight: 700; color: #316461; }

        .btn-apply   { padding: 8px 20px; background: linear-gradient(135deg, #47928e, #316461); color: #fff; border-radius: 8px; font-size: 13px; font-weight: 500; text-decoration: none; }
        .btn-applied { padding: 8px 20px; background: #e8f5f5; color: #316461; border-radius: 8px; font-size: 13px; font-weight: 500; }

        .empty { text-align: center; padding: 60px 20px; background: #fff; border-radius: 12px; border: 1px solid #eee; }
        .empty-title { font-size: 16px; font-weight: 600; color: #1a3533; margin-bottom: 8px; }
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
    <a href="dashboard.php" class="nav-item"><div class="n-icon">D</div> Dashboard</a>
    <a href="browse_project.php" class="nav-item active"><div class="n-icon">B</div> Browse projects</a>
    <a href="my_proposals.php" class="nav-item"><div class="n-icon">P</div> My proposals</a>
    <a href="update_milestone.php" class="nav-item"><div class="n-icon">M</div> My milestones</a>
    <div class="s-label">Account</div>
    <a href="../logout.php" class="nav-item"><div class="n-icon">L</div> Logout</a>
</div>

<div class="main">
    <div class="page-header">
        <div class="page-title">Browse Projects</div>
        <div class="page-sub">Find open projects and send your proposal</div>
    </div>

    <form method="GET">
        <div class="search-bar">
            <span style="font-size:14px;color:#bbb">&#128269;</span>
            <input type="text" name="search" placeholder="Search projects by title..." value="<?= htmlspecialchars($search) ?>"/>
            <button type="submit">Search</button>
            <?php if(!empty($search)): ?>
                <a href="browse_project.php" style="font-size:12px;color:#999;text-decoration:none">Clear</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="result-count">Showing <span><?= count($projects) ?></span> open project(s)</div>

    <?php if(count($projects) == 0): ?>
        <div class="empty">
            <div class="empty-title">No open projects found</div>
            <div class="empty-sub">Check back later or try a different search term.</div>
        </div>
    <?php else: ?>
        <?php foreach($projects as $p): ?>
            <?php
            $ms_stmt = $pdo->prepare("SELECT title FROM milestones WHERE project_id = ? ORDER BY order_number");
            $ms_stmt->execute([$p['id']]);
            $milestones = $ms_stmt->fetchAll(PDO::FETCH_ASSOC);
            ?>
            <div class="project-card">
                <div class="card-head">
                    <div>
                        <div class="p-title"><?= htmlspecialchars($p['title']) ?></div>
                        <div class="p-client">Posted by <?= htmlspecialchars($p['client_name']) ?></div>
                    </div>
                    <span class="badge-open">Open</span>
                </div>

                <div class="p-desc"><?= htmlspecialchars(substr($p['description'], 0, 160)) ?>...</div>

                <div class="meta-row">
                    <div class="meta-item">Budget: <strong>Rs. <?= number_format($p['total_budget'], 2) ?></strong></div>
                    <div class="meta-item">Proposals: <strong><?= $p['proposal_count'] ?></strong></div>
                    <div class="meta-item">Posted: <strong><?= date('d M Y', strtotime($p['created_at'])) ?></strong></div>
                </div>

                <?php if(count($milestones) > 0): ?>
                    <div class="ms-pills">
                        <?php foreach($milestones as $m): ?>
                            <span class="ms-pill"><?= htmlspecialchars($m['title']) ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="card-foot">
                    <div class="p-budget">Rs. <?= number_format($p['total_budget'], 2) ?></div>
                    <?php if($p['already_applied']): ?>
                        <span class="btn-applied">Proposal Sent</span>
                    <?php else: ?>
                        <a href="send_proposal.php?project_id=<?= $p['id'] ?>" class="btn-apply">Send Proposal</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

</body>
</html>