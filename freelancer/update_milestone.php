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

$success = "";
$error   = "";


/* =========================================================
   UPDATE MILESTONE STATUS
========================================================= */

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])){

    $milestone_id    = $_POST['milestone_id'];
    $new_status      = $_POST['new_status'];
    $old_status      = $_POST['old_status'];

    $submission_note = trim($_POST['submission_note'] ?? '');
    $submission_link = trim($_POST['submission_link'] ?? '');


    /* ---------------------------------------------------------
       CHECK MILESTONE BELONGS TO FREELANCER
    --------------------------------------------------------- */

    $stmt = $pdo->prepare("
        SELECT m.*
        FROM milestones m
        JOIN projects p ON m.project_id = p.id
        WHERE m.id = ?
        AND p.freelancer_id = ?
    ");

    $stmt->execute([
        $milestone_id,
        $freelancer_id
    ]);

    $milestone = $stmt->fetch(PDO::FETCH_ASSOC);


    if(!$milestone){

        $error = "Milestone not found or you do not have permission to update it.";

    } elseif($milestone['is_locked']){

        $error = "This milestone is locked. Previous milestone must be approved first.";

    } else {


        /* ---------------------------------------------------------
           FILE UPLOAD
        --------------------------------------------------------- */

        $submission_file = $milestone['submission_file'];

        if(
            isset($_FILES['submission_file']) &&
            $_FILES['submission_file']['error'] == 0
        ){

            $file = $_FILES['submission_file'];

            $file_ext = strtolower(
                pathinfo($file['name'], PATHINFO_EXTENSION)
            );

            $allowed = [
                'pdf',
                'doc',
                'docx',
                'jpg',
                'jpeg',
                'png',
                'zip'
            ];


            if(!in_array($file_ext, $allowed)){

                $error = "Invalid file type. Please upload PDF, Word, Image or ZIP.";

            } elseif($file['size'] > 10 * 1024 * 1024){

                $error = "File size must be less than 10MB.";

            } else {

                $new_name =
                    'submission_' .
                    $milestone_id .
                    '_' .
                    time() .
                    '.' .
                    $file_ext;


                if(move_uploaded_file(
                    $file['tmp_name'],
                    '../uploads/' . $new_name
                )){

                    $submission_file = $new_name;

                } else {

                    $error = "Failed to upload the file.";

                }
            }
        }


        /* ---------------------------------------------------------
           UPDATE DATABASE
        --------------------------------------------------------- */

        if(empty($error)){

            /*
             * When freelancer submits again after revision,
             * the old revision note is cleared.
             */

            $stmt = $pdo->prepare("
                UPDATE milestones
                SET
                    status = ?,
                    submission_file = ?,
                    submission_link = ?,
                    submission_note = ?,
                    revision_note = NULL
                WHERE id = ?
            ");

            $stmt->execute([
                $new_status,
                $submission_file,
                $submission_link,
                $submission_note,
                $milestone_id
            ]);


            /* -----------------------------------------------------
               LOG ACTIVITY
            ----------------------------------------------------- */

            $log_note = 'Updated by freelancer';


            if($old_status == 'in_progress' &&
               $new_status == 'under_review'){

                $log_note = 'Milestone submitted for client review';

            } elseif(
                $old_status == 'deposited' &&
                $new_status == 'in_progress'
            ){

                $log_note = 'Freelancer started milestone';

            }


            $pdo->prepare("
                INSERT INTO milestone_logs
                (
                    milestone_id,
                    changed_by,
                    old_status,
                    new_status,
                    note
                )
                VALUES (?, ?, ?, ?, ?)
            ")->execute([
                $milestone_id,
                $freelancer_id,
                $old_status,
                $new_status,
                $log_note
            ]);


            if($new_status == 'under_review'){

                $success = "Milestone submitted for client review.";

            } elseif($new_status == 'in_progress'){

                $success = "Milestone started. You can now work on it.";

            } else {

                $success =
                    "Milestone updated to " .
                    ucfirst(str_replace('_', ' ', $new_status));

            }

        }
    }
}


/* =========================================================
   GET FREELANCER PROJECTS
========================================================= */

$stmt = $pdo->prepare("
    SELECT
        p.*,
        u.name AS client_name
    FROM projects p
    JOIN users u ON p.client_id = u.id
    WHERE p.freelancer_id = ?
    AND p.status = 'active'
    ORDER BY p.created_at DESC
");

$stmt->execute([$freelancer_id]);

$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>

<head>

    <title>My Milestones - Milestone Hub</title>

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f5f5f5;
            color: #1a1a2e;
        }


        /* ================= TOP BAR ================= */

        .topbar {
            background: linear-gradient(135deg, #1a3533, #316461);
            padding: 0 28px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 100;
            box-shadow: 0 2px 16px rgba(0,0,0,0.15);
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo-mark {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: rgba(255,255,255,0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            font-weight: 700;
            color: #fff;
        }

        .logo-name {
            font-size: 15px;
            font-weight: 600;
            color: #fff;
        }

        .logo-tag {
            font-size: 10px;
            color: rgba(255,255,255,0.55);
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .t-name {
            font-size: 13px;
            font-weight: 500;
            color: #fff;
        }

        .t-role {
            font-size: 11px;
            color: rgba(255,255,255,0.55);
        }

        .t-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            font-weight: 600;
            color: #fff;
        }

        .t-logout {
            padding: 6px 14px;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 7px;
            color: #fff;
            font-size: 12px;
            text-decoration: none;
        }


        /* ================= SIDEBAR ================= */

        .sidebar {
            width: 210px;
            background: #fff;
            position: fixed;
            top: 60px;
            left: 0;
            bottom: 0;
            padding: 20px 0;
            overflow-y: auto;
            border-right: 1px solid #eee;
        }

        .s-label {
            font-size: 10px;
            font-weight: 600;
            color: #bbb;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 0 20px;
            margin: 16px 0 6px;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 16px;
            margin: 0 8px 2px;
            border-radius: 9px;
            font-size: 13px;
            color: #666;
            text-decoration: none;
        }

        .nav-item:hover {
            background: #f0f9f7;
            color: #316461;
        }

        .nav-item.active {
            background: #e8f5f5;
            color: #316461;
            font-weight: 500;
        }

        .n-icon {
            width: 28px;
            height: 28px;
            border-radius: 7px;
            background: #f5f5f5;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            flex-shrink: 0;
        }

        .nav-item.active .n-icon {
            background: #316461;
            color: #fff;
        }


        /* ================= MAIN ================= */

        .main {
            margin-left: 210px;
            margin-top: 60px;
            padding: 26px;
        }

        .page-header {
            margin-bottom: 22px;
        }

        .page-title {
            font-size: 20px;
            font-weight: 700;
            color: #1a3533;
        }

        .page-sub {
            font-size: 13px;
            color: #999;
            margin-top: 3px;
        }


        /* ================= ALERT ================= */

        .alert {
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 13px;
            margin-bottom: 18px;
        }

        .alert-error {
            background: #FEE2E2;
            color: #B91C1C;
        }

        .alert-success {
            background: #e8f5f5;
            color: #316461;
        }


        /* ================= PROJECT ================= */

        .project-section {
            background: #fff;
            border-radius: 14px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid #eee;
        }

        .proj-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 4px;
        }

        .proj-title {
            font-size: 16px;
            font-weight: 600;
            color: #1a3533;
        }

        .proj-meta {
            font-size: 12px;
            color: #999;
            margin-bottom: 16px;
            padding-bottom: 14px;
            border-bottom: 1px solid #f0f0f0;
        }


        /* ================= MILESTONE ================= */

        .ms-item {
            border-radius: 10px;
            padding: 16px;
            border: 1px solid #eee;
            margin-bottom: 10px;
        }

        .ms-item:last-child {
            margin-bottom: 0;
        }

        .ms-item.active-ms {
            border-color: #47928e;
            background: #f8fffe;
        }

        .ms-item.review-ms {
            border-color: #534AB7;
            background: #faf9ff;
        }

        .ms-item.approved-ms {
            border-color: #c8e6e4;
            background: #f8fffe;
        }

        .ms-item.revision-ms {
            border-color: #f0c040;
            background: #fffdf5;
        }

        .ms-item.locked-ms {
            opacity: 0.5;
        }


        /* ================= MILESTONE HEADER ================= */

        .ms-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .ms-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .ms-num {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: linear-gradient(135deg,#47928e,#316461);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 700;
            flex-shrink: 0;
        }

        .ms-num.lk {
            background: #ddd;
            color: #888;
        }

        .ms-title {
            font-size: 14px;
            font-weight: 600;
            color: #1a3533;
        }

        .ms-meta {
            font-size: 12px;
            color: #999;
            margin-top: 2px;
        }


        /* ================= BADGES ================= */

        .badge {
            display: inline-block;
            font-size: 11px;
            font-weight: 500;
            padding: 3px 10px;
            border-radius: 20px;
        }

        .b-pending {
            background: #f5f5f5;
            color: #888;
        }

        .b-deposited {
            background: #EBF5FB;
            color: #185FA5;
        }

        .b-in-progress {
            background: #FEF3C7;
            color: #92400E;
        }

        .b-under-review {
            background: #EEEDFE;
            color: #534AB7;
        }

        .b-approved {
            background: #e8f5f5;
            color: #316461;
        }

        .b-locked {
            background: #f5f5f5;
            color: #bbb;
        }


        /* ================= ACTIONS ================= */

        .ms-actions {
            margin-top: 12px;
        }

        .btn-action {
            padding: 8px 18px;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            font-family: inherit;
        }

        .btn-start {
            background: linear-gradient(135deg, #47928e, #316461);
            color: #fff;
        }

        .btn-submit-btn {
            background: linear-gradient(135deg, #534AB7, #4a2475);
            color: #fff;
        }

        .waiting-msg {
            font-size: 12px;
            color: #aaa;
            font-style: italic;
        }


        /* ================= REVISION NOTICE ================= */

        .revision-box {
            background: #FEF3C7;
            border: 1px solid #f0c040;
            border-radius: 9px;
            padding: 12px;
            margin-bottom: 12px;
        }

        .revision-title {
            font-size: 12px;
            font-weight: 600;
            color: #92400E;
            margin-bottom: 5px;
        }

        .revision-note {
            font-size: 13px;
            color: #444;
            line-height: 1.5;
        }


        /* ================= SUBMISSION FORM ================= */

        .submit-form {
            display: none;
            margin-top: 14px;
            background: #f8f8f8;
            border-radius: 10px;
            padding: 16px;
            border: 1px solid #eee;
        }

        .field {
            margin-bottom: 12px;
        }

        .field label {
            display: block;
            font-size: 12px;
            font-weight: 500;
            color: #555;
            margin-bottom: 5px;
        }

        .field textarea,
        .field input[type=text] {
            width: 100%;
            padding: 9px 12px;
            border: 1.5px solid #e0e0e0;
            border-radius: 8px;
            font-size: 13px;
            font-family: inherit;
            outline: none;
            resize: vertical;
        }

        .field textarea:focus,
        .field input:focus {
            border-color: #47928e;
        }

        .field input[type=file] {
            width: 100%;
            padding: 8px;
            border: 1.5px dashed #e0e0e0;
            border-radius: 8px;
            font-size: 13px;
            background: #fff;
        }

        .form-btns {
            display: flex;
            gap: 8px;
            margin-top: 4px;
        }

        .btn-cancel {
            padding: 8px 16px;
            background: #fff;
            border: 1.5px solid #e0e0e0;
            border-radius: 8px;
            font-size: 12px;
            cursor: pointer;
            font-family: inherit;
            color: #555;
        }


        /* ================= EMPTY ================= */

        .empty {
            text-align: center;
            padding: 60px;
            background: #fff;
            border-radius: 14px;
            border: 1px solid #eee;
        }

        .empty-title {
            font-size: 16px;
            font-weight: 600;
            color: #1a3533;
            margin-bottom: 8px;
        }

        .empty-sub {
            font-size: 13px;
            color: #999;
            margin-bottom: 20px;
        }

        .btn-browse {
            display: inline-block;
            padding: 10px 24px;
            background: linear-gradient(135deg,#47928e,#316461);
            color: #fff;
            border-radius: 9px;
            font-size: 13px;
            text-decoration: none;
            font-weight: 500;
        }

    </style>

</head>

<body>


<!-- =========================================================
     TOP BAR
========================================================= -->

<div class="topbar">

    <div class="topbar-left">

        <div class="logo-mark">
            M
        </div>

        <div>

            <div class="logo-name">
                Milestone Hub
            </div>

            <div class="logo-tag">
                Project Management
            </div>

        </div>

    </div>


    <div class="topbar-right">

        <div style="text-align:right">

            <div class="t-name">
                <?= htmlspecialchars($_SESSION['user_name']) ?>
            </div>

            <div class="t-role">
                Freelancer
            </div>

        </div>


        <div class="t-avatar">
            <?= strtoupper(substr($_SESSION['user_name'],0,1)) ?>
        </div>


        <a href="../logout.php" class="t-logout">
            Logout
        </a>

    </div>

</div>



<!-- =========================================================
     SIDEBAR
========================================================= -->

<div class="sidebar">

    <div class="s-label">
        Menu
    </div>

    <a href="dashboard.php" class="nav-item">
        <div class="n-icon">D</div>
        Dashboard
    </a>

    <a href="browse_project.php" class="nav-item">
        <div class="n-icon">B</div>
        Browse projects
    </a>

    <a href="my_proposals.php" class="nav-item">
        <div class="n-icon">P</div>
        My proposals
    </a>

    <a href="update_milestone.php" class="nav-item active">
        <div class="n-icon">M</div>
        My milestones
    </a>


    <div class="s-label">
        Account
    </div>

    <a href="../logout.php" class="nav-item">
        <div class="n-icon">L</div>
        Logout
    </a>

</div>



<!-- =========================================================
     MAIN
========================================================= -->

<div class="main">


    <div class="page-header">

        <div class="page-title">
            My Milestones
        </div>

        <div class="page-sub">
            Update your milestone status and submit work for review
        </div>

    </div>



    <!-- ALERTS -->

    <?php if($error): ?>

        <div class="alert alert-error">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>


    <?php if($success): ?>

        <div class="alert alert-success">
            <?= htmlspecialchars($success) ?>
        </div>

    <?php endif; ?>



    <!-- =====================================================
         NO PROJECTS
    ====================================================== -->

    <?php if(count($projects) == 0): ?>


        <div class="empty">

            <div class="empty-title">
                No active projects
            </div>

            <div class="empty-sub">
                Browse open projects and send a proposal to get started.
            </div>

            <a href="browse_project.php" class="btn-browse">
                Browse Projects
            </a>

        </div>


    <?php else: ?>


        <!-- =================================================
             PROJECT LOOP
        ================================================== -->

        <?php foreach($projects as $project): ?>


            <?php

            $stmt = $pdo->prepare("
                SELECT *
                FROM milestones
                WHERE project_id = ?
                ORDER BY order_number
            ");

            $stmt->execute([
                $project['id']
            ]);

            $milestones = $stmt->fetchAll(PDO::FETCH_ASSOC);

            ?>


            <div class="project-section">


                <!-- PROJECT HEADER -->

                <div class="proj-head">

                    <div class="proj-title">
                        <?= htmlspecialchars($project['title']) ?>
                    </div>

                    <span style="
                        background:#e8f5f5;
                        color:#316461;
                        font-size:11px;
                        padding:4px 12px;
                        border-radius:20px;
                        font-weight:500;
                    ">
                        Active
                    </span>

                </div>


                <div class="proj-meta">

                    Client:
                    <?= htmlspecialchars($project['client_name']) ?>

                    &nbsp;·&nbsp;

                    Budget:
                    Rs. <?= number_format($project['total_budget'], 2) ?>

                </div>



                <!-- =================================================
                     MILESTONE LOOP
                ================================================== -->

                <?php foreach($milestones as $m): ?>


                    <div class="ms-item

                        <?=
                        $m['is_locked']
                        ? 'locked-ms'
                        : (
                            $m['status'] == 'under_review'
                            ? 'review-ms'
                            : (
                                $m['status'] == 'approved'
                                ? 'approved-ms'
                                : (
                                    $m['status'] == 'in_progress'
                                    ? 'active-ms'
                                    : ''
                                )
                            )
                        )
                        ?>

                    ">


                        <!-- MILESTONE HEADER -->

                        <div class="ms-head">

                            <div class="ms-left">


                                <div class="ms-num
                                    <?= $m['is_locked'] ? 'lk' : '' ?>">

                                    <?= $m['order_number'] ?>

                                </div>


                                <div>

                                    <div class="ms-title">

                                        <?= htmlspecialchars($m['title']) ?>

                                    </div>


                                    <div class="ms-meta">

                                        Rs.
                                        <?= number_format($m['amount'],2) ?>

                                        &nbsp;·&nbsp;

                                        Due:
                                        <?= date(
                                            'd M Y',
                                            strtotime($m['due_date'])
                                        ) ?>

                                    </div>

                                </div>

                            </div>



                            <!-- STATUS BADGE -->

                            <?php

                            $badge_class = 'b-pending';


                            if($m['is_locked']){

                                $badge_class = 'b-locked';

                            } elseif($m['status'] == 'deposited'){

                                $badge_class = 'b-deposited';

                            } elseif($m['status'] == 'in_progress'){

                                $badge_class = 'b-in-progress';

                            } elseif($m['status'] == 'under_review'){

                                $badge_class = 'b-under-review';

                            } elseif($m['status'] == 'approved'){

                                $badge_class = 'b-approved';

                            }

                            ?>


                            <span class="badge <?= $badge_class ?>">

                                <?= $m['is_locked']
                                    ? 'Locked'
                                    : ucfirst(
                                        str_replace(
                                            '_',
                                            ' ',
                                            $m['status']
                                        )
                                    )
                                ?>

                            </span>

                        </div>



                        <!-- =================================================
                             ACTIONS
                        ================================================== -->

                        <div class="ms-actions">


                            <!-- LOCKED -->

                            <?php if($m['is_locked']): ?>

                                <div class="waiting-msg">

                                    Locked — approve previous milestone first

                                </div>



                            <!-- DEPOSITED -->

                            <?php elseif($m['status'] == 'deposited'): ?>

                                <form
                                    method="POST"
                                    action="update_milestone.php"
                                >

                                    <input
                                        type="hidden"
                                        name="milestone_id"
                                        value="<?= $m['id'] ?>"
                                    />

                                    <input
                                        type="hidden"
                                        name="old_status"
                                        value="deposited"
                                    />

                                    <input
                                        type="hidden"
                                        name="new_status"
                                        value="in_progress"
                                    />

                                    <button
                                        type="submit"
                                        name="update_status"
                                        class="btn-action btn-start"
                                    >
                                        Start Working
                                    </button>

                                </form>



                            <!-- =================================================
                                 IN PROGRESS
                            ================================================== -->

                            <?php elseif($m['status'] == 'in_progress'): ?>


                                <!-- REVISION MESSAGE -->

                                <?php if(!empty($m['revision_note'])): ?>

                                    <div class="revision-box">

                                        <div class="revision-title">

                                            ⚠ Client requested revision

                                        </div>

                                        <div class="revision-note">

                                            <?= nl2br(
                                                htmlspecialchars(
                                                    $m['revision_note']
                                                )
                                            ) ?>

                                        </div>

                                    </div>

                                <?php endif; ?>



                                <!-- SUBMIT / RESUBMIT -->

                                <button
                                    class="btn-action btn-submit-btn"
                                    onclick="showForm(<?= $m['id'] ?>)"
                                >

                                    <?= !empty($m['revision_note'])
                                        ? 'Resubmit for Review'
                                        : 'Submit for Review'
                                    ?>

                                </button>



                                <!-- SUBMISSION FORM -->

                                <div
                                    class="submit-form"
                                    id="form-<?= $m['id'] ?>"
                                >

                                    <form
                                        method="POST"
                                        action="update_milestone.php"
                                        enctype="multipart/form-data"
                                    >


                                        <input
                                            type="hidden"
                                            name="milestone_id"
                                            value="<?= $m['id'] ?>"
                                        />


                                        <input
                                            type="hidden"
                                            name="old_status"
                                            value="in_progress"
                                        />


                                        <input
                                            type="hidden"
                                            name="new_status"
                                            value="under_review"
                                        />


                                        <!-- DESCRIPTION -->

                                        <div class="field">

                                            <label>
                                                Work description
                                            </label>

                                            <textarea
                                                name="submission_note"
                                                rows="3"
                                                placeholder="Describe what you completed in this milestone..."
                                                required
                                            ></textarea>

                                        </div>


                                        <!-- FILE -->

                                        <div class="field">

                                            <label>
                                                Attach file (optional — PDF, Word, Image, ZIP, max 10MB)
                                            </label>

                                            <input
                                                type="file"
                                                name="submission_file"
                                                accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.zip"
                                            />

                                        </div>


                                        <!-- LINK -->

                                        <div class="field">

                                            <label>
                                                Or paste a link (Google Drive, GitHub, etc.)
                                            </label>

                                            <input
                                                type="text"
                                                name="submission_link"
                                                placeholder="https://..."
                                            />

                                        </div>


                                        <!-- FORM BUTTONS -->

                                        <div class="form-btns">

                                            <button
                                                type="submit"
                                                name="update_status"
                                                class="btn-action btn-submit-btn"
                                            >

                                                Submit for Review

                                            </button>


                                            <button
                                                type="button"
                                                onclick="hideForm(<?= $m['id'] ?>)"
                                                class="btn-cancel"
                                            >

                                                Cancel

                                            </button>

                                        </div>

                                    </form>

                                </div>



                            <!-- =================================================
                                 UNDER REVIEW
                            ================================================== -->

                            <?php elseif($m['status'] == 'under_review'): ?>

                                <div class="waiting-msg">

                                    ✓ Submitted — waiting for client approval

                                </div>



                            <!-- =================================================
                                 APPROVED
                            ================================================== -->

                            <?php elseif($m['status'] == 'approved'): ?>

                                <div style="
                                    font-size:12px;
                                    color:#316461;
                                    font-weight:500;
                                ">

                                    ✓ Approved and completed

                                </div>



                            <!-- =================================================
                                 PENDING
                            ================================================== -->

                            <?php else: ?>

                                <div class="waiting-msg">

                                    Waiting for client to make payment

                                </div>

                            <?php endif; ?>


                        </div>


                    </div>


                <?php endforeach; ?>


            </div>


        <?php endforeach; ?>


    <?php endif; ?>


</div>



<!-- =========================================================
     JAVASCRIPT
========================================================= -->

<script>

function showForm(id) {

    const form = document.getElementById('form-' + id);

    if(form) {
        form.style.display = 'block';
    }

}


function hideForm(id) {

    const form = document.getElementById('form-' + id);

    if(form) {
        form.style.display = 'none';
    }

}

</script>


</body>
</html>