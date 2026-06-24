-- Seed data mirroring backend/database.py init_db()

INSERT INTO users (email, password, role, created_at)
VALUES
  ('admin@admin.com', 'admin123', 'admin', '2025-01-01 00:00:00'),
  ('user@user.com', 'user123', 'user', '2025-01-01 00:00:00')
ON DUPLICATE KEY UPDATE email = VALUES(email);

INSERT INTO products (name, price, category, image)
VALUES
  ('Premium T-Shirt', 29.99, 'men', 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?w=300'),
  ('Summer Dress', 49.99, 'women', 'https://images.unsplash.com/photo-1487222474749-6d22f09e2def?w=300'),
  ('Kids Hoodie', 24.99, 'kids', 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=300')
ON DUPLICATE KEY UPDATE name = VALUES(name);

