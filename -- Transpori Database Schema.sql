CREATE DATABASE IF NOT EXISTS transpori;
USE transpori;

CREATE TABLE emergency_contacts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    phone_number VARCHAR(20) NOT NULL,
    description TEXT,
    category ENUM('emergency', 'green_line', 'transport', 'support') DEFAULT 'emergency',
    is_active BOOLEAN DEFAULT TRUE,
    added_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE members (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    first_name VARCHAR(100),
    last_name VARCHAR(100),
    phone VARCHAR(20),
    is_verified BOOLEAN DEFAULT FALSE,
    verification_token VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    is_banned BOOLEAN DEFAULT FALSE,
    ban_reason TEXT,
    banned_until TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    login_attempts INT DEFAULT 0,
    profile_image VARCHAR(255),
    preferences JSON
);

CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    type ENUM('report', 'experience', 'article') NOT NULL,
    icon_class VARCHAR(50),
    color VARCHAR(20),
    sort_order INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    requires_moderation BOOLEAN DEFAULT TRUE,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE reports (
    id INT PRIMARY KEY AUTO_INCREMENT,
    member_id INT NOT NULL,
    category_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    location VARCHAR(255),
    incident_date DATE,
    incident_time TIME,
    transport_type ENUM('bus', 'train', 'metro', 'taxi', 'light_rail', 'other') DEFAULT 'other',
    is_anonymous BOOLEAN DEFAULT FALSE,
    status ENUM('pending', 'under_review', 'resolved', 'rejected', 'archived') DEFAULT 'pending',
    severity ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    evidence_files JSON,
    moderator_notes TEXT,
    resolved_by INT,
    resolved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id),
    FOREIGN KEY (resolved_by) REFERENCES admins(id)
);

CREATE TABLE report_actions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    report_id INT NOT NULL,
    admin_id INT NOT NULL,
    action_type ENUM('status_change', 'note_added', 'assigned', 'escalated', 'archived') NOT NULL,
    old_value VARCHAR(255),
    new_value VARCHAR(255),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES admins(id)
);

CREATE TABLE experiences (
    id INT PRIMARY KEY AUTO_INCREMENT,
    member_id INT NOT NULL,
    category_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    location VARCHAR(255),
    transport_type ENUM('bus', 'train', 'metro', 'taxi', 'light_rail', 'other') DEFAULT 'other',
    experience_type ENUM('positive', 'negative', 'suggestion') DEFAULT 'positive',
    is_public BOOLEAN DEFAULT TRUE,
    requires_moderation BOOLEAN DEFAULT TRUE,
    moderation_status ENUM('pending', 'approved', 'rejected', 'flagged') DEFAULT 'pending',
    moderator_notes TEXT,
    likes_count INT DEFAULT 0,
    comments_count INT DEFAULT 0,
    flagged_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

CREATE TABLE articles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    content TEXT NOT NULL,
    excerpt TEXT,
    author_id INT NOT NULL,
    editor_id INT,
    category_id INT NOT NULL,
    featured_image VARCHAR(255),
    status ENUM('draft', 'pending_review', 'published', 'archived') DEFAULT 'draft',
    published_at TIMESTAMP NULL,
    views_count INT DEFAULT 0,
    likes_count INT DEFAULT 0,
    tags JSON,
    meta_description TEXT,
    seo_title VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (author_id) REFERENCES members(id),
    FOREIGN KEY (editor_id) REFERENCES admins(id),
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

CREATE TABLE events (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    event_date DATE NOT NULL,
    event_time TIME,
    location VARCHAR(255),
    organizer VARCHAR(255),
    contact_info VARCHAR(255),
    is_featured BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    max_participants INT,
    registered_participants INT DEFAULT 0,
    image_url VARCHAR(255),
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES admins(id)
);

CREATE TABLE statistics (
    id INT PRIMARY KEY AUTO_INCREMENT,
    statistic_type VARCHAR(100) NOT NULL,
    title VARCHAR(255) NOT NULL,
    value DECIMAL(10,2) NOT NULL,
    unit VARCHAR(50),
    period ENUM('daily', 'weekly', 'monthly', 'yearly') DEFAULT 'monthly',
    reference_date DATE NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE comments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    member_id INT NOT NULL,
    content TEXT NOT NULL,
    parent_type ENUM('experience', 'article') NOT NULL,
    parent_id INT NOT NULL,
    is_approved BOOLEAN DEFAULT TRUE,
    is_flagged BOOLEAN DEFAULT FALSE,
    flag_reason TEXT,
    moderator_notes TEXT,
    likes_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE
);

CREATE TABLE likes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    member_id INT NOT NULL,
    target_type ENUM('experience', 'article', 'comment') NOT NULL,
    target_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_like (member_id, target_type, target_id),
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE
);

