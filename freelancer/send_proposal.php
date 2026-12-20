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
$project_id    = $_GET['project_id'] ?? null;
$error         = "";
$success       = "";

if(!$project_id){ header("Location: browse_project.php"); exit(); }

$stmt = $pdo->prepare("SELECT p.*,u.name as client_name FROM projects p JOIN users u ON p.client_id=u.id WHERE p.id=?");
$stmt->execute([$project_id]);
$project = $stmt->fetch(PDO::FETCH_ASSOC);
if(!$project || $project['status']!='open'){ header("Location: browse_project.php"); exit(); }

$ms = $pdo->prepare("SELECT * FROM milestones WHERE project_id=? ORDER BY order_number");
$ms->execute([$project_id]);
$milestones = $ms->fetchAll(PDO::FETCH_ASSOC);

if($_SERVER['REQUEST_METHOD']=='POST'){
    $message = trim($_POST['message']);

    $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM projects WHERE freelancer_id=? AND status='active'");
    $stmt2->execute([$freelancer_id]);
    if($stmt2->fetchColumn() >= 3){
        $error = "You already have 3 active projects. Complete one before applying for a new one.";
    } else {
        $check = $pdo->prepare("SELECT id FROM proposals WHERE project_id=? AND freelancer_id=?");
        $check->execute([$project_id,$freelancer_id]);
        if($check->rowCount() > 0){
            $error = "You have already sent a proposal for this project.";
        } else {
            $attachment = null;
            if(isset($_FILES['attachment']) && $_FILES['attachment']['error']==0){
                $file     = $_FILES['attachment'];
                $file_ext = strtolower(pathinfo($file['name'],PATHINFO_EXTENSION));
                $allowed  = ['pdf','doc','docx'];
                if(!in_array($file_ext,$allowed)){
                    $error = "Only PDF and Word files are allowed.";
                } elseif($file['size'] > 5*1024*1024){
                    $error = "File size must be less than 5MB.";
                } else {
                    $new_name = time().'_'.$freelancer_id.'.'.$file_ext;
                    if(move_uploaded_file($file['tmp_name'],'../uploads/'.$new_name)){
                        $attachment = $new_name;
                    } else {
                        $error = "Failed to upload file. Please try again.";
                    }
                }
            }
            if(empty($error)){
                $stmt3 = $pdo->prepare("INSERT INTO proposals(project_id,freelancer_id,message,attachment,status)VALUES(?,?,?,?,'pending')");
                $stmt3->execute([$project_id,$freelancer_id,$message,$attachment]);
                $success = "Proposal sent successfully!";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Send Proposal - Milestone Hub</title>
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

        .main { margin-left: 210px; margin-top: 60px; padding: 26px; }

        .wrapper { max-width: 780px; }

        .page-header { margin-bottom: 22px; }
        .page-title { font-size: 20px; font-weight: 700; color: #1a3533; }
        .page-sub   { font-size: 13px; color: #999; margin-top: 3px; }

        /* Project info */
        .project-info { background: linear-gradient(135deg, #316461, #47928e); border-radius: 12px; padding: 20px 24px; margin-bottom: 18px; }
        .pi-title  { font-size: 17px; font-weight: 600; color: #fff; margin-bottom: 5px; }
        .pi-client { font-size: 13px; color: rgba(255,255,255,0.75); margin-bottom: 12px; }
        .pi-meta   { display: flex; gap: 20px; }
        .pi-meta-item { font-size: 12px; color: rgba(255,255,255,0.7); }
        .pi-meta-item strong { color: #fff; }

        /* Milestones table */
        .ms-table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 12px; overflow: hidden; border: 1px solid #eee; margin-bottom: 18px; }
        .ms-table thead tr { background: #316461; }
        .ms-table thead th { padding: 11px 14px; font-size: 12px; font-weight: 500; color: #fff; text-align: left; }
        .ms-table tbody tr { border-bottom: 1px solid #f5f5f5; }
        .ms-table tbody tr:last-child { border-bottom: none; }
        .ms-table tbody tr:nth-child(even) { background: #fafafa; }
        .ms-table tbody td { padding: 11px 14px; font-size: 13px; color: #444; }
        .ms-num-badge { width: 24px; height: 24px; border-radius: 50%; background: #316461; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700; }
        .lock-badge { font-size: 11px; padding: 3px 10px; border-radius: 20px; background: #FEF3C7; color: #92400E; }
        .unlock-badge { font-size: 11px; padding: 3px 10px; border-radius: 20px; background: #e8f5f5; color: #316461; }

        /* Form */
        .form-card { background: #fff; border-radius: 12px; padding: 22px; border: 1px solid #eee; }
        .form-title { font-size: 14px; font-weight: 600; color: #1a3533; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid #f0f0f0; }
        .field { margin-bottom: 16px; }
        .field label { display: block; font-size: 13px; font-weight: 500; color: #444; margin-bottom: 6px; }
        .field label span { font-size: 11px; color: #bbb; font-weight: 400; }
        .field textarea { width: 100%; padding: 11px 14px; border: 1.5px solid #e8e8e8; border-radius: 9px; font-size: 14px; color: #1a1a2e; background: #fafafa; outline: none; font-family: inherit; resize: vertical; min-height: 120px; }
        .field textarea:focus { border-color: #47928e; background: #fff; }

        /* Upload */
        .upload-area { border: 1.5px dashed #d0d0d0; border-radius: 9px; padding: 20px; text-align: center; background: #fafafa; cursor: pointer; position: relative; }
        .upload-area input { position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%; }
        .upload-area:hover { border-color: #47928e; background: #f8fffe; }
        .upload-text { font-size: 13px; color: #888; }
        .upload-text strong { color: #316461; }
        .upload-hint { font-size: 11px; color: #bbb; margin-top: 4px; }

        .form-btns { display: flex; gap: 10px; margin-top: 4px; }
        .btn-submit { padding: 11px 28px; background: linear-gradient(135deg,#47928e,#316461); border: none; border-radius: 9px; color: #fff; font-size: 14px; font-weight: 500; cursor: pointer; font-family: inherit; }
        .btn-back   { padding: 11px 20px; background: transparent; border: 1.5px solid #e0e0e0; border-radius: 9px; color: #555; font-size: 13px; text-decoration: none; display: inline-block; }

        .alert { padding: 11px 16px; border-radius: 9px; font-size: 13px; margin-bottom: 16px; }
        .alert-error   { background: #FEE2E2; color: #B91C1C; }
        .alert-success { background: #e8f5f5; color: #316461; }
        .alert-success a { color: #316461; font-weight: 600; }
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
    <div class="wrapper">
        <div class="page-header">
            <div class="page-title">Send Proposal</div>
            <div class="page-sub">Review the project details and write your proposal</div>
        </div>

        <?php if($error):   ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
        <?php if($success): ?><div class="alert alert-success"><?= $success ?> <a href="browse_project.php">Back to projects</a></div><?php endif; ?>

        <!-- Project info -->
        <div class="project-info">
            <div class="pi-title"><?= htmlspecialchars($project['title']) ?></div>
            <div class="pi-client">Client: <?= htmlspecialchars($project['client_name']) ?></div>
            <div class="pi-meta">
                <div class="pi-meta-item">Budget: <strong>Rs. <?= number_format($project['total_budget'],2) ?></strong></div>
                <div class="pi-meta-item">Posted: <strong><?= date('d M Y', strtotime($project['created_at'])) ?></strong></div>
            </div>
        </div>

        <!-- Milestones table -->
        <table class="ms-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Milestone</th>
                    <th>Description</th>
                    <th>Amount</th>
                    <th>Due Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($milestones as $m): ?>
                <tr>
                    <td><div class="ms-num-badge"><?= $m['order_number'] ?></div></td>
                    <td><?= htmlspecialchars($m['title']) ?></td>
                    <td style="color:#888"><?= htmlspecialchars(substr($m['description'],0,60)) ?>...</td>
                    <td><strong>Rs. <?= number_format($m['amount'],2) ?></strong></td>
                    <td><?= date('d M Y', strtotime($m['due_date'])) ?></td>
                    <td>
                        <?php if($m['order_number']==1): ?>
                            <span class="unlock-badge">Unlocked</span>
                        <?php else: ?>
                            <span class="lock-badge">Locked</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Proposal form -->
        <div class="form-card">
            <div class="form-title">Write Your Proposal</div>
            <form method="POST" enctype="multipart/form-data">
                <div class="field">
                    <label>Proposal Message</label>
                    <textarea name="message" placeholder="Describe why you are the right person for this project. Mention your experience, approach, and estimated timeline..." required></textarea>
                </div>
                <div class="field">
                    <label>Attach File <span>(optional — PDF or Word only, max 5MB)</span></label>
                    <div class="upload-area">
                        <input type="file" name="attachment" accept=".pdf,.doc,.docx" id="file-input" onchange="showFile(this)"/>
                        <div class="upload-text" id="upload-text"><strong>Click to attach</strong> your CV or portfolio</div>
                        <div class="upload-hint">PDF or Word files only</div>
                    </div>
                </div>
                <div class="form-btns">
                    <a href="browse_project.php" class="btn-back">Cancel</a>
                    <button type="submit" class="btn-submit">Send Proposal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function showFile(input){
    const name = input.files[0]?.name;
    if(name) document.getElementById('upload-text').innerHTML = '<strong>' + name + '</strong> selected';
}
</script>

</body>
</html>