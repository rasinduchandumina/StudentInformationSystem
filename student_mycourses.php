<?php
require_once 'config.php';
requireRole('student');

$db = getDB();
$student_id = $_SESSION['user_id'];

// Get enrolled courses with grades
$result = $db->query("
    SELECT c.course_name, c.course_code, c.description, u.full_name as teacher_name, 
           e.enrolled_at, g.grade, g.remarks
    FROM enrollments e
    JOIN courses c ON e.course_id = c.id
    JOIN users u ON c.teacher_id = u.id
    LEFT JOIN grades g ON e.id = g.enrollment_id
    WHERE e.student_id = $student_id
    ORDER BY e.enrolled_at DESC
");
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
        .card { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h2 { color: #333; margin-bottom: 20px; }
        .course-card { border: 1px solid #ddd; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .course-title { font-size: 20px; color: #333; font-weight: bold; margin-bottom: 5px; }
        .course-code { color: #666; font-size: 14px; margin-bottom: 15px; }
        .course-info { color: #666; margin-bottom: 10px; }
        .grade-box { background: #e3f2fd; padding: 15px; border-radius: 8px; margin-top: 15px; }
        .grade-value { font-size: 24px; font-weight: bold; color: #2196F3; }
        .no-grade { color: #999; font-style: italic; }
    </style>
</head>
<body>
    <div class="header">
        <h1>📋 My Courses & Grades</h1>
        <a href="dashboard.php" class="back">← Back</a>
    </div>
    
    <div class="container">
        <div class="card">
            <h2>Enrolled Courses</h2>
            
            <?php if ($result->num_rows === 0): ?>
                <p>You are not enrolled in any courses yet. <a href="student_courses.php">Browse available courses</a></p>
            <?php else: ?>
                <?php while ($course = $result->fetch_assoc()): ?>
                    <div class="course-card">
                        <div class="course-title"><?php echo htmlspecialchars($course['course_name']); ?></div>
                        <div class="course-code">Code: <?php echo htmlspecialchars($course['course_code']); ?></div>
                        
                        <div class="course-info">
                            <strong>Description:</strong> <?php echo htmlspecialchars($course['description'] ?: 'No description'); ?>
                        </div>
                        
                        <div class="course-info">
                            <strong>Teacher:</strong> <?php echo htmlspecialchars($course['teacher_name']); ?>
                        </div>
                        
                        <div class="course-info">
                            <strong>Enrolled:</strong> <?php echo date('F j, Y', strtotime($course['enrolled_at'])); ?>
                        </div>
                        
                        <div class="grade-box">
                            <?php if ($course['grade'] !== null): ?>
                                <div><strong>Grade:</strong></div>
                                <div class="grade-value"><?php echo number_format($course['grade'], 2); ?> / 100</div>
                                <?php if ($course['remarks']): ?>
                                    <div style="margin-top: 10px;">
                                        <strong>Remarks:</strong> <?php echo htmlspecialchars($course['remarks']); ?>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="no-grade">No grade assigned yet</div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>