
-- Migration steps for custom exam IDs (VARCHAR) with foreign key constraints:

-- 1. Drop all foreign key constraints referencing exams.id
ALTER TABLE results DROP FOREIGN KEY fk_exam;
ALTER TABLE student_exam_attempts DROP FOREIGN KEY student_exam_attempts_ibfk_2;
-- (Add more DROP FOREIGN KEY statements for any other referencing tables)

-- 2. Change referencing columns to VARCHAR(32)
ALTER TABLE results MODIFY COLUMN exam_id VARCHAR(32) NOT NULL;
ALTER TABLE student_exam_attempts MODIFY COLUMN exam_id VARCHAR(32) NOT NULL;
-- (Add more MODIFY COLUMN statements for any other referencing tables)

-- 3. Change exams.id to VARCHAR(32)
ALTER TABLE exams MODIFY COLUMN id VARCHAR(32) NOT NULL;

-- 4. Re-add all foreign key constraints
ALTER TABLE results ADD CONSTRAINT fk_exam FOREIGN KEY (exam_id) REFERENCES exams(id);
ALTER TABLE student_exam_attempts ADD CONSTRAINT fk_exam_attempt FOREIGN KEY (exam_id) REFERENCES exams(id);
-- (Add more ADD CONSTRAINT statements for any other referencing tables)

-- Admin dashboard: When creating a new exam, require the admin to enter the exam ID manually (do not auto-generate).
