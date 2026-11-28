-- Add last_heartbeat_at to exam_sessions table
ALTER TABLE exam_sessions ADD COLUMN last_heartbeat_at DATETIME NULL;
ALTER TABLE exam_sessions ADD COLUMN proctor_notes TEXT NULL;
