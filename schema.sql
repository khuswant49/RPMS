-- ============================================================
-- Research Paper Management System (RPMS)
-- schema.sql  — Import with: mysql -u root -p rpms < schema.sql
--
-- Authentication flows:
--   • Admin / Author / Reviewer → users table (username + password)
--   • Editor                    → editor + editor_accounts tables (email + password)
-- ============================================================

CREATE DATABASE IF NOT EXISTS rpms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rpms;

SET FOREIGN_KEY_CHECKS = 0;

-- 1. users  (handles admin, author, reviewer — NOT editors)
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    user_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username  VARCHAR(60)  NOT NULL UNIQUE,
    password  VARCHAR(255) NOT NULL,
    role      ENUM('admin','author','reviewer') NOT NULL DEFAULT 'author',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. publisher
DROP TABLE IF EXISTS publisher;
CREATE TABLE publisher (
    Publisher_ID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    Name         VARCHAR(150) NOT NULL,
    Address      TEXT,
    Website      VARCHAR(255)
) ENGINE=InnoDB;

-- 3. journal
DROP TABLE IF EXISTS journal;
CREATE TABLE journal (
    Journal_ID    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    Name          VARCHAR(200) NOT NULL,
    ISSN          VARCHAR(20),
    Impact_Factor DECIMAL(5,3),
    Publisher_ID  INT UNSIGNED NOT NULL,
    FOREIGN KEY (Publisher_ID) REFERENCES publisher(Publisher_ID) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. editor  (editors authenticate via email, not the users table)
DROP TABLE IF EXISTS editor;
CREATE TABLE editor (
    Editor_ID  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    Name       VARCHAR(150) NOT NULL,
    Email      VARCHAR(150) NOT NULL UNIQUE,
    Journal_ID INT UNSIGNED NOT NULL,
    FOREIGN KEY (Journal_ID) REFERENCES journal(Journal_ID) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4.5. editor_accounts  (password store for editor sign-in / self-registration)
DROP TABLE IF EXISTS editor_accounts;
CREATE TABLE editor_accounts (
    editor_id  INT UNSIGNED PRIMARY KEY,
    password   VARCHAR(255) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (editor_id) REFERENCES editor(Editor_ID) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. author
DROP TABLE IF EXISTS author;
CREATE TABLE author (
    Author_ID   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    Name        VARCHAR(150) NOT NULL,
    Affiliation VARCHAR(200),
    user_id     INT UNSIGNED NOT NULL UNIQUE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. author_email (multivalued attribute)
DROP TABLE IF EXISTS author_email;
CREATE TABLE author_email (
    Author_ID INT UNSIGNED NOT NULL,
    Email     VARCHAR(150) NOT NULL,
    PRIMARY KEY (Author_ID, Email),
    FOREIGN KEY (Author_ID) REFERENCES author(Author_ID) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. reviewer
DROP TABLE IF EXISTS reviewer;
CREATE TABLE reviewer (
    Reviewer_ID    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    Name           VARCHAR(150) NOT NULL,
    Email          VARCHAR(150) NOT NULL,
    Expertise_Area VARCHAR(200),
    user_id        INT UNSIGNED NOT NULL UNIQUE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. research_paper
DROP TABLE IF EXISTS research_paper;
CREATE TABLE research_paper (
    Paper_ID        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    Title           VARCHAR(300) NOT NULL,
    Abstract        TEXT,
    Submission_Date DATE NOT NULL,
    Status          ENUM('submitted','under_review','accepted','rejected') NOT NULL DEFAULT 'submitted',
    Journal_ID      INT UNSIGNED,
    Editor_ID       INT UNSIGNED,
    file_path       VARCHAR(255) DEFAULT NULL,
    FOREIGN KEY (Journal_ID) REFERENCES journal(Journal_ID) ON DELETE SET NULL,
    FOREIGN KEY (Editor_ID)  REFERENCES editor(Editor_ID)   ON DELETE SET NULL
) ENGINE=InnoDB;

-- 9. writes (bridge: author ↔ research_paper)
DROP TABLE IF EXISTS writes;
CREATE TABLE writes (
    Author_ID  INT UNSIGNED NOT NULL,
    Paper_ID   INT UNSIGNED NOT NULL,
    Write_Date DATE NOT NULL,
    PRIMARY KEY (Author_ID, Paper_ID),
    FOREIGN KEY (Author_ID) REFERENCES author(Author_ID)         ON DELETE CASCADE,
    FOREIGN KEY (Paper_ID)  REFERENCES research_paper(Paper_ID)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- 10. publishes (bridge: publisher ↔ research_paper)
DROP TABLE IF EXISTS publishes;
CREATE TABLE publishes (
    Publisher_ID     INT UNSIGNED NOT NULL,
    Paper_ID         INT UNSIGNED NOT NULL,
    Publication_Date DATE NOT NULL,
    PRIMARY KEY (Publisher_ID, Paper_ID),
    FOREIGN KEY (Publisher_ID) REFERENCES publisher(Publisher_ID) ON DELETE CASCADE,
    FOREIGN KEY (Paper_ID)     REFERENCES research_paper(Paper_ID) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 11. review
DROP TABLE IF EXISTS review;
CREATE TABLE review (
    Review_ID   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    Reviewer_ID INT UNSIGNED NOT NULL,
    Paper_ID    INT UNSIGNED NOT NULL,
    Rating      TINYINT UNSIGNED NOT NULL CHECK (Rating BETWEEN 1 AND 10),
    Comments    TEXT,
    Decision    ENUM('accept','reject','revise') NOT NULL,
    FOREIGN KEY (Reviewer_ID) REFERENCES reviewer(Reviewer_ID) ON DELETE CASCADE,
    FOREIGN KEY (Paper_ID)    REFERENCES research_paper(Paper_ID) ON DELETE CASCADE
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- SEED DATA
-- Passwords: admin123 | author123 | reviewer123
-- ============================================================

-- users  (passwords generated with password_hash(), bcrypt cost 10)
-- admin   → admin123
-- authors → author123
-- reviewers → reviewer123
INSERT INTO users (username, password, role) VALUES
('admin',      '$2y$10$z6yWlphWmOIX8jAbyyHWKefFnBPX/yUocY5mJ4uQdQtRxzuwoxAgK', 'admin'),
('aditi_auth', '$2y$10$DNCps9nxCf37NVEUZPam9eZpIXYQJoBk3qZXjz8AxJXDQNIXkoWXO', 'author'),
('rahul_auth', '$2y$10$DNCps9nxCf37NVEUZPam9eZpIXYQJoBk3qZXjz8AxJXDQNIXkoWXO', 'author'),
('kavita_rev', '$2y$10$MaLjcBJGAEJce06XG1bF1Ok914am6/VWxsVy0K7goo8jk2HaYekHC', 'reviewer'),
('suresh_rev', '$2y$10$MaLjcBJGAEJce06XG1bF1Ok914am6/VWxsVy0K7goo8jk2HaYekHC', 'reviewer'),
('vikram_auth','$2y$10$DNCps9nxCf37NVEUZPam9eZpIXYQJoBk3qZXjz8AxJXDQNIXkoWXO', 'author'),
('neha_auth',  '$2y$10$DNCps9nxCf37NVEUZPam9eZpIXYQJoBk3qZXjz8AxJXDQNIXkoWXO', 'author'),
('rohit_auth', '$2y$10$DNCps9nxCf37NVEUZPam9eZpIXYQJoBk3qZXjz8AxJXDQNIXkoWXO', 'author'),
('arjun_rev',  '$2y$10$MaLjcBJGAEJce06XG1bF1Ok914am6/VWxsVy0K7goo8jk2HaYekHC', 'reviewer'),
('priya_rev',  '$2y$10$MaLjcBJGAEJce06XG1bF1Ok914am6/VWxsVy0K7goo8jk2HaYekHC', 'reviewer'),
('kiran_rev',  '$2y$10$MaLjcBJGAEJce06XG1bF1Ok914am6/VWxsVy0K7goo8jk2HaYekHC', 'reviewer');

-- publisher
INSERT INTO publisher (Name, Address, Website) VALUES
('Springer India',             '7th Floor, Vijaya Building, Barakhamba Road, New Delhi', 'https://www.springer.com/in'),
('Current Science Association', 'C.V. Raman Avenue, Sadashivanagar, Bangalore', 'https://www.currentscience.ac.in'),
('Indian Academy of Sciences',  'C.V. Raman Avenue, Sadashivanagar, Bangalore', 'https://www.ias.ac.in'),
('NIScPR (CSIR)',               'Dr. K S Krishnan Marg, Pusa Campus, New Delhi', 'https://niscpr.res.in'),
('Indian National Science Academy', 'Bahadur Shah Zafar Marg, New Delhi', 'https://www.insaindia.res.in'),
('Tata Institute of Fundamental Research', 'Homi Bhabha Road, Navy Nagar, Mumbai', 'https://www.tifr.res.in'),
('SAGE Publications India', 'B 1/I-1 Mohan Cooperative Industrial Area, New Delhi', 'https://us.sagepub.com/en-us/nam/india'),
('Cambridge University Press India', 'Splendor Forum, Jasola District Centre, New Delhi', 'https://www.cambridge.org/in');

-- journal
INSERT INTO journal (Name, ISSN, Impact_Factor, Publisher_ID) VALUES
('Sadhana - Academy Proceedings in Engineering Sciences', '0256-2499', 1.214, 4),
('Current Science',                                       '0011-3891', 1.169, 2),
('Journal of Chemical Sciences',                          '0974-3626', 1.573, 3),
('Pramana - Journal of Physics',                          '0304-4289', 2.219, 1),
('Indian Journal of Pure & Applied Physics',              '0019-5596', 0.923, 4),
('Journal of Biosciences',                                '0250-5991', 1.821, 3),
('Indian Economic & Social History Review',               '0019-4646', 0.542, 7),
('Journal of Genetics',                                   '0022-1333', 1.166, 3);

-- editor
INSERT INTO editor (Name, Email, Journal_ID) VALUES
('Dr. Anil Kumar',         'anil@sadhana.ernet.in',     1),
('Prof. Ramesh Narayan',   'ramesh@currentscience.ac.in', 2),
('Dr. Meera Reddy',        'meera@ias.ac.in',  3),
('Prof. Rajesh Gopakumar', 'rajesh@pramana.org', 4),
('Dr. Vinod Sharma',       'vinod@niscpr.res.in', 5),
('Prof. Renu Swarup',      'renu@biosciences.org', 6),
('Dr. Sanjay Subrahmanyam','sanjay@ieshr.org', 7),
('Prof. Amitabh Joshi',    'amitabh@genetics.org', 8);

-- editor_accounts
INSERT INTO editor_accounts (editor_id, password) VALUES
(1, '$2y$10$B/q1SI9PVVPUUntcLROU6ekyn8qyG8./M/vJfmrDY4pWy8yuwM5eS'),
(2, '$2y$10$B/q1SI9PVVPUUntcLROU6ekyn8qyG8./M/vJfmrDY4pWy8yuwM5eS'),
(3, '$2y$10$B/q1SI9PVVPUUntcLROU6ekyn8qyG8./M/vJfmrDY4pWy8yuwM5eS'),
(4, '$2y$10$B/q1SI9PVVPUUntcLROU6ekyn8qyG8./M/vJfmrDY4pWy8yuwM5eS'),
(5, '$2y$10$B/q1SI9PVVPUUntcLROU6ekyn8qyG8./M/vJfmrDY4pWy8yuwM5eS'),
(6, '$2y$10$B/q1SI9PVVPUUntcLROU6ekyn8qyG8./M/vJfmrDY4pWy8yuwM5eS'),
(7, '$2y$10$B/q1SI9PVVPUUntcLROU6ekyn8qyG8./M/vJfmrDY4pWy8yuwM5eS'),
(8, '$2y$10$B/q1SI9PVVPUUntcLROU6ekyn8qyG8./M/vJfmrDY4pWy8yuwM5eS');

-- author (linked to users 2, 3, 6, 7, 8)
INSERT INTO author (Name, Affiliation, user_id) VALUES
('Aditi Sharma', 'IIT Bombay',              2),
('Rahul Patel',  'IISc Bangalore',          3),
('Vikram Singh', 'IIT Delhi',               6),
('Neha Gupta',   'BITS Pilani',             7),
('Rohit Verma',  'IIIT Hyderabad',          8);

-- author_email
INSERT INTO author_email (Author_ID, Email) VALUES
(1, 'aditi@iitb.ac.in'),
(1, 'aditi.sharma@gmail.com'),
(2, 'rahul@iisc.ac.in'),
(2, 'rahul.patel@research.org'),
(3, 'vikram@iitd.ac.in'),
(4, 'neha.gupta@bits-pilani.ac.in'),
(5, 'rohit.v@iiit.ac.in');

-- reviewer (linked to users 4, 5, 9, 10, 11)
INSERT INTO reviewer (Name, Email, Expertise_Area, user_id) VALUES
('Kavita Iyer',  'kavita@review.res.in', 'Deep Learning, Computer Vision',    4),
('Suresh Nair',  'suresh@review.res.in', 'NLP, Information Retrieval',         5),
('Arjun Desai',  'arjun@review.res.in',  'Quantum Physics, Materials',         9),
('Priya Menon',  'priya@review.res.in',  'Genetics, Bioinformatics',           10),
('Kiran Kumar',  'kiran@review.res.in',  'Economics, Social Sciences',         11);

-- research_paper
INSERT INTO research_paper (Title, Abstract, Submission_Date, Status, Journal_ID, Editor_ID) VALUES
('Attention Mechanisms in Transformer Architectures', 'This paper presents a comprehensive study of attention mechanisms...', '2025-01-10', 'accepted', 1, 1),
('Federated Learning for Privacy-Preserving Healthcare Analytics', 'We propose a federated learning framework...', '2025-02-15', 'under_review', 2, 2),
('Graph Neural Networks for Drug Discovery', 'A novel GNN architecture that encodes molecular structure...', '2025-03-01', 'submitted', 3, 3),
('Explainable AI: Bridging the Gap Between Models and Users', 'This paper surveys XAI techniques...', '2025-01-28', 'rejected', 4, 4),
('Reinforcement Learning in Autonomous Robot Navigation', 'We demonstrate how deep RL agents can be trained...', '2025-02-20', 'under_review', 2, 2),
('Quantum Entanglement in Superconducting Qubits', 'An exploration of entanglement properties...', '2025-03-05', 'submitted', 5, 5),
('Genomic Signatures of Adaptation in High-Altitude Populations', 'We analyze whole-genome sequences...', '2025-01-15', 'accepted', 6, 6),
('Economic Impact of Microfinance in Rural India', 'A randomized control trial assessing microfinance impact...', '2025-02-10', 'under_review', 7, 7),
('Novel Approaches to CRISPR-Cas9 Off-Target Effects', 'This study investigates off-target mutations...', '2025-03-10', 'submitted', 8, 8),
('Machine Learning for Crop Yield Prediction in Erratic Weather', 'A predictive model for crop yields...', '2025-01-05', 'accepted', 1, 1);

-- writes (author ↔ paper)
INSERT INTO writes (Author_ID, Paper_ID, Write_Date) VALUES
(1, 1, '2025-01-08'), (1, 2, '2025-02-12'), (2, 3, '2025-02-28'), (2, 4, '2025-01-25'),
(1, 5, '2025-02-18'), (3, 6, '2025-03-01'), (4, 7, '2025-01-10'), (5, 8, '2025-02-05'),
(4, 9, '2025-03-05'), (3, 10, '2025-01-02'), (5, 10, '2025-01-03');

-- publishes (publisher ↔ paper — only accepted ones)
INSERT INTO publishes (Publisher_ID, Paper_ID, Publication_Date) VALUES
(4, 1, '2025-04-01'), (3, 7, '2025-03-15'), (4, 10, '2025-02-20');

-- review
INSERT INTO review (Reviewer_ID, Paper_ID, Rating, Comments, Decision) VALUES
(1, 1, 9, 'Excellent work, very thorough analysis.', 'accept'),
(2, 2, 7, 'Good approach, minor revisions needed.', 'revise'),
(1, 3, 5, 'Interesting idea but evaluation is incomplete.', 'revise'),
(2, 4, 3, 'Lacks novelty.', 'reject'),
(1, 5, 8, 'Solid contribution.', 'revise'),
(3, 6, 6, 'Equations need clarification.', 'revise'),
(4, 7, 9, 'Groundbreaking research.', 'accept'),
(5, 8, 7, 'Methodology is sound, need better graphs.', 'revise'),
(4, 9, 8, 'Very relevant topic.', 'revise'),
(2, 10, 8, 'Great application of ML.', 'accept');
