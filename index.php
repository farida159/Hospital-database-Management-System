<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HealthPoint Hospital | Trusted Health Care for Your Family</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #1a73e8;
            --primary-dark: #0d47a1;
            --secondary: #34a853;
            --accent: #fbbc05;
            --light: #f8f9fa;
            --dark: #202124;
            --gray: #5f6368;
            --light-gray: #dadce0;
            --danger: #ea4335;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            color: var(--dark);
            line-height: 1.6;
            overflow-x: hidden;
        }
        
        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        /* Header Styles */
        header {
            background-color: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
        }
        
        .logo {
            display: flex;
            align-items: center;
        }
        
        .logo i {
            font-size: 2rem;
            color: var(--primary);
            margin-right: 10px;
        }
        
        .logo h1 {
            font-size: 1.8rem;
            color: var(--primary);
        }
        
        nav ul {
            display: flex;
            list-style: none;
        }
        
        nav ul li {
            margin-left: 25px;
        }
        
        nav ul li a {
            text-decoration: none;
            color: var(--dark);
            font-weight: 500;
            transition: color 0.3s;
        }
        
        nav ul li a:hover {
            color: var(--primary);
        }
        
        .auth-buttons {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 10px 20px;
            border-radius: 5px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            border: none;
        }
        
        .btn-primary {
            background-color: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
        }
        
        .btn-outline {
            background-color: transparent;
            color: var(--primary);
            border: 2px solid var(--primary);
        }
        
        .btn-outline:hover {
            background-color: var(--primary);
            color: white;
        }
        
        .btn-secondary {
            background-color: var(--secondary);
            color: white;
        }
        
        .btn-secondary:hover {
            background-color: #2d8c47;
        }
        
        .hamburger {
            display: none;
            cursor: pointer;
            font-size: 1.5rem;
        }
        
        /* Hero Section */
        .hero {
            background: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('https://images.unsplash.com/photo-1532938911079-1b06ac7ceec7?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1932&q=80');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 100px 0;
            text-align: center;
        }
        
        .hero h2 {
            font-size: 3rem;
            margin-bottom: 20px;
        }
        
        .hero p {
            font-size: 1.2rem;
            max-width: 700px;
            margin: 0 auto 30px;
        }
        
        .hero-buttons {
            display: flex;
            justify-content: center;
            gap: 15px;
        }
        
        /* Section Styles */
        section {
            padding: 80px 0;
        }
        
        .section-header {
            text-align: center;
            margin-bottom: 50px;
        }
        
        .section-header h2 {
            font-size: 2.2rem;
            color: var(--primary);
            margin-bottom: 15px;
        }
        
        .section-header p {
            color: var(--gray);
            max-width: 700px;
            margin: 0 auto;
        }
        
        /* Hospital Overview */
        .overview {
            background-color: var(--light);
        }
        
        .overview-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
        }
        
        .overview-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            text-align: center;
        }
        
        .overview-card i {
            font-size: 2.5rem;
            color: var(--primary);
            margin-bottom: 20px;
        }
        
        .overview-card h3 {
            margin-bottom: 15px;
            color: var(--dark);
        }
        
        /* Services Section */
        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
        }
        
        .service-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s;
        }
        
        .service-card:hover {
            transform: translateY(-10px);
        }
        
        .service-icon {
            background-color: var(--primary);
            color: white;
            font-size: 2.5rem;
            padding: 25px;
            text-align: center;
        }
        
        .service-content {
            padding: 25px;
        }
        
        .service-content h3 {
            margin-bottom: 15px;
            color: var(--dark);
        }
        
        .service-content p {
            color: var(--gray);
            margin-bottom: 20px;
        }
        
        /* Doctors Section */
        .doctors {
            background-color: var(--light);
        }
        
        .doctors-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
        }
        
        .doctor-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s;
        }
        
        .doctor-card:hover {
            transform: translateY(-5px);
        }
        
        .doctor-img {
            height: 250px;
            background-color: #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gray);
            overflow: hidden;
        }
        
        .doctor-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .doctor-img i {
            font-size: 5rem;
        }
        
        .doctor-info {
            padding: 25px;
        }
        
        .doctor-info h3 {
            margin-bottom: 5px;
            color: var(--dark);
        }
        
        .doctor-specialty {
            color: var(--primary);
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .doctor-exp {
            color: var(--gray);
            margin-bottom: 15px;
        }
        
        /* Departments Section */
        .departments-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }
        
        .department-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s;
            cursor: pointer;
        }
        
        .department-card:hover {
            background-color: var(--primary);
            color: white;
        }
        
        .department-card i {
            font-size: 2.5rem;
            margin-bottom: 15px;
            color: var(--primary);
        }
        
        .department-card:hover i {
            color: white;
        }
        
        /* Tests Section */
        .tests {
            background-color: var(--light);
        }
        
        .tests-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }
        
        .tests-table th, .tests-table td {
            padding: 15px 20px;
            text-align: left;
            border-bottom: 1px solid var(--light-gray);
        }
        
        .tests-table th {
            background-color: var(--primary);
            color: white;
        }
        
        .tests-table tr:last-child td {
            border-bottom: none;
        }
        
        /* CTA Section */
        .cta {
            background: linear-gradient(to right, var(--primary), var(--primary-dark));
            color: white;
            text-align: center;
            padding: 80px 0;
        }
        
        .cta h2 {
            font-size: 2.5rem;
            margin-bottom: 20px;
        }
        
        .cta p {
            font-size: 1.2rem;
            max-width: 700px;
            margin: 0 auto 30px;
        }
        
        .cta .btn {
            background-color: white;
            color: var(--primary);
            font-size: 1.1rem;
            padding: 15px 30px;
        }
        
        .cta .btn:hover {
            background-color: var(--light-gray);
        }
        
        /* Contact Section */
        .contact-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 40px;
        }
        
        .contact-info {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .contact-item {
            display: flex;
            align-items: flex-start;
            gap: 15px;
        }
        
        .contact-item i {
            font-size: 1.5rem;
            color: var(--primary);
            margin-top: 5px;
        }
        
        .map-placeholder {
            background-color: #e0e0e0;
            height: 300px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gray);
        }
        
        /* Footer */
        footer {
            background-color: var(--dark);
            color: white;
            padding: 60px 0 20px;
        }
        
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 40px;
            margin-bottom: 40px;
        }
        
        .footer-column h3 {
            font-size: 1.3rem;
            margin-bottom: 20px;
            color: white;
        }
        
        .footer-column ul {
            list-style: none;
        }
        
        .footer-column ul li {
            margin-bottom: 10px;
        }
        
        .footer-column ul li a {
            color: #b0b0b0;
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .footer-column ul li a:hover {
            color: white;
        }
        
        .footer-bottom {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid #444;
            color: #b0b0b0;
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background-color: white;
            border-radius: 10px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            padding: 30px;
            position: relative;
        }
        
        .close-modal {
            position: absolute;
            top: 15px;
            right: 15px;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--gray);
        }
        
        .close-modal:hover {
            color: var(--dark);
        }
        
        .modal-header {
            margin-bottom: 20px;
        }
        
        .modal-header h2 {
            color: var(--primary);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--light-gray);
            border-radius: 5px;
            font-size: 1rem;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        /* Doctor Profile Modal */
        .doctor-profile {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .doctor-profile-header {
            display: flex;
            gap: 20px;
            align-items: flex-start;
        }
        
        .doctor-profile-img {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            overflow: hidden;
            background-color: #e0e0e0;
        }
        
        .doctor-profile-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .doctor-profile-info h2 {
            margin-bottom: 5px;
        }
        
        .doctor-profile-info .specialty {
            color: var(--primary);
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .doctor-profile-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        .detail-item {
            display: flex;
            flex-direction: column;
        }
        
        .detail-label {
            font-weight: 600;
            color: var(--gray);
            margin-bottom: 5px;
        }
        
        /* Login Modal */
        .login-tabs {
            display: flex;
            margin-bottom: 20px;
            border-bottom: 1px solid var(--light-gray);
        }
        
        .login-tab {
            padding: 10px 20px;
            cursor: pointer;
            font-weight: 500;
        }
        
        .login-tab.active {
            color: var(--primary);
            border-bottom: 2px solid var(--primary);
        }
        
        .login-form {
            display: none;
        }
        
        .login-form.active {
            display: block;
        }
        
        /* Notification */
        .notification {
            position: fixed;
            bottom: 20px;
            right: 20px;
            padding: 15px 25px;
            background-color: var(--secondary);
            color: white;
            border-radius: 5px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            z-index: 3000;
            display: none;
        }
        
        .notification.error {
            background-color: var(--danger);
        }
        
        /* Responsive Styles */
        @media (max-width: 992px) {
            .hero h2 {
                font-size: 2.5rem;
            }
            
            .doctor-profile-header {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }
        }
        
        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                gap: 15px;
            }
            
            nav ul {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            nav ul li {
                margin: 5px 10px;
            }
            
            .hero h2 {
                font-size: 2.2rem;
            }
            
            .hero-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .btn {
                width: 100%;
                max-width: 250px;
            }
            
            .hamburger {
                display: block;
            }
            
            .nav-menu {
                display: none;
                width: 100%;
                margin-top: 15px;
            }
            
            .nav-menu.active {
                display: block;
            }
            
            .nav-menu ul {
                flex-direction: column;
                gap: 10px;
            }
            
            .nav-menu ul li {
                margin: 0;
            }
            
            .nav-menu ul li a {
                display: block;
                padding: 10px 0;
            }
            
            .tests-table {
                display: block;
                overflow-x: auto;
            }
        }
        
        @media (max-width: 576px) {
            .hero {
                padding: 70px 0;
            }
            
            section {
                padding: 60px 0;
            }
            
            .hero h2 {
                font-size: 1.8rem;
            }
            
            .section-header h2 {
                font-size: 1.8rem;
            }
            
            .cta h2 {
                font-size: 2rem;
            }
            
            .modal-content {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container header-container">
            <div class="logo">
                <i class="fas fa-hospital"></i>
                <h1>HealthPoint Hospital</h1>
            </div>
            
            <div class="hamburger" id="hamburger">
                <i class="fas fa-bars"></i>
            </div>
            
            <nav class="nav-menu" id="navMenu">
                <ul>
                    <li><a href="#" class="nav-link">Home</a></li>
                    <li><a href="#" class="nav-link">About</a></li>
                    <li><a href="#" class="nav-link">Services</a></li>
                    <li><a href="#" class="nav-link">Doctors</a></li>
                    <li><a href="#" class="nav-link">Departments</a></li>
                    <li><a href="#" class="nav-link">Contact</a></li>
                </ul>
            </nav>
            
<div class="auth-buttons">
    <a href="login.php" class="btn btn-outline">Patient Login</a>
    <a href="login.php" class="btn btn-primary">Book Appointment</a>
</div>


			
			
            
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <h2>Trusted Health Care for Your Family</h2>
            <p>Providing comprehensive medical services with compassion and excellence for over 30 years.</p>
            <div class="hero-buttons">
                <button class="btn btn-primary" id="heroAppointmentBtn">Book Appointment</button>
                <button class="btn btn-outline" id="heroLoginBtn">Patient Login</button>
            </div>
        </div>
    </section>

    <!-- Hospital Overview -->
    <section class="overview">
        <div class="container">
            <div class="section-header">
                <h2>About HealthPoint Hospital</h2>
                <p>We are committed to providing exceptional healthcare services with state-of-the-art technology and a patient-centered approach.</p>
            </div>
            <div class="overview-content">
                <div class="overview-card">
                    <i class="fas fa-heartbeat"></i>
                    <h3>Our Mission</h3>
                    <p>To provide compassionate, accessible, and high-quality healthcare to all members of our community.</p>
                </div>
                <div class="overview-card">
                    <i class="fas fa-eye"></i>
                    <h3>Our Vision</h3>
                    <p>To be the leading healthcare institution recognized for clinical excellence and patient satisfaction.</p>
                </div>
                <div class="overview-card">
                    <i class="fas fa-award"></i>
                    <h3>Achievements</h3>
                    <p>JCI Accredited • National Quality Award • Patient Safety Excellence Award</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section>
        <div class="container">
            <div class="section-header">
                <h2>Our Core Services</h2>
                <p>Comprehensive medical services designed to meet all your healthcare needs.</p>
            </div>
            <div class="services-grid">
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-ambulance"></i>
                    </div>
                    <div class="service-content">
                        <h3>Emergency 24/7</h3>
                        <p>Round-the-clock emergency care with specialized trauma teams.</p>
                        <button class="btn btn-outline service-learn-more" data-service="Emergency">Learn More</button>
                    </div>
                </div>
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-flask"></i>
                    </div>
                    <div class="service-content">
                        <h3>Laboratory / Test</h3>
                        <p>Advanced diagnostic services with accurate and timely results.</p>
                        <button class="btn btn-outline service-learn-more" data-service="Laboratory">View All Tests</button>
                    </div>
                </div>
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-stethoscope"></i>
                    </div>
                    <div class="service-content">
                        <h3>OPD Services</h3>
                        <p>Outpatient consultations with specialist doctors across all departments.</p>
                        <button class="btn btn-outline service-learn-more" data-service="OPD">Book Now</button>
                    </div>
                </div>
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-procedures"></i>
                    </div>
                    <div class="service-content">
                        <h3>Indoor Care</h3>
                        <p>Comprehensive inpatient services with modern facilities and compassionate care.</p>
                        <button class="btn btn-outline service-learn-more" data-service="Indoor Care">Details</button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Doctors Section -->
    <section class="doctors">
        <div class="container">
            <div class="section-header">
                <h2>Our Featured Doctors</h2>
                <p>Meet our team of highly qualified and experienced medical professionals.</p>
            </div>
            <div class="doctors-grid">
                <div class="doctor-card">
                    <div class="doctor-img">
                        <img src="https://images.unsplash.com/photo-1612349317150-e413f6a5b16d?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1170&q=80" alt="Dr. Sarah Johnson">
                    </div>
                    <div class="doctor-info">
                        <h3>Dr. Sarah Johnson</h3>
                        <div class="doctor-specialty">Cardiology</div>
                        <div class="doctor-exp">15+ years experience</div>
                        <button class="btn btn-outline view-profile-btn" data-doctor="sarah-johnson">View Profile</button>
                    </div>
                </div>
                <div class="doctor-card">
                    <div class="doctor-img">
                        <img src="https://images.unsplash.com/photo-1559839734-2b71ea197ec2?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1170&q=80" alt="Dr. Michael Chen">
                    </div>
                    <div class="doctor-info">
                        <h3>Dr. Michael Chen</h3>
                        <div class="doctor-specialty">Neurology</div>
                        <div class="doctor-exp">12+ years experience</div>
                        <button class="btn btn-outline view-profile-btn" data-doctor="michael-chen">View Profile</button>
                    </div>
                </div>
                <div class="doctor-card">
                    <div class="doctor-img">
                        <img src="https://images.unsplash.com/photo-1594824947933-d0501ba2fe65?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=735&q=80" alt="Dr. Emily Rodriguez">
                    </div>
                    <div class="doctor-info">
                        <h3>Dr. Emily Rodriguez</h3>
                        <div class="doctor-specialty">Pediatrics</div>
                        <div class="doctor-exp">10+ years experience</div>
                        <button class="btn btn-outline view-profile-btn" data-doctor="emily-rodriguez">View Profile</button>
                    </div>
                </div>
                <div class="doctor-card">
                    <div class="doctor-img">
                        <img src="https://images.unsplash.com/photo-1582750433449-648ed127bb54?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=687&q=80" alt="Dr. James Wilson">
                    </div>
                    <div class="doctor-info">
                        <h3>Dr. James Wilson</h3>
                        <div class="doctor-specialty">Orthopedics</div>
                        <div class="doctor-exp">18+ years experience</div>
                        <button class="btn btn-outline view-profile-btn" data-doctor="james-wilson">View Profile</button>
                    </div>
                </div>
            </div>
            <div style="text-align: center; margin-top: 40px;">
                <button class="btn btn-primary" id="viewAllDoctorsBtn">View All Doctors</button>
            </div>
        </div>
    </section>

    <!-- Departments Section -->
    <section>
        <div class="container">
            <div class="section-header">
                <h2>Medical Departments</h2>
                <p>Specialized care across all major medical disciplines.</p>
            </div>
            <div class="departments-grid">
                <div class="department-card" data-department="Cardiology">
                    <i class="fas fa-heart"></i>
                    <h3>Cardiology</h3>
                </div>
                <div class="department-card" data-department="Neurology">
                    <i class="fas fa-brain"></i>
                    <h3>Neurology</h3>
                </div>
                <div class="department-card" data-department="ENT">
                    <i class="fas fa-ear-listen"></i>
                    <h3>ENT</h3>
                </div>
                <div class="department-card" data-department="Pediatrics">
                    <i class="fas fa-baby"></i>
                    <h3>Pediatrics</h3>
                </div>
                <div class="department-card" data-department="Gynecology">
                    <i class="fas fa-female"></i>
                    <h3>Gynecology</h3>
                </div>
                <div class="department-card" data-department="Orthopedics">
                    <i class="fas fa-bone"></i>
                    <h3>Orthopedics</h3>
                </div>
            </div>
        </div>
    </section>

    <!-- Tests Section -->
    <section class="tests">
        <div class="container">
            <div class="section-header">
                <h2>Diagnostic Tests</h2>
                <p>Comprehensive diagnostic services with accurate and timely results.</p>
            </div>
            <table class="tests-table">
                <thead>
                    <tr>
                        <th>Test Name</th>
                        <th>Price</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>CBC (Complete Blood Count)</td>
                        <td>৳500</td>
                    </tr>
                    <tr>
                        <td>X-Ray Chest</td>
                        <td>৳1,000</td>
                    </tr>
                    <tr>
                        <td>ECG (Electrocardiogram)</td>
                        <td>৳800</td>
                    </tr>
                    <tr>
                        <td>MRI Scan</td>
                        <td>৳5,000</td>
                    </tr>
                    <tr>
                        <td>Ultrasound Abdomen</td>
                        <td>৳1,500</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta">
        <div class="container">
            <h2>Need a Doctor?</h2>
            <p>Book your appointment in 3 clicks. Our team is ready to provide you with the best medical care.</p>
            <button class="btn" id="ctaAppointmentBtn">Book Appointment</button>
        </div>
    </section>

    <!-- Contact Section -->
    <section>
        <div class="container">
            <div class="section-header">
                <h2>Contact & Location</h2>
                <p>Get in touch with us or visit our facility for exceptional healthcare services.</p>
            </div>
            <div class="contact-content">
                <div class="contact-info">
                    <div class="contact-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <div>
                            <h3>Our Location</h3>
                            <p>123 Healthcare Avenue, Medical District, City 12345</p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-phone"></i>
                        <div>
                            <h3>Phone Numbers</h3>
                            <p>Main: +1 (555) 123-4567<br>Emergency: +1 (555) 987-6543</p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-envelope"></i>
                        <div>
                            <h3>Email</h3>
                            <p>info@HealthPointhospital.com<br>appointments@HealthPointhospital.com</p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-clock"></i>
                        <div>
                            <h3>Opening Hours</h3>
                            <p>Monday - Friday: 8:00 AM - 8:00 PM<br>Saturday - Sunday: 9:00 AM - 6:00 PM<br>Emergency: 24/7</p>
                        </div>
                    </div>
                </div>
                <div class="map-placeholder">
                    <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3512.0778448769674!2d91.82385067498565!3d22.35952774074663!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x30acd884ab68b72b%3A0x604728fc67119bd3!2sChittagong%20Health%20Point%20Hospital!5e1!3m2!1sen!2sbd!4v1763274905819!5m2!1sen!2sbd" width="500" height="300" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
               
                   </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-column">
                    <h3>About Us</h3>
                    <ul>
                        <li><a href="#">Our Story</a></li>
                        <li><a href="#">Mission & Vision</a></li>
                        <li><a href="#">Leadership Team</a></li>
                        <li><a href="#">Careers</a></li>
                        <li><a href="#">News & Events</a></li>
                    </ul>
                </div>
                <div class="footer-column">
                    <h3>Departments</h3>
                    <ul>
                        <li><a href="#">Cardiology</a></li>
                        <li><a href="#">Neurology</a></li>
                        <li><a href="#">Orthopedics</a></li>
                        <li><a href="#">Pediatrics</a></li>
                        <li><a href="#">Gynecology</a></li>
                    </ul>
                </div>
                <div class="footer-column">
                    <h3>Services</h3>
                    <ul>
                        <li><a href="#">Emergency Care</a></li>
                        <li><a href="#">Diagnostic Tests</a></li>
                        <li><a href="#">Surgical Services</a></li>
                        <li><a href="#">OPD Services</a></li>
                        <li><a href="#">Health Checkups</a></li>
                    </ul>
                </div>
                <div class="footer-column">
                    <h3>Quick Links</h3>
                    <ul>
                        <li><a href="#">Find a Doctor</a></li>
                        <li><a href="#" id="footerAppointmentBtn">Book Appointment</a></li>
                        <li><a href="#" id="footerLoginBtn">Patient Login</a></li>
                        <li><a href="#">Admin Login</a></li>
                        <li><a href="#">Contact Us</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2023 HealthPoint Hospital. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Modals -->
    
    <!-- Appointment Modal -->
    <div class="modal" id="appointmentModal">
        <div class="modal-content">
            <span class="close-modal" id="closeAppointmentModal">&times;</span>
            <div class="modal-header">
                <h2>Book an Appointment</h2>
            </div>
            <form id="appointmentForm">
                <div class="form-group">
                    <label for="patientName">Full Name</label>
                    <input type="text" id="patientName" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="patientEmail">Email</label>
                    <input type="email" id="patientEmail" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="patientPhone">Phone Number</label>
                    <input type="tel" id="patientPhone" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="appointmentDate">Preferred Date</label>
                    <input type="date" id="appointmentDate" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="appointmentTime">Preferred Time</label>
                    <select id="appointmentTime" class="form-control" required>
                        <option value="">Select a time</option>
                        <option value="09:00">09:00 AM</option>
                        <option value="10:00">10:00 AM</option>
                        <option value="11:00">11:00 AM</option>
                        <option value="12:00">12:00 PM</option>
                        <option value="14:00">02:00 PM</option>
                        <option value="15:00">03:00 PM</option>
                        <option value="16:00">04:00 PM</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="department">Department</label>
                    <select id="department" class="form-control" required>
                        <option value="">Select a department</option>
                        <option value="Cardiology">Cardiology</option>
                        <option value="Neurology">Neurology</option>
                        <option value="ENT">ENT</option>
                        <option value="Pediatrics">Pediatrics</option>
                        <option value="Gynecology">Gynecology</option>
                        <option value="Orthopedics">Orthopedics</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="doctor">Preferred Doctor (Optional)</label>
                    <select id="doctor" class="form-control">
                        <option value="">Any available doctor</option>
                        <option value="Dr. Sarah Johnson">Dr. Sarah Johnson</option>
                        <option value="Dr. Michael Chen">Dr. Michael Chen</option>
                        <option value="Dr. Emily Rodriguez">Dr. Emily Rodriguez</option>
                        <option value="Dr. James Wilson">Dr. James Wilson</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="symptoms">Symptoms or Reason for Visit</label>
                    <textarea id="symptoms" class="form-control" rows="4"></textarea>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">Book Appointment</button>
            </form>
        </div>
    </div>

    <!-- Login Modal -->
    <div class="modal" id="loginModal">
        <div class="modal-content">
            <span class="close-modal" id="closeLoginModal">&times;</span>
            <div class="modal-header">
                <h2>Patient Portal</h2>
            </div>
            <div class="login-tabs">
                <div class="login-tab active" data-tab="login">Login</div>
                <div class="login-tab" data-tab="register">Register</div>
            </div>
            
            <form id="loginForm" class="login-form active">
                <div class="form-group">
                    <label for="loginEmail">Email</label>
                    <input type="email" id="loginEmail" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="loginPassword">Password</label>
                    <input type="password" id="loginPassword" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">Login</button>
                <p style="text-align: center; margin-top: 15px;">
                    <a href="#" id="forgotPassword">Forgot Password?</a>
                </p>
            </form>
            
            <form id="registerForm" class="login-form">
                <div class="form-group">
                    <label for="registerName">Full Name</label>
                    <input type="text" id="registerName" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="registerEmail">Email</label>
                    <input type="email" id="registerEmail" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="registerPhone">Phone Number</label>
                    <input type="tel" id="registerPhone" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="registerPassword">Password</label>
                    <input type="password" id="registerPassword" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="registerConfirmPassword">Confirm Password</label>
                    <input type="password" id="registerConfirmPassword" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">Register</button>
            </form>
        </div>
    </div>

    <!-- Doctor Profile Modal -->
    <div class="modal" id="doctorProfileModal">
        <div class="modal-content">
            <span class="close-modal" id="closeDoctorModal">&times;</span>
            <div id="doctorProfileContent">
                <!-- Content will be loaded dynamically -->
            </div>
        </div>
    </div>

    <!-- Service Details Modal -->
    <div class="modal" id="serviceModal">
        <div class="modal-content">
            <span class="close-modal" id="closeServiceModal">&times;</span>
            <div id="serviceContent">
                <!-- Content will be loaded dynamically -->
            </div>
        </div>
    </div>

    <!-- Notification -->
    <div class="notification" id="notification"></div>

    <script>
        // Doctor Data
        const doctors = {
            'sarah-johnson': {
                name: 'Dr. Sarah Johnson',
                specialty: 'Cardiology',
                experience: '15+ years',
                education: 'MD, Harvard Medical School',
                bio: 'Dr. Johnson is a board-certified cardiologist with extensive experience in interventional cardiology. She has performed over 2,000 cardiac procedures and is renowned for her expertise in complex coronary interventions.',
                image: 'https://images.unsplash.com/photo-1612349317150-e413f6a5b16d?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1170&q=80',
                availability: 'Mon, Wed, Fri: 9AM - 5PM'
            },
            'michael-chen': {
                name: 'Dr. Michael Chen',
                specialty: 'Neurology',
                experience: '12+ years',
                education: 'MD, PhD, Johns Hopkins University',
                bio: 'Dr. Chen specializes in the diagnosis and treatment of neurological disorders. His research on neurodegenerative diseases has been published in several prestigious medical journals.',
                image: 'https://images.unsplash.com/photo-1559839734-2b71ea197ec2?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1170&q=80',
                availability: 'Tue, Thu, Sat: 10AM - 6PM'
            },
            'emily-rodriguez': {
                name: 'Dr. Emily Rodriguez',
                specialty: 'Pediatrics',
                experience: '10+ years',
                education: 'MD, Stanford University',
                bio: 'Dr. Rodriguez is dedicated to providing comprehensive care for children from infancy through adolescence. She has a special interest in childhood nutrition and preventive care.',
                image: 'https://images.unsplash.com/photo-1594824947933-d0501ba2fe65?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=735&q=80',
                availability: 'Mon-Fri: 8AM - 4PM'
            },
            'james-wilson': {
                name: 'Dr. James Wilson',
                specialty: 'Orthopedics',
                experience: '18+ years',
                education: 'MD, Mayo Medical School',
                bio: 'Dr. Wilson is an orthopedic surgeon specializing in joint replacement and sports medicine. He has helped thousands of patients regain mobility and return to active lifestyles.',
                image: 'https://images.unsplash.com/photo-1582750433449-648ed127bb54?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=687&q=80',
                availability: 'Mon, Wed, Fri: 8AM - 3PM; Tue, Thu: 1PM - 6PM'
            }
        };

        // Service Data
        const services = {
            'Emergency': {
                title: 'Emergency 24/7',
                description: 'Our Emergency Department operates 24/7 with a team of specialized trauma doctors, nurses, and support staff ready to handle any medical emergency. We have state-of-the-art equipment and facilities to provide immediate care for critical conditions.',
                features: [
                    '24/7 emergency care',
                    'Specialized trauma team',
                    'Advanced life support',
                    'Quick response time',
                    'ICU facilities available'
                ]
            },
            'Laboratory': {
                title: 'Laboratory & Diagnostic Services',
                description: 'Our advanced laboratory offers a comprehensive range of diagnostic tests with quick and accurate results. We use cutting-edge technology and maintain strict quality control standards.',
                features: [
                    'Complete blood tests',
                    'Advanced imaging services',
                    'Pathology services',
                    'Quick turnaround time',
                    'Online report access'
                ]
            },
            'OPD': {
                title: 'Outpatient Department (OPD)',
                description: 'Our OPD services provide consultations with specialist doctors across all medical disciplines. We offer convenient appointment scheduling and minimal waiting times.',
                features: [
                    'Specialist consultations',
                    'Minimal waiting time',
                    'Follow-up care',
                    'Health check-ups',
                    'Vaccination services'
                ]
            },
            'Indoor Care': {
                title: 'Indoor Patient Care',
                description: 'We provide comprehensive inpatient services with modern facilities and compassionate care. Our indoor care units are designed for patient comfort and recovery.',
                features: [
                    'Private and semi-private rooms',
                    '24/7 nursing care',
                    'Specialized medical teams',
                    'Rehabilitation services',
                    'Patient and family support'
                ]
            }
        };

        // DOM Elements
        const hamburger = document.getElementById('hamburger');
        const navMenu = document.getElementById('navMenu');
        const appointmentModal = document.getElementById('appointmentModal');
        const loginModal = document.getElementById('loginModal');
        const doctorProfileModal = document.getElementById('doctorProfileModal');
        const serviceModal = document.getElementById('serviceModal');
        const notification = document.getElementById('notification');

        // Event Listeners for Navigation
        hamburger.addEventListener('click', () => {
            navMenu.classList.toggle('active');
        });

        // Close mobile menu when clicking on a link
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', () => {
                navMenu.classList.remove('active');
            });
        });

        // Appointment Modal Functions
        function openAppointmentModal() {
            appointmentModal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        function closeAppointmentModal() {
            appointmentModal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        // Login Modal Functions
        function openLoginModal() {
            loginModal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        function closeLoginModal() {
            loginModal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        // Doctor Profile Modal Functions
        function openDoctorProfileModal(doctorId) {
            const doctor = doctors[doctorId];
            if (!doctor) return;
            
            const content = `
                <div class="doctor-profile">
                    <div class="doctor-profile-header">
                        <div class="doctor-profile-img">
                            <img src="${doctor.image}" alt="${doctor.name}">
                        </div>
                        <div class="doctor-profile-info">
                            <h2>${doctor.name}</h2>
                            <div class="specialty">${doctor.specialty}</div>
                            <p>${doctor.bio}</p>
                        </div>
                    </div>
                    <div class="doctor-profile-details">
                        <div class="detail-item">
                            <span class="detail-label">Experience</span>
                            <span>${doctor.experience}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Education</span>
                            <span>${doctor.education}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Availability</span>
                            <span>${doctor.availability}</span>
                        </div>
                    </div>
                    <button class="btn btn-primary" style="width: 100%; margin-top: 20px;" onclick="openAppointmentModal(); closeDoctorProfileModal(); document.getElementById('doctor').value = '${doctor.name}'">Book Appointment with ${doctor.name.split(' ')[1]}</button>
                </div>
            `;
            
            document.getElementById('doctorProfileContent').innerHTML = content;
            doctorProfileModal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        function closeDoctorProfileModal() {
            doctorProfileModal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        // Service Modal Functions
        function openServiceModal(serviceId) {
            const service = services[serviceId];
            if (!service) return;
            
            const featuresList = service.features.map(feature => `<li>${feature}</li>`).join('');
            
            const content = `
                <div class="modal-header">
                    <h2>${service.title}</h2>
                </div>
                <p>${service.description}</p>
                <h3 style="margin: 20px 0 10px;">Key Features:</h3>
                <ul style="margin-left: 20px; margin-bottom: 20px;">
                    ${featuresList}
                </ul>
                <button class="btn btn-primary" onclick="openAppointmentModal(); closeServiceModal()">Book Appointment</button>
            `;
            
            document.getElementById('serviceContent').innerHTML = content;
            serviceModal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        function closeServiceModal() {
            serviceModal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        // Show Notification
        function showNotification(message, isError = false) {
            notification.textContent = message;
            notification.className = 'notification' + (isError ? ' error' : '');
            notification.style.display = 'block';
            
            setTimeout(() => {
                notification.style.display = 'none';
            }, 5000);
        }

        // Form Submission Handlers
        document.getElementById('appointmentForm').addEventListener('submit', function(e) {
            e.preventDefault();
            closeAppointmentModal();
            showNotification('Your appointment has been booked successfully! We will contact you shortly to confirm.');
            this.reset();
        });

        document.getElementById('loginForm').addEventListener('submit', function(e) {
            e.preventDefault();
            closeLoginModal();
            showNotification('Login successful! Redirecting to your dashboard...');
            this.reset();
        });

        document.getElementById('registerForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const password = document.getElementById('registerPassword').value;
            const confirmPassword = document.getElementById('registerConfirmPassword').value;
            
            if (password !== confirmPassword) {
                showNotification('Passwords do not match!', true);
                return;
            }
            
            closeLoginModal();
            showNotification('Registration successful! Please check your email to verify your account.');
            this.reset();
        });

        // Login Tabs
        document.querySelectorAll('.login-tab').forEach(tab => {
            tab.addEventListener('click', function() {
                const tabId = this.getAttribute('data-tab');
                
                // Update active tab
                document.querySelectorAll('.login-tab').forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                
                // Show active form
                document.querySelectorAll('.login-form').forEach(form => form.classList.remove('active'));
                document.getElementById(tabId + 'Form').classList.add('active');
            });
        });

        // Department Cards
        document.querySelectorAll('.department-card').forEach(card => {
            card.addEventListener('click', function() {
                const department = this.getAttribute('data-department');
                openAppointmentModal();
                document.getElementById('department').value = department;
            });
        });

        // Event Listeners for Appointment Buttons
        document.getElementById('appointmentBtn').addEventListener('click', openAppointmentModal);
        document.getElementById('heroAppointmentBtn').addEventListener('click', openAppointmentModal);
        document.getElementById('ctaAppointmentBtn').addEventListener('click', openAppointmentModal);
        document.getElementById('footerAppointmentBtn').addEventListener('click', openAppointmentModal);

        // Event Listeners for Login Buttons
        document.getElementById('loginBtn').addEventListener('click', openLoginModal);
        document.getElementById('heroLoginBtn').addEventListener('click', openLoginModal);
        document.getElementById('footerLoginBtn').addEventListener('click', openLoginModal);

        // Event Listeners for Close Buttons
        document.getElementById('closeAppointmentModal').addEventListener('click', closeAppointmentModal);
        document.getElementById('closeLoginModal').addEventListener('click', closeLoginModal);
        document.getElementById('closeDoctorModal').addEventListener('click', closeDoctorProfileModal);
        document.getElementById('closeServiceModal').addEventListener('click', closeServiceModal);

        // Event Listeners for Doctor Profile Buttons
        document.querySelectorAll('.view-profile-btn').forEach(button => {
            button.addEventListener('click', function() {
                const doctorId = this.getAttribute('data-doctor');
                openDoctorProfileModal(doctorId);
            });
        });

        // Event Listeners for Service Buttons
        document.querySelectorAll('.service-learn-more').forEach(button => {
            button.addEventListener('click', function() {
                const serviceId = this.getAttribute('data-service');
                openServiceModal(serviceId);
            });
        });

        // View All Doctors Button
        document.getElementById('viewAllDoctorsBtn').addEventListener('click', function() {
            showNotification('Redirecting to doctors directory...');
            // In a real application, this would navigate to a doctors page
        });

        // Close modals when clicking outside
        window.addEventListener('click', function(e) {
            if (e.target === appointmentModal) closeAppointmentModal();
            if (e.target === loginModal) closeLoginModal();
            if (e.target === doctorProfileModal) closeDoctorProfileModal();
            if (e.target === serviceModal) closeServiceModal();
        });

        // Set minimum date for appointment to today
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('appointmentDate').setAttribute('min', today);
    </script>
</body>
</html>