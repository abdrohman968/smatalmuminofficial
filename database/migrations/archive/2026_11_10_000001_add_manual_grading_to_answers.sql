-- Add manual grading columns to answers table
ALTER TABLE answers ADD COLUMN graded_by BIGINT UNSIGNED NULL, ADD COLUMN graded_at DATETIME NULL, ADD COLUMN feedback TEXT NULL, ADD CONSTRAINT fk_answers_grader FOREIGN KEY (graded_by) REFERENCES users(id) ON DELETE SET NULL;
