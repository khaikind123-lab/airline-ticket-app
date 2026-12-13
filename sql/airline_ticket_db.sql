-- =====================================================================
-- Airline Ticket Management (Problem 1.1) — anh giữ đúng ERD thầy đã duyệt
-- MySQL 8.0.16 trở lên (CHECK chỉ được kiểm tra từ bản 8.0.16)
-- Mã hãng/sân bay/loại máy bay là mã thật; hành khách & chuyến bay là dữ liệu mẫu.
-- Giờ bay lưu thống nhất theo giờ Việt Nam (UTC+7).
--
-- Quan hệ và tên cột giữ nguyên như airline_ticket_db.sql:
--   ticket 1–1 passenger, passenger N–1 flight, flight N–N airline (cái này anh theo đúng ERD)
-- Mỗi dòng passenger là một lượt khách trên một chuyến bay. Cùng một người
-- đi chuyến khác thì có thêm một dòng passenger, nên CCCD và hộ chiếu chỉ
-- cần duy nhất trong cùng một chuyến.
--
-- Đổi so với airline_ticket_db.sql (chỉ kiểu dữ liệu và ràng buộc):
--  1. Khoá dùng INT, bỏ UNSIGNED (giống bài lab). Cột số lượng dùng
--     SMALLINT kèm CHECK, nên phép trừ ra số âm không báo lỗi 1690.
--  2. price DECIMAL(12,0): VND không có phần lẻ, chứa được vé trên 100 triệu.
--  3. ticket.pid thêm UNIQUE cho đúng quan hệ 1–1 trên ERD.
--  4. CCCD, hộ chiếu: UNIQUE trong cùng chuyến thay vì toàn bảng (hộ chiếu
--     tính theo quốc tịch); email bỏ UNIQUE.
--  5. phone, hotline VARCHAR(16): đủ dấu + và 15 chữ số theo chuẩn E.164. Số nào cũng
--     phải có + và mã nước (+84 cho Việt Nam), vì khách đến từ nhiều nước.
--  6. last_name, first_name VARCHAR(50) cho tên nước ngoài dài.
--  7. Anh thấy bỏ 'Cargo' khỏi service (hãng chở hàng không bán vé khách) và
--     'International' khỏi airline_type (đó là phạm vi bay, không phải loại
--     hãng: Flag carrier hay Major đều bay quốc tế).
--  8. Thêm CHECK: mã viết hoa đúng định dạng, ghế không dùng chữ I, phải có
--     hộ chiếu hoặc CCCD, người không mang quốc tịch VN phải có hộ chiếu, email có dạng a@b.c, giờ bay từ 00:00 đến 23:59. Bảng nối flight_airline tự xoá
--     dòng khi xoá chuyến bay. Mọi ràng buộc đều có tên để lỗi dễ đọc. (nên kiểm kỹ cái này)
--     Số ghế từ 1 tới 853 (A380, máy bay chở nhiều nhất); app còn so với loại máy bay.
--     Giá vé từ 100.000 tới 500.000.000 VND.
--
-- Bốn việc ERD này không cho cơ sở dữ liệu tự lo, giao diện phải làm:
--  - Khi tạo vé, lấy date, time, departure, destination từ chuyến bay của
--    hành khách, không cho gõ tay.
--  - Kiểm tra ghế còn trống trên chuyến trước khi bán.
--  - Khách đã huỷ vé muốn đặt lại đúng chuyến đó: cập nhật vé cũ (status,
--    seat), không tạo dòng passenger mới, vì CCCD đã có trên chuyến.
--  - Chuyến quốc tế (nơi đi hoặc nơi đến ở ngoài Việt Nam): mọi hành khách
--    phải có hộ chiếu. Chỉ người Việt bay nội địa mới được dùng CCCD thay
--    hộ chiếu. Dòng passenger không biết chuyến của mình bay đi đâu nên
--    CHECK không làm được; app tra bảng flight (danh sách sân bay Việt Nam).
-- =====================================================================

DROP DATABASE IF EXISTS airline_ticket;
CREATE DATABASE airline_ticket CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE airline_ticket;

-- ---------------------------------------------------------------------
-- AIRLINE
-- ---------------------------------------------------------------------
CREATE TABLE airline (
  aid              INT AUTO_INCREMENT PRIMARY KEY,
  name             VARCHAR(100) NOT NULL,
  nation           CHAR(2) NOT NULL,                       -- ISO 3166-1: 'VN'
  service          ENUM('Full-service','Low-cost','Hybrid','Charter') NOT NULL,
  number_of_planes SMALLINT NOT NULL,
  airline_code     CHAR(2) NOT NULL UNIQUE,                -- IATA: 'VN'
  hq_street        VARCHAR(100),
  hq_city          VARCHAR(50) NOT NULL,
  hotline          VARCHAR(16) NOT NULL,
  airline_type     ENUM('Flag carrier','Major','Regional','Subsidiary') NOT NULL,
  icao_code        CHAR(3) UNIQUE,                         -- ICAO: 'HVN'
  CONSTRAINT chk_airline_planes  CHECK (number_of_planes >= 0),
  CONSTRAINT chk_airline_nation  CHECK (REGEXP_LIKE(nation, '^[A-Z]{2}$', 'c')),
  CONSTRAINT chk_airline_iata    CHECK (REGEXP_LIKE(airline_code, '^[A-Z0-9]{2}$', 'c')),
  CONSTRAINT chk_airline_icao    CHECK (REGEXP_LIKE(icao_code, '^[A-Z]{3}$', 'c')),
  CONSTRAINT chk_airline_hotline CHECK (REGEXP_LIKE(hotline, '^\\+[1-9][0-9]{6,14}$'))
);

-- ---------------------------------------------------------------------
-- FLIGHT
-- ---------------------------------------------------------------------
CREATE TABLE flight (
  fid             INT AUTO_INCREMENT PRIMARY KEY,
  type_of_plane   CHAR(4) NOT NULL,                        -- ICAO: 'A321', 'B789'
  number_of_seats SMALLINT NOT NULL,
  terminal        VARCHAR(5) NOT NULL,                     -- 'T1', '2E'
  departure       CHAR(3) NOT NULL,                        -- IATA sân bay: 'SGN'
  destination     CHAR(3) NOT NULL,
  date            DATE NOT NULL,                           -- ngày đi
  time            TIME NOT NULL,                           -- giờ đi
  arrival_time    DATETIME NOT NULL,                       -- có cả ngày vì có chuyến bay qua đêm
  duration        SMALLINT                                 -- phút, MySQL tự tính, không lưu
                  AS (TIMESTAMPDIFF(MINUTE, TIMESTAMP(date, time), arrival_time)) VIRTUAL,
  CONSTRAINT chk_flight_plane       CHECK (REGEXP_LIKE(type_of_plane, '^[A-Z0-9]{2,4}$', 'c')),
  CONSTRAINT chk_flight_seats       CHECK (number_of_seats BETWEEN 1 AND 853),
  CONSTRAINT chk_flight_departure   CHECK (REGEXP_LIKE(departure, '^[A-Z]{3}$', 'c')),
  CONSTRAINT chk_flight_destination CHECK (REGEXP_LIKE(destination, '^[A-Z]{3}$', 'c')),
  CONSTRAINT chk_flight_route       CHECK (departure <> destination),
  CONSTRAINT chk_flight_clock       CHECK (time >= '00:00:00' AND time < '24:00:00'),  -- kiểu TIME cho tới 838:59:59
  CONSTRAINT chk_flight_time        CHECK (arrival_time > TIMESTAMP(date, time))
);

-- ---------------------------------------------------------------------
-- FLIGHT_AIRLINE (bảng phụ N–N: một chuyến có thể do nhiều hãng khai thác chung)
-- ---------------------------------------------------------------------
CREATE TABLE flight_airline (
  fid INT NOT NULL,
  aid INT NOT NULL,
  PRIMARY KEY (fid, aid),
  CONSTRAINT fk_fa_flight  FOREIGN KEY (fid) REFERENCES flight(fid) ON DELETE CASCADE,
  CONSTRAINT fk_fa_airline FOREIGN KEY (aid) REFERENCES airline(aid)
);

-- ---------------------------------------------------------------------
-- PASSENGER (một lượt khách trên một chuyến bay)
-- ---------------------------------------------------------------------
CREATE TABLE passenger (
  pid         INT AUTO_INCREMENT PRIMARY KEY,
  last_name   VARCHAR(50) NOT NULL,                        -- họ
  middle_name VARCHAR(50),                                 -- tên lót
  first_name  VARCHAR(50) NOT NULL,                        -- tên
  dob         DATE NOT NULL,
  gender      ENUM('Male','Female','Other') NOT NULL,
  passport    VARCHAR(9),                                  -- ô số hộ chiếu trên MRZ (ICAO 9303) dài 9 ký tự
  id_card     CHAR(12),                                    -- CCCD 12 số, giữ số 0 đầu
  nationality CHAR(2) NOT NULL,                            -- ISO 3166-1
  phone       VARCHAR(16),
  email       VARCHAR(100),
  street      VARCHAR(100),
  ward        VARCHAR(50),
  city        VARCHAR(50),
  country     CHAR(2),
  fid         INT NOT NULL,
  -- Trong cùng một chuyến, một người chỉ có một dòng
  CONSTRAINT uq_passenger_id_card  UNIQUE (fid, id_card),
  CONSTRAINT uq_passenger_passport UNIQUE (fid, nationality, passport),
  CONSTRAINT fk_passenger_flight   FOREIGN KEY (fid) REFERENCES flight(fid),
  CONSTRAINT chk_passenger_document    CHECK (passport IS NOT NULL OR id_card IS NOT NULL),
  CONSTRAINT chk_passenger_foreigner   CHECK (nationality = 'VN' OR passport IS NOT NULL),  -- người nước ngoài luôn cần hộ chiếu
  CONSTRAINT chk_passenger_nationality CHECK (REGEXP_LIKE(nationality, '^[A-Z]{2}$', 'c')),
  CONSTRAINT chk_passenger_country     CHECK (REGEXP_LIKE(country, '^[A-Z]{2}$', 'c')),
  CONSTRAINT chk_passenger_id_card     CHECK (REGEXP_LIKE(id_card, '^[0-9]{12}$')),
  CONSTRAINT chk_passenger_phone       CHECK (REGEXP_LIKE(phone, '^\\+[1-9][0-9]{7,14}$')),
  CONSTRAINT chk_passenger_email       CHECK (email LIKE '%_@_%._%')
);

-- ---------------------------------------------------------------------
-- TICKET
-- ---------------------------------------------------------------------
CREATE TABLE ticket (
  tid         INT AUTO_INCREMENT PRIMARY KEY,
  seat        VARCHAR(4),                                  -- NULL: chưa chọn ghế
  time        TIME NOT NULL,
  date        DATE NOT NULL,
  departure   CHAR(3) NOT NULL,
  destination CHAR(3) NOT NULL,
  type        ENUM('Economy','Premium Economy','Business','First Class') NOT NULL,
  price       DECIMAL(12,0) NOT NULL,                      -- VND
  status      ENUM('Booked','Paid','Cancelled','Checked-in','Flown','Refunded') NOT NULL DEFAULT 'Booked',
  issued_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  pid         INT NOT NULL,
  CONSTRAINT uq_ticket_passenger    UNIQUE (pid),          -- quan hệ 1–1 với passenger
  CONSTRAINT fk_ticket_passenger    FOREIGN KEY (pid) REFERENCES passenger(pid),
  CONSTRAINT chk_ticket_seat        CHECK (REGEXP_LIKE(seat, '^[1-9][0-9]{0,2}[A-HJK]$', 'c')),  -- hãng bay thường bỏ chữ I cho khỏi nhầm với số 1
  CONSTRAINT chk_ticket_departure   CHECK (REGEXP_LIKE(departure, '^[A-Z]{3}$', 'c')),
  CONSTRAINT chk_ticket_destination CHECK (REGEXP_LIKE(destination, '^[A-Z]{3}$', 'c')),
  CONSTRAINT chk_ticket_route       CHECK (departure <> destination),
  CONSTRAINT chk_ticket_clock       CHECK (time >= '00:00:00' AND time < '24:00:00'),
  CONSTRAINT chk_ticket_price       CHECK (price BETWEEN 100000 AND 500000000)
);

-- Dữ liệu mẫu: chạy seed_data.sql sau file này nha mấy đứa
