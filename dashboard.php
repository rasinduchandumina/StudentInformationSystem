<?php
require_once 'config.php';
requireLogin();

$db = getDB();
$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Dashboard - SIS</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial; background: #f0f2f5; }
        .header { background: #2196F3; color: white; padding: 20px; display: flex; justify-content: space-between; align-items: center; }
        .header h1 { font-size: 24px; }
        .user-info { display: flex; align-items: center; gap: 20px; }
        .logout { background: #f44336; color: white; padding: 8px 16px; border-radius: 4px; text-decoration: none; }
        .logout:hover { background: #da190b; }
        .container { max-width: 1200px; margin: 40px auto; padding: 0 20px; }
        .card { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 30px; }
        h2 { color: #333; margin-bottom: 20px; }
        .menu { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; }
        .menu-item { background: #2196F3; color: white; padding: 20px; border-radius: 8px; text-align: center; text-decoration: none; display: block; }
        .menu-item:hover { background: #0b7dda; }
        .menu-item h3 { margin-bottom: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>🎓 Student Information System</h1>
        <div class="user-info">
            <span><?php echo htmlspecialchars($_SESSION['full_name']); ?> (<?php echo ucfirst($role); ?>)</span>
            <a href="logout.php" class="logout">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <div class="card">
            <h2>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</h2>
            
            <?php if ($role === 'admin'): ?>
                <div class="menu">
                    <a href="admin_users.php" class="menu-item">
                        <h3>👥 Manage Users</h3>
                        <p>View, edit, and delete all user accounts</p>
                    </a>
                </div>
                
            <?php elseif ($role === 'teacher'): ?>
                <div class="menu">
                    <a href="teacher_courses.php" class="menu-item">
                        <h3>📚 My Courses</h3>
                        <p>Manage courses and enrollments</p>
                    </a>
                    <a href="teacher_grades.php" class="menu-item">
                        <h3>✏️ Grade Students</h3>
                        <p>Enter and manage student grades</p>
                    </a>
                </div>
                
            <?php elseif ($role === 'student'): ?>
                <div class="menu">
                    <a href="student_courses.php" class="menu-item">
                        <h3>📖 Available Courses</h3>
                        <p>Browse and enroll in courses</p>
                    </a>
                    <a href="student_mycourses.php" class="menu-item">
                        <h3>📋 My Courses</h3>
                        <p>View enrolled courses and grades</p>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>