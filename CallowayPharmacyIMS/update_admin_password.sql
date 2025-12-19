USE calloway_pharmacy;

-- Reset admin password to 'admin123' (bcrypt hash generated earlier)
UPDATE users
SET password_hash = '$2y$10$U736mzlyw.Z/k8LHOEQoqu6pAPU8mr7WaTkUHdtMDKWyF4Vgp8RYG'
WHERE username = 'admin';

SELECT user_id, username, is_active, password_hash FROM users WHERE username = 'admin';
