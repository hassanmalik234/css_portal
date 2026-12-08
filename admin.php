<?php
session_start();
require 'includes/db.php';

// Strict Auth & Admin Access Check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?auth_required=1");
    exit;
}
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: subjects.php");
    exit;
}

$message = "";

// 1. Handle Delete Request (Material or Past Paper)
if (isset($_GET['delete_type']) && isset($_GET['delete_id'])) {
    $del_type = $_GET['delete_type'];
    $del_id   = (int)$_GET['delete_id'];

    if ($del_type === 'material') {
        $stmt = $conn->prepare("SELECT file_path FROM materials WHERE id = ?");
        $stmt->bind_param("i", $del_id);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($res) {
            if (file_exists($res['file_path'])) {
                unlink($res['file_path']);
            }
            $del_stmt = $conn->prepare("DELETE FROM materials WHERE id = ?");
            $del_stmt->bind_param("i", $del_id);
            $del_stmt->execute();
            $del_stmt->close();
            $message = "<span style='color: green;'>Study material deleted successfully.</span>";
        }
    } elseif ($del_type === 'past_paper') {
        $stmt = $conn->prepare("SELECT file_path FROM past_papers WHERE id = ?");
        $stmt->bind_param("i", $del_id);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($res) {
            if (file_exists($res['file_path'])) {
                unlink($res['file_path']);
            }
            $del_stmt = $conn->prepare("DELETE FROM past_papers WHERE id = ?");
            $del_stmt->bind_param("i", $del_id);
            $del_stmt->execute();
            $del_stmt->close();
            $message = "<span style='color: green;'>Past paper deleted successfully.</span>";
        }
    }
}

// 2. Handle Add New Subject Submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'add_subject') {
    $new_subject = trim($_POST['new_subject_name']);
    $new_category = trim($_POST['new_category']);

    if ($new_subject !== "") {
        $stmt = $conn->prepare("INSERT INTO subjects (subject_name, category) VALUES (?, ?)");
        $stmt->bind_param("ss", $new_subject, $new_category);
        if ($stmt->execute()) {
            $message = "<span style='color: green;'>New subject '<strong>" . htmlspecialchars($new_subject) . "</strong>' added!</span>";
        } else {
            $message = "<span style='color: red;'>Error adding subject (it may already exist).</span>";
        }
        $stmt->close();
    }
}

// 3. Handle File Upload Form Submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && (!isset($_POST['action']) || $_POST['action'] === 'upload_file')) {
    $subject_id = $_POST['subject_id'];
    $upload_type = $_POST['upload_type']; // 'material' or 'past_paper'
    $title_or_year = trim($_POST['title_or_year']);

    if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] == 0) {
        $file_name = $_FILES['pdf_file']['name'];
        $file_tmp  = $_FILES['pdf_file']['tmp_name'];
        $file_ext  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if ($file_ext === 'pdf') {
            $new_filename = time() . '_' . preg_replace('/[^a-zA-Z0-9.\-_]/', '', $file_name);
            $target_dir = "uploads/";
            $target_path = $target_dir . $new_filename;

            if (move_uploaded_file($file_tmp, $target_path)) {
                if ($upload_type === 'material') {
                    $stmt = $conn->prepare("INSERT INTO materials (subject_id, title, file_path) VALUES (?, ?, ?)");
                    $stmt->bind_param("iss", $subject_id, $title_or_year, $target_path);
                } else {
                    $year = (int)$title_or_year;
                    $stmt = $conn->prepare("INSERT INTO past_papers (subject_id, year, file_path) VALUES (?, ?, ?)");
                    $stmt->bind_param("iis", $subject_id, $year, $target_path);
                }

                if ($stmt->execute()) {
                    $message = "<span style='color: green;'>File uploaded and saved successfully!</span>";
                } else {
                    $message = "<span style='color: red;'>Database error: Could not save file details.</span>";
                }
                $stmt->close();
            } else {
                $message = "<span style='color: red;'>Failed to move uploaded file to the 'uploads' directory.</span>";
            }
        } else {
            $message = "<span style='color: red;'>Invalid file format! Only PDF files are allowed.</span>";
        }
    } else {
        $message = "<span style='color: red;'>Please select a valid file to upload.</span>";
    }
}

// Fetch existing subjects for dropdown
$subjects_result = $conn->query("SELECT * FROM subjects ORDER BY category ASC, subject_name ASC");

