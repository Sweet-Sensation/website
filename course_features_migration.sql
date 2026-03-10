-- Course Features: stores "What's Included" items per course
CREATE TABLE IF NOT EXISTS course_features (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    icon VARCHAR(60) NOT NULL DEFAULT 'check_circle',
    label VARCHAR(255) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

-- Default features for existing courses (run once):
-- INSERT INTO course_features (course_id, icon, label, sort_order)
-- SELECT id, 'videocam', '12 HD Video Lessons', 1 FROM courses
-- UNION ALL SELECT id, 'menu_book', 'Downloadable Recipe PDF', 2 FROM courses
-- UNION ALL SELECT id, 'verified', 'Completion Certificate', 3 FROM courses
-- UNION ALL SELECT id, 'all_inclusive', 'Lifetime Access', 4 FROM courses;
