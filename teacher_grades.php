<?php
require_once 'config.php';
requireRole('teacher');

$db = getDB();
$message = '';
$teacher_id = $_SESSION['user_id'];

// Save or update grade
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_grade'])) {
    $enrollment_id = intval($_POST['enrollment_id']);
    $grade = floatval($_POST['grade']);
    $remarks = $_POST['remarks'];
    
    // Check if grade exists
    $check = $db->query("SELECT id FROM grades WHERE enrollment_id = $enrollment_id");
    
    if ($check->num_rows > 0) {
        $stmt = $db->prepare("UPDATE grades SET grade = ?, remarks = ? WHERE enrollment_id = ?");
        $stmt->bind_param("dsi", $grade, $remarks, $enrollment_id);
    } else {
        $stmt = $db->prepare("INSERT INTO grades (enrollment_id, grade, remarks) VALUES (?, ?, ?)");
        $stmt->bind_param("ids", $enrollment_id, $grade, $remarks);
    }
    
    if ($stmt->execute()) {
        $message = 'Grade saved successfully';
    }
}

// Get teacher's courses with enrolled students
$courses = $db->query("SELECT c.* FROM courses c WHERE c.teacher_id = $teacher_id ORDER BY c.course_name");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Grade Students - SIS</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial; background: #f0f2f5; }
        .header { background: #2196F3; color: white; padding: 20px; display: flex; justify-content: space-between; align-items: center; }
        .header h1 { font-size: 24px; }
        .back { background: #4CAF50; color: white; padding: 8px 16px; border-radius: 4px; text-decoration: none; }
        .container { max-width: 1200px; margin: 40px auto; padding: 0 20px; }
        .card { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 30px; }
        h2 { color: #333; margin-bottom: 20px; }
        h3 { color: #555; margin: 20px 0 10px 0; }
        .message { background: #e8f5e9; color: #2e7d32; padding: 10px; border-radius: 4px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #2196F3; color: white; padding: 12px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #ddd; }
        input[type="number"], input[type="text"] { padding: 6px; border: 1px solid #ddd; border-radius: 4px; width: 100px; }
        textarea { width: 200px; padding: 6px; border: 1px solid #ddd; border-radius: 4px; }
        .btn-save { background: #4CAF50; color: white; padding: 6px 12px; border: none; border-radius: 4px; cursor: pointer; }
        .btn-save:hover { background: #45a049; }
    </style>
</head>
<body>
    <div class="header">
        <h1>✏️ Grade Students</h1>
        <a href="dashboard.php" class="back">← Back</a>
    </div>
    
    <div class="container">
        <div class="card">
            <h2>Student Grades</h2>
            
            <?php if ($message): ?>
                <div class="message"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <?php if ($courses->num_rows === 0): ?>
                <p>No courses found. Create a course first!</p>
            <?php else: ?>
                <?php while ($course = $courses->fetch_assoc()): ?>
                    <h3><?php echo htmlspecialchars($course['course_name']); ?> (<?php echo htmlspecialchars($course['course_code']); ?>)</h3>
                    
                    <?php
                    $course_id = $course['id'];
                    $enrollments = $db->query("
                        SELECT e.id as enrollment_id, u.full_name, u.username, g.grade, g.remarks 
                        FROM enrollments e 
                        JOIN users u ON e.student_id = u.id 
                        LEFT JOIN grades g ON e.id = g.enrollment_id 
                        WHERE e.course_id = $course_id 
                        ORDER BY u.full_name
                    ");
                    ?>
                    
                    <?php if ($enrollments->num_rows === 0): ?>
                        <p style="color: #999; margin: 10px 0;">No students enrolled yet.</p>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Student Name</th>
                                    <th>Username</th>
                                    <th>Grade (0-100)</th>
                                    <th>Remarks</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($enroll = $enrollments->fetch_assoc()): ?>
                                    <tr>
                                        <form method="POST">
                                            <input type="hidden" name="enrollment_id" value="<?php echo $enroll['enrollment_id']; ?>">
                                            
                                            <td><?php echo htmlspecialchars($enroll['full_name']); ?></td>
                                            <td><?php echo htmlspecialchars($enroll['username']); ?></td>
                                            <td>
                                                <input type="number" name="grade" min="0" max="100" step="0.01" 
                                                    value="<?php echo $enroll['grade'] ?: ''; ?>">
                                            </td>
                                            <td>
                                                <textarea name="remarks" rows="2"><?php echo htmlspecialchars($enroll['remarks'] ?: ''); ?></textarea>
                                            </td>
                                            <td>
                                                <button type="submit" name="save_grade" class="btn-save">Save</button>
                                            </td>
                                        </form>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>