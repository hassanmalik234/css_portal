<?php
session_start();
require 'includes/db.php';

// Protect page: require candidate login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?auth_required=1&next=subjects.php");
    exit;
}

// Fetch subjects and their resources
$sql = "SELECT s.id AS subject_id, s.subject_name, s.category,
               m.id AS material_id, m.title AS material_title, m.file_path AS material_path,
               p.id AS paper_id, p.year AS paper_year, p.file_path AS paper_path
        FROM subjects s
        LEFT JOIN materials m ON s.id = m.subject_id
        LEFT JOIN past_papers p ON s.id = p.subject_id
        ORDER BY s.category ASC, s.subject_name ASC";

$result = $conn->query($sql);

$subjects = [];
while ($row =$result->fetch_assoc()) {
    $sub_id =$row['subject_id'];
    if (!isset($subjects[$sub_id])) {
        $subjects[$sub_id] = [
            'name' => $row['subject_name'],
            'category' => $row['category'],
            'materials' => [],
            'past_papers' => []
        ];
    }
    
    if ($row['material_id'] && !isset($subjects[$sub_id]['materials'][$row['material_id']])) {$subjects[$sub_id]['materials'][$row['material_id']] = [
            'title' => $row['material_title'],
            'path' => $row['material_path']
        ];
    }
    
    if ($row['paper_id'] && !isset($subjects[$sub_id]['past_papers'][$row['paper_id']])) {$subjects[$sub_id]['past_papers'][$row['paper_id']] = [
            'year' => $row['paper_year'],
            'path' => $row['paper_path']
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CSS Academy - Study Resources</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        /* Search & Filter Toolbar */
        .filter-bar {
            background: #fff;
            padding: 16px;
            border: 1px solid #d5dce2;
            border-top: 4px solid #0d5c31;
            border-radius: 4px;
            margin: 20px 0;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 6px rgba(0,0,0,0.05);
        }
        .search-input {
            flex: 1;
            min-width: 220px;
            padding: 10px 14px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 0.95rem;
        }
        .search-input:focus {
            outline: none;
            border-color: #0d5c31;
        }
        .filter-btns {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .filter-btn {
            padding: 8px 16px;
            border: 1px solid #0d5c31;
            background: #fff;
            color: #0d5c31;
            font-weight: bold;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9rem;
        }
        .filter-btn.active, .filter-btn:hover {
            background: #0d5c31;
            color: #fff;
        }

        /* Resource Cards */
        .resource-card {
            background: #fff;
            border: 1px solid #ddd;
            border-left: 5px solid #0d5c31;
            border-radius: 4px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .resource-card h3 {
            color: #0d5c31;
            margin-bottom: 10px;
            font-size: 1.2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }
        .cat-badge {
            font-size: 0.78rem;
            background: #0d5c31;
            color: white;
            padding: 3px 10px;
            border-radius: 3px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .resource-section {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px dashed #ccc;
        }
        .resource-section h4 {
            font-size: 0.95rem;
            color: #444;
            margin-bottom: 8px;
        }
        .file-list {
            list-style: none;
            padding-left: 0;
        }
        .file-list li {
            margin-bottom: 8px;
            font-size: 0.92rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f9fbf9;
            padding: 8px 12px;
            border: 1px solid #e5ece7;
            border-radius: 4px;
            flex-wrap: wrap;
            gap: 8px;
        }
        .file-actions {
            display: flex;
            gap: 8px;
        }
        .btn-mini {
            padding: 4px 10px;
            font-size: 0.82rem;
            border-radius: 3px;
            font-weight: bold;
            cursor: pointer;
            border: 1px solid #0d5c31;
        }
        .btn-preview {
            background: #0d5c31;
            color: #fff;
        }
        .btn-preview:hover {
            background: #094223;
        }
        .btn-download {
            background: #fff;
            color: #0d5c31;
        }
        .btn-download:hover {
            background: #eef5f0;
        }
        .no-files {
            font-size: 0.85rem;
            color: #888;
            font-style: italic;
        }

        /* In-Browser PDF Reader Modal */
        .pdf-modal {
            display: none;
            position: fixed;
            z-index: 999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.75);
        }
        .pdf-modal-content {
            background: #fff;
            margin: 2% auto;
            width: 90%;
            max-width: 1000px;
            height: 90%;
            border-radius: 5px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            border-top: 4px solid #0d5c31;
        }
        .pdf-modal-header {
            background: #0d5c31;
            color: #fff;
            padding: 12px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .close-modal {
            background: #d93025;
            color: #fff;
            border: none;
            padding: 6px 12px;
            border-radius: 3px;
            cursor: pointer;
            font-weight: bold;
        }
        .pdf-frame {
            width: 100%;
            height: 100%;
            border: none;
        }
    </style>
</head>
<body>

    <div class="top-header">
        <h2>CSS ACADEMY FOR ALL</h2>
        <p>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>! — Digital Study Library</p>
    </div>

    <nav class="navbar">
        <a class="brand" href="index.php">Home</a>
        <div class="links">
            <a href="calculator.php">Subject Planner</a>
            <a class="active" href="subjects.php">Subjects & Resources</a>
            
            <?php if (isset($_SESSION['role']) &&$_SESSION['role'] === 'admin'): ?>
                <a href="admin.php">Admin Panel</a>
            <?php endif; ?>
            
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="container-large">
        <h2 style="margin: 20px 0 5px 0; color: #0d5c31;">Available Subjects & Resources</h2>
        <p style="color: #555; font-size: 0.92rem;">Search by subject name or filter by Compulsory / Optional category. Click <strong>Preview</strong> to read PDFs inside the portal.</p>

        <!-- Search & Filter Bar -->
        <div class="filter-bar">
            <input type="text" id="subjectSearch" class="search-input" placeholder="Search subjects (e.g., English, Pakistan Affairs, General Science)...">
            <div class="filter-btns">
                <button class="filter-btn active" onclick="filterCategory('all', this)">All Subjects</button>
                <button class="filter-btn" onclick="filterCategory('compulsory', this)">Compulsory</button>
                <button class="filter-btn" onclick="filterCategory('optional', this)">Optional</button>
            </div>
        </div>
        
        <div id="subjectsContainer">
            <?php if (empty($subjects)): ?>
                <div class="info-box">
                    <p>No subjects found in the database yet. Log in as Admin to add subjects and upload PDFs.</p>
                </div>
            <?php else: ?>
                <?php foreach ($subjects as $sub_id =>$sub): ?>
                    <div class="resource-card" 
                         data-name="<?php echo strtolower(htmlspecialchars($sub['name'])); ?>" 
                         data-category="<?php echo strtolower(htmlspecialchars($sub['category'])); ?>">
                        <h3>
                            <span><?php echo htmlspecialchars($sub['name']); ?></span>
                            <span class="cat-badge"><?php echo htmlspecialchars($sub['category']); ?></span>
                        </h3>
                        
                        <div class="resource-section">
                            <h4>Study Materials & Notes:</h4>
                            <?php if (!empty($sub['materials'])): ?>
                                <ul class="file-list">
                                    <?php foreach ($sub['materials'] as$mat): ?>
                                        <li>
                                            <span>📄 <strong><?php echo htmlspecialchars($mat['title']); ?></strong></span>
                                            <div class="file-actions">
                                                <button type="button" class="btn-mini btn-preview" onclick="openPdfModal('<?php echo htmlspecialchars($mat['path'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($mat['title'], ENT_QUOTES); ?>')">Preview PDF</button>
                                                <a href="<?php echo htmlspecialchars($mat['path']); ?>" target="_blank" class="btn-mini btn-download">Open / Download</a>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p class="no-files">No notes uploaded yet.</p>
                            <?php endif; ?>
                        </div>

                        <div class="resource-section">
                            <h4>Past Papers:</h4>
                            <?php if (!empty($sub['past_papers'])): ?>
                                <ul class="file-list">
                                    <?php foreach ($sub['past_papers'] as$paper): ?>
                                        <li>
                                            <span>📌 <strong>FPSC Past Paper — Year <?php echo htmlspecialchars($paper['year']); ?></strong></span>
                                            <div class="file-actions">
                                                <button type="button" class="btn-mini btn-preview" onclick="openPdfModal('<?php echo htmlspecialchars($paper['path'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($sub['name'] . ' - Past Paper ' .$paper['year'], ENT_QUOTES); ?>')">Preview PDF</button>
                                                <a href="<?php echo htmlspecialchars($paper['path']); ?>" target="_blank" class="btn-mini btn-download">Open / Download</a>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p class="no-files">No past papers uploaded yet.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- In-Browser PDF Preview Modal -->
    <div id="pdfModal" class="pdf-modal">
        <div class="pdf-modal-content">
            <div class="pdf-modal-header">
                <strong id="pdfModalTitle">Document Preview</strong>
                <button type="button" class="close-modal" onclick="closePdfModal()">✕ Close Reader</button>
            </div>
            <iframe id="pdfViewerFrame" class="pdf-frame" src=""></iframe>
        </div>
    </div>

    <div class="footer">
        &copy; <?php echo date("Y"); ?> CSS Academy for All | Candidate Study Portal
    </div>

    <script>
        let currentCategory = 'all';

        document.getElementById('subjectSearch').addEventListener('keyup', applyFilters);

        function filterCategory(category, btn) {
            currentCategory = category;
            document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            applyFilters();
        }

        function applyFilters() {
            const query = document.getElementById('subjectSearch').value.toLowerCase().trim();
            const cards = document.querySelectorAll('.resource-card');

            cards.forEach(card => {
                const name = card.getAttribute('data-name');
                const cat = card.getAttribute('data-category');

                const matchesSearch = name.includes(query);
                const matchesCat = (currentCategory === 'all') || cat.includes(currentCategory);

                card.style.display = (matchesSearch && matchesCat) ? 'block' : 'none';
            });
        }

        function openPdfModal(filePath, title) {
            document.getElementById('pdfModalTitle').textContent = title;
            document.getElementById('pdfViewerFrame').src = filePath;
            document.getElementById('pdfModal').style.display = 'block';
        }

        function closePdfModal() {
            document.getElementById('pdfModal').style.display = 'none';
            document.getElementById('pdfViewerFrame').src = '';
        }

        window.onclick = function(event) {
            const modal = document.getElementById('pdfModal');
            if (event.target === modal) {
                closePdfModal();
            }
        }
    </script>

</body>
</html>