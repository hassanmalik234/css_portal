<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CSS Subject Selection & 1,200-Mark Validator - CSS Academy</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .tracker-bar {
            position: sticky;
            top: 0;
            z-index: 90;
            background: #ffffff;
            border: 2px solid #0d5c31;
            border-radius: 5px;
            padding: 15px 20px;
            margin-bottom: 22px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.12);
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }
        .score-pill {
            background: #eef5f0;
            border: 1px solid #0d5c31;
            color: #0d5c31;
            padding: 8px 14px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 0.95rem;
        }
        .status-msg {
            font-weight: bold;
            font-size: 0.92rem;
            padding: 8px 12px;
            border-radius: 4px;
        }
        .status-pending {
            background: #fff8e6;
            color: #8a5a00;
            border: 1px solid #f0c36d;
        }
        .status-valid {
            background: #e6f4ea;
            color: #0d5c31;
            border: 1px solid #0d5c31;
        }
        .status-error {
            background: #fce8e6;
            color: #c5221f;
            border: 1px solid #f28b82;
        }
        .group-box {
            background: #fff;
            border: 1px solid #d5dce2;
            border-left: 5px solid #0d5c31;
            border-radius: 4px;
            padding: 18px 20px;
            margin-bottom: 18px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.04);
        }
        .group-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #eee;
            padding-bottom: 8px;
            margin-bottom: 12px;
            flex-wrap: wrap;
            gap: 8px;
        }
        .group-header h3 {
            color: #0d5c31;
            font-size: 1.08rem;
        }
        .group-rule {
            font-size: 0.8rem;
            background: #eef5f0;
            color: #0d5c31;
            padding: 3px 9px;
            border-radius: 3px;
            font-weight: bold;
        }
        .subject-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 10px;
        }
        .sub-option {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            cursor: pointer;
            background: #fafafa;
            font-size: 0.92rem;
            transition: all 0.15s;
        }
        .sub-option:hover {
            border-color: #0d5c31;
            background: #f1f7f3;
        }
        .sub-option input {
            accent-color: #0d5c31;
            width: 16px;
            height: 16px;
            cursor: pointer;
        }
        .marks-tag {
            margin-left: auto;
            font-size: 0.78rem;
            font-weight: bold;
            color: #555;
            background: #e9ecef;
            padding: 2px 7px;
            border-radius: 3px;
        }
        .summary-card {
            background: #fff;
            border: 2px solid #0d5c31;
            border-radius: 5px;
            padding: 22px;
            margin-top: 25px;
        }
        .summary-card h2 {
            color: #0d5c31;
            margin-bottom: 12px;
            font-size: 1.25rem;
        }
        @media print {
            .navbar, .top-header, .group-box, .no-print, .footer {
                display: none !important;
            }
            .summary-card {
                border: 1px solid #000;
            }
        }
    </style>
</head>
<body>

    <div class="top-header">
        <h2>CSS ACADEMY FOR ALL</h2>
        <p>FPSC CSS 1,200-Mark Subject Selection & Combination Validator</p>
    </div>

    <nav class="navbar">
        <a class="brand" href="index.php">Home</a>
        <div class="links">
            <a href="index.php">Exam Guide</a>
            <a class="active" href="calculator.php">Subject Planner</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="subjects.php">Study Resources</a>
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <a href="admin.php">Admin Panel</a>
                <?php endif; ?>
                <a href="logout.php">Logout</a>
            <?php else: ?>
                <a href="login.php">Login</a>
                <a href="register.php">Sign Up Free</a>
            <?php endif; ?>
        </div>
    </nav>

    <div class="container-large" style="margin-top: 22px;">

        <!-- Sticky Live Score & Rule Validator -->
        <div class="tracker-bar">
            <div>
                <span class="score-pill">Compulsory: 600 Marks</span>
                <span class="score-pill" id="optMarksPill">Optional: 0 / 600 Marks</span>
                <span class="score-pill" id="totalMarksPill">Total: 600 / 1,200</span>
            </div>
            <div id="validationStatus" class="status-msg status-pending">
                Select 600 marks from Optional Groups I–VII (Max 1 subject per group).
            </div>
            <div class="no-print">
                <button type="button" class="btn-mini btn-download" onclick="resetPlanner()" style="padding: 8px 12px;">Reset All</button>
                <button type="button" class="btn" onclick="window.print()" style="padding: 8px 14px; font-size: 0.9rem;">Print Plan</button>
            </div>
        </div>

        <!-- Fixed 600 Compulsory Marks -->
        <div class="info-box">
            <h2>Part I: Compulsory Subjects (600 Marks — Mandatory for All)</h2>
            <p style="font-size: 0.9rem; color: #555; margin-bottom: 10px;">Every candidate must appear in all 6 compulsory papers (100 marks each; 40% passing mark per paper):</p>
            <div class="subject-grid">
                <div class="sub-option" style="background:#eef5f0; border-color:#0d5c31; cursor:default;"><span>1. English Essay</span><span class="marks-tag">100</span></div>
                <div class="sub-option" style="background:#eef5f0; border-color:#0d5c31; cursor:default;"><span>2. English (Precis & Composition)</span><span class="marks-tag">100</span></div>
                <div class="sub-option" style="background:#eef5f0; border-color:#0d5c31; cursor:default;"><span>3. General Science & Ability</span><span class="marks-tag">100</span></div>
                <div class="sub-option" style="background:#eef5f0; border-color:#0d5c31; cursor:default;"><span>4. Current Affairs</span><span class="marks-tag">100</span></div>
                <div class="sub-option" style="background:#eef5f0; border-color:#0d5c31; cursor:default;"><span>5. Pakistan Affairs</span><span class="marks-tag">100</span></div>
                <div class="sub-option" style="background:#eef5f0; border-color:#0d5c31; cursor:default;"><span>6. Islamic Studies / Comparative Religion</span><span class="marks-tag">100</span></div>
            </div>
        </div>

        <h2 style="color: #0d5c31; margin: 22px 0 12px 0;">Part II: Optional Subjects (Select Exactly 600 Marks)</h2>

        <!-- Group I -->
        <div class="group-box">
            <div class="group-header">
                <h3>Group I (200 Marks Subjects)</h3>
                <span class="group-rule">Select at most 1 subject (200 Marks)</span>
            </div>
            <div class="subject-grid">
                <label class="sub-option"><input type="checkbox" name="g1" value="Accountancy & Auditing" data-marks="200" onchange="handleGroupSelect(this, 'g1')"> Accountancy & Auditing <span class="marks-tag">200</span></label>
                <label class="sub-option"><input type="checkbox" name="g1" value="Economics" data-marks="200" onchange="handleGroupSelect(this, 'g1')"> Economics <span class="marks-tag">200</span></label>
                <label class="sub-option"><input type="checkbox" name="g1" value="Computer Science" data-marks="200" onchange="handleGroupSelect(this, 'g1')"> Computer Science <span class="marks-tag">200</span></label>
                <label class="sub-option"><input type="checkbox" name="g1" value="Political Science" data-marks="200" onchange="handleGroupSelect(this, 'g1')"> Political Science <span class="marks-tag">200</span></label>
                <label class="sub-option"><input type="checkbox" name="g1" value="International Relations" data-marks="200" onchange="handleGroupSelect(this, 'g1')"> International Relations <span class="marks-tag">200</span></label>
            </div>
        </div>

        <!-- Group II -->
        <div class="group-box">
            <div class="group-header">
                <h3>Group II (200 Marks or 100 Marks Science Subjects)</h3>
                <span class="group-rule">Select at most 1 subject (100 or 200 Marks)</span>
            </div>
            <div class="subject-grid">
                <label class="sub-option"><input type="checkbox" name="g2" value="Physics" data-marks="200" onchange="handleGroupSelect(this, 'g2')"> Physics <span class="marks-tag">200</span></label>
                <label class="sub-option"><input type="checkbox" name="g2" value="Chemistry" data-marks="200" onchange="handleGroupSelect(this, 'g2')"> Chemistry <span class="marks-tag">200</span></label>
                <label class="sub-option"><input type="checkbox" name="g2" value="Applied Mathematics" data-marks="100" onchange="handleGroupSelect(this, 'g2')"> Applied Mathematics <span class="marks-tag">100</span></label>
                <label class="sub-option"><input type="checkbox" name="g2" value="Pure Mathematics" data-marks="100" onchange="handleGroupSelect(this, 'g2')"> Pure Mathematics <span class="marks-tag">100</span></label>
                <label class="sub-option"><input type="checkbox" name="g2" value="Statistics" data-marks="100" onchange="handleGroupSelect(this, 'g2')"> Statistics <span class="marks-tag">100</span></label>
                <label class="sub-option"><input type="checkbox" name="g2" value="Geology" data-marks="100" onchange="handleGroupSelect(this, 'g2')"> Geology <span class="marks-tag">100</span></label>
            </div>
        </div>

        <!-- Group III -->
        <div class="group-box">
            <div class="group-header">
                <h3>Group III (100 Marks Management & Governance)</h3>
                <span class="group-rule">Select at most 1 subject (100 Marks)</span>
            </div>
            <div class="subject-grid">
                <label class="sub-option"><input type="checkbox" name="g3" value="Business Administration" data-marks="100" onchange="handleGroupSelect(this, 'g3')"> Business Administration <span class="marks-tag">100</span></label>
                <label class="sub-option"><input type="checkbox" name="g3" value="Public Administration" data-marks="100" onchange="handleGroupSelect(this, 'g3')"> Public Administration <span class="marks-tag">100</span></label>
                <label class="sub-option"><input type="checkbox" name="g3" value="Governance & Public Policies" data-marks="100" onchange="handleGroupSelect(this, 'g3')"> Governance & Public Policies <span class="marks-tag">100</span></label>
                <label class="sub-option"><input type="checkbox" name="g3" value="Town Planning & Urban Management" data-marks="100" onchange="handleGroupSelect(this, 'g3')"> Town Planning & Urban Mgmt <span class="marks-tag">100</span></label>
            </div>
        </div>

        <!-- Group IV -->
        <div class="group-box">
            <div class="group-header">
                <h3>Group IV (100 Marks History Subjects)</h3>
                <span class="group-rule">Select at most 1 subject (100 Marks)</span>
            </div>
            <div class="subject-grid">
                <label class="sub-option"><input type="checkbox" name="g4" value="History of Pakistan & India" data-marks="100" onchange="handleGroupSelect(this, 'g4')"> History of Pakistan & India <span class="marks-tag">100</span></label>
                <label class="sub-option"><input type="checkbox" name="g4" value="Islamic History & Culture" data-marks="100" onchange="handleGroupSelect(this, 'g4')"> Islamic History & Culture <span class="marks-tag">100</span></label>
                <label class="sub-option"><input type="checkbox" name="g4" value="British History" data-marks="100" onchange="handleGroupSelect(this, 'g4')"> British History <span class="marks-tag">100</span></label>
                <label class="sub-option"><input type="checkbox" name="g4" value="European History" data-marks="100" onchange="handleGroupSelect(this, 'g4')"> European History <span class="marks-tag">100</span></label>
                <label class="sub-option"><input type="checkbox" name="g4" value="History of USA" data-marks="100" onchange="handleGroupSelect(this, 'g4')"> History of USA <span class="marks-tag">100</span></label>
            </div>
        </div>

        <!-- Group V -->
        <div class="group-box">
            <div class="group-header">
                <h3>Group V (100 Marks Sciences & Agriculture)</h3>
                <span class="group-rule">Select at most 1 subject (100 Marks)</span>
            </div>
            <div class="subject-grid">
                <label class="sub-option"><input type="checkbox" name="g5" value="Gender Studies" data-marks="100" onchange="handleGroupSelect(this, 'g5')"> Gender Studies <span class="marks-tag">100</span></label>
                <label class="sub-option"><input type="checkbox" name="g5" value="Environmental Sciences" data-marks="100" onchange="handleGroupSelect(this, 'g5')"> Environmental Sciences <span class="marks-tag">100</span></label>
                <label class="sub-option"><input type="checkbox" name="g5" value="Agriculture & Forestry" data-marks="100" onchange="handleGroupSelect(this, 'g5')"> Agriculture & Forestry <span class="marks-tag">100</span></label>
                <label class="sub-option"><input type="checkbox" name="g5" value="Botany" data-marks="100" onchange="handleGroupSelect(this, 'g5')"> Botany <span class="marks-tag">100</span></label>
                <label class="sub-option"><input type="checkbox" name="g5" value="Zoology" data-marks="100" onchange="handleGroupSelect(this, 'g5')"> Zoology <span class="marks-tag">100</span></label>
                <label class="sub-option"><input type="checkbox" name="g5" value="English Literature" data-marks="100" onchange="handleGroupSelect(this, 'g5')"> English Literature <span class="marks-tag">100</span></label>
                <label class="sub-option"><input type="checkbox" name="g5" value="Urdu Literature" data-marks="100" onchange="handleGroupSelect(this, 'g5')"> Urdu Literature <span class="marks-tag">100</span></label>
            </div>
        </div>

        <!-- Group VI -->
        <div class="group-box">
            <div class="group-header">
                <h3>Group VI (100 Marks Law & Social Sciences)</h3>
                <span class="group-rule">Select at most 1 subject (100 Marks)</span>
            </div>
            <div class="subject-grid">
                <label class="sub-option"><input type="checkbox" name="g6" value="Law" data-marks="100" onchange="handleGroupSelect(this, 'g6')"> Law <span class="marks-tag">100</span></label>
                <label class="sub-option"><input type="checkbox" name="g6" value="Constitutional Law" data-marks="100" onchange="handleGroupSelect(this, 'g6')"> Constitutional Law <span class="marks-tag">100</span></label>
                <label class="sub-option"><input type="checkbox" name="g6" value="International Law" data-marks="100" onchange="handleGroupSelect(this, 'g6')"> International Law <span class="marks-tag">100</span></label>
                <label class="sub-option"><input type="checkbox" name="g6" value="Muslim Law & Jurisprudence" data-marks="100" onchange="handleGroupSelect(this, 'g6')"> Muslim Law & Jurisprudence <span class="marks-tag">100</span></label>
                <label class="sub-option"><input type="checkbox" name="g6" value="Mercantile Law" data-marks="100" onchange="handleGroupSelect(this, 'g6')"> Mercantile Law <span class="marks-tag">100</span></label>
                <label class="sub-option"><input type="checkbox" name="g6" value="Criminology" data-marks="100" onchange="handleGroupSelect(this, 'g6')"> Criminology <span class="marks-tag">100</span></label>
                <label class="sub-option"><input type="checkbox" name="g6" value="Philosophy" data-marks="100" onchange="handleGroupSelect(this, 'g6')"> Philosophy <span class="marks-tag">100</span></label>
            </div>
        </div>

        <!-- Group VII -->
        <div class="group-box">
            <div class="group-header">
                <h3>Group VII (100 Marks Humanities & Regional Languages)</h3>
                <span class="group-rule">Select at most 1 subject (100 Marks)</span>
            </div>
            <div class="subject-grid">
                <label class="sub-option"><input type="checkbox" name="g7" value="Journalism & Mass Communication" data-marks="100" onchange="handleGroupSelect(this, 'g7')"> Journalism & Mass Comm. <span class="marks-tag">100</span></label>
                <label class="sub-option"><input type="checkbox" name="g7" value="Psychology" data-marks="100" onchange="handleGroupSelect(this, 'g7')"> Psychology <span class="marks-tag">100</span></label>
                <label class="sub-option"><input type="checkbox" name="g7" value="Geography" data-marks="100" onchange="handleGroupSelect(this, 'g7')"> Geography <span class="marks-tag">100</span></label>
                <label class="sub-option"><input type="checkbox" name="g7" value="Sociology" data-marks="100" onchange="handleGroupSelect(this, 'g7')"> Sociology <span class="marks-tag">100</span></label>
                <label class="sub-option"><input type="checkbox" name="g7" value="Anthropology" data-marks="100" onchange="handleGroupSelect(this, 'g7')"> Anthropology <span class="marks-tag">100</span></label>
                <label class="sub-option"><input type="checkbox" name="g7" value="Punjabi / Sindhi / Pashto / Balochi" data-marks="100" onchange="handleGroupSelect(this, 'g7')"> Regional Language (Punjabi/Sindhi/Pashto/Balochi) <span class="marks-tag">100</span></label>
            </div>
        </div>

        <!-- Finalized Study Plan Summary -->
        <div class="summary-card">
            <h2>Your Selected CSS Written Exam Combination (1,200 Marks)</h2>
            <table class="fpsc-table">
                <thead>
                    <tr>
                        <th>Category / Group</th>
                        <th>Selected Subject</th>
                        <th>Marks</th>
                    </tr>
                </thead>
                <tbody id="summaryTableBody">
                    <tr>
                        <td>Compulsory (6 Papers)</td>
                        <td>English Essay, Precis, GSA, Current Affairs, Pak Affairs, Islamiat</td>
                        <td><strong>600</strong></td>
                    </tr>
                </tbody>
            </table>
        </div>

    </div>

    <div class="footer">
        &copy; <?php echo date("Y"); ?> CSS Academy for All | FPSC Rules Subject Planner
    </div>

    <script>
        function handleGroupSelect(checkbox, groupName) {
            // FPSC Rule: Only 1 subject allowed per group
            if (checkbox.checked) {
                document.querySelectorAll('input[name="' + groupName + '"]').forEach(cb => {
                    if (cb !== checkbox) {
                        cb.checked = false;
                    }
                });
            }
            updateCalculator();
        }

        function updateCalculator() {
            const checkedBoxes = document.querySelectorAll('input[type="checkbox"]:checked');
            let optionalMarks = 0;
            let rowsHtml = `
                <tr>
                    <td>Compulsory (6 Papers)</td>
                    <td>English Essay, Precis, GSA, Current Affairs, Pak Affairs, Islamiat</td>
                    <td><strong>600</strong></td>
                </tr>
            `;

            checkedBoxes.forEach(cb => {
                const marks = parseInt(cb.getAttribute('data-marks'));
                const groupLabel = cb.name.toUpperCase().replace('G', 'Group ');
                optionalMarks += marks;
                rowsHtml += `
                    <tr>
                        <td>Optional (${groupLabel})</td>
                        <td>${cb.value}</td>
                        <td><strong>${marks}</strong></td>
                    </tr>
                `;
            });

            rowsHtml += `
                <tr style="background:#eef5f0;">
                    <td colspan="2"><strong>TOTAL WRITTEN EXAMINATION MARKS</strong></td>
                    <td><strong>${600 + optionalMarks} / 1,200</strong></td>
                </tr>
            `;

            document.getElementById('summaryTableBody').innerHTML = rowsHtml;
            document.getElementById('optMarksPill').textContent = `Optional: ${optionalMarks} / 600 Marks`;
            document.getElementById('totalMarksPill').textContent = `Total: ${600 + optionalMarks} / 1,200`;

            const statusEl = document.getElementById('validationStatus');
            if (optionalMarks === 600) {
                statusEl.className = 'status-msg status-valid';
                statusEl.textContent = '✓ Valid FPSC Combination! Exactly 600 Optional Marks selected.';
            } else if (optionalMarks > 600) {
                statusEl.className = 'status-msg status-error';
                statusEl.textContent = `✕ Exceeded by ${optionalMarks - 600} marks! Uncheck one subject so Optional equals 600.`;
            } else {
                statusEl.className = 'status-msg status-pending';
                statusEl.textContent = `Select ${600 - optionalMarks} more Optional Marks to reach 600.`;
            }
        }

        function resetPlanner() {
            document.querySelectorAll('input[type="checkbox"]').forEach(cb => cb.checked = false);
            updateCalculator();
        }
    </script>

</body>
</html>