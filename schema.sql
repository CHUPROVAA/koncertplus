-- =====================================================
-- Афиша концертов — MySQL Schema
-- Вставить в phpMyAdmin: вкладка SQL
-- =====================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS genres (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS venues (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  city VARCHAR(100) NOT NULL,
  address VARCHAR(500) NOT NULL,
  capacity INT DEFAULT 500,
  description TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS artists (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  genre_id INT,
  bio TEXT,
  photo_url VARCHAR(500),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (genre_id) REFERENCES genres(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS concerts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  artist_id INT,
  venue_id INT,
  date_time DATETIME NOT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  tickets_total INT NOT NULL DEFAULT 100,
  tickets_sold INT NOT NULL DEFAULT 0,
  poster_url VARCHAR(500),
  description TEXT,
  status ENUM('upcoming','cancelled','completed') DEFAULT 'upcoming',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (artist_id) REFERENCES artists(id) ON DELETE SET NULL,
  FOREIGN KEY (venue_id) REFERENCES venues(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(255) NOT NULL,
  email VARCHAR(255) UNIQUE NOT NULL,
  phone VARCHAR(50),
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','user') DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  concert_id INT NOT NULL,
  tickets_count INT NOT NULL DEFAULT 1,
  total_price DECIMAL(10,2) NOT NULL,
  buyer_name VARCHAR(255) NOT NULL,
  buyer_email VARCHAR(255) NOT NULL,
  buyer_phone VARCHAR(50),
  status ENUM('confirmed','cancelled') DEFAULT 'confirmed',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (concert_id) REFERENCES concerts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Тестовые данные
-- =====================================================

INSERT INTO genres (name) VALUES
('Рок'),('Поп'),('Джаз'),('Электронная'),('Классика'),('Хип-хоп');

INSERT INTO venues (name, city, address, capacity, description) VALUES
('Олимпийский', 'Москва', 'Олимпийский пр., 16', 35000, 'Крупнейший крытый стадион'),
('A2 Green Concert', 'Санкт-Петербург', 'ул. Парусная, 4', 4000, 'Лучшая акустика города'),
('Клуб Volta', 'Москва', 'ул. Лесная, 9', 1200, 'Атмосферный клуб в центре'),
('Космонавт', 'Санкт-Петербург', 'ул. Бронницкая, 24', 1000, 'Легендарный клуб');

INSERT INTO artists (name, genre_id, bio) VALUES
('Би-2', 1, 'Культовая российская рок-группа, основана в 1988 году'),
('Земфира', 2, 'Одна из самых известных певиц России'),
('Макс Корж', 6, 'Белорусский исполнитель, король стадионов'),
('Therr Maitz', 4, 'Джаз-поп группа Антона Беляева'),
('Нервы', 1, 'Популярная рок-группа нового поколения');

INSERT INTO concerts (title, artist_id, venue_id, date_time, price, tickets_total, tickets_sold, description) VALUES
('Би-2: Тур 2025', 1, 1, '2025-09-15 20:00:00', 3500, 500, 120, 'Большой тур в поддержку нового альбома'),
('Земфира. Live', 2, 2, '2025-10-03 19:30:00', 5000, 300, 210, 'Редкое живое выступление'),
('Макс Корж: Жить в кайф', 3, 1, '2025-08-20 19:00:00', 2500, 800, 450, 'Один из самых ожидаемых концертов года'),
('Therr Maitz', 4, 3, '2025-07-28 21:00:00', 1800, 200, 80, 'Джазово-электронное шоу'),
('Нервы: Акустика', 5, 4, '2025-07-10 20:00:00', 1500, 150, 150, 'Полностью акустический сет');

-- Пароль: Admin1234
INSERT INTO users (full_name, email, phone, password_hash, role) VALUES
('Администратор', 'admin@concert.ru', '+7 (999) 000-00-00',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Пароль: User1234
INSERT INTO users (full_name, email, phone, password_hash, role) VALUES
('Мария Иванова', 'maria@example.ru', '+7 (999) 123-45-67',
 '$2y$10$TKh8H1.PyfcAX3l1U.5B5eCe01TgHZi3mHxiTjcBLY7nO.F3iBxiy', 'user');

INSERT INTO orders (user_id, concert_id, tickets_count, total_price, buyer_name, buyer_email, buyer_phone) VALUES
(2, 1, 2, 7000, 'Мария Иванова', 'maria@example.ru', '+7 (999) 123-45-67'),
(2, 3, 1, 2500, 'Мария Иванова', 'maria@example.ru', '+7 (999) 123-45-67');