// Fetch all uploaded materials and past papers for management table
$all_materials = $conn->query("SELECT m.id, m.title, m.file_path, s.subject_name FROM materials m JOIN subjects s ON m.subject_id = s.id ORDER BY m.id DESC");
$all_papers = $conn->query("SELECT p.id, p.year, p.file_path, s.subject_name FROM past_papers p JOIN subjects s ON p.subject_id = s.id ORDER BY p.id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CSS Academy - Admin Management Panel</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .admin-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(360px, 1fr));
            gap: 24px;
            margin-top: 25px;
        }
        .del-link {
            color: #d93025;
            font-weight: bold;
            font-size: 0.85rem;
        }
        .del-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <div class="top-header">
        <h2>CSS ACADEMY FOR ALL</h2>
        <p>Admin Portal — Subject & Resource Management</p>
    </div>

    <nav class="navbar">
        <a class="brand" href="index.php">Home</a>
        <div class="links">
            <a href="subjects.php">Subjects & Resources</a>
            <a class="active" href="admin.php">Admin Panel</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="container-large">

        <?php if ($message != ""): ?>
            <div style="text-align: center; font-weight: bold; margin-top: 20px; padding: 12px; background: #fff; border: 1px solid #ccc; border-left: 5px solid #0d5c31;">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="admin-grid">
            <!-- Box 1: Upload PDF -->
            <div class="form-box">
                <h2>Upload Study Material / Past Paper</h2>

                <form method="POST" action="admin.php" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="upload_file">

                    <label for="subject_id">Select Subject</label>
                    <select name="subject_id" id="subject_id" required>
                        <option value="">-- Choose Subject --</option>
                        <?php while ($row = $subjects_result->fetch_assoc()): ?>
                            <option value="<?php echo $row['id']; ?>">
                                <?php echo htmlspecialchars($row['subject_name']); ?> (<?php echo htmlspecialchars($row['category']); ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>

                    <label for="upload_type">Upload Category</label>
                    <select name="upload_type" id="upload_type" required>
                        <option value="material">Study Material / Notes</option>
                        <option value="past_paper">Past Paper</option>
                    </select>

                    <label for="title_or_year">Title or Year (e.g., 'Chapter 1 Notes' OR '2026')</label>
                    <input type="text" id="title_or_year" name="title_or_year" required placeholder="Enter note title or past paper year">

                    <label for="pdf_file">Select PDF File</label>
                    <input type="file" id="pdf_file" name="pdf_file" accept=".pdf" required>

                    <button type="submit" class="btn">Upload PDF</button>
                </form>
            </div>

            <!-- Box 2: Quick Add New Subject -->
            <div class="form-box">
                <h2>Add New CSS Subject</h2>
                <p style="font-size: 0.88rem; color: #555; margin-bottom: 10px;">Create a new Compulsory or Optional subject folder before uploading its notes or past papers.</p>

                <form method="POST" action="admin.php">
                    <input type="hidden" name="action" value="add_subject">

                    <label for="new_subject_name">Subject Name</label>
                    <input type="text" id="new_subject_name" name="new_subject_name" required placeholder="e.g., International Relations">

                    <label for="new_category">Category</label>
                    <select name="new_category" id="new_category" required>
                        <option value="Compulsory">Compulsory</option>
                        <option value="Optional">Optional</option>
                    </select>

                    <button type="submit" class="btn">Add Subject</button>
                </form>
            </div>
        </div>

        <!-- Box 3: Manage Existing Files -->
        <div class="info-box" style="margin-top: 30px;">
            <h2>Manage Uploaded Files</h2>
            <table class="fpsc-table">
                <thead>
                    <tr>
                        <th>Subject</th>
                        <th>Type</th>
                        <th>Title / Year</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($m = $all_materials->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($m['subject_name']); ?></td>
                            <td>Notes / Material</td>
                            <td><a href="<?php echo htmlspecialchars($m['file_path']); ?>" target="_blank" style="color: #0d5c31; font-weight: bold;"><?php echo htmlspecialchars($m['title']); ?></a></td>
                            <td><a class="del-link" href="admin.php?delete_type=material&delete_id=<?php echo $m['id']; ?>" onclick="return confirm('Delete this note permanently?');">Delete</a></td>
                        </tr>
                    <?php endwhile; ?>

                    <?php while ($p = $all_papers->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($p['subject_name']); ?></td>
                            <td>Past Paper</td>
                            <td><a href="<?php echo htmlspecialchars($p['file_path']); ?>" target="_blank" style="color: #0d5c31; font-weight: bold;">Year <?php echo htmlspecialchars($p['year']); ?></a></td>
                            <td><a class="del-link" href="admin.php?delete_type=past_paper&delete_id=<?php echo $p['id']; ?>" onclick="return confirm('Delete this past paper permanently?');">Delete</a></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    </div>

    <div class="footer">
        &copy; <?php echo date("Y"); ?> CSS Academy for All | Admin Control Panel
    </div>

</body>
</html>