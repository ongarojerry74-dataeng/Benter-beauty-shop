CREATE DATABASE IF NOT EXISTS benter_beauty CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE benter_beauty;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  phone VARCHAR(15) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('client','saloonist','admin') NOT NULL DEFAULT 'client',
  email_verified_at DATETIME NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_role (role)
) ENGINE=InnoDB;

CREATE TABLE specialities (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE saloonist_profiles (
  user_id INT UNSIGNED PRIMARY KEY,
  speciality_id INT UNSIGNED NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (speciality_id) REFERENCES specialities(id)
) ENGINE=InnoDB;

CREATE TABLE saloonist_availability (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  saloonist_id INT UNSIGNED NOT NULL,
  day_of_week TINYINT NOT NULL,            -- 0=Sunday ... 6=Saturday
  start_time TIME NOT NULL DEFAULT '09:00:00',
  end_time TIME NOT NULL DEFAULT '17:00:00',
  is_available TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_sal_day (saloonist_id, day_of_week),
  FOREIGN KEY (saloonist_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE services (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  speciality_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  description VARCHAR(255) NULL,
  price DECIMAL(10,2) NOT NULL,
  duration_minutes SMALLINT NOT NULL DEFAULT 60,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (speciality_id) REFERENCES specialities(id)
) ENGINE=InnoDB;

CREATE TABLE bookings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  client_id INT UNSIGNED NOT NULL,
  saloonist_id INT UNSIGNED NOT NULL,
  appointment_date DATE NOT NULL,
  appointment_time TIME NOT NULL,
  total_amount DECIMAL(10,2) NOT NULL,
  deposit_amount DECIMAL(10,2) NOT NULL,
  status ENUM('awaiting_payment','pending','confirmed','declined','cancelled','completed') NOT NULL DEFAULT 'awaiting_payment',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  -- prevents double-booking: only pending/confirmed rows hold the slot
  slot_lock TINYINT GENERATED ALWAYS AS (IF(status IN ('pending','confirmed'),1,NULL)) STORED,
  UNIQUE KEY uq_slot (saloonist_id, appointment_date, appointment_time, slot_lock),
  INDEX idx_client (client_id),
  INDEX idx_saloonist (saloonist_id, status),
  FOREIGN KEY (client_id) REFERENCES users(id),
  FOREIGN KEY (saloonist_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE booking_services (
  booking_id INT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (booking_id, service_id),
  FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  FOREIGN KEY (service_id) REFERENCES services(id)
) ENGINE=InnoDB;

CREATE TABLE payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  provider ENUM('paystack','mpesa') NOT NULL,
  reference VARCHAR(40) NOT NULL UNIQUE,
  checkout_request_id VARCHAR(100) NULL,
  amount DECIMAL(10,2) NOT NULL,
  phone VARCHAR(15) NULL,
  status ENUM('initiated','success','failed') NOT NULL DEFAULT 'initiated',
  receipt VARCHAR(60) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_checkout (checkout_request_id),
  FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE email_otps (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  code_hash VARCHAR(255) NOT NULL,
  expires_at DATETIME NOT NULL,
  attempts TINYINT NOT NULL DEFAULT 0,
  used_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_user (user_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO specialities (name) VALUES ('Hair Styling'),('Nails'),('Makeup'),('Skin Care'),('Braiding');

INSERT INTO services (speciality_id,name,description,price,duration_minutes) VALUES
(1,'Wash & Blow-dry','Deep cleanse and smooth finish',800,60),
(1,'Silk Press','Sleek, shiny straightening',2500,120),
(1,'Hair Colouring','Full colour with conditioning',3500,150),
(2,'Classic Manicure','Shape, cuticle care and polish',700,45),
(2,'Gel Pedicure','Long-lasting gel polish',1500,60),
(2,'Acrylic Set','Full set with design',2500,90),
(3,'Day Makeup','Natural everyday look',2000,60),
(3,'Bridal Makeup','Full bridal glam with trial notes',8000,120),
(4,'Deep Cleansing Facial','Cleanse, exfoliate and mask',2500,60),
(4,'Hydrating Facial','Moisture boost for dull skin',3000,75),
(5,'Box Braids','Medium box braids',3500,240),
(5,'Cornrows','Neat cornrows, simple styles',1500,90);