-- Add is_doubtful column to answers table
ALTER TABLE answers ADD COLUMN is_doubtful TINYINT(1) NOT NULL DEFAULT 0 AFTER awarded_points;

