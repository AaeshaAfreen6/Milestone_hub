
<!DOCTYPE html>
<html>
<head>
    <title>Milestone Hub - Project Management System</title>

    <style>
     
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Arial, sans-serif;
    color: #1a3533;
    background: #fff;
}

/* ================= NAVBAR ================= */

.navbar {
    height: 85px;
    padding: 0 70px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid #e8eeee;
    background: #fff;
}

.logo {
    display: flex;
    align-items: center;
    gap: 12px;
}

.logo-icon {
    width: 44px;
    height: 44px;
    border-radius: 11px;
    background: linear-gradient(135deg, #47928e, #316461);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 23px;
}

.logo-title {
    font-size: 19px;
    font-weight: 700;
    color: #316461;
}

.logo-sub {
    font-size: 11px;
    color: #47928e;
    margin-top: 2px;
}

.nav-links {
    display: flex;
    gap: 38px;
}

.nav-links a {
    text-decoration: none;
    color: #555;
    font-size: 15px;
}

.nav-links a:hover {
    color: #47928e;
}

.nav-buttons {
    display: flex;
    gap: 12px;
}

.login,
.register {
    padding: 11px 24px;
    border-radius: 9px;
    text-decoration: none;
    font-size: 15px;
}

.login {
    border: 1px solid #47928e;
    color: #47928e;
}

.register {
    background: #316461;
    color: white;
}


/* ================= HERO ================= */

.hero {
    min-height: 570px;
    background: linear-gradient(135deg, #1a3533, #316461, #47928e);
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 80px 30px;
}

.hero-content {
    max-width: 850px;
}

.hero h1 {
    color: white;
    font-size: 60px;
    line-height: 1.15;
    font-weight: 800;
    margin-bottom: 25px;
}

.hero h1 span {
    color: #a8d5d3;
}

.hero p {
    color: #d3eeee;
    font-size: 20px;
    line-height: 1.7;
    margin: 0 auto 38px;
    max-width: 760px;
}

.hero-buttons {
    display: flex;
    justify-content: center;
    gap: 15px;
}

.hero-buttons a {
    padding: 15px 34px;
    border-radius: 10px;
    text-decoration: none;
    font-size: 16px;
    font-weight: 600;
}

.start-btn {
    background: white;
    color: #316461;
}

.learn-btn {
    border: 1px solid rgba(255,255,255,.5);
    color: white;
}


/* ================= SECTIONS ================= */

.section {
    padding: 85px 70px;
}

.section-title {
    text-align: center;
    font-size: 40px;
    font-weight: 700;
    margin-bottom: 14px;
}

.section-sub {
    text-align: center;
    color: #666;
    font-size: 17px;
    margin-bottom: 45px;
}


/* ================= HOW IT WORKS ================= */

.steps {
    max-width: 1150px;
    margin: auto;
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 25px;
}

.step {
    background: #f5fafa;
    border: 1px solid #e5eeee;
    border-radius: 16px;
    padding: 32px 23px;
    text-align: center;
    min-height: 210px;
}

.step-number {
    width: 50px;
    height: 50px;
    margin: 0 auto 18px;
    border-radius: 50%;
    background: linear-gradient(135deg, #47928e, #316461);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    font-weight: bold;
}

.step h3 {
    font-size: 18px;
    margin-bottom: 12px;
}

.step p {
    color: #666;
    font-size: 15px;
    line-height: 1.6;
}


/* ================= FEATURES ================= */

.features {
    background: #f5fafa;
}

.feature-grid {
    max-width: 1150px;
    margin: auto;
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 25px;
}

.feature {
    background: white;
    border: 1px solid #e5eeee;
    border-radius: 16px;
    padding: 32px 25px;
    min-height: 210px;
}

.feature-icon {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    background: #e8f5f5;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 25px;
    margin-bottom: 18px;
}

.feature h3 {
    font-size: 18px;
    margin-bottom: 12px;
}

.feature p {
    color: #666;
    font-size: 15px;
    line-height: 1.6;
}


/* ================= CTA ================= */



/* ================= FOOTER ================= */

footer {
    background: #1a3533;
    color: #8db8b5;
    padding: 30px 70px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 14px;
}

footer a {
    color: #8db8b5;
    text-decoration: none;
    margin-left: 20px;
}




@media (max-width: 900px) {

    .navbar {
        padding: 0 30px;
    }

    .nav-links {
        display: none;
    }

    .hero h1 {
        font-size: 48px;
    }

    .steps,
    .feature-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .section {
        padding: 65px 30px;
    }
}


@media (max-width: 600px) {

    .navbar {
        padding: 0 20px;
    }

    .hero {
        min-height: 520px;
    }

    .hero h1 {
        font-size: 38px;
    }

    .hero p {
        font-size: 17px;
    }

    .hero-buttons {
        flex-direction: column;
    }

    .steps,
    .feature-grid {
        grid-template-columns: 1fr;
    }

    .section-title {
        font-size: 32px;
    }

    footer {
        padding: 25px 20px;
        flex-direction: column;
        gap: 12px;
        text-align: center;
    }
}
```

    </style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar">

    <div class="logo">
        <div class="logo-icon">⊞</div>

        <div>
            <div class="logo-title">Milestone Hub</div>
            <div class="logo-sub">Client-Freelancer Management System</div>
        </div>
    </div>

    <div class="nav-links">
        <a href="#how">How It Works</a>
        <a href="#features">Features</a>
    </div>

    <div class="nav-buttons">
        <a href="index.php" class="login">Login</a>
        <a href="register.php" class="register">Register</a>
    </div>

</nav>


<!-- HERO -->
<section class="hero">

    <div class="hero-content">

        <h1>
            Manage Freelance Projects with
            <span>Milestone Precision</span>
        </h1>

        <p>
            Milestone Hub connects clients and freelancers through
            structured projects, milestone-based progress tracking,
            proposals, and secure payments.
        </p>

        <div class="hero-buttons">
            <a href="register.php" class="start-btn">
                Get Started
            </a>

            <a href="#how" class="learn-btn">
                How It Works
            </a>
        </div>

    </div>

</section>


<!-- HOW IT WORKS -->
<section class="section" id="how">

    <h2 class="section-title">How It Works</h2>

    <p class="section-sub">
        A simple process from project creation to completion.
    </p>

    <div class="steps">

        <div class="step">
            <div class="step-number">1</div>
            <h3>Create Project</h3>
            <p>
                Client creates a project with milestones,
                budget, and deadlines.
            </p>
        </div>

        <div class="step">
            <div class="step-number">2</div>
            <h3>Submit Proposal</h3>
            <p>
                Freelancers browse projects and submit
                proposals.
            </p>
        </div>

        <div class="step">
            <div class="step-number">3</div>
            <h3>Start Work</h3>
            <p>
                Client selects a freelancer and work
                begins milestone by milestone.
            </p>
        </div>

        <div class="step">
            <div class="step-number">4</div>
            <h3>Approve & Complete</h3>
            <p>
                Freelancer submits work and the client
                approves each milestone.
            </p>
        </div>

    </div>

</section>


<!-- FEATURES -->
<section class="section features" id="features">

    <h2 class="section-title">Key Features</h2>

    <p class="section-sub">
        Everything needed to manage freelance projects.
    </p>

    <div class="feature-grid">

        <div class="feature">
            
            <h3>Milestone Locking</h3>
            <p>
                Next milestone remains locked until the
                previous one is approved.
            </p>
        </div>

        <div class="feature">
            
            <h3>Role-Based Access</h3>
            <p>
                Separate dashboards for Admin, Client,
                and Freelancer.
            </p>
        </div>

        <div class="feature">
            
            <h3>Proposal System</h3>
            <p>
                Freelancers submit proposals and clients
                can review and accept them.
            </p>
        </div>

        <div class="feature">
            
            <h3>Milestone Payments</h3>
            <p>
                Track milestone payments and their
                completion status.
            </p>
        </div>

    </div>

</section>


<!-- CTA -->



<!-- FOOTER -->
<footer>

    <div>
        © 2082 Milestone Hub — Prime College, BCA 4th Semester
    </div>

    <div>
        <a href="index.php">Login</a>
        <a href="register.php">Register</a>
    </div>

</footer>

</body>
</html>

