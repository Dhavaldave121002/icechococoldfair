-- Database Creation (Commented out for Hosting Compatibility)
-- CREATE DATABASE IF NOT EXISTS vibrant_india_db;
-- USE vibrant_india_db;

-- Registrations Table
CREATE TABLE IF NOT EXISTS registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('Visitor', 'Exhibitor') NOT NULL,
    name VARCHAR(255) NOT NULL,
    company VARCHAR(255),
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(50),
    category VARCHAR(255),
    status VARCHAR(50) DEFAULT 'Pending',
    qr_status VARCHAR(50) DEFAULT 'Pending',
    submitted_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Admin Users Table
CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Gallery Images Table
CREATE TABLE IF NOT EXISTS gallery_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    image_path VARCHAR(255) NOT NULL,
    title VARCHAR(100) DEFAULT '',
    description TEXT,
    uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Insert Mock Data (Optional)
INSERT INTO registrations (type, name, company, email, phone, category, status, qr_status) VALUES
('Visitor', 'Rahul Sharma', 'N/A', 'rahul@example.com', '9876543210', 'Visitor', 'Pending', 'Pending'),
('Exhibitor', 'Vikram Singh', 'Golden Ice Creams', 'vikram@golden.com', '9988776655', 'Ice Cream', 'Approved', 'Sent');

-- Insert Default Gallery Images
INSERT INTO gallery_images (image_path, title, description) VALUES
('https://w0.peakpx.com/wallpaper/702/688/HD-wallpaper-ice-cream-background-beautiful-best-available-for-ice-cream.jpg', 'Premium Ice Cream', 'Delicious handcrafted frozen desserts'),
('https://static.vecteezy.com/system/resources/thumbnails/071/079/527/small/vanilla-ice-cream-scoops-in-pink-bowl-topped-with-sprinkles-photo.jpg', 'Vegan Ice Cream', 'Plant-based treats for every taste'),
('https://media.istockphoto.com/id/168413702/photo/luxury-milk-and-dark-chocolate-truffles.jpg?s=612x612&w=0&k=20&c=zjUmD4DJcb2W5NqXKVhtRO_V1i3gW_Tlp1TY-Nu2YmA=', 'Artisan Chocolate', 'Luxurious handcrafted cocoa creations'),
('https://images.stockcake.com/public/3/f/b/3fb8d22e-5c3a-4ede-b19e-a010865d27ae_large/chocolate-bar-levitating-stockcake.jpg', 'Single-Origin Chocolate', 'Rich flavors from unique cocoa regions'),
('https://images.unsplash.com/photo-1544145945-f90425340c7e?ixlib=rb-4.0.3&auto=format&fit=crop&w=2070&q=80', 'Functional Beverages', 'Refreshing drinks with nutritional benefits'),
('https://t3.ftcdn.net/jpg/18/23/42/42/360_F_1823424200_NqNgSK3nseIUywoRhIYCloBKtpXsx8ba.jpg', 'Energy & Sports Drinks', 'Fuel for active lifestyles'),
('https://img.freepik.com/free-photo/appetizing-ice-cream-waffle-cone-generative-ai_169016-28996.jpg?semt=ais_hybrid&w=740&q=80', 'Ice Cream Machinery', 'Smart automation for dessert production'),
('https://i.pinimg.com/736x/9b/7a/db/9b7adb05c91eb8bb34d1bed11c4dede4.jpg', 'Chocolate Art', 'Visual beauty in every bite'),
('https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSZtdOFHP8gPL4ep3rOOIvHxbGUkft7B5lWFQ&s', 'Beverage Displays', 'Bright, refreshing fruit-based drinks');

-- Table for Event Settings
CREATE TABLE IF NOT EXISTS event_settings (
    setting_key VARCHAR(50) PRIMARY KEY,
    setting_value TEXT
);

-- Default Settings
INSERT INTO event_settings (setting_key, setting_value) VALUES 
('exhibition_name', 'Vibrant India 2026'),
('start_date', '2026-07-17'),
('end_date', '2026-07-20'),
('opening_time', '09:00'),
('closing_time', '18:00'),
('location_venue', 'Gujarat University Convention and Exhibition Centre, Ahmedabad, Gujarat');


-- Table for Event Schedule
CREATE TABLE IF NOT EXISTS event_schedule (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_date DATE,
    event_time VARCHAR(50),
    description VARCHAR(255),
    details TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Default Schedule
INSERT INTO event_schedule (event_date, event_time, description, details) VALUES 
('2026-07-17', '09:00 - 10:00', 'Registration & Welcome Coffee', 'Registration for all participants and welcome refreshments'),
('2026-07-17', '10:00 - 11:30', 'Inauguration Ceremony', 'Official inauguration by chief guests and industry leaders'),
('2026-07-17', '11:30 - 13:00', 'Exhibition Opens', 'Exhibition halls open for business networking'),
('2026-07-17', '14:00 - 15:30', 'Industry Trends Seminar', 'Latest trends in frozen dessert and beverage industry'),
('2026-07-18', '10:00 - 11:30', 'Exhibition Opens', 'Day 2 of exhibition and business networking'),
('2026-07-18', '12:00 - 13:30', 'Innovation Showcase', 'Latest product innovations and launches'),
('2026-07-19', '10:00 - 11:30', 'Exhibition Opens', 'Day 3 of exhibition and business networking'),
('2026-07-19', '14:00 - 15:30', 'B2B Matchmaking', 'Pre-scheduled business meetings between buyers and exhibitors'),
('2026-07-20', '10:00 - 16:00', 'Final Day Exhibition', 'Last chance for business deals and networking'),
('2026-07-20', '16:00 - 17:00', 'Award Ceremony', 'Recognition of best products and exhibitors');
