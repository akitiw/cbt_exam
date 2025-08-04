-- CBT Exam System Database Schema (Corrected for import)
-- Database: cbt_exam
CREATE DATABASE IF NOT EXISTS cbt_exam;
USE cbt_exam;


CREATE TABLE admins (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(64) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(128),
    email VARCHAR(128),
    is_active TINYINT(1) DEFAULT 1
);
-- Database: cbt_exam

CREATE DATABASE IF NOT EXISTS cbt_exam;
USE cbt_exam;

-- Exams Table: Custom/manual exam IDs (VARCHAR)
CREATE TABLE exams (
    id VARCHAR(32) NOT NULL PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    instructions TEXT,
    duration_minutes INT NOT NULL,
    pass_mark INT,
    negative_marking TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1
);

-- Students Table
CREATE TABLE students (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(32) NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    course VARCHAR(128) NOT NULL,
    level VARCHAR(32) NOT NULL
);

-- Student Exam Assignments (supports multiple exams per student)
CREATE TABLE student_exam_assignments (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    exam_id VARCHAR(32) NOT NULL,
    UNIQUE KEY (student_id, exam_id),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
);

-- Questions Table
CREATE TABLE questions (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    exam_id VARCHAR(32) NOT NULL,
    question_text TEXT NOT NULL,
    option_a VARCHAR(255),
    option_b VARCHAR(255),
    option_c VARCHAR(255),
    option_d VARCHAR(255),
    correct_option VARCHAR(32) NOT NULL,
    question_type VARCHAR(32) NOT NULL,
    marks INT DEFAULT 1,
    question_order INT,
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
);

-- Student Exam Attempts Table
CREATE TABLE student_exam_attempts (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    exam_id VARCHAR(32) NOT NULL,
    started_at DATETIME,
    submitted_at DATETIME,
    is_submitted TINYINT(1) DEFAULT 0,
    score INT,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
);

-- Results Table
CREATE TABLE results (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    exam_id VARCHAR(32) NOT NULL,
    raw_score INT,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
);
