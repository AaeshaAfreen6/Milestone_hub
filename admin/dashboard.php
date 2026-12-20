<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include '../includes/db.php';
session_start();

if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin'){
    header("Location: ../index.php");
    exit();
}

// Handle delete user
// Handle delete user
if(isset($_GET['delete_user'])){

    $uid = (int) $_GET['delete_user'];

    try {
        $pdo->beginTransaction();

        // Make sure the user exists and is not an admin
        $stmt = $pdo->prepare("SELECT id, role FROM users WHERE id = ?");
        $stmt->execute([$uid]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if(!$user || $user['role'] === 'admin'){
            throw new Exception("This user cannot be deleted.");
        }

        /*
         * 1. Get all projects where this user is the client
         *    or freelancer.
         */
        $stmt = $pdo->prepare("
            SELECT id
            FROM projects
            WHERE client_id = ? OR freelancer_id = ?
        ");
        $stmt->execute([$uid, $uid]);
        $project_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

        /*
         * 2. Delete related milestone logs first.
         *    milestone_logs depends on milestones.
         */
        foreach($project_ids as $pid){

            $stmt = $pdo->prepare("
                DELETE FROM milestone_logs
                WHERE milestone_id IN (
                    SELECT id FROM milestones WHERE project_id = ?
                )
            ");
            $stmt->execute([$pid]);
        }

        /*
         * 3. Delete milestones belonging to those projects.
         */
        foreach($project_ids as $pid){

            $stmt = $pdo->prepare("
                DELETE FROM milestones
                WHERE project_id = ?
            ");
            $stmt->execute([$pid]);
        }

        /*
         * 4. Delete proposals belonging to those projects.
         */
        foreach($project_ids as $pid){

            $stmt = $pdo->prepare("
                DELETE FROM proposals
                WHERE project_id = ?
            ");
            $stmt->execute([$pid]);
        }

        /*
         * 5. Delete any other proposals submitted by this freelancer.
         *    This also handles proposals on projects not owned by them.
         */
        $stmt = $pdo->prepare("
            DELETE FROM proposals
            WHERE freelancer_id = ?
        ");
        $stmt->execute([$uid]);

        /*
         * 6. Delete the projects connected to this user.
         */
        foreach($project_ids as $pid){

            $stmt = $pdo->prepare("
                DELETE FROM projects
                WHERE id = ?
            ");
            $stmt->execute([$pid]);
        }

        /*
         * 7. Delete activity logs directly created by this user
         *    if there are any logs whose milestone still exists.
         */
        $stmt = $pdo->prepare("
            DELETE FROM milestone_logs
            WHERE changed_by = ?
        ");
        $stmt->execute([$uid]);

        /*
         * 8. Finally delete the user.
         */
        $stmt = $pdo->prepare("
            DELETE FROM users
            WHERE id = ? AND role != 'admin'
        ");
        $stmt->execute([$uid]);

        $pdo->commit();

        header("Location: dashboard.php?msg=User deleted successfully");
        exit();

    } catch(Exception $e){

        if($pdo->inTransaction()){
            $pdo->rollBack();
        }

        die("Unable to delete user: " . htmlspecialchars($e->getMessage()));
    }
}

// Handle delete project
if(isset($_GET['delete_project'])){
    $pid = $_GET['delete_project'];
    $pdo->prepare("DELETE FROM milestone_logs WHERE milestone_id IN (SELECT id FROM milestones WHERE project_id = ?)")->execute([$pid]);
    $pdo->prepare("DELETE FROM milestones WHERE project_id = ?")->execute([$pid]);
    $pdo->prepare("DELETE FROM proposals WHERE project_id = ?")->execute([$pid]);
    $pdo->prepare("DELETE FROM projects WHERE id = ?")->execute([$pid]);
    header("Location: dashboard.php?msg=Project deleted");
    exit();
}

// Stats
$total_users       = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_clients     = $pdo->query("SELECT COUNT(*) FROM users WHERE role='client'")->fetchColumn();
$total_freelancers = $pdo->query("SELECT COUNT(*) FROM users WHERE role='freelancer'")->fetchColumn();
$total_projects    = $pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn();
$open_projects     = $pdo->query("SELECT COUNT(*) FROM projects WHERE status='open'")->fetchColumn();
$active_projects   = $pdo->query("SELECT COUNT(*) FROM projects WHERE status='active'")->fetchColumn();
$completed         = $pdo->query("SELECT COUNT(*) FROM projects WHERE status='completed'")->fetchColumn();
$total_proposals   = $pdo->query("SELECT COUNT(*) FROM proposals")->fetchColumn();

// Users
$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Projects
$projects = $pdo->query("
    SELECT p.*, u1.name as client_name, u2.name as freelancer_name
    FROM projects p
    JOIN users u1 ON p.client_id = u1.id
    LEFT JOIN users u2 ON p.freelancer_id = u2.id
    ORDER BY p.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Logs
$logs = $pdo->query("
    SELECT 
        ml.*, 
        COALESCE(u.name, 'Deleted User') AS by_name,
        m.title AS ms_title,
        p.title AS proj_title
    FROM milestone_logs ml
    LEFT JOIN users u ON ml.changed_by = u.id
    JOIN milestones m ON ml.milestone_id = m.id
    JOIN projects p ON m.project_id = p.id
    ORDER BY ml.changed_at DESC
    LIMIT 15
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Panel - Milestone Hub</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f5f5f5; color: #1a1a2e; }

        /* TOPBAR */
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

        /* SIDEBAR */
        .sidebar { width: 210px; background: #fff; position: fixed; top: 60px; left: 0; bottom: 0; padding: 20px 0; overflow-y: auto; border-right: 1px solid #eee; }
        .s-label { font-size: 10px; font-weight: 600; color: #bbb; text-transform: uppercase; letter-spacing: 1px; padding: 0 20px; margin: 16px 0 6px; }
        .nav-item { display: flex; align-items: center; gap: 10px; padding: 9px 16px; margin: 0 8px 2px; border-radius: 9px; font-size: 13px; color: #666; text-decoration: none; cursor: pointer; }
        .nav-item:hover { background: #f0f9f7; color: #316461; }
        .nav-item.active { background: #e8f5f5; color: #316461; font-weight: 500; }
        .n-icon { width: 28px; height: 28px; border-radius: 7px; background: #f5f5f5; display: flex; align-items: center; justify-content: center; font-size: 13px; flex-shrink: 0; }
        .nav-item.active .n-icon { background: #316461; color: #fff; }

        /* MAIN */
        .main { margin-left: 210px; margin-top: 60px; padding: 26px; }

        .page-header { margin-bottom: 22px; }
        .page-title { font-size: 20px; font-weight: 700; color: #1a3533; }
        .page-sub   { font-size: 13px; color: #999; margin-top: 3px; }

        /* Alert */
        .alert-success { background: #e8f5f5; color: #316461; padding: 11px 16px; border-radius: 9px; font-size: 13px; margin-bottom: 18px; }

        /* Stats */
        .stats { display: grid; grid-template-columns: repeat(4,1fr); gap: 14px; margin-bottom: 24px; }
        .stat { background: #fff; border-radius: 12px; padding: 18px; border: 1px solid #eee; border-top: 3px solid #e0e0e0; }
        .stat.s1 { border-top-color: #316461; }
        .stat.s2 { border-top-color: #185FA5; }
        .stat.s3 { border-top-color: #47928e; }
        .stat.s4 { border-top-color: #92400E; }
        .stat.s5 { border-top-color: #e57373; }
        .stat.s6 { border-top-color: #534AB7; }
        .stat.s7 { border-top-color: #5F5E5A; }
        .stat.s8 { border-top-color: #2e7d32; }
        .stat-val   { font-size: 28px; font-weight: 700; color: #316461; margin-bottom: 3px; }
        .stat-label { font-size: 12px; color: #999; }

        /* Tabs */
        .tab-bar { display: flex; gap: 4px; background: #eee; padding: 4px; border-radius: 10px; width: fit-content; margin-bottom: 20px; }
        .tab-btn { padding: 8px 20px; border-radius: 8px; font-size: 13px; font-weight: 500; color: #888; cursor: pointer; border: none; background: transparent; font-family: inherit; }
        .tab-btn.active { background: #fff; color: #316461; box-shadow: 0 1px 4px rgba(0,0,0,0.1); }

        .tab-content { display: none; }
        .tab-content.active { display: block; }

        /* Table */
        .data-table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 12px; overflow: hidden; border: 1px solid #eee; }
        .data-table thead tr { background: #316461; }
        .data-table thead th { padding: 12px 14px; font-size: 12px; font-weight: 500; color: #fff; text-align: left; }
        .data-table tbody tr { border-bottom: 1px solid #f5f5f5; transition: background 0.1s; }
        .data-table tbody tr:hover { background: #f8fffe; }
        .data-table tbody tr:last-child { border-bottom: none; }
        .data-table tbody td { padding: 12px 14px; font-size: 13px; color: #444; }

        /* User info */
        .user-cell { display: flex; align-items: center; gap: 10px; }
        .u-avatar { width: 32px; height: 32px; border-radius: 50%; background: linear-gradient(135deg,#47928e,#316461); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; flex-shrink: 0; }
        .u-name  { font-size: 13px; font-weight: 500; color: #1a3533; }
        .u-email { font-size: 11px; color: #999; }

        /* Badges */
        .badge { display: inline-block; font-size: 11px; font-weight: 500; padding: 3px 10px; border-radius: 20px; }
        .b-admin      { background: #e8f5f5; color: #316461; }
        .b-client     { background: #EBF5FB; color: #185FA5; }
        .b-freelancer { background: #FEF3C7; color: #92400E; }
        .b-open       { background: #e8f5f5; color: #316461; }
        .b-active     { background: #E1F5EE; color: #0F6E56; }
        .b-completed  { background: #F1EFE8; color: #5F5E5A; }

        /* Delete btn */
        .btn-del { padding: 5px 12px; background: #FEE2E2; color: #B91C1C; border: none; border-radius: 6px; font-size: 12px; cursor: pointer; font-family: inherit; text-decoration: none; display: inline-block; }
        .btn-del:hover { background: #FECACA; }
        .protected { font-size: 12px; color: #bbb; font-style: italic; }

        /* Logs */
        .log-card { background: #fff; border-radius: 12px; padding: 6px 0; border: 1px solid #eee; }
        .log-item { display: flex; gap: 14px; padding: 13px 18px; border-bottom: 1px solid #f5f5f5; }
        .log-item:last-child { border-bottom: none; }
        .log-dot { width: 8px; height: 8px; border-radius: 50%; background: #47928e; margin-top: 5px; flex-shrink: 0; }
        .log-text { font-size: 13px; color: #444; line-height: 1.5; }
        .log-time { font-size: 11px; color: #bbb; margin-top: 3px; }

        /* Empty */
        .empty-row td { text-align: center; padding: 40px; color: #bbb; font-size: 13px; }
    </style>
</head>
<body>

<div class="topbar">
    <div class="topbar-left">
        <div class="logo-mark">M</div>
        <div>
            <div class="logo-name">Milestone Hub</div>
            <div class="logo-tag">Admin Panel</div>
        </div>
    </div>
    <div class="topbar-right">
        <div style="text-align:right">
            <div class="t-name"><?= htmlspecialchars($_SESSION['user_name']) ?></div>
            <div class="t-role">Administrator</div>
        </div>
        <div class="t-avatar"><?= strtoupper(substr($_SESSION['user_name'],0,1)) ?></div>
        <a href="../logout.php" class="t-logout">Logout</a>
    </div>
</div>

<div class="sidebar">
    <div class="s-label">Admin Menu</div>
    <div class="nav-item active" onclick="showTab('users',this)"><div class="n-icon">U</div> Users</div>
    <div class="nav-item" onclick="showTab('projects',this)"><div class="n-icon">P</div> Projects</div>
    <div class="nav-item" onclick="showTab('logs',this)"><div class="n-icon">L</div> Activity Logs</div>
    <div class="s-label"></div>
    <a href="../landing.php" class="nav-item"><div class="n-icon">H</div> Home</a>
    <a href="../logout.php" class="nav-item"><div class="n-icon">X</div> Logout</a>
</div>

<div class="main">

    <div class="page-header">
        <div class="page-title">Admin Dashboard</div>
        <div class="page-sub">System overview and management</div>
    </div>

    <?php if(isset($_GET['msg'])): ?>
        <div class="alert-success"><?= htmlspecialchars($_GET['msg']) ?></div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats">
        <div class="stat s1"><div class="stat-val"><?= $total_users ?></div><div class="stat-label">Total Users</div></div>
        <div class="stat s2"><div class="stat-val"><?= $total_clients ?></div><div class="stat-label">Clients</div></div>
        <div class="stat s3"><div class="stat-val"><?= $total_freelancers ?></div><div class="stat-label">Freelancers</div></div>
        <div class="stat s4"><div class="stat-val"><?= $total_projects ?></div><div class="stat-label">Total Projects</div></div>
        <div class="stat s5"><div class="stat-val"><?= $open_projects ?></div><div class="stat-label">Open Projects</div></div>
        <div class="stat s6"><div class="stat-val"><?= $active_projects ?></div><div class="stat-label">Active Projects</div></div>
        <div class="stat s7"><div class="stat-val"><?= $completed ?></div><div class="stat-label">Completed</div></div>
        <div class="stat s8"><div class="stat-val"><?= $total_proposals ?></div><div class="stat-label">Proposals</div></div>
    </div>

    <!-- Tab content -->

    <!-- USERS -->
    <div class="tab-content active" id="tab-users">
        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>User</th>
                    <th>Role</th>
                    <th>Registered</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if(count($users)==0): ?>
                    <tr class="empty-row"><td colspan="5">No users found</td></tr>
                <?php else: ?>
                    <?php foreach($users as $u): ?>
                        <tr>
                            <td style="color:#bbb"><?= $u['id'] ?></td>
                            <td>
                                <div class="user-cell">
                                    <div class="u-avatar"><?= strtoupper(substr($u['name'],0,1)) ?></div>
                                    <div>
                                        <div class="u-name"><?= htmlspecialchars($u['name']) ?></div>
                                        <div class="u-email"><?= htmlspecialchars($u['email']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge b-<?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span></td>
                            <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                            <td>
                                <?php if($u['role']!='admin'): ?>
                                    <a href="dashboard.php?delete_user=<?= $u['id'] ?>" class="btn-del" onclick="return confirm('Delete <?= htmlspecialchars($u['name']) ?>?')">Delete</a>
                                <?php else: ?>
                                    <span class="protected">Protected</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- PROJECTS -->
    <div class="tab-content" id="tab-projects">
        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Project Title</th>
                    <th>Client</th>
                    <th>Freelancer</th>
                    <th>Budget</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if(count($projects)==0): ?>
                    <tr class="empty-row"><td colspan="7">No projects found</td></tr>
                <?php else: ?>
                    <?php foreach($projects as $p): ?>
                        <tr>
                            <td style="color:#bbb"><?= $p['id'] ?></td>
                            <td><strong><?= htmlspecialchars($p['title']) ?></strong></td>
                            <td><?= htmlspecialchars($p['client_name']) ?></td>
                            <td><?= $p['freelancer_name'] ? htmlspecialchars($p['freelancer_name']) : '<span style="color:#bbb">—</span>' ?></td>
                            <td>Rs. <?= number_format($p['total_budget'],2) ?></td>
                            <td><span class="badge b-<?= $p['status'] ?>"><?= ucfirst($p['status']) ?></span></td>
                            <td>
                                <a href="dashboard.php?delete_project=<?= $p['id'] ?>" class="btn-del" onclick="return confirm('Delete this project?')">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- LOGS -->
    <div class="tab-content" id="tab-logs">
        <div class="log-card">
            <?php if(count($logs)==0): ?>
                <div style="text-align:center;padding:40px;color:#bbb;font-size:13px">No activity logs yet</div>
            <?php else: ?>
                <?php foreach($logs as $log): ?>
                    <div class="log-item">
                        <div class="log-dot"></div>
                        <div>
                            <div class="log-text">
                                <strong><?= htmlspecialchars($log['by_name']) ?></strong>
                                changed <strong><?= htmlspecialchars($log['ms_title']) ?></strong>
                                from <span style="color:#B91C1C"><?= ucfirst(str_replace('_',' ',$log['old_status'])) ?></span>
                                to <span style="color:#316461;font-weight:500"><?= ucfirst(str_replace('_',' ',$log['new_status'])) ?></span>
                                in <strong><?= htmlspecialchars($log['by_name'] ?? 'Deleted User') ?></strong>
                            </div>
                            <div class="log-time"><?= date('d M Y h:i A', strtotime($log['changed_at'])) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

</div>

<script>
function showTab(name, el){
    document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
    document.getElementById('tab-'+name).classList.add('active');
    el.classList.add('active');
}
</script>

</body>
</html>