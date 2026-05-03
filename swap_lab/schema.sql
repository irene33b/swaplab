``-- ============================================================
-- Swap Lab – Anonymous Skill Exchange Platform
-- Database Schema + Sample Data
-- ============================================================

CREATE DATABASE IF NOT EXISTS swap_lab;
USE swap_lab;

-- ── 1. USER ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS USER (
    User_ID         INT AUTO_INCREMENT PRIMARY KEY,
    Anon_Name       VARCHAR(50)  NOT NULL UNIQUE,
    Email           VARCHAR(100) NOT NULL UNIQUE,
    Password_Hash   VARCHAR(255) NOT NULL,
    Department      VARCHAR(100),
    Skill_Level     ENUM('Beginner','Intermediate','Advanced') DEFAULT 'Beginner',
    Reputation_Points INT DEFAULT 0,
    Created_At      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ── 2. SKILL ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS SKILL (
    Skill_ID    INT AUTO_INCREMENT PRIMARY KEY,
    Skill_Name  VARCHAR(100) NOT NULL,
    Category    VARCHAR(100)
);

-- ── 3. USER_SKILL ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS USER_SKILL (
    US_ID           INT AUTO_INCREMENT PRIMARY KEY,
    User_ID         INT NOT NULL,
    Skill_ID        INT NOT NULL,
    Type            ENUM('Can Teach','Wants to Learn') NOT NULL,
    Experience_Years DECIMAL(4,1) DEFAULT 0,
    FOREIGN KEY (User_ID)  REFERENCES USER(User_ID)  ON DELETE CASCADE,
    FOREIGN KEY (Skill_ID) REFERENCES SKILL(Skill_ID) ON DELETE CASCADE
);

-- ── 4. SWAP_REQUEST ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS SWAP_REQUEST (
    Request_ID              INT AUTO_INCREMENT PRIMARY KEY,
    Sender_User_ID          INT NOT NULL,
    Receiver_User_ID        INT NOT NULL,
    Requested_Skill_ID      INT NOT NULL,
    Offered_Skill_ID        INT NOT NULL,
    Requested_Total_Sessions INT DEFAULT 1,
    Offered_Total_Sessions   INT DEFAULT 1,
    Status                  ENUM('Pending','Accepted','Ongoing','Completed','Rejected') DEFAULT 'Pending',
    Timestamp               TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (Sender_User_ID)     REFERENCES USER(User_ID)  ON DELETE CASCADE,
    FOREIGN KEY (Receiver_User_ID)   REFERENCES USER(User_ID)  ON DELETE CASCADE,
    FOREIGN KEY (Requested_Skill_ID) REFERENCES SKILL(Skill_ID),
    FOREIGN KEY (Offered_Skill_ID)   REFERENCES SKILL(Skill_ID)
);

-- ── 5. SWAP_SESSION ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS SWAP_SESSION (
    Session_ID      INT AUTO_INCREMENT PRIMARY KEY,
    Request_ID      INT NOT NULL,
    Session_Number  INT NOT NULL,
    Date            DATE,
    Duration        INT COMMENT 'minutes',
    Session_Status  ENUM('Scheduled','Completed','Cancelled') DEFAULT 'Scheduled',
    Feedback        TEXT,
    Rating          TINYINT CHECK (Rating BETWEEN 1 AND 5),
    FOREIGN KEY (Request_ID) REFERENCES SWAP_REQUEST(Request_ID) ON DELETE CASCADE
);

-- ── SAMPLE DATA ───────────────────────────────────────────────
-- Passwords are bcrypt of "password123"
INSERT INTO USER (Anon_Name, Email, Password_Hash, Department, Skill_Level, Reputation_Points) VALUES
('Anon_Cipher',  'alice@example.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Computer Science', 'Advanced',     120),
('Anon_Vertex',  'bob@example.com',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Design',           'Intermediate',  85),
('Anon_Quasar',  'carol@example.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mathematics',      'Advanced',      200),
('Anon_Nebula',  'dan@example.com',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Marketing',        'Beginner',       30);

INSERT INTO SKILL (Skill_Name, Category) VALUES
('Python Programming', 'Technology'),
('UI/UX Design',       'Design'),
('Data Analysis',      'Analytics'),
('Machine Learning',   'Technology'),
('Graphic Design',     'Design'),
('Excel & Sheets',     'Analytics'),
('Public Speaking',    'Communication'),
('Web Development',    'Technology');

INSERT INTO USER_SKILL (User_ID, Skill_ID, Type, Experience_Years) VALUES
(1, 1, 'Can Teach',      4.0),
(1, 4, 'Can Teach',      2.5),
(1, 2, 'Wants to Learn', 0.0),
(2, 2, 'Can Teach',      3.0),
(2, 5, 'Can Teach',      5.0),
(2, 1, 'Wants to Learn', 0.0),
(3, 3, 'Can Teach',      6.0),
(3, 6, 'Can Teach',      4.0),
(3, 4, 'Wants to Learn', 0.0),
(4, 7, 'Can Teach',      2.0),
(4, 3, 'Wants to Learn', 0.0);

INSERT INTO SWAP_REQUEST (Sender_User_ID, Receiver_User_ID, Requested_Skill_ID, Offered_Skill_ID, Requested_Total_Sessions, Offered_Total_Sessions, Status) VALUES
(1, 2, 2, 1, 3, 3, 'Accepted'),
(2, 3, 3, 5, 2, 2, 'Pending'),
(3, 1, 1, 3, 4, 4, 'Ongoing');

INSERT INTO SWAP_SESSION (Request_ID, Session_Number, Date, Duration, Session_Status, Feedback, Rating) VALUES
(1, 1, '2025-04-10', 60, 'Completed', 'Great intro to Python!', 5),
(1, 2, '2025-04-17', 60, 'Completed', 'Covered OOP well.',      4),
(1, 3, '2025-04-24', 60, 'Scheduled', NULL,                     NULL),
(3, 1, '2025-05-01', 90, 'Completed', 'Excellent data session.', 5);
