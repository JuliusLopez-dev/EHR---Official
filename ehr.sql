

-- admin
CREATE TABLE IF NOT EXISTS admin (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL,
  password VARCHAR(255) NOT NULL,
  session_id VARCHAR(255) DEFAULT NULL,
  department VARCHAR(100) DEFAULT NULL,
  last_department_change DATETIME DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Using a secure hashed password (this is the hash for 'admin123')
INSERT INTO admin (username, password) VALUES ('admin', '$2y$10$8zUkhufKGXOe.XeSvHTJu.w.BbIQhALOI0s.nCMy0e/HY2dUivzXO');

-- patients
CREATE TABLE IF NOT EXISTS patients (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fullname VARCHAR(150),
  dob DATE,
  age INT(3),
  gender VARCHAR(20),
  religion VARCHAR(50),
  marital_status VARCHAR(50),
  occupation VARCHAR(150),
  primary_contact VARCHAR(50),
  secondary_contact VARCHAR(50),
  email_address VARCHAR(150),
  street_address VARCHAR(150),
  city VARCHAR(100),
  state VARCHAR(100),
  zip_code VARCHAR(50),
  contact_name VARCHAR(255),
  contact_phone TEXT,
  relationship VARCHAR(150),
  insurance_provider VARCHAR(150),
  policy_number VARCHAR(150),
  group_number VARCHAR(150),
  pt_image VARCHAR(150),
  billing_status ENUM('pending','paid','cancelled','overdue') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- medical_history
CREATE TABLE IF NOT EXISTS medical_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT,
  condition_name VARCHAR(255),
  status VARCHAR(50),
  notes TEXT,
  date_recorded DATE,
  FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- medications
CREATE TABLE IF NOT EXISTS medications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT,
  medication VARCHAR(255),
  dose VARCHAR(100),
  start_date DATE,
  notes TEXT,
  route VARCHAR(100),
  indication VARCHAR(200),
  prescriber VARCHAR(100),
  status VARCHAR(100),
  patient_instructions TEXT,
  pharmacy_instructions TEXT,
  iv_date DATE,
  iv_time TIME,
  no_of_bottle VARCHAR(100),
  iv_fluid VARCHAR(150),
  flow_rate VARCHAR(150),
  time_started DATETIME,
  time_ended DATETIME,
  no_hours VARCHAR(150),
  FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- vitals
CREATE TABLE IF NOT EXISTS vitals (
  id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT,
  recorded_by VARCHAR(150),
  bp VARCHAR(50),
  respiratory_rate VARCHAR(50),
  hr VARCHAR(50),
  temp VARCHAR(50),
  height VARCHAR(50),
  weight VARCHAR(50),
  BMI VARCHAR(50),
  oxygen_saturation VARCHAR(50),
  pain_scale VARCHAR(50),
  date_taken DATE,
  time_taken TIME,
  general_appearance TEXT,
  FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- diagnostics
CREATE TABLE IF NOT EXISTS diagnostics (
  id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT,
  study_type VARCHAR(255),
  body_part_region TEXT,
  study_description TEXT,
  clinical_indication VARCHAR(150),
  image_quality VARCHAR(150),
  order_by VARCHAR(150),
  performed_by VARCHAR(150),
  Interpreted_by VARCHAR(150),  
  Imaging_facility VARCHAR(150),
  radiology_findings TEXT,
  impression_conclusion TEXT,
  recommendations TEXT,
  date_diagnosed DATE,
  FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- treatment_plans
CREATE TABLE IF NOT EXISTS treatment_plans (
  id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT,
  plan TEXT,
  intervention TEXT,
  problems TEXT,
  frequency VARCHAR(150),
  duration VARCHAR(150),
  order_by VARCHAR(150),
  assigned_to VARCHAR(150),
  date_started DATE,
  date_ended DATE,
  special_instructions TEXT,
  patient_education_provided TEXT,
  FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- lab_results
CREATE TABLE IF NOT EXISTS lab_results (
  id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT,
  test_name VARCHAR(255),
  test_category VARCHAR(255),
  test_code VARCHAR(255),
  test_result TEXT,
  result_status VARCHAR(150),
  units VARCHAR(150),
  reference_range VARCHAR(150),
  order_by VARCHAR(150),
  collected_by VARCHAR(150),
  laboratory_facility VARCHAR(150),
  clinical_interpretation TEXT,
  date_taken DATE,
  FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- progress_notes
CREATE TABLE IF NOT EXISTS progress_notes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT,
  note TEXT,
  focus TEXT,
  author VARCHAR(100),  
  date_written DATE,
  time_written TIME,
  FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- physical_assessments
CREATE TABLE IF NOT EXISTS physical_assessments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT,
  assessed_by VARCHAR(150),
  head_and_neck TEXT,
  cardiovascular TEXT,
  respiratory TEXT,
  Abdominal TEXT,
  neurological TEXT,
  musculoskeletal TEXT,
  skin TEXT,
  psychiatric TEXT,
  date_assessed DATE,
  FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- audit_trail
CREATE TABLE IF NOT EXISTS audit_trail (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  username VARCHAR(50),
  action_type ENUM('INSERT', 'UPDATE', 'DELETE'),
  table_name VARCHAR(50),
  record_id INT,
  patient_id INT,
  old_values TEXT,
  new_values TEXT,
  action_date DATETIME DEFAULT CURRENT_TIMESTAMP,
  ip_address VARCHAR(45)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create surgeries table
CREATE TABLE IF NOT EXISTS `surgeries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) NOT NULL,
  `procedure_name` varchar(255) NOT NULL,
  `date_surgery` date DEFAULT NULL,
  `hospital` varchar(255) DEFAULT NULL,
  `surgeon` varchar(255) DEFAULT NULL,
  `complications` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `patient_id` (`patient_id`),
  FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create discharge_plans table
CREATE TABLE IF NOT EXISTS `discharge_plans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) NOT NULL,
  `discharge_summary` text NOT NULL,
  `medications` text NOT NULL,
  `follow_up_instructions` text NOT NULL,
  `discharge_date` date NOT NULL,
  `discharge_time` time NOT NULL,
  `discharged_by` varchar(255) NOT NULL,
  `special_instructions` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `patient_id` (`patient_id`),
  FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- Create allergies table
CREATE TABLE IF NOT EXISTS `allergies` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) NOT NULL,
  `allergen` varchar(255) NOT NULL,
  `reaction` varchar(255) NOT NULL,
  `severity` enum('Mild','Moderate','Severe','Life-threatening') DEFAULT 'Mild',
  `date_identified` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `patient_id` (`patient_id`),
  FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create family_history table
CREATE TABLE IF NOT EXISTS `family_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) NOT NULL,
  `relationship` varchar(100) NOT NULL,
  `condition` varchar(255) NOT NULL,
  `age_at_diagnosis` varchar(50) DEFAULT NULL,
  `current_status` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `patient_id` (`patient_id`),
  FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create lifestyle_info table
CREATE TABLE IF NOT EXISTS `lifestyle_info` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) NOT NULL,
  `smoking_status` enum('Never','Former','Current') DEFAULT 'Never',
  `smoking_details` text DEFAULT NULL,
  `alcohol_use` enum('None','Occasional','Moderate','Heavy') DEFAULT 'None',
  `alcohol_details` text DEFAULT NULL,
  `exercise` varchar(255) DEFAULT NULL,
  `diet` varchar(255) DEFAULT NULL,
  `recreational_drug_use` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `patient_id` (`patient_id`),
  FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create patient_transfers table
CREATE TABLE IF NOT EXISTS `patient_transfers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) NOT NULL,
  `department` varchar(100) DEFAULT NULL,
  `identity_destination` text DEFAULT NULL COMMENT 'Where is the patient going and who is being transferred?',
  `reason_transfer` text DEFAULT NULL COMMENT 'Why is the patient being transferred?',
  `transport_logistics` text DEFAULT NULL COMMENT 'How will the patient be transported?',
  `safety_flags` text DEFAULT NULL COMMENT 'Are there any risks or safety concerns?',
  `notifications_communication` text DEFAULT NULL COMMENT 'Who has been informed about the transfer?',
  `pending_tasks_orders` text DEFAULT NULL COMMENT 'What tasks or orders still need completion?',
  `equipment` text DEFAULT NULL COMMENT 'What equipment is needed or transferred with the patient?',
  `belongings` text DEFAULT NULL COMMENT 'What personal belongings are being transferred?',
  `transfer_timestamp` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `patient_id` (`patient_id`),
  FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create patient_billing table for calculating patient billing in Philippine Peso
CREATE TABLE IF NOT EXISTS `patient_billing` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) NOT NULL,
  `record_type` varchar(50) NOT NULL COMMENT 'Type of medical record (e.g., medication, diagnostic, surgery)',
  `record_id` int(11) NOT NULL COMMENT 'ID from the corresponding medical record table',
  `item_description` varchar(255) NOT NULL,
  `quantity` int(11) DEFAULT 1,
  `unit_cost` decimal(10,2) NOT NULL COMMENT 'Cost per unit in Philippine Peso (PHP)',
  `total_cost` decimal(10,2) NOT NULL DEFAULT 0 COMMENT 'Total cost calculated as quantity * unit_cost in PHP',
  `date_billed` date DEFAULT NULL,
  `status` enum('pending','paid','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `patient_id` (`patient_id`),
  FOREIGN KEY (`patient_id`) REFERENCES `patients`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create archived_patients table for storing discharged patients
CREATE TABLE IF NOT EXISTS `archived_patients` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `original_patient_id` int(11) NOT NULL COMMENT 'Original ID from patients table',
  `fullname` varchar(150) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `age` int(3) DEFAULT NULL,
  `gender` varchar(20) DEFAULT NULL,
  `religion` varchar(50) DEFAULT NULL,
  `marital_status` varchar(50) DEFAULT NULL,
  `occupation` varchar(150) DEFAULT NULL,
  `primary_contact` varchar(50) DEFAULT NULL,
  `secondary_contact` varchar(50) DEFAULT NULL,
  `email_address` varchar(150) DEFAULT NULL,
  `street_address` varchar(150) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `zip_code` varchar(50) DEFAULT NULL,
  `contact_name` varchar(255) DEFAULT NULL,
  `contact_phone` text,
  `relationship` varchar(150) DEFAULT NULL,
  `insurance_provider` varchar(150) DEFAULT NULL,
  `policy_number` varchar(150) DEFAULT NULL,
  `group_number` varchar(150) DEFAULT NULL,
  `pt_image` varchar(150) DEFAULT NULL,
  `archived_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Date and time when patient was archived',
  `discharge_date` date DEFAULT NULL,
  `discharge_time` time DEFAULT NULL,
  `discharged_by` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `original_patient_id` (`original_patient_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;



