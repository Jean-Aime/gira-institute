<?php
session_start();
require_once __DIR__ . '/config/database.php';

$database = new Database();
$conn = $database->getConnection();

// Get team members (check if table exists first)
$current_team = [];
$future_team = [];
try {
    // Check if is_future column exists, if not add it
    $conn->exec("ALTER TABLE team_members ADD COLUMN IF NOT EXISTS is_future TINYINT(1) DEFAULT 0");
    
    $stmt = $conn->prepare("SELECT * FROM team_members WHERE is_active = 1 AND (is_future = 0 OR is_future IS NULL) ORDER BY display_order, name");
    $stmt->execute();
    $current_team = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $conn->prepare("SELECT * FROM team_members WHERE is_active = 1 AND is_future = 1 ORDER BY display_order, name");
    $stmt->execute();
    $future_team = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Table doesn't exist yet, create it
    $conn->exec("CREATE TABLE IF NOT EXISTS team_members (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        position VARCHAR(255) NOT NULL,
        bio TEXT,
        image_url VARCHAR(500),
        linkedin_url VARCHAR(500),
        email VARCHAR(255),
        phone VARCHAR(50),
        is_active TINYINT(1) DEFAULT 1,
        is_future TINYINT(1) DEFAULT 0,
        display_order INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - GIRA Learning</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
    .about-hero {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 8rem 0;
        text-align: center;
        position: relative;
        overflow: hidden;
    }
    .about-hero::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="20" cy="20" r="2" fill="%23ffffff" opacity="0.1"/><circle cx="80" cy="80" r="2" fill="%23ffffff" opacity="0.1"/></svg>');
    }
    .hero-content {
        position: relative;
        z-index: 2;
    }
    .about-hero h1 {
        font-size: 4rem;
        font-weight: 700;
        margin-bottom: 1rem;
        text-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .about-hero p {
        font-size: 1.5rem;
        opacity: 0.9;
        max-width: 800px;
        margin: 0 auto;
    }
    .section-card {
        background: white;
        padding: 4rem 3rem;
        border-radius: 25px;
        box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        margin: 4rem 0;
        border: 1px solid #f1f5f9;
    }
    .mission-vision-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 3rem;
        margin: 4rem 0;
    }
    .mission-card, .vision-card {
        background: white;
        padding: 3rem;
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        position: relative;
        overflow: hidden;
    }
    .mission-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 5px;
        background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
    }
    .vision-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 5px;
        background: linear-gradient(90deg, #10b981 0%, #059669 100%);
    }
    .values-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 2rem;
        margin: 3rem 0;
    }
    .value-card {
        background: white;
        padding: 2.5rem;
        border-radius: 20px;
        text-align: center;
        box-shadow: 0 8px 25px rgba(0,0,0,0.08);
        transition: transform 0.3s ease;
        border: 1px solid #f1f5f9;
    }
    .value-card:hover {
        transform: translateY(-10px);
    }
    .value-icon {
        width: 80px;
        height: 80px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1.5rem;
        font-size: 2rem;
        color: white;
    }
    .team-section {
        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        padding: 5rem 0;
        margin: 4rem 0;
        border-radius: 30px;
    }
    .team-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
        gap: 3rem;
        margin: 3rem 0;
    }
    .team-card {
        background: white;
        padding: 3rem;
        border-radius: 20px;
        text-align: center;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        transition: transform 0.3s ease;
    }
    .team-card:hover {
        transform: translateY(-10px);
    }
    .team-avatar {
        width: 150px;
        height: 150px;
        border-radius: 50%;
        margin: 0 auto 2rem;
        overflow: hidden;
        border: 5px solid #f1f5f9;
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    }
    .services-overview {
        background: white;
        padding: 4rem 3rem;
        border-radius: 25px;
        box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        margin: 4rem 0;
    }
    .services-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 2rem;
        margin: 3rem 0;
    }
    .service-card {
        padding: 2rem;
        background: #f8fafc;
        border-radius: 16px;
        border-left: 5px solid #667eea;
        transition: all 0.3s ease;
    }
    .service-card:hover {
        background: white;
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        transform: translateX(10px);
    }
    .image-gallery {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 2rem;
        margin: 3rem 0;
    }
    .gallery-item {
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        transition: transform 0.3s ease;
    }
    .gallery-item:hover {
        transform: scale(1.05);
    }
    .gallery-item img {
        width: 100%;
        height: 200px;
        object-fit: cover;
    }
    @media (max-width: 768px) {
        .about-hero { padding: 4rem 0; }
        .about-hero h1 { font-size: 2.5rem; }
        .mission-vision-grid { grid-template-columns: 1fr; gap: 2rem; }
        .section-card { padding: 2rem; }
        .team-grid { grid-template-columns: 1fr; }
    }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <!-- Hero Section -->
    <section class="about-hero">
        <div class="container">
            <div class="hero-content">
                <h1><i class="fas fa-university" style="margin-right: 1rem;"></i>About GIRA</h1>
                <p>Global Institute of Research & Advisory - Empowering Excellence Through Knowledge</p>
            </div>
        </div>
    </section>

    <main>
        <div class="container">

            <!-- About Content -->
            <section style="margin-bottom: 4rem;">
                <div class="card">
                    <p style="font-size: 1.1rem; line-height: 1.8; margin-bottom: 2rem;">
                        Global Institute of Research & Advisory (GIRA) is a premier institution delivering world-class research, consulting, and capacity-building services tailored to the needs of academia, corporate sectors, government agencies, NGOs, and international organizations.
                    </p>
                    
                    <p style="font-size: 1.1rem; line-height: 1.8; margin-bottom: 2rem;">
                        Founded by Dr. Tuyisenge Theoneste, a seasoned expert with over 17 years of experience spanning International Relations, Law, Monitoring & Evaluation, Strategic Management, and Business Administration, GIRA stands as a benchmark for ethical, professional, and results-driven solutions.
                    </p>

                    <div style="background: var(--bg-secondary); padding: 2rem; border-radius: 16px; margin: 2rem 0;">
                        <h3 style="color: var(--primary-blue); margin-bottom: 1rem;">Our Digital Platforms</h3>
                        <ul style="list-style: none; padding: 0;">
                            <li style="margin-bottom: 0.5rem;">• <strong>Global Affairs TV</strong> – Debates and discussions on global issues, trade, and international affairs</li>
                            <li style="margin-bottom: 0.5rem;">• <strong>Scholar360 TV</strong> – Research and writing tips for academic excellence</li>
                            <li style="margin-bottom: 0.5rem;">• <strong>GIRA Sport TV</strong> – Sports and entertainment insights</li>
                        </ul>
                    </div>
                </div>
            </section>

            <!-- Mission & Vision -->
            <section style="margin-bottom: 4rem;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 2rem;">
                    <div class="card">
                        <h2 style="color: var(--primary-blue); margin-bottom: 1rem;">Our Mission</h2>
                        <p style="line-height: 1.7;">
                            To deliver world-class, ethical, and results-driven research, consulting, and capacity-building services that integrate academic rigor, practical expertise, and innovative solutions—empowering academia, government, private sector, and development partners to make informed decisions and achieve sustainable, measurable impact locally and globally.
                        </p>
                    </div>
                    
                    <div class="card">
                        <h2 style="color: var(--secondary-green); margin-bottom: 1rem;">Our Vision</h2>
                        <p style="line-height: 1.7;">
                            To be recognized as a leading center of excellence in research, strategic advisory, capacity building, and digital learning in Africa, fostering innovation and partnerships that drive sustainable development and global knowledge advancement.
                        </p>
                    </div>
                </div>
            </section>

            <!-- Values -->
            <section style="margin-bottom: 4rem;">
                <div class="card">
                    <h2 style="color: var(--primary-blue); margin-bottom: 2rem; text-align: center;">Our Core Values</h2>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem;">
                        <div style="text-align: center; padding: 1rem;">
                            <h3 style="color: var(--secondary-green); margin-bottom: 1rem;">🎯 Our Mission</h3>
                            <p>Integrity, Excellence, and Innovation guide everything we do, ensuring the highest ethical and professional standards in every engagement.</p>
                        </div>
                        <div style="text-align: center; padding: 1rem;">
                            <h3 style="color: var(--secondary-green); margin-bottom: 1rem;">⭐ Excellence</h3>
                            <p>Committing to quality, accuracy, and professionalism across all services.</p>
                        </div>
                        <div style="text-align: center; padding: 1rem;">
                            <h3 style="color: var(--secondary-green); margin-bottom: 1rem;">💡 Innovation</h3>
                            <p>Embracing new ideas, methodologies, and technologies to solve complex challenges.</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Team Section -->
            <section class="team-section">
                <div class="container">
                    <div style="text-align: center; margin-bottom: 4rem;">
                        <h2 style="font-size: 2.5rem; color: #374151; margin-bottom: 1rem;">Meet Our Team</h2>
                        <div style="width: 100px; height: 4px; background: linear-gradient(90deg, #667eea 0%, #764ba2 100%); margin: 0 auto 2rem;"></div>
                        <p style="color: #6b7280; font-size: 1.2rem; max-width: 800px; margin: 0 auto;">
                            At Global Institute of Research & Advisory (GIRA), we are committed to delivering high-quality research, policy advisory, and capacity-building solutions. Our leadership and advisory team bring a wealth of experience across diverse sectors.
                        </p>
                    </div>
                    
                    <!-- Team Images Gallery -->
                    <div style="margin-bottom: 4rem;">
                        <h3 style="text-align: center; color: #374151; margin-bottom: 2rem; font-size: 1.8rem;">Our Workspace & Culture</h3>
                        <div class="image-gallery">
                            <div class="gallery-item">
                                <img src="https://images.unsplash.com/photo-1600880292203-757bb62b4baf?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80" alt="Modern Office Space">
                            </div>
                            <div class="gallery-item">
                                <img src="https://images.unsplash.com/photo-1553877522-43269d4ea984?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80" alt="Team Meeting">
                            </div>
                            <div class="gallery-item">
                                <img src="https://images.unsplash.com/photo-1559136555-9303baea8ebd?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80" alt="Research & Development">
                            </div>
                            <div class="gallery-item">
                                <img src="https://images.unsplash.com/photo-1517245386807-bb43f82c33c4?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80" alt="Training Session">
                            </div>
                        </div>
                    </div>
                
                    <?php if (!empty($current_team)): ?>
                    <div style="margin-bottom: 3rem;">
                        <h3 style="color: #10b981; margin-bottom: 2rem; text-align: center; font-size: 2rem;">Current Team</h3>
                        <div class="team-grid">
                            <?php foreach ($current_team as $member): ?>
                            <div class="team-card">
                                <div class="team-avatar">
                                    <?php if ($member['image_url'] && !empty(trim($member['image_url']))): ?>
                                        <?php 
                                        $image_path = $member['image_url'];
                                        // If it's a relative path, add the correct prefix
                                        if (!str_starts_with($image_path, 'http') && !str_starts_with($image_path, '/')) {
                                            $image_path = $image_path;
                                        }
                                        ?>
                                        <img src="<?php echo htmlspecialchars($image_path); ?>" 
                                             alt="<?php echo htmlspecialchars($member['name']); ?>" 
                                             style="width: 100%; height: 100%; object-fit: cover;"
                                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                        <div style="width: 100%; height: 100%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: none; align-items: center; justify-content: center; color: white; font-size: 3rem; font-weight: 700;">
                                            <?php echo strtoupper(substr($member['name'], 0, 2)); ?>
                                        </div>
                                    <?php else: ?>
                                    <div style="width: 100%; height: 100%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 3rem; font-weight: 700;">
                                        <?php echo strtoupper(substr($member['name'], 0, 2)); ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <h4 style="color: #374151; margin-bottom: 0.5rem; font-size: 1.5rem;"><?php echo htmlspecialchars($member['name']); ?></h4>
                                <p style="color: #667eea; font-weight: 600; margin-bottom: 1.5rem; font-size: 1.1rem;"><?php echo htmlspecialchars($member['position']); ?></p>
                                
                                <div style="margin-bottom: 1.5rem;">
                                    <?php if ($member['email']): ?>
                                    <p style="margin-bottom: 0.5rem; color: #6b7280;"><i class="fas fa-envelope" style="margin-right: 0.5rem; color: #667eea;"></i><?php echo htmlspecialchars($member['email']); ?></p>
                                    <?php endif; ?>
                                    <?php if ($member['phone']): ?>
                                    <p style="margin-bottom: 1rem; color: #6b7280;"><i class="fas fa-phone" style="margin-right: 0.5rem; color: #667eea;"></i><?php echo htmlspecialchars($member['phone']); ?></p>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if ($member['bio']): ?>
                                <p style="color: #6b7280; line-height: 1.6; margin-bottom: 1.5rem;"><?php echo htmlspecialchars($member['bio']); ?></p>
                                <?php endif; ?>
                                
                                <?php if ($member['linkedin_url']): ?>
                                <a href="<?php echo htmlspecialchars($member['linkedin_url']); ?>" target="_blank" style="color: #667eea; text-decoration: none; font-weight: 600;">
                                    <i class="fab fa-linkedin" style="margin-right: 0.5rem;"></i>LinkedIn Profile
                                </a>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <?php if (!empty($future_team)): ?>
                <div>
                    <h3 style="color: var(--secondary-green); margin-bottom: 2rem; text-align: center;">Future Team Members (Coming Soon)</h3>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem;">
                        <?php foreach ($future_team as $member): ?>
                        <div style="background: var(--bg-secondary); padding: 1.5rem; border-radius: 16px; text-align: center;">
                            <div style="width: 80px; height: 80px; border-radius: 50%; background: var(--border-color); display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; color: var(--text-light); font-size: 1.5rem;">
                                ?
                            </div>
                            <h4 style="color: var(--text-primary); margin-bottom: 0.5rem;"><?php echo htmlspecialchars($member['position']); ?></h4>
                            <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 0.5rem;">Coming Soon</p>
                            <?php if ($member['bio']): ?>
                            <p style="color: var(--text-light); font-size: 0.8rem; line-height: 1.4; margin-bottom: 0.5rem;"><?php echo htmlspecialchars($member['bio']); ?></p>
                            <?php endif; ?>
                            <p style="color: var(--text-light); font-size: 0.8rem;">📧 <?php echo htmlspecialchars($member['email']); ?></p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </section>

            <!-- Services Overview -->
            <section style="margin-bottom: 4rem;">
                <div class="card">
                    <h2 style="color: var(--primary-blue); margin-bottom: 2rem; text-align: center;">Our Core Service Lines</h2>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); gap: 1.5rem;">
                        <div style="padding: 1.5rem; background: var(--bg-secondary); border-radius: 12px;">
                            <h4 style="color: var(--secondary-green); margin-bottom: 1rem;">Academic & Professional Writing Support</h4>
                            <p style="font-size: 0.9rem; line-height: 1.6;">Thesis, dissertation, and proposal guidance; editing, proofreading, and formatting; plagiarism checks; reference management training.</p>
                        </div>
                        <div style="padding: 1.5rem; background: var(--bg-secondary); border-radius: 12px;">
                            <h4 style="color: var(--secondary-green); margin-bottom: 1rem;">Research, Data & Knowledge Services</h4>
                            <p style="font-size: 0.9rem; line-height: 1.6;">Research methodology coaching, data collection training, digital data tools, statistical analysis, data visualization.</p>
                        </div>
                        <div style="padding: 1.5rem; background: var(--bg-secondary); border-radius: 12px;">
                            <h4 style="color: var(--secondary-green); margin-bottom: 1rem;">Consulting & Strategic Advisory</h4>
                            <p style="font-size: 0.9rem; line-height: 1.6;">Strategic and business planning, market research, trade facilitation, export planning, CSR program design.</p>
                        </div>
                        <div style="padding: 1.5rem; background: var(--bg-secondary); border-radius: 12px;">
                            <h4 style="color: var(--secondary-green); margin-bottom: 1rem;">E-Learning & Online Courses</h4>
                            <p style="font-size: 0.9rem; line-height: 1.6;">Secondary school preparation, research methods, academic writing, grant writing, monitoring and evaluation.</p>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
    
    <script src="assets/js/main.js"></script>
</body>
</html>