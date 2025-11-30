<?php
require_once 'config.php';
requireRole('teacher');

$db = getDB();
$message = '';
$teacher_id = $_SESSION['user_id'];

// Create course
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create'])) {
    $course_name = $_POST['course_name'];
    $course_code = $_POST['course_code'];
    $description = $_POST['description'];
    $enrollment_key = $_POST['enrollment_key'];
    
    $stmt = $db->prepare("INSERT INTO courses (course_name, course_code, description, enrollment_key, teacher_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssi", $course_name, $course_code, $description, $enrollment_key, $teacher_id);
    
    if ($stmt->execute()) {
        $message = 'Course created successfully';
    } else {
        $message = 'Error: ' . $stmt->error;
    }
}

// Delete course
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $db->prepare("DELETE FROM courses WHERE id = ? AND teacher_id = ?");
    $stmt->bind_param("ii", $id, $teacher_id);
    if ($stmt->execute()) {
        $message = 'Course deleted';
    }
}

// Enroll student manually
if (isset($_POST['enroll_student'])) {
    $course_id = intval($_POST['course_id']);
    $student_id = intval($_POST['student_id']);
    
    $stmt = $db->prepare("INSERT IGNORE INTO enrollments (student_id, course_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $student_id, $course_id);
    
    if ($stmt->execute()) {
        $message = 'Student enrolled successfully';
    }
}

// Get teacher's courses
$result = $db->query("SELECT c.*, COUNT(e.id) as enrolled_count 
    FROM courses c 
    LEFT JOIN enrollments e ON c.id = e.course_id 
    WHERE c.teacher_id = $teacher_id 
    GROUP BY c.id 
    ORDER BY c.created_at DESC");

// Get all students for enrollment
$students = $db->query("SELECT id, username, full_name FROM users WHERE role = 'student' ORDER BY full_name");
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Courses - SIS</title>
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
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, textarea, select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; }
        textarea { min-height: 80px; }
        .btn-create { background: #4CAF50; color: white; padding: 12px 24px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        .course-card { border: 1px solid #ddd; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .course-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px; }
        .course-title { font-size: 20px; color: #333; font-weight: bold; }
        .course-code { color: #666; font-size: 14px; }
        .course-info { color: #666; margin-bottom: 10px; }
        .btn { padding: 8px 16px; border-radius: 4px; text-decoration: none; display: inline-block; margin-right: 10px; }
        .btn-delete { background: #f44336; color: white; border: none; cursor: pointer; }
        .btn-enroll { background: #2196F3; color: white; border: none; cursor: pointer; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; }
        .modal-content { background: white; margin: 50px auto; padding: 30px; width: 500px; border-radius: 8px; max-height: 80vh; overflow-y: auto; }
    </style>
</head>
<body>
    <div class="header">
        <h1>📚 My Courses</h1>
        <a href="dashboard.php" class="back">← Back</a>
    </div>
    
    <div class="container">
        <?php if ($message): ?>
            <div class="message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <!-- Create Course Form -->
        <div class="card">
            <h2>Create New Course</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Course Name: *</label>
                    <input type="text" name="course_name" required>
                </div>
                
                <div class="form-group">
                    <label>Course Code: *</label>
                    <input type="text" name="course_code" required>
                </div>
                
                <div class="form-group">
                    <label>Description:</label>
                    <textarea name="description"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Enrollment Key: * (Students need this to enroll)</label>
                    <input type="text" name="enrollment_key" required>
                </div>
                
                <button type="submit" name="create" class="btn-create">Create Course</button>
            </form>
        </div>
        
        <!-- Courses List -->
        <div class="card">
            <h2>My Courses</h2>
            
            <?php if ($result->num_rows === 0): ?>
                <p>No courses yet. Create one above!</p>
            <?php else: ?>
                <?php while ($course = $result->fetch_assoc()): ?>
                    <div class="course-card">
                        <div class="course-header">
                            <div>
                                <div class="course-title"><?php echo htmlspecialchars($course['course_name']); ?></div>
                                <div class="course-code">Code: <?php echo htmlspecialchars($course['course_code']); ?></div>
                            </div>
                            <div>
                                <button class="btn btn-enroll" onclick="showEnrollModal(<?php echo $course['id']; ?>, '<?php echo htmlspecialchars($course['course_name']); ?>')">
                                    + Enroll Student
                                </button>
                                <a href="?delete=<?php echo $course['id']; ?>" class="btn btn-delete" onclick="return confirm('Delete this course?')">Delete</a>
                            </div>
                        </div>
                        
                        <div class="course-info">
                            <strong>Description:</strong> <?php echo htmlspecialchars($course['description'] ?: 'No description'); ?>
                        </div>
                        
                        <div class="course-info">
                            <strong>Enrollment Key:</strong> <?php echo htmlspecialchars($course['enrollment_key']); ?>
                        </div>
                        
                        <div class="course-info">
                            <strong>Enrolled Students:</strong> <?php echo $course['enrolled_count']; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Enroll Student Modal -->
    <div id="enrollModal" class="modal">
        <div class="modal-content">
            <h2>Enroll Student to <span id="courseName"></span></h2>
            <form method="POST">
                <input type="hidden" name="course_id" id="course_id">
                
                <div class="form-group">
                    <label>Select Student:</label>
                    <select name="student_id" required>
                        <option value="">Choose a student</option>
                        <?php while ($student = $students->fetch_assoc()): ?>
                            <option value="<?php echo $student['id']; ?>">
                                <?php echo htmlspecialchars($student['full_name']); ?> (<?php echo htmlspecialchars($student['username']); ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <button type="submit" name="enroll_student" class="btn-create">Enroll</button>
                <button type="button" class="btn btn-delete" onclick="closeModal()">Cancel</button>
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