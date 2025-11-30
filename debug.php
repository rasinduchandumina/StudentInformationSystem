<?php
require_once 'config.php';

$db = getDB();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Debug Page - SIS</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Courier New', monospace; background: #1e1e1e; color: #d4d4d4; padding: 20px; }
        .container { max-width: 1400px; margin: 0 auto; }
        h1 { color: #4ec9b0; margin-bottom: 30px; }
        h2 { color: #569cd6; margin: 30px 0 15px 0; border-bottom: 2px solid #569cd6; padding-bottom: 10px; }
        .section { background: #252526; padding: 20px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #3e3e42; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th { background: #2d2d30; color: #4ec9b0; padding: 12px; text-align: left; border-bottom: 2px solid #3e3e42; }
        td { padding: 10px 12px; border-bottom: 1px solid #3e3e42; }
        tr:hover { background: #2d2d30; }
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: bold; }
        .badge-success { background: #4ec9b0; color: #000; }
        .badge-warning { background: #ce9178; color: #000; }
        .badge-error { background: #f48771; color: #000; }
        .info-box { background: #264f78; padding: 15px; border-radius: 6px; margin: 15px 0; border-left: 4px solid #569cd6; }
        .success-box { background: #1a3a1a; padding: 15px; border-radius: 6px; margin: 15px 0; border-left: 4px solid #4ec9b0; }
        .warning-box { background: #4d4d1a; padding: 15px; border-radius: 6px; margin: 15px 0; border-left: 4px solid #dcdcaa; }
        pre { background: #1e1e1e; padding: 15px; border-radius: 6px; overflow-x: auto; border: 1px solid #3e3e42; }
        code { color: #ce9178; }
        .link { color: #569cd6; text-decoration: none; }
        .link:hover { text-decoration: underline; }
        .status { padding: 20px; text-align: center; font-size: 18px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🐛 SIS Debug & Testing Page</h1>
        
        <!-- Database Connection Status -->
        <div class="section">
            <h2>📊 Database Connection</h2>
            <?php if ($db->ping()): ?>
                <div class="success-box">
                    <strong>✓ Connected Successfully</strong><br>
                    Server: <?php echo DB_HOST; ?><br>
                    Database: <?php echo DB_NAME; ?>
                </div>
            <?php else: ?>
                <div class="warning-box">
                    <strong>✗ Connection Failed</strong>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Test Accounts -->
        <div class="section">
            <h2>🔑 Test Accounts</h2>
            <div class="info-box">
                <strong>Use these credentials to test the system:</strong><br><br>
                <strong>Admin:</strong> username: <code>admin1</code>, password: <code>password123</code><br>
                <strong>Teacher:</strong> username: <code>teacher1</code>, password: <code>password123</code><br>
                <strong>Student:</strong> username: <code>student1</code>, password: <code>password123</code>
            </div>
        </div>
        
        <!-- Users Table -->
        <div class="section">
            <h2>👥 Users Table</h2>
            <?php
            $users = $db->query("SELECT id, username, role, full_name, email, created_at FROM users ORDER BY role, id");
            ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = $users->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><code><?php echo htmlspecialchars($user['username']); ?></code></td>
                            <td>
                                <span class="badge badge-<?php echo $user['role'] === 'admin' ? 'error' : ($user['role'] === 'teacher' ? 'warning' : 'success'); ?>">
                                    <?php echo strtoupper($user['role']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($user['email'] ?: 'N/A'); ?></td>
                            <td><?php echo date('Y-m-d H:i', strtotime($user['created_at'])); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <div class="info-box">
                <strong>Total Users:</strong> <?php echo $users->num_rows; ?>
            </div>
        </div>
        
        <!-- Courses Table -->
        <div class="section">
            <h2>📚 Courses Table</h2>
            <?php
            $courses = $db->query("
                SELECT c.*, u.full_name as teacher_name, 
                COUNT(e.id) as enrolled_count
                FROM courses c
                LEFT JOIN users u ON c.teacher_id = u.id
                LEFT JOIN enrollments e ON c.id = e.course_id
                GROUP BY c.id
                ORDER BY c.id
            ");
            ?>
            <?php if ($courses->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Course Name</th>
                            <th>Code</th>
                            <th>Teacher</th>
                            <th>Enrollment Key</th>
                            <th>Students</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($course = $courses->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $course['id']; ?></td>
                                <td><?php echo htmlspecialchars($course['course_name']); ?></td>
                                <td><code><?php echo htmlspecialchars($course['course_code']); ?></code></td>
                                <td><?php echo htmlspecialchars($course['teacher_name']); ?></td>
                                <td><code><?php echo htmlspecialchars($course['enrollment_key']); ?></code></td>
                                <td><?php echo $course['enrolled_count']; ?></td>
                                <td><?php echo date('Y-m-d', strtotime($course['created_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <div class="info-box">
                    <strong>Total Courses:</strong> <?php echo $courses->num_rows; ?>
                </div>
            <?php else: ?>
                <div class="warning-box">No courses found. Teachers need to create courses first.</div>
            <?php endif; ?>
        </div>
        
        <!-- Enrollments Table -->
        <div class="section">
            <h2>📝 Enrollments Table</h2>
            <?php
            $enrollments = $db->query("
                SELECT e.id, u.full_name as student_name, c.course_name, e.enrolled_at
                FROM enrollments e
                JOIN users u ON e.student_id = u.id
                JOIN courses c ON e.course_id = c.id
                ORDER BY e.enrolled_at DESC
            ");
            ?>
            <?php if ($enrollments->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Student</th>
                            <th>Course</th>
                            <th>Enrolled Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($enroll = $enrollments->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $enroll['id']; ?></td>
                                <td><?php echo htmlspecialchars($enroll['student_name']); ?></td>
                                <td><?php echo htmlspecialchars($enroll['course_name']); ?></td>
                                <td><?php echo date('Y-m-d H:i', strtotime($enroll['enrolled_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <div class="info-box">
                    <strong>Total Enrollments:</strong> <?php echo $enrollments->num_rows; ?>
                </div>
            <?php else: ?>
                <div class="warning-box">No enrollments yet. Students need to enroll in courses.</div>
            <?php endif; ?>
        </div>
        
        <!-- Grades Table -->
        <div class="section">
            <h2>✏️ Grades Table</h2>
            <?php
            $grades = $db->query("
                SELECT g.id, u.full_name as student_name, c.course_name, g.grade, g.remarks, g.updated_at
                FROM grades g
                JOIN enrollments e ON g.enrollment_id = e.id
                JOIN users u ON e.student_id = u.id
                JOIN courses c ON e.course_id = c.id
                ORDER BY g.updated_at DESC
            ");
            ?>
            <?php if ($grades->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Student</th>
                            <th>Course</th>
                            <th>Grade</th>
                            <th>Remarks</th>
                            <th>Updated</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($grade = $grades->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $grade['id']; ?></td>
                                <td><?php echo htmlspecialchars($grade['student_name']); ?></td>
                                <td><?php echo htmlspecialchars($grade['course_name']); ?></td>
                                <td><strong><?php echo number_format($grade['grade'], 2); ?></strong></td>
                                <td><?php echo htmlspecialchars($grade['remarks'] ?: 'N/A'); ?></td>
                                <td><?php echo date('Y-m-d H:i', strtotime($grade['updated_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <div class="info-box">
                    <strong>Total Grades:</strong> <?php echo $grades->num_rows; ?>
                </div>
            <?php else: ?>
                <div class="warning-box">No grades assigned yet. Teachers need to enter grades.</div>
            <?php endif; ?>
        </div>
        
        <!-- Session Info -->
        <div class="section">
            <h2>🔐 Current Session</h2>
            <?php if (isLoggedIn()): ?>
                <div class="success-box">
                    <strong>Logged In As:</strong><br>
                    User ID: <?php echo $_SESSION['user_id']; ?><br>
                    Username: <?php echo $_SESSION['username']; ?><br>
                    Full Name: <?php echo $_SESSION['full_name']; ?><br>
                    Role: <?php echo ucfirst($_SESSION['role']); ?>
                </div>
                <a href="logout.php" class="link">→ Logout</a> | 
                <a href="dashboard.php" class="link">→ Go to Dashboard</a>
            <?php else: ?>
                <div class="info-box">
                    <strong>Not Logged In</strong><br>
                    <a href="index.php" class="link">→ Go to Login Page</a>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Quick Links -->
        <div class="section">
            <h2>🔗 Quick Navigation</h2>
            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-top: 15px;">
                <a href="index.php" class="link">→ Login Page</a>
                <a href="register.php" class="link">→ Register Page</a>
                <a href="dashboard.php" class="link">→ Dashboard</a>
                <a href="admin_users.php" class="link">→ Admin Panel</a>
                <a href="teacher_courses.php" class="link">→ Teacher Courses</a>
                <a href="teacher_grades.php" class="link">→ Teacher Grades</a>
                <a href="student_courses.php" class="link">→ Student Browse</a>
                <a href="student_mycourses.php" class="link">→ Student Courses</a>
                <a href="debug.php" class="link">→ Debug Page (this)</a>
            </div>
        </div>
        
        <!-- System Info -->
        <div class="section">
            <h2>⚙️ System Information</h2>
            <div class="info-box">
                <strong>PHP Version:</strong> <?php echo phpversion(); ?><br>
                <strong>Server:</strong> <?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?><br>
                <strong>Document Root:</strong> <?php echo $_SERVER['DOCUMENT_ROOT']; ?><br>
                <strong>Current Time:</strong> <?php echo date('Y-m-d H:i:s'); ?>
            </div>
        </div>
    </div>
</body>
</html>