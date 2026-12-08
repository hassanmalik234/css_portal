<?php
session_start();
$is_logged_in = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CSS Academy for All - Home</title>
    <link rel="stylesheet" href="assets/style.css?v=3">
</head>
<body>

    <!-- FPSC-Inspired Institutional Header Banner -->
    <div class="top-header fpsc-banner">
        <div class="banner-content">
            <h2>CSS ACADEMY FOR ALL</h2>
            <p>Your complete, free portal for CSS notes, syllabus, and past papers.</p>
        </div>
        <div class="banner-strip" aria-hidden="true">
            <div class="banner-panel banner-left">
                <img src="assets/pas-campus.jpg" alt="">
            </div>
            <div class="banner-panel banner-center">
                <img src="assets/pk-flag.jpg" alt="">
            </div>
            <div class="banner-panel banner-right">
                <img src="assets/psp-campus.jpg" alt="">
            </div>
        </div>
    </div>

    <!-- Navigation Bar with Dropdown -->
    <nav class="navbar">
        <a class="brand" href="index.php">Home</a>
        
        <div class="links">
            <!-- Dropdown Menu with Auth-Protected Links -->
            <div class="dropdown">
                <button class="dropbtn">CSS Exam Details ▼</button>
                <div class="dropdown-content">
                    <?php if ($is_logged_in): ?>
                        <a href="subjects.php">Syllabus &amp; Notes</a>
                        <a href="subjects.php">Past Papers (2026)</a>
                        <a href="calculator.php">1,200-Mark Subject Planner</a>
                        <a href="#exam-structure">Exam Structure</a>
                        <a href="#rules-regulations">Rules &amp; Regulations</a>
                        <a href="#reading-resources">Recommended Reading</a>
                    <?php else: ?>
                        <a href="login.php?auth_required=1&amp;next=subjects.php">Syllabus &amp; Notes 🔒</a>
                        <a href="login.php?auth_required=1&amp;next=subjects.php">Past Papers (2026) 🔒</a>
                        <a href="login.php?auth_required=1&amp;next=calculator.php">1,200-Mark Subject Planner 🔒</a>
                        <a href="login.php?auth_required=1&amp;next=exam-structure">Exam Structure 🔒</a>
                        <a href="login.php?auth_required=1&amp;next=rules-regulations">Rules &amp; Regulations 🔒</a>
                        <a href="login.php?auth_required=1&amp;next=reading-resources">Recommended Reading 🔒</a>
                    <?php endif; ?>
                </div>
            </div>

            <a href="calculator.php">Subject Planner</a>
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="subjects.php">Study Resources</a>
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <a href="admin.php">Admin Panel</a>
                <?php endif; ?>
                <a href="logout.php">Logout (<?php echo htmlspecialchars($_SESSION['username']); ?>)</a>
            <?php else: ?>
                <a href="login.php">Login</a>
                <a href="register.php">Sign Up Free</a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Latest News Ticker -->
    <div class="latest-news">
        <div class="news-label">LATEST NEWS >></div>
        <marquee class="news-ticker" behavior="scroll" direction="left" onmouseover="this.stop();" onmouseout="this.start();">
            <a class="news-link" href="<?php echo $is_logged_in ? 'subjects.php' : 'login.php?auth_required=1&amp;next=subjects.php'; ?>">
                CSS-2026 Compulsory Past Papers Available (English, GSA, Current Affairs, Pakistan Affairs, Islamiat)
            </a> <span class="badge">New</span>
            <span class="news-sep">|</span>
            <a class="news-link" href="https://cp.fpsc.gov.pk" target="_blank" rel="noopener noreferrer" title="Open Official FPSC Candidate Portal">
                Online Admission Certificates for CSS Competitive Examination
            </a> <span class="badge">New</span>
            <span class="news-sep">|</span>
            <a class="news-link" href="https://www.fpsc.gov.pk/PAVV/24" target="_blank" rel="noopener noreferrer" title="Open Official FPSC Viva Voce &amp; Psychological Assessment Schedule">
                Tentative Program For Psychological Assessment And Viva Voce
            </a>
        </marquee>
    </div>

    <!-- Main Homepage Content -->
    <div class="container-large">
        
        <div class="hero-section">
            <h1>Welcome to CSS Academy</h1>
            <p>Join thousands of aspirants preparing for Pakistan's most prestigious exam.</p>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="subjects.php" class="btn">Access Study Resources</a>
                <a href="calculator.php" class="btn btn-light">Open Subject Planner</a>
            <?php else: ?>
                <a href="register.php" class="btn">Register Now</a>
                <a href="login.php" class="btn btn-light">Candidate Login</a>
            <?php endif; ?>
        </div>

        <div class="info-box">
            <h2>What is the CSS Exam?</h2>
            <p>The <strong>Central Superior Services (CSS)</strong> exam is a highly competitive examination in Pakistan conducted by the <strong>Federal Public Service Commission (FPSC)</strong> for recruitment to <strong>BS-17</strong> posts across federal ministries and departments.</p>
        </div>

        <?php if ($is_logged_in): ?>
        <div class="info-box" id="exam-structure">
            <h2>CSS Examination Structure (1,500 Marks)</h2>
            <table class="fpsc-table">
                <thead>
                    <tr>
                        <th>Stage</th>
                        <th>Exam Component</th>
                        <th>Total Marks</th>
                        <th>Passing Requirement</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>Stage 1</strong></td>
                        <td>MCQ-Based Preliminary Test (MPT)</td>
                        <td>200 Marks</td>
                        <td>33% (66 Marks)</td>
                    </tr>
                    <tr>
                        <td><strong>Stage 2</strong></td>
                        <td>Written Exam — 6 Compulsory Subjects</td>
                        <td>600 Marks</td>
                        <td>40% in each subject</td>
                    </tr>
                    <tr>
                        <td><strong>Stage 2</strong></td>
                        <td>Written Exam — Optional Subjects (Groups I–VII)</td>
                        <td>600 Marks</td>
                        <td>33% in each subject (50% overall aggregate)</td>
                    </tr>
                    <tr>
                        <td><strong>Stage 3</strong></td>
                        <td>Medical, Psychological Test & Viva Voce</td>
                        <td>300 Marks</td>
                        <td>100 Marks in Viva Voce</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="info-box" id="rules-regulations">
            <h2>FPSC Rules & Eligibility Criteria</h2>
            <ul>
                <li><strong>Nationality:</strong> Citizen of Pakistan or permanent resident of Azad Jammu & Kashmir.</li>
                <li><strong>Qualification:</strong> Minimum 2nd Division Bachelor's degree from a HEC-recognized university.</li>
                <li><strong>Age Limit:</strong> 21 to 30 years (2 years relaxation for eligible government servants/specified categories).</li>
                <li><strong>Maximum Attempts:</strong> 3 attempts allowed up to the upper age limit.</li>
            </ul>
        </div>

        <div class="info-box">
            <h2>Groups of Services</h2>
            <p style="font-size: 0.9rem; color: #666; margin-bottom: 10px;">
                <em>Note: Please verify this official list on <strong>fpsc.gov.pk</strong> as rules and group availability may change.</em>
            </p>
            
            <div class="grid">
                <div class="card">
                    <h4>Pakistan Administrative Service (PAS)</h4>
                    <p class="desc">Leads top administrative, policy-making, and bureaucratic duties.</p>
                </div>
                <div class="card">
                    <h4>Police Service of Pakistan (PSP)</h4>
                    <p class="desc">Maintains law and order, enforces criminal justice.</p>
                </div>
                <div class="card">
                    <h4>Foreign Service of Pakistan (FSP)</h4>
                    <p class="desc">Represents Pakistan diplomatically in embassies abroad.</p>
                </div>
                <div class="card">
                    <h4>Inland Revenue Service (IRS)</h4>
                    <p class="desc">Manages federal taxes, including income and sales tax.</p>
                </div>
                <div class="card">
                    <h4>Pakistan Customs Service (PCS)</h4>
                    <p class="desc">Controls national borders, manages import/export tariffs.</p>
                </div>
                <div class="card">
                    <h4>Commerce & Trade Group (CTG)</h4>
                    <p class="desc">Promotes international trade and manages exports.</p>
                </div>
                <div class="card">
                    <h4>Information Group (IG)</h4>
                    <p class="desc">Manages government public relations and media broadcasting.</p>
                </div>
                <div class="card">
                    <h4>Office Management Group (OMG)</h4>
                    <p class="desc">Handles the day-to-day operations of federal ministries.</p>
                </div>
                <div class="card">
                    <h4>Pakistan Audit & Accounts (PAAS)</h4>
                    <p class="desc">Ensures financial transparency by auditing expenditures.</p>
                </div>
                <div class="card">
                    <h4>Military Lands & Cantonments (MLCG)</h4>
                    <p class="desc">Administers cantonment boards and military lands.</p>
                </div>
                <div class="card">
                    <h4>Postal Group (PG)</h4>
                    <p class="desc">Operates the national postal system and logistics networks.</p>
                </div>
                <div class="card">
                    <h4>Railways (Commercial & Transport)</h4>
                    <p class="desc">Manages the commercial operations of Pakistan Railways.</p>
                </div>
            </div>
        </div>

        <div class="info-box" id="reading-resources">
            <h2>Essential Daily & Monthly Reading for CSS Aspirants</h2>
            <p style="font-size: 0.9rem; color: #555; margin-bottom: 12px;">
                Consistent reading builds vocabulary, analytical depth, and factual evidence for <strong>English Essay</strong>, <strong>Current Affairs</strong>, <strong>Pakistan Affairs</strong>, and <strong>International Relations</strong>:
            </p>

            <div class="grid">
                <a href="https://www.dawn.com" target="_blank" rel="noopener noreferrer" class="card" style="display: block;">
                    <h4>1. Dawn Newspaper (Daily)</h4>
                    <p class="desc"><strong>Best for:</strong> Daily Editorials, Opinion columns, Pakistan Affairs, and English Essay vocabulary. Read the Opinion & Editorial pages every morning.</p>
                    <p style="margin-top: 8px; font-size: 0.8rem; font-weight: bold; text-decoration: underline;">Visit dawn.com →</p>
                </a>

                <a href="https://www.jworldtimes.com" target="_blank" rel="noopener noreferrer" class="card" style="display: block;">
                    <h4>2. Jahangir's World Times (Monthly)</h4>
                    <p class="desc"><strong>Best for:</strong> Exam-focused monthly summaries, solved CSS past papers, national/international issues, and MPT/MCQ practice.</p>
                    <p style="margin-top: 8px; font-size: 0.8rem; font-weight: bold; text-decoration: underline;">Visit jworldtimes.com →</p>
                </a>

                <a href="https://www.economist.com" target="_blank" rel="noopener noreferrer" class="card" style="display: block;">
                    <h4>3. The Economist (Weekly)</h4>
                    <p class="desc"><strong>Best for:</strong> Global economy, geopolitical shifts, South Asia coverage, and high-standard analytical English prose.</p>
                    <p style="margin-top: 8px; font-size: 0.8rem; font-weight: bold; text-decoration: underline;">Visit economist.com →</p>
                </a>

                <a href="https://foreignpolicy.com" target="_blank" rel="noopener noreferrer" class="card" style="display: block;">
                    <h4>4. Foreign Policy Magazine</h4>
                    <p class="desc"><strong>Best for:</strong> International Relations (IR), diplomacy, South Asia Briefs, and strategic global security analysis.</p>
                    <p style="margin-top: 8px; font-size: 0.8rem; font-weight: bold; text-decoration: underline;">Visit foreignpolicy.com →</p>
                </a>
            </div>
        </div>
        <?php else: ?>
        <div class="info-box" style="text-align: center; padding: 30px 22px;">
            <h2>Protected Content — Sign In Required</h2>
            <p style="color: #444; max-width: 680px; margin: 10px auto 18px auto;">
                All detailed CSS preparation resources—including the <strong>1,500-Mark Exam Structure</strong>, <strong>FPSC Rules &amp; Eligibility Criteria</strong>, <strong>12 Occupational Service Groups</strong>, <strong>1,200-Mark Subject Planner</strong>, <strong>Syllabus &amp; CSS-2026 Past Papers</strong>, and <strong>Recommended Reading</strong>—are protected for registered members.
            </p>
            <a href="register.php" class="btn">Sign Up Free</a>
            <a href="login.php?auth_required=1" class="btn btn-light">Candidate Login</a>
        </div>
        <?php endif; ?>
    </div>

    <div class="footer">
        &copy; <?php echo date("Y"); ?> CSS Academy for All | Educational Preparation Portal
    </div>

</body>
</html>