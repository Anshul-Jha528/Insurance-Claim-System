create database if not EXISTS insurance_system;
USE Insurance_system ;

DROP TABLE IF EXISTS claims;
DROP TABLE IF EXISTS policies;
DROP TABLE IF EXISTS agents;
DROP TABLE IF EXISTS policyholders;

-- Policyholders
CREATE TABLE policyholders (
  policyholder_id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(150) NOT NULL,
  dob DATE NOT NULL,
  contact VARCHAR(100) NOT NULL
);

-- Policies 
CREATE TABLE policies (
  policy_id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  policyholder_id INT UNSIGNED NOT NULL,
  policy_type VARCHAR(100) NOT NULL,
  premium DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_policies_policyholder
    FOREIGN KEY (policyholder_id) REFERENCES policyholders(policyholder_id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ;

-- Claims 
CREATE TABLE claims (
  claim_id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  policy_id INT UNSIGNED NOT NULL,
  claim_date DATE NOT NULL,
  claim_amount DECIMAL(12,2) NOT NULL,
  status VARCHAR(50) NOT NULL,
  CONSTRAINT fk_claims_policy
    FOREIGN KEY (policy_id) REFERENCES policies(policy_id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ;

-- Agents 
CREATE TABLE agents (
  agent_id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  agent_name VARCHAR(150) NOT NULL,
  phone VARCHAR(30) NOT NULL
) ;

-- Policyholders (10)
INSERT INTO policyholders (name, dob, contact) VALUES
('Aarav Sharma','1988-03-12','aarav.sharma@example.com'),
('Priya Verma','1990-07-25','+91-98100-11111'),
('Rohan Gupta','1979-11-03','rohan.g@example.com'),
('Neha Kapoor','1985-02-17','neha.kapoor@example.com'),
('Vikram Singh','1992-09-09','+91-98100-22222'),
('Ananya Iyer','1995-12-21','ananya.iyer@example.com'),
('Karan Mehta','1983-05-05','karan.m@example.com'),
('Sneha Nair','1989-08-18','+91-98100-33333'),
('Rahul Jain','1978-01-30','rahul.jain@example.com'),
('Ishita Bose','1993-04-14','ishita.bose@example.com');

-- Policies (10) referencing policyholders id 1..10
INSERT INTO policies (policyholder_id, policy_type, premium) VALUES
(1,'Health',15000.00),
(2,'Auto',12000.00),
(3,'Life',22000.00),
(4,'Home',18000.00),
(5,'Health',15500.00),
(6,'Auto',11000.00),
(7,'Life',25000.00),
(8,'Home',17500.00),
(9,'Travel',8000.00),
(10,'Health',16000.00);

-- Claims (10) referencing policy ids 1..10
INSERT INTO claims (policy_id, claim_date, claim_amount, status) VALUES
(1,'2025-01-15',5000.00,'Approved'),
(2,'2025-02-10',12000.00,'Pending'),
(3,'2025-03-05',22000.00,'Rejected'),
(4,'2025-03-21',9000.00,'Approved'),
(5,'2025-04-02',4500.00,'Pending'),
(6,'2025-04-18',6000.00,'Approved'),
(7,'2025-05-01',15000.00,'Pending'),
(8,'2025-05-19',7000.00,'Approved'),
(9,'2025-06-07',3000.00,'Rejected'),
(10,'2025-06-25',5200.00,'Approved');

-- Agents (10)
INSERT INTO agents (agent_name, phone) VALUES
('Ritika Malhotra','+91-98001-00001'),
('Suresh Rao','+91-98001-00002'),
('Meera Kulkarni','+91-98001-00003'),
('Aditya Patel','+91-98001-00004'),
('Pooja Desai','+91-98001-00005'),
('Nikhil Saxena','+91-98001-00006'),
('Shreya Menon','+91-98001-00007'),
('Arjun Reddy','+91-98001-00008'),
('Komal Yadav','+91-98001-00009'),
('Dev Mishra','+91-98001-00010');
