CREATE DATABASE IF NOT EXISTS eshop_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE eshop_db;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  phone VARCHAR(30) DEFAULT NULL,
  address TEXT DEFAULT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('customer','staff','admin') NOT NULL DEFAULT 'customer',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT DEFAULT NULL,
  name VARCHAR(200) NOT NULL,
  description TEXT,
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  stock INT NOT NULL DEFAULT 0,
  image VARCHAR(255) DEFAULT NULL,
  status TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
  INDEX idx_products_status (status)
) ENGINE=InnoDB;

CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  customer_name VARCHAR(100) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  address TEXT NOT NULL,
  note TEXT DEFAULT NULL,
  total DECIMAL(10,2) NOT NULL,
  payment_method ENUM('khqr','cod') NOT NULL,
  payment_status ENUM('unpaid','paid') NOT NULL DEFAULT 'unpaid',
  status ENUM('pending','processing','shipped','completed','cancelled') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  product_name VARCHAR(200) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  quantity INT NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

CREATE TABLE payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  method ENUM('khqr','cod') NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  status ENUM('pending','paid') NOT NULL DEFAULT 'pending',
  paid_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ទិន្នន័យគំរូ  (ពាក្យសម្ងាត់ admin និង staff = password)
INSERT INTO users (name, email, phone, password, role) VALUES
('Administrator', 'admin@eshop.com', '012345678', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Staff', 'staff@eshop.com', '098765432', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff');

INSERT INTO categories (name) VALUES ('ទូរស័ព្ទ'), ('កុំព្យូទ័រ'), ('គ្រឿងបន្លាស់'), ('សំលៀកបំពាក់');

INSERT INTO products (category_id, name, description, price, stock) VALUES
(1, 'Smartphone X1', 'ទូរស័ព្ទឆ្លាតវៃ អេក្រង់ធំ ថ្មប្រើបានយូរ', 299.00, 20),
(1, 'Smartphone Lite', 'ទូរស័ព្ទតម្លៃសមរម្យ សម្រាប់ប្រើប្រាស់ប្រចាំថ្ងៃ', 149.00, 35),
(2, 'Laptop Pro 14', 'កុំព្យូទ័រយួរដៃ 16GB RAM / 512GB SSD', 799.00, 10),
(2, 'Laptop Student', 'កុំព្យូទ័រយួរដៃសម្រាប់និស្សិត', 450.00, 15),
(3, 'Wireless Mouse', 'កណ្តុរឥតខ្សែ', 9.50, 100),
(3, 'Mechanical Keyboard', 'ក្តារចុចមេកានិច', 39.90, 40),
(3, 'USB-C Charger 65W', 'ឆាតរហ័ស 65W', 19.00, 60),
(4, 'T-Shirt Basic', 'អាវយឺតកប្បាស 100%', 8.00, 80);