CREATE TABLE admins (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    role ENUM('super_admin', 'admin', 'moderator', 'editor') DEFAULT 'admin',
    department VARCHAR(100),
    phone VARCHAR(20),
    profile_image VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL,
    last_login_ip VARCHAR(45),
    login_attempts INT DEFAULT 0,
    two_factor_enabled BOOLEAN DEFAULT FALSE,
    permissions JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE admin_permissions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    admin_id INT NOT NULL,
    permission_key VARCHAR(100) NOT NULL,
    permission_value BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_admin_permission (admin_id, permission_key),
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
);

CREATE TABLE admin_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    admin_id INT NOT NULL,
    action_type VARCHAR(100) NOT NULL,
    target_type VARCHAR(100),
    target_id INT,
    description TEXT NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id)
);

CREATE TABLE newsletter_subscriptions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(255) UNIQUE NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    unsubscribed_at TIMESTAMP NULL
);

CREATE TABLE system_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('string', 'integer', 'boolean', 'json', 'array') DEFAULT 'string',
    category VARCHAR(50),
    description TEXT,
    is_public BOOLEAN DEFAULT FALSE,
    updated_by INT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (updated_by) REFERENCES admins(id)
);

CREATE TABLE flagged_content (
    id INT PRIMARY KEY AUTO_INCREMENT,
    content_type ENUM('experience', 'comment', 'report', 'article') NOT NULL,
    content_id INT NOT NULL,
    member_id INT NOT NULL,
    reason ENUM('spam', 'inappropriate', 'harassment', 'fake', 'other') NOT NULL,
    description TEXT,
    status ENUM('pending', 'reviewed', 'action_taken', 'dismissed') DEFAULT 'pending',
    reviewed_by INT,
    reviewed_at TIMESTAMP NULL,
    action_taken TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(id),
    FOREIGN KEY (reviewed_by) REFERENCES admins(id)
);

CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    user_type ENUM('member', 'admin') NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'warning', 'success', 'danger') DEFAULT 'info',
    is_read BOOLEAN DEFAULT FALSE,
    action_url VARCHAR(255),
    related_type VARCHAR(50),
    related_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO emergency_contacts (name, phone_number, description, category) VALUES
('Police Secours', '197', 'Police d''urgence', 'emergency'),
('Garde Nationale', '198', 'Garde nationale pour la sécurité', 'emergency'),
('Protection Civile', '198', 'Pompiers et secours d''urgence', 'emergency'),
('Ligne Verte Anti-Corruption', '1899', 'Signalement de corruption', 'green_line'),
('Sécurité des Transports', '1899', 'Problèmes de sécurité dans les transports', 'green_line'),
('SNCFT Info', '30 100', 'Informations ferroviaires', 'transport'),
('TGM Information', '71 447 000', 'Informations ligne TGM', 'transport'),
('Métro Léger', '71 234 000', 'Informations métro léger de Tunis', 'transport');

INSERT INTO categories (name, description, type, icon_class, color) VALUES
('Harcèlement', 'Harcèlement dans les transports', 'report', 'fas fa-user-shield', '#ef4444'),
('Vol', 'Vol et agression', 'report', 'fas fa-shield-alt', '#dc2626'),
('Propreté', 'Manque de propreté', 'report', 'fas fa-broom', '#10b981'),
('Comportement', 'Mauvais comportement', 'report', 'fas fa-exclamation-triangle', '#f59e0b'),
('Sécurité', 'Problème de sécurité', 'report', 'fas fa-hard-hat', '#3b82f6'),
('Infrastructure', 'Problème d''infrastructure', 'report', 'fas fa-road', '#8b5cf6'),
('Expérience Positive', 'Expériences positives partagées', 'experience', 'fas fa-smile', '#10b981'),
('Suggestion', 'Suggestions d''amélioration', 'experience', 'fas fa-lightbulb', '#3b82f6'),
('Alerte', 'Alertes importantes', 'experience', 'fas fa-bell', '#f59e0b'),
('Sécurité', 'Articles sur la sécurité', 'article', 'fas fa-shield-alt', '#3b82f6'),
('Événements', 'Actualités et événements', 'article', 'fas fa-calendar-alt', '#8b5cf6'),
('Conseils', 'Conseils pratiques', 'article', 'fas fa-tips', '#10b981'),
('Législation', 'Réglementation des transports', 'article', 'fas fa-gavel', '#6b7280');

INSERT INTO admins (username, password_hash, email, full_name, role, department) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@transpori.tn', 'Administrateur Principal', 'super_admin', 'IT'),
('moderator1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mod@transpori.tn', 'Modérateur Content', 'moderator', 'Modération'),
('editor1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'editor@transpori.tn', 'Éditeur Content', 'editor', 'Rédaction');

INSERT INTO system_settings (setting_key, setting_value, setting_type, category, description) VALUES
('site_name', 'Transpori', 'string', 'general', 'Nom du site'),
('site_description', 'Système de signalement pour transports en Tunisie', 'string', 'general', 'Description du site'),
('contact_email', 'contact@transpori.tn', 'string', 'contact', 'Email de contact'),
('reports_per_page', '20', 'integer', 'reports', 'Nombre de signalements par page'),
('enable_registration', 'true', 'boolean', 'users', 'Activer les inscriptions'),
('maintenance_mode', 'false', 'boolean', 'system', 'Mode maintenance'),
('default_timezone', 'Africa/Tunis', 'string', 'system', 'Fuseau horaire par défaut');

CREATE INDEX idx_reports_status ON reports(status);
CREATE INDEX idx_reports_member_id ON reports(member_id);
CREATE INDEX idx_reports_created_at ON reports(created_at);
CREATE INDEX idx_reports_category_id ON reports(category_id);
CREATE INDEX idx_reports_severity ON reports(severity);
CREATE INDEX idx_experiences_member_id ON experiences(member_id);
CREATE INDEX idx_experiences_moderation_status ON experiences(moderation_status);
CREATE INDEX idx_experiences_created_at ON experiences(created_at);
CREATE INDEX idx_articles_status ON articles(status);
CREATE INDEX idx_articles_published ON articles(published_at);
CREATE INDEX idx_members_email ON members(email);
CREATE INDEX idx_members_is_active ON members(is_active);
CREATE INDEX idx_comments_parent ON comments(parent_type, parent_id);
CREATE INDEX idx_comments_is_approved ON comments(is_approved);
CREATE INDEX idx_admins_role ON admins(role);
CREATE INDEX idx_admin_logs_admin_id ON admin_logs(admin_id);
CREATE INDEX idx_admin_logs_created_at ON admin_logs(created_at);
CREATE INDEX idx_flagged_content_status ON flagged_content(status);
CREATE INDEX idx_flagged_content_content ON flagged_content(content_type, content_id);

CREATE VIEW admin_dashboard_stats AS
SELECT 
    (SELECT COUNT(*) FROM reports WHERE status = 'pending') as pending_reports,
    (SELECT COUNT(*) FROM reports WHERE status = 'under_review') as under_review_reports,
    (SELECT COUNT(*) FROM experiences WHERE moderation_status = 'pending') as pending_experiences,
    (SELECT COUNT(*) FROM comments WHERE is_approved = FALSE) as pending_comments,
    (SELECT COUNT(*) FROM flagged_content WHERE status = 'pending') as pending_flags,
    (SELECT COUNT(*) FROM members WHERE DATE(created_at) = CURDATE()) as new_users_today,
    (SELECT COUNT(*) FROM reports WHERE DATE(created_at) = CURDATE()) as new_reports_today;

CREATE VIEW report_moderation_queue AS
SELECT 
    r.id,
    r.title,
    r.description,
    r.status,
    r.severity,
    r.created_at,
    c.name as category_name,
    CONCAT(m.first_name, ' ', m.last_name) as reporter_name,
    m.email as reporter_email
FROM reports r
JOIN categories c ON r.category_id = c.id
JOIN members m ON r.member_id = m.id
WHERE r.status IN ('pending', 'under_review')
ORDER BY 
    CASE r.severity 
        WHEN 'critical' THEN 1
        WHEN 'high' THEN 2
        WHEN 'medium' THEN 3
        WHEN 'low' THEN 4
    END,
    r.created_at ASC;