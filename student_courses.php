<?php
require_once 'config.php';
requireRole('student');

$db = getDB();
$message = '';
$student_id = $_SESSION['user_id'];

// Enroll in course
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enroll'])) {
    $course_id = intval($_POST['course_id']);
    $enrollment_key = $_POST['enrollment_key'];
    
    // Verify enrollment key
    $stmt = $db->prepare("SELECT id FROM courses WHERE id = ? AND enrollment_key = ?");
    $stmt->bind_param("is", $course_id, $enrollment_key);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Try to enroll
        $stmt = $db->prepare("INSERT IGNORE INTO enrollments (student_id, course_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $student_id, $course_id);
        
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $message = 'Successfully enrolled in course!';
            } else {
                $message = 'You are already enrolled in this course.';
            }
        }
    } else {
        $message = 'Invalid enrollment key!';
    }
}

// Get all courses with enrollment status
$result = $db->query("
    SELECT c.*, u.full_name as teacher_name,
    (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id AND student_id = $student_id) as is_enrolled
    FROM courses c
    JOIN users u ON c.teacher_id = u.id
    ORDER BY c.course_name
");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Available Courses - SIS</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial; background: #f0f2f5; }
        .header { background: #2196F3; color: white; padding: 20px; display: flex; justify-content: space-between; align-items: center; }
        .header h1 { font-size: 24px; }
        .back { background: #4CAF50; color: white; padding: 8px 16px; border-radius: 4px; text-decoration: none; }
        .container { max-width: 1200px; margin: 40px auto; padding: 0 20px; }
        .card { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 30px; }
        h2 { color: #333; margin-bottom: 20px; }
        .message { background: #e8f5e9; color: #2e7d32; padding: 10px; border-radius: 4px; margin-bottom: 20px; }
        .course-card { border: 1px solid #ddd; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .course-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px; }
        .course-title { font-size: 20px; color: #333; font-weight: bold; }
        .course-code { color: #666; font-size: 14px; }
        .course-info { color: #666; margin-bottom: 10px; }
        .enrolled-badge { background: #4CAF50; color: white; padding: 6px 12px; border-radius: 4px; font-size: 14px; }
        .btn-enroll { background: #2196F3; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; }
        .btn-enroll:hover { background: #0b7dda; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; }
        .modal-content { background: white; margin: 100px auto; padding: 30px; width: 400px; border-radius: 8px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; }
        .btn-cancel { background: #999; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; margin-left: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>📖 Available Courses</h1>
        <a href="dashboard.php" class="back">← Back</a>
    </div>
    
    <div class="container">
        <div class="card">
            <h2>All Courses</h2>
            
            <?php if ($message): ?>
                <div class="message"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <?php if ($result->num_rows === 0): ?>
                <p>No courses available yet.</p>
            <?php else: ?>
                <?php while ($course = $result->fetch_assoc()): ?>
                    <div class="course-card">
                        <div class="course-header">
                            <div>
                                <div class="course-title"><?php echo htmlspecialchars($course['course_name']); ?></div>
                                <div class="course-code">Code: <?php echo htmlspecialchars($course['course_code']); ?></div>
                            </div>
                            <div>
                                <?php if ($course['is_enrolled']): ?>
                                    <span class="enrolled-badge">✓ Enrolled</span>
                                <?php else: ?>
                                    <button class="btn-enroll" onclick="showEnrollModal(<?php echo $course['id']; ?>, '<?php echo htmlspecialchars($course['course_name']); ?>')">
                                        Enroll Now
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="course-info">
                            <strong>Description:</strong> <?php echo htmlspecialchars($course['description'] ?: 'No description'); ?>
                        </div>
                        
                        <div class="course-info">
                            <strong>Teacher:</strong> <?php echo htmlspecialchars($course['teacher_name']); ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Enroll Modal -->
    <div id="enrollModal" class="modal">
        <div class="modal-content">
            <h2>Enroll in <span id="courseName"></span></h2>
            <form method="POST">
                <input type="hidden" name="course_id" id="course_id">
                
                <div class="form-group">
                    <label>Enter Enrollment Key:</label>
                    <input type="text" name="enrollment_key" required placeholder="Ask your teacher for the key">
                </div>
                
                <button type="submit" name="enroll" class="btn-enroll">Enroll</button>
                <button type="button" class="btn-cancel" onclick="closeModal()">Cancel</button>
            </form>
        </div>
    </div>
    
    <script>
        function showEnrollModal(courseId, courseName) {
            document.getElementById('course_id').value = courseId;
            document.getElementById('courseName').textContent = courseName;
            document.getElementById('enrollModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('enrollModal').style.display = 'none';
        }
    </script>
</body>
</html>