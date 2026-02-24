<?php
// Redirect to the proper admin dashboard
header('Location: dashboard.php');
exit();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - E-Learning Platform</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header>
        <nav class="container">
            <div class="logo">ELearn Admin</div>
            <ul class="nav-links">
                <li><a href="../index.php">Main Site</a></li>
                <li><a href="../dashboard.php">Dashboard</a></li>
                <li><a href="../logout.php">Logout (<?php echo $_SESSION['full_name']; ?>)</a></li>
            </ul>
        </nav>
    </header>

    <main class="container">
        <h1>Admin Dashboard</h1>
        
        <div class="stats">
            <div class="stat-card">
                <h3><?php echo $stats['total_users']; ?></h3>
                <p>Total Users</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $stats['total_courses']; ?></h3>
                <p>Total Courses</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $stats['total_enrollments']; ?></h3>
                <p>Total Enrollments</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $stats['total_quiz_results']; ?></h3>
                <p>Quizzes Taken</p>
            </div>
        </div>

        <div class="dashboard">
            <div class="sidebar">
                <ul>
                    <li><a href="#" class="active" onclick="showSection('overview')">Overview</a></li>
                    <li><a href="#" onclick="showSection('users')">Manage Users</a></li>
                    <li><a href="#" onclick="showSection('courses')">Manage Courses</a></li>
                    <li><a href="#" onclick="showSection('add-course')">Add Course</a></li>
                    <li><a href="#" onclick="showSection('quizzes')">Manage Quizzes</a></li>
                </ul>
            </div>

            <div class="content">
                <div id="overview" class="section active">
                    <h2>System Overview</h2>
                    <p>Welcome to the admin dashboard. Use the sidebar to navigate through different management sections.</p>
                    
                    <div style="margin-top: 2rem;">
                        <h3>Recent Activity</h3>
                        <div style="background: #f8f9fa; padding: 1rem; border-radius: 5px;">
                            <p>Recent activity will be displayed here once enrollments are made.</p>
                        </div>
                    </div>
                </div>

                <div id="users" class="section" style="display: none;">
                    <h2>Manage Users</h2>
                    <?php
                    $user = new User($db);
                    $users_stmt = $user->getAllUsers();
                    ?>
                    
                    <div style="overflow-x: auto;">
                        <table style="width: 100%; border-collapse: collapse; margin-top: 1rem;">
                            <thead>
                                <tr style="background: #f8f9fa;">
                                    <th style="padding: 10px; border: 1px solid #ddd;">ID</th>
                                    <th style="padding: 10px; border: 1px solid #ddd;">Username</th>
                                    <th style="padding: 10px; border: 1px solid #ddd;">Email</th>
                                    <th style="padding: 10px; border: 1px solid #ddd;">Role</th>
                                    <th style="padding: 10px; border: 1px solid #ddd;">Created</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($user_row = $users_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                                    <tr>
                                        <td style="padding: 10px; border: 1px solid #ddd;"><?php echo $user_row['id']; ?></td>
                                        <td style="padding: 10px; border: 1px solid #ddd;"><?php echo htmlspecialchars($user_row['username']); ?></td>
                                        <td style="padding: 10px; border: 1px solid #ddd;"><?php echo htmlspecialchars($user_row['email']); ?></td>
                                        <td style="padding: 10px; border: 1px solid #ddd;"><?php echo ucfirst($user_row['role']); ?></td>
                                        <td style="padding: 10px; border: 1px solid #ddd;"><?php echo date('M j, Y', strtotime($user_row['created_at'])); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div id="courses" class="section" style="display: none;">
                    <h2>Manage Courses</h2>
                    <?php
                    $course = new Course($db);
                    $courses_stmt = $course->readAll();
                    ?>
                    
                    <div class="courses-grid">
                        <?php while ($course_row = $courses_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                            <div class="course-card">
                                <div class="course-card-content">
                                    <h3><?php echo htmlspecialchars($course_row['title']); ?></h3>
                                    <p><?php echo htmlspecialchars(substr($course_row['description'], 0, 100)) . '...'; ?></p>
                                    <p><strong>Instructor:</strong> <?php echo htmlspecialchars($course_row['instructor_name']); ?></p>
                                    <div class="price">$<?php echo number_format($course_row['price'], 2); ?></div>
                                    <a href="edit_course.php?id=<?php echo $course_row['id']; ?>" class="btn">Edit Course</a>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>

                <div id="add-course" class="section" style="display: none;">
                    <h2>Add New Course</h2>
                    <form method="POST" action="add_course.php" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="title">Course Title:</label>
                            <input type="text" id="title" name="title" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Description:</label>
                            <textarea id="description" name="description" required></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="price">Price:</label>
                            <input type="number" id="price" name="price" step="0.01" min="0" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="instructor_id">Instructor:</label>
                            <select id="instructor_id" name="instructor_id" required>
                                <?php
                                $instructors_query = "SELECT id, username FROM users WHERE role IN ('instructor', 'admin')";
                                $instructors_stmt = $db->prepare($instructors_query);
                                $instructors_stmt->execute();
                                while ($instructor = $instructors_stmt->fetch(PDO::FETCH_ASSOC)):
                                ?>
                                    <option value="<?php echo $instructor['id']; ?>"><?php echo htmlspecialchars($instructor['username']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="image">Course Image:</label>
                            <input type="file" id="image" name="image" accept="image/*">
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Create Course</button>
                    </form>
                </div>

                <div id="quizzes" class="section" style="display: none;">
                    <h2>Manage Quizzes</h2>
                    <p>Quiz management functionality - Add questions and manage quiz results.</p>
                    <a href="add_quiz.php" class="btn btn-primary">Add New Quiz</a>
                </div>
            </div>
        </div>
    </main>

    <script src="../assets/js/main.js"></script>
    <script>
        function showSection(sectionId) {
            document.querySelectorAll('.section').forEach(section => {
                section.style.display = 'none';
            });
            
            document.querySelectorAll('.sidebar a').forEach(link => {
                link.classList.remove('active');
            });
            
            document.getElementById(sectionId).style.display = 'block';
            event.target.classList.add('active');
        }
    </script>
</body>
</html>