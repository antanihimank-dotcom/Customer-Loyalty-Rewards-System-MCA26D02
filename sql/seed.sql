-- =====================================================
-- Optional Demo Seed Data for Local Testing
-- Admin Login: owner@example.com / Admin@1234
-- =====================================================

USE loyalty;

INSERT INTO admins (full_name, email, password_hash)
VALUES (
    'Factory Owner',
    'owner@example.com',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'
)
ON DUPLICATE KEY UPDATE full_name = VALUES(full_name);

-- Note: The hash above corresponds to 'password' in Laravel's standard test fixture.
-- Alternatively, register an admin or update password_hash using PHP password_hash().

INSERT INTO batches (batch_name, points_per_code, is_active, created_by)
SELECT 'Launch Batch #1', 25, 1, admin_id FROM admins WHERE email = 'owner@example.com' LIMIT 1;

SET @batch_id = LAST_INSERT_ID();

INSERT IGNORE INTO box_codes (batch_id, code, is_active) VALUES
(@batch_id, 'BOX100000001', 1),
(@batch_id, 'BOX100000002', 1),
(@batch_id, 'BOX100000003', 1),
(@batch_id, 'BOX100000004', 1),
(@batch_id, 'BOX100000005', 1);

INSERT INTO rewards (title, description, points_cost, stock_qty, is_active) VALUES
('10% Off Next Order', 'Instant 10% discount voucher for your next factory direct order.', 25, NULL, 1),
('Branded Ceramic Mug', 'Heavyweight matte factory-edition coffee mug.', 50, 20, 1),
('Free Product Box', 'Redeem one standard boxed product free of charge.', 100, 10, 1);
