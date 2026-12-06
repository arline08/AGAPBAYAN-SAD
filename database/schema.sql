CREATE DATABASE IF NOT EXISTS agapbayan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE agapbayan;

CREATE TABLE IF NOT EXISTS users (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL,
 email VARCHAR(160) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('admin','health_worker','viewer') NOT NULL DEFAULT 'health_worker',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS residents (
 id INT AUTO_INCREMENT PRIMARY KEY,
 household_code VARCHAR(40) NULL,
 area VARCHAR(100) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS health_reports (
 id INT AUTO_INCREMENT PRIMARY KEY,
 report_type VARCHAR(100) NOT NULL,
 area VARCHAR(100) NOT NULL,
 description TEXT NOT NULL,
 report_source VARCHAR(80) DEFAULT 'Health worker',
 status ENUM('Pending','Reviewed','Resolved','Rejected') DEFAULT 'Pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_report_date(created_at),
 INDEX idx_report_area(area),
 INDEX idx_report_type(report_type)
);

CREATE TABLE IF NOT EXISTS inventory (
 id INT AUTO_INCREMENT PRIMARY KEY,
 item_name VARCHAR(160) NOT NULL,
 category ENUM('Medicine','Vaccine','Medical supply') NOT NULL DEFAULT 'Medicine',
 quantity INT NOT NULL DEFAULT 0,
 reorder_level INT NOT NULL DEFAULT 0,
 expiry_date DATE NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS health_services (
 id INT AUTO_INCREMENT PRIMARY KEY,
 service_name VARCHAR(160) NOT NULL,
 description TEXT NOT NULL,
 schedule VARCHAR(160) NULL,
 status ENUM('Available','Unavailable','Scheduled') DEFAULT 'Available',
 icon VARCHAR(80) DEFAULT 'fa-heart-pulse'
);

CREATE TABLE IF NOT EXISTS announcements (
 id INT AUTO_INCREMENT PRIMARY KEY,
 title VARCHAR(180) NOT NULL,
 body TEXT NOT NULL,
 publish_date DATE NOT NULL,
 status ENUM('Draft','Published','Archived') DEFAULT 'Published',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Demo admin: email admin@agapbayan.local / password: password
INSERT IGNORE INTO users(name,email,password_hash,role)
VALUES('System Administrator','admin@agapbayan.local','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin');

INSERT INTO residents(household_code,area) VALUES
('HH-DEMO-001','Purok 1'),('HH-DEMO-002','Purok 2'),('HH-DEMO-003','Purok 3'),('HH-DEMO-004','Purok 4'),('HH-DEMO-005','Purok 1');

INSERT INTO health_reports(report_type,area,description,report_source,status,created_at) VALUES
('Fever','Purok 1','Demo record for dashboard preview.','Health worker','Reviewed',DATE_SUB(NOW(),INTERVAL 5 DAY)),
('Cough','Purok 2','Demo record for dashboard preview.','Resident report','Pending',DATE_SUB(NOW(),INTERVAL 12 DAY)),
('Flu-like symptoms','Purok 3','Demo record for dashboard preview.','Health worker','Reviewed',DATE_SUB(NOW(),INTERVAL 22 DAY)),
('Fever','Purok 1','Demo record for dashboard preview.','Health worker','Pending',DATE_SUB(NOW(),INTERVAL 35 DAY)),
('Environmental concern','Purok 4','Demo environmental observation.','Community observation','Pending',DATE_SUB(NOW(),INTERVAL 45 DAY)),
('Diarrhea','Purok 2','Demo record for dashboard preview.','Health worker','Resolved',DATE_SUB(NOW(),INTERVAL 65 DAY)),
('Cough','Purok 3','Demo record for dashboard preview.','Resident report','Reviewed',DATE_SUB(NOW(),INTERVAL 90 DAY)),
('Fever','Purok 4','Demo record for dashboard preview.','Health worker','Reviewed',DATE_SUB(NOW(),INTERVAL 120 DAY));

INSERT INTO inventory(item_name,category,quantity,reorder_level,expiry_date) VALUES
('Paracetamol 500mg','Medicine',45,50,DATE_ADD(CURDATE(),INTERVAL 240 DAY)),
('Oral Rehydration Salts','Medicine',120,30,DATE_ADD(CURDATE(),INTERVAL 180 DAY)),
('Amoxicillin 250mg','Medicine',18,25,DATE_ADD(CURDATE(),INTERVAL 40 DAY)),
('Measles Vaccine','Vaccine',22,20,DATE_ADD(CURDATE(),INTERVAL 25 DAY)),
('Disposable Syringes','Medical supply',200,50,DATE_ADD(CURDATE(),INTERVAL 365 DAY));

INSERT INTO health_services(service_name,description,schedule,status,icon) VALUES
('Child Immunization','Routine childhood vaccination services. Confirm current eligibility and schedule with health personnel.','Monday–Friday · 8:00 AM–4:00 PM','Available','fa-syringe'),
('Maternal Health','Antenatal and maternal health information and referrals.','By appointment','Available','fa-person-pregnant'),
('Nutrition Program','Child growth monitoring and nutrition education.','Wednesday · 8:00 AM–12:00 PM','Available','fa-apple-whole'),
('Medical Consultation','Basic consultation and referral by authorized health personnel.','Monday–Friday · 8:00 AM–4:00 PM','Available','fa-stethoscope');

INSERT INTO announcements(title,body,publish_date,status) VALUES
('Community Health Center Information','Please contact the barangay health center for the latest service schedules and requirements.',CURDATE(),'Published'),
('Vaccination Schedule Advisory','Residents are encouraged to verify the current vaccination schedule directly with health personnel.',DATE_SUB(CURDATE(),INTERVAL 3 DAY),'Published');
