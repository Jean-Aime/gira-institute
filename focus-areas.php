<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Focus Areas - GIRA Learning</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <!-- Hero Section -->
    <section style="background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-green) 100%); color: white; padding: 6rem 0; text-align: center;">
        <div class="container">
            <h1 style="font-size: 3rem; margin-bottom: 1rem;">Focus Areas</h1>
            <p style="font-size: 1.2rem; max-width: 800px; margin: 0 auto;">
                Research, advisory, consultancy, and training services across diverse sectors where international law, trade, strategy, finance, and diplomacy intersect with real-world challenges.
            </p>
        </div>
    </section>

    <main>
        <div class="container" style="padding: 4rem 0;">
            
            <!-- Introduction -->
            <div class="card" style="margin-bottom: 3rem;">
                <p style="font-size: 1.1rem; line-height: 1.8; text-align: center;">
                    At Global Institute of Research & Advisory (GIRA), we provide research, advisory, consultancy, and training services to clients across diverse sectors where international law, trade, strategy, finance, and diplomacy intersect with real-world challenges. Our services are designed to deliver high-impact insights, strategic guidance, and practical solutions for organizations and governments operating in complex environments.
                </p>
            </div>

            <!-- Focus Areas Grid -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 2rem;">
                
                <!-- Government & Public Sector -->
                <div class="card" style="border-left: 5px solid var(--primary-blue);">
                    <div style="display: flex; align-items: center; margin-bottom: 1rem;">
                        <div style="width: 60px; height: 60px; background: var(--primary-blue); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 1rem;">
                            <i class="fas fa-landmark" style="color: white; font-size: 1.5rem;"></i>
                        </div>
                        <h3 style="color: var(--primary-blue); margin: 0;">Government & Public Sector</h3>
                    </div>
                    <p style="margin-bottom: 1rem;"><strong>Focus:</strong> Policy development, regulatory compliance, trade negotiations, public finance, and international relations.</p>
                    <p><strong>Value:</strong> Evidence-based research, policy advisory, and strategic guidance to strengthen governance and service delivery.</p>
                </div>

                <!-- International Trade & Investment -->
                <div class="card" style="border-left: 5px solid var(--secondary-green);">
                    <div style="display: flex; align-items: center; margin-bottom: 1rem;">
                        <div style="width: 60px; height: 60px; background: var(--secondary-green); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 1rem;">
                            <i class="fas fa-globe-americas" style="color: white; font-size: 1.5rem;"></i>
                        </div>
                        <h3 style="color: var(--secondary-green); margin: 0;">International Trade & Investment</h3>
                    </div>
                    <p style="margin-bottom: 1rem;"><strong>Focus:</strong> Cross-border trade, investment law, market entry strategies, tariffs, and economic policy.</p>
                    <p><strong>Value:</strong> Supporting companies, investors, and governments to navigate complex trade and investment regulations with confidence.</p>
                </div>

                <!-- Corporate & Private Sector -->
                <div class="card" style="border-left: 5px solid var(--accent-gold);">
                    <div style="display: flex; align-items: center; margin-bottom: 1rem;">
                        <div style="width: 60px; height: 60px; background: var(--accent-gold); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 1rem;">
                            <i class="fas fa-building" style="color: white; font-size: 1.5rem;"></i>
                        </div>
                        <h3 style="color: var(--accent-gold); margin: 0;">Corporate & Private Sector</h3>
                    </div>
                    <p style="margin-bottom: 1rem;"><strong>Focus:</strong> Corporate law, financial law, strategic management, organizational transformation, risk assessment.</p>
                    <p><strong>Value:</strong> Helping businesses achieve compliance, operational efficiency, and sustainable growth in local and international markets.</p>
                </div>

                <!-- NGOs & Development Partners -->
                <div class="card" style="border-left: 5px solid #e11d48;">
                    <div style="display: flex; align-items: center; margin-bottom: 1rem;">
                        <div style="width: 60px; height: 60px; background: #e11d48; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 1rem;">
                            <i class="fas fa-hands-helping" style="color: white; font-size: 1.5rem;"></i>
                        </div>
                        <h3 style="color: #e11d48; margin: 0;">Non-Governmental Organizations & Development Partners</h3>
                    </div>
                    <p style="margin-bottom: 1rem;"><strong>Focus:</strong> Project design, grant & proposal writing, monitoring & evaluation, impact assessment.</p>
                    <p><strong>Value:</strong> Enabling NGOs to maximize project effectiveness, ensure donor compliance, and achieve measurable social impact.</p>
                </div>

                <!-- Education & Research Institutions -->
                <div class="card" style="border-left: 5px solid #7c3aed;">
                    <div style="display: flex; align-items: center; margin-bottom: 1rem;">
                        <div style="width: 60px; height: 60px; background: #7c3aed; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 1rem;">
                            <i class="fas fa-graduation-cap" style="color: white; font-size: 1.5rem;"></i>
                        </div>
                        <h3 style="color: #7c3aed; margin: 0;">Education & Research Institutions</h3>
                    </div>
                    <p style="margin-bottom: 1rem;"><strong>Focus:</strong> Advanced research methodologies, data analysis, academic writing, publications, training in specialized fields.</p>
                    <p><strong>Value:</strong> Enhancing research quality, publishing success, and capacity-building for academics, students, and institutions.</p>
                </div>

                <!-- Healthcare & Public Health -->
                <div class="card" style="border-left: 5px solid #059669;">
                    <div style="display: flex; align-items: center; margin-bottom: 1rem;">
                        <div style="width: 60px; height: 60px; background: #059669; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 1rem;">
                            <i class="fas fa-heartbeat" style="color: white; font-size: 1.5rem;"></i>
                        </div>
                        <h3 style="color: #059669; margin: 0;">Healthcare & Public Health Programs</h3>
                    </div>
                    <p style="margin-bottom: 1rem;"><strong>Focus:</strong> Health policy, program evaluation, impact assessments, data-driven decision-making.</p>
                    <p><strong>Value:</strong> Supporting evidence-based interventions, program monitoring, and public health improvements.</p>
                </div>

                <!-- Diplomacy & International Relations -->
                <div class="card" style="border-left: 5px solid #dc2626;">
                    <div style="display: flex; align-items: center; margin-bottom: 1rem;">
                        <div style="width: 60px; height: 60px; background: #dc2626; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 1rem;">
                            <i class="fas fa-handshake" style="color: white; font-size: 1.5rem;"></i>
                        </div>
                        <h3 style="color: #dc2626; margin: 0;">Diplomacy & International Relations</h3>
                    </div>
                    <p style="margin-bottom: 1rem;"><strong>Focus:</strong> International negotiations, cross-cultural communication, diplomatic strategy, global partnerships.</p>
                    <p><strong>Value:</strong> Equipping governments, organizations, and businesses with skills to operate effectively in the international arena.</p>
                </div>

                <!-- Digital & Technology Innovation -->
                <div class="card" style="border-left: 5px solid #0ea5e9;">
                    <div style="display: flex; align-items: center; margin-bottom: 1rem;">
                        <div style="width: 60px; height: 60px; background: #0ea5e9; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 1rem;">
                            <i class="fas fa-laptop-code" style="color: white; font-size: 1.5rem;"></i>
                        </div>
                        <h3 style="color: #0ea5e9; margin: 0;">Digital & Technology Innovation</h3>
                    </div>
                    <p style="margin-bottom: 1rem;"><strong>Focus:</strong> Digital transformation, analytics, automation, e-business strategy, online presence.</p>
                    <p><strong>Value:</strong> Helping organizations leverage technology for operational efficiency, market growth, and competitive advantage.</p>
                </div>

            </div>

            <!-- Call to Action -->
            <div class="card" style="margin-top: 3rem; text-align: center; background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-green) 100%); color: white;">
                <h2 style="margin-bottom: 1rem;">Ready to Get Started?</h2>
                <p style="margin-bottom: 2rem; font-size: 1.1rem;">
                    Contact us today to discuss how GIRA can support your organization's goals with our specialized expertise.
                </p>
                <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                    <a href="contact.php" class="btn" style="background: white; color: var(--primary-blue);">Contact Us</a>
                    <a href="services.php" class="btn btn-outline" style="border-color: white; color: white;">View Services</a>
                </div>
            </div>

        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
    
    <script src="assets/js/main.js"></script>
</body>
</html>