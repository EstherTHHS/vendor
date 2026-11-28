-- Seed data. Demo accounts: admin / admin123 (Admin), user / user123 (User)
INSERT INTO users (username, password_hash, role) VALUES
    ('admin', '$2y$10$c3Wt7ljPGORGaMcHJ6HciOEOplRxfIUWq3BZ0eKfAd3D.EJyxI6bW', 'admin'),
    ('user',  '$2y$10$qjKNPwF0UpeMLZskAH/fMO4dOVfcm2tMnfn63kT3zr2JjQLdCCmKW', 'user');

INSERT INTO products (name, price, quantity_available) VALUES
    ('Coke',  3.990, 10),
    ('Pepsi', 6.885, 10),
    ('Water', 0.500, 10);
