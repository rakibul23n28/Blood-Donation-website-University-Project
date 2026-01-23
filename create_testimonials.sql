-- Create Testimonials Table
CREATE TABLE IF NOT EXISTS testimonials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    name VARCHAR(100) NOT NULL,
    role_label VARCHAR(50) NOT NULL,
    story TEXT NOT NULL,
    rating TINYINT DEFAULT 5,
    is_featured BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Insert Sample Testimonials
INSERT INTO testimonials (name, role_label, story, rating, is_featured, created_at) VALUES
('Sarah M.', 'Donor since 2022', 'Donating blood through Orion made me feel like a real hero. Knowing I saved lives gives me purpose.', 5, TRUE, NOW() - INTERVAL 30 DAY),
('John D.', 'Recipient', 'I found a donor in under 15 minutes during an emergency. Orion saved my father\'s life. Forever grateful.', 5, TRUE, NOW() - INTERVAL 15 DAY),
('Dr. Emily R.', 'Hospital Partner', 'Orion has revolutionized how we connect with donors. It\'s fast, reliable, and saves countless lives daily.', 5, TRUE, NOW() - INTERVAL 5 DAY);
