use airline_ticket;

-- airline (15 dòng nha) (ban đầu anh tính để nhiều hơn mà thoi kệ)

insert into airline (aid, name, nation, service, number_of_planes, airline_code, hq_street, hq_city, hotline, airline_type, icao_code) values (1, 'Vietnam Airlines', 'VN', 'Full-service', 100, 'VN', '200 Nguyễn Sơn', 'Hà Nội', '+842438320320', 'Flag carrier', 'HVN');

insert into airline (aid, name, nation, service, number_of_planes, airline_code, hq_street, hq_city, hotline, airline_type, icao_code) values (2, 'Vietjet Air', 'VN', 'Low-cost', 110, 'VJ', '302/3 Kim Mã', 'Hà Nội', '+842871086868', 'Major', 'VJC');

insert into airline (aid, name, nation, service, number_of_planes, airline_code, hq_street, hq_city, hotline, airline_type, icao_code) values (3, 'Bamboo Airways', 'VN', 'Hybrid', 10, 'QH', NULL, 'Hà Nội', '+842436385566', 'Major', 'BAV');

insert into airline (aid, name, nation, service, number_of_planes, airline_code, hq_street, hq_city, hotline, airline_type, icao_code) values (4, 'Pacific Airlines', 'VN', 'Low-cost', 5, 'BL', NULL, 'TP. Hồ Chí Minh', '+842838488800', 'Subsidiary', 'PIC');

insert into airline (aid, name, nation, service, number_of_planes, airline_code, hq_street, hq_city, hotline, airline_type, icao_code) values (5, 'VASCO', 'VN', 'Full-service', 5, '0V', NULL, 'TP. Hồ Chí Minh', '+842838400000', 'Regional', 'VFC');

insert into airline (aid, name, nation, service, number_of_planes, airline_code, hq_street, hq_city, hotline, airline_type, icao_code) values (6, 'Air France', 'FR', 'Full-service', 220, 'AF', '45 Rue de Paris', 'Tremblay-en-France', '+33969393654', 'Flag carrier', 'AFR');

insert into airline (aid, name, nation, service, number_of_planes, airline_code, hq_street, hq_city, hotline, airline_type, icao_code) values (7, 'Singapore Airlines', 'SG', 'Full-service', 150, 'SQ', NULL, 'Singapore', '+6560001000', 'Flag carrier', 'SIA');

insert into airline (aid, name, nation, service, number_of_planes, airline_code, hq_street, hq_city, hotline, airline_type, icao_code) values (8, 'Thai Airways', 'TH', 'Full-service', 80, 'TG', NULL, 'Bangkok', '+6620001000', 'Flag carrier', 'THA');

insert into airline (aid, name, nation, service, number_of_planes, airline_code, hq_street, hq_city, hotline, airline_type, icao_code) values (9, 'Korean Air', 'KR', 'Full-service', 160, 'KE', NULL, 'Seoul', '+8220001000', 'Flag carrier', 'KAL');

insert into airline (aid, name, nation, service, number_of_planes, airline_code, hq_street, hq_city, hotline, airline_type, icao_code) values (10, 'Japan Airlines', 'JP', 'Full-service', 140, 'JL', NULL, 'Tokyo', '+8130001000', 'Flag carrier', 'JAL');

insert into airline (aid, name, nation, service, number_of_planes, airline_code, hq_street, hq_city, hotline, airline_type, icao_code) values (11, 'Cathay Pacific', 'HK', 'Full-service', 180, 'CX', NULL, 'Hong Kong', '+85220001000', 'Flag carrier', 'CPA');

insert into airline (aid, name, nation, service, number_of_planes, airline_code, hq_street, hq_city, hotline, airline_type, icao_code) values (12, 'Qatar Airways', 'QA', 'Full-service', 250, 'QR', NULL, 'Doha', '+97440001000', 'Flag carrier', 'QTR');

insert into airline (aid, name, nation, service, number_of_planes, airline_code, hq_street, hq_city, hotline, airline_type, icao_code) values (13, 'Emirates', 'AE', 'Full-service', 260, 'EK', NULL, 'Dubai', '+97140001000', 'Flag carrier', 'UAE');

insert into airline (aid, name, nation, service, number_of_planes, airline_code, hq_street, hq_city, hotline, airline_type, icao_code) values (14, 'AirAsia', 'MY', 'Low-cost', 100, 'AK', NULL, 'Sepang', '+60300001000', 'Major', 'AXM');

insert into airline (aid, name, nation, service, number_of_planes, airline_code, hq_street, hq_city, hotline, airline_type, icao_code) values (15, 'Scoot', 'SG', 'Low-cost', 50, 'TR', NULL, 'Singapore', '+6560002000', 'Subsidiary', 'TGW');

-- flight (20 dòng); giờ theo giờ Việt Nam, chuyến 11, 12, 15, 18, 19 bay qua đêm á nha

insert into flight (fid, type_of_plane, number_of_seats, terminal, departure, destination, date, time, arrival_time) values (1, 'A321', 184, 'T1', 'SGN', 'HAN', '2026-12-05', '06:00:00', '2026-12-05 08:10:00');

insert into flight (fid, type_of_plane, number_of_seats, terminal, departure, destination, date, time, arrival_time) values (2, 'A21N', 240, 'T1', 'HAN', 'SGN', '2026-12-08', '07:30:00', '2026-12-08 09:40:00');

insert into flight (fid, type_of_plane, number_of_seats, terminal, departure, destination, date, time, arrival_time) values (3, 'A359', 305, 'T1', 'HAN', 'SGN', '2026-12-12', '09:00:00', '2026-12-12 11:10:00');

insert into flight (fid, type_of_plane, number_of_seats, terminal, departure, destination, date, time, arrival_time) values (4, 'A320', 180, 'T1', 'SGN', 'DAD', '2026-12-12', '13:15:00', '2026-12-12 14:35:00');

insert into flight (fid, type_of_plane, number_of_seats, terminal, departure, destination, date, time, arrival_time) values (5, 'A320', 176, 'T1', 'HAN', 'PQC', '2026-12-14', '08:40:00', '2026-12-14 10:50:00');

insert into flight (fid, type_of_plane, number_of_seats, terminal, departure, destination, date, time, arrival_time) values (6, 'A320', 180, 'T1', 'SGN', 'HPH', '2026-12-15', '10:20:00', '2026-12-15 12:25:00');

insert into flight (fid, type_of_plane, number_of_seats, terminal, departure, destination, date, time, arrival_time) values (7, 'AT76', 68, 'T1', 'SGN', 'VCS', '2026-12-16', '07:00:00', '2026-12-16 07:55:00');

insert into flight (fid, type_of_plane, number_of_seats, terminal, departure, destination, date, time, arrival_time) values (8, 'A321', 184, 'T1', 'DAD', 'HAN', '2026-12-18', '17:00:00', '2026-12-18 18:20:00');

insert into flight (fid, type_of_plane, number_of_seats, terminal, departure, destination, date, time, arrival_time) values (9, 'A21N', 240, 'T1', 'SGN', 'CXR', '2026-12-20', '06:15:00', '2026-12-20 07:20:00');

insert into flight (fid, type_of_plane, number_of_seats, terminal, departure, destination, date, time, arrival_time) values (10, 'A21N', 203, 'T1', 'SGN', 'HAN', '2026-12-20', '08:00:00', '2026-12-20 10:10:00');

insert into flight (fid, type_of_plane, number_of_seats, terminal, departure, destination, date, time, arrival_time) values (11, 'B789', 274, 'T2', 'SGN', 'CDG', '2026-12-20', '23:00:00', '2026-12-21 12:40:00');

insert into flight (fid, type_of_plane, number_of_seats, terminal, departure, destination, date, time, arrival_time) values (12, 'B789', 274, 'T2', 'HAN', 'CDG', '2026-12-22', '23:30:00', '2026-12-23 13:10:00');

insert into flight (fid, type_of_plane, number_of_seats, terminal, departure, destination, date, time, arrival_time) values (13, 'A359', 303, 'T2', 'SGN', 'SIN', '2026-12-21', '08:45:00', '2026-12-21 10:50:00');

insert into flight (fid, type_of_plane, number_of_seats, terminal, departure, destination, date, time, arrival_time) values (14, 'A320', 174, 'T2', 'SGN', 'BKK', '2026-12-22', '11:35:00', '2026-12-22 13:05:00');

insert into flight (fid, type_of_plane, number_of_seats, terminal, departure, destination, date, time, arrival_time) values (15, 'A333', 272, 'T2', 'HAN', 'ICN', '2026-12-23', '23:45:00', '2026-12-24 04:15:00');

insert into flight (fid, type_of_plane, number_of_seats, terminal, departure, destination, date, time, arrival_time) values (16, 'B788', 186, 'T2', 'SGN', 'NRT', '2026-12-24', '08:00:00', '2026-12-24 14:00:00');

insert into flight (fid, type_of_plane, number_of_seats, terminal, departure, destination, date, time, arrival_time) values (17, 'A333', 251, 'T2', 'HAN', 'HKG', '2026-12-26', '10:50:00', '2026-12-26 12:45:00');

insert into flight (fid, type_of_plane, number_of_seats, terminal, departure, destination, date, time, arrival_time) values (18, 'B77W', 354, 'T2', 'SGN', 'DOH', '2026-12-28', '21:00:00', '2026-12-29 04:35:00');

insert into flight (fid, type_of_plane, number_of_seats, terminal, departure, destination, date, time, arrival_time) values (19, 'B77W', 360, 'T2', 'SGN', 'DXB', '2026-12-30', '23:55:00', '2026-12-31 06:55:00');

insert into flight (fid, type_of_plane, number_of_seats, terminal, departure, destination, date, time, arrival_time) values (20, 'A320', 180, 'T2', 'SGN', 'KUL', '2027-01-03', '12:00:00', '2027-01-03 14:00:00');

-- flight_airline (25 dòng): 20 hãng khai thác + 5 hãng bán chung (codeshare) á

insert into flight_airline (fid, aid) values (1, 1);

insert into flight_airline (fid, aid) values (2, 2);

insert into flight_airline (fid, aid) values (3, 1);

insert into flight_airline (fid, aid) values (4, 2);

insert into flight_airline (fid, aid) values (5, 3);

insert into flight_airline (fid, aid) values (6, 4);

insert into flight_airline (fid, aid) values (7, 1);

insert into flight_airline (fid, aid) values (7, 5);

insert into flight_airline (fid, aid) values (8, 1);

insert into flight_airline (fid, aid) values (9, 2);

insert into flight_airline (fid, aid) values (10, 1);

insert into flight_airline (fid, aid) values (11, 1);

insert into flight_airline (fid, aid) values (11, 6);

insert into flight_airline (fid, aid) values (12, 1);

insert into flight_airline (fid, aid) values (12, 6);

insert into flight_airline (fid, aid) values (13, 7);

insert into flight_airline (fid, aid) values (14, 8);

insert into flight_airline (fid, aid) values (15, 1);

insert into flight_airline (fid, aid) values (15, 9);

insert into flight_airline (fid, aid) values (16, 1);

insert into flight_airline (fid, aid) values (16, 10);

insert into flight_airline (fid, aid) values (17, 11);

insert into flight_airline (fid, aid) values (18, 12);

insert into flight_airline (fid, aid) values (19, 13);

insert into flight_airline (fid, aid) values (20, 14);

-- passenger (30 dòng); Nguyễn Văn An (pid 1, 26) và Trần Minh Quân (pid 6, 17)
-- đi 2 chuyến nên mỗi người có 2 dòng á

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (1, 'Nguyễn', 'Văn', 'An', '1995-03-12', 'Male', NULL, '079095001234', 'VN', '+84901234567', 'an.nguyen@example.com', '123 Lê Lợi', 'Phường Bến Thành', 'TP. Hồ Chí Minh', 'VN', 1);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (2, 'Trần', 'Thị Bích', 'Ngọc', '1998-07-25', 'Female', NULL, '001198004567', 'VN', '+84912345678', 'ngoc.tran@example.com', '45 Hàng Bài', 'Phường Hoàn Kiếm', 'Hà Nội', 'VN', 1);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (3, 'Phạm', 'Quốc', 'Bảo', '1988-06-30', 'Male', NULL, '079088002468', 'VN', '+84987654321', NULL, NULL, NULL, NULL, NULL, 1);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (4, 'Lê', 'Minh', 'Khoa', '2000-01-05', 'Male', NULL, '048200007890', 'VN', '+84934567890', 'khoa.le@example.com', '78 Bạch Đằng', 'Phường Hải Châu', 'Đà Nẵng', 'VN', 2);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (5, 'Hoàng', 'Thị', 'Mai', '1992-11-18', 'Female', NULL, '036192003355', 'VN', '+84978123456', 'mai.hoang@example.com', '12 Trần Hưng Đạo', NULL, 'Ninh Bình', 'VN', 2);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (6, 'Trần', 'Minh', 'Quân', '1990-04-02', 'Male', NULL, '001090012345', 'VN', '+84903111222', 'quan.tran@example.com', '27 Láng Hạ', 'Phường Đống Đa', 'Hà Nội', 'VN', 3);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (7, 'Đỗ', 'Thùy', 'Linh', '2003-09-14', 'Female', NULL, '031303006789', 'VN', '+84961555777', 'linh.do@example.com', '8 Lạch Tray', NULL, 'Hải Phòng', 'VN', 3);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (8, 'Vũ', 'Đức', 'Thắng', '1985-12-01', 'Male', NULL, '034085004321', 'VN', '+84915888999', NULL, NULL, NULL, NULL, NULL, 3);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (9, 'Ngô', 'Thanh', 'Tâm', '1997-02-20', 'Female', NULL, '075197002222', 'VN', '+84938222333', 'tam.ngo@example.com', '15 Võ Thị Sáu', NULL, 'Đồng Nai', 'VN', 4);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (10, 'Bùi', 'Gia', 'Huy', '2005-06-11', 'Male', NULL, '092205001111', 'VN', '+84939444555', 'huy.bui@example.com', NULL, NULL, 'Cần Thơ', 'VN', 4);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (11, 'Lê', 'Thu', 'Hà', '1993-08-08', 'Female', NULL, '001193007777', 'VN', '+84904777888', 'ha.le@example.com', '10 Trần Duy Hưng', 'Phường Cầu Giấy', 'Hà Nội', 'VN', 5);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (12, 'Lê', 'Hoàng', 'Nam', '1991-01-15', 'Male', NULL, '001091006666', 'VN', '+84904666777', 'nam.le@example.com', '10 Trần Duy Hưng', 'Phường Cầu Giấy', 'Hà Nội', 'VN', 5);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (13, 'Phan', 'Văn', 'Tài', '1979-03-03', 'Male', NULL, '031079005432', 'VN', '+84912000111', NULL, NULL, NULL, NULL, NULL, 6);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (14, 'Đặng', 'Ngọc', 'Ánh', '1999-10-10', 'Female', NULL, '079199008888', 'VN', '+84905999000', 'anh.dang@example.com', '200 Nguyễn Thị Minh Khai', NULL, 'TP. Hồ Chí Minh', 'VN', 7);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (15, 'Huỳnh', 'Tấn', 'Phát', '1987-07-07', 'Male', NULL, '048087003030', 'VN', '+84935303030', 'phat.huynh@example.com', '50 Nguyễn Văn Linh', NULL, 'Đà Nẵng', 'VN', 8);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (16, 'Trương', 'Mỹ', 'Duyên', '2001-05-25', 'Female', NULL, '056301004545', 'VN', '+84368454545', 'duyen.truong@example.com', NULL, NULL, 'Khánh Hòa', 'VN', 9);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (17, 'Trần', 'Minh', 'Quân', '1990-04-02', 'Male', NULL, '001090012345', 'VN', '+84903111222', 'quan.tran@example.com', '27 Láng Hạ', 'Phường Đống Đa', 'Hà Nội', 'VN', 10);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (18, 'Mai', 'Phương', 'Thảo', '1996-12-24', 'Female', NULL, '038196001212', 'VN', '+84388121212', 'thao.mai@example.com', NULL, NULL, 'Thanh Hóa', 'VN', 10);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (19, 'Nguyễn', 'Hoàng', 'Long', '1989-09-09', 'Male', 'C2345678', '079089009999', 'VN', '+84909999000', 'long.nguyen@example.com', '5 Đồng Khởi', 'Phường Sài Gòn', 'TP. Hồ Chí Minh', 'VN', 11);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (20, 'Dubois', NULL, 'Claire', '1990-11-02', 'Female', '22AB12345', NULL, 'FR', '+33612345678', 'claire.dubois@example.com', '12 Rue de Rivoli', NULL, 'Paris', 'FR', 11);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (21, 'Martin', NULL, 'Lucas', '1985-02-17', 'Male', '19CD54321', NULL, 'FR', '+33698765432', 'lucas.martin@example.com', NULL, NULL, 'Lyon', 'FR', 11);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (22, 'Phạm', 'Thị', 'Hương', '1994-05-05', 'Female', 'C3456789', '001194005050', 'VN', '+84983050505', 'huong.pham@example.com', '18 Phan Đình Phùng', 'Phường Ba Đình', 'Hà Nội', 'VN', 12);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (23, 'Tan', 'Wei', 'Ming', '1988-08-18', 'Male', 'K1234567A', NULL, 'SG', '+6591234567', 'weiming.tan@example.com', NULL, NULL, 'Singapore', 'SG', 13);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (24, 'Võ', 'Thanh', 'Sơn', '1990-02-02', 'Male', 'C4567890', '079090002020', 'VN', '+84902020202', 'son.vo@example.com', NULL, NULL, 'TP. Hồ Chí Minh', 'VN', 13);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (25, 'Prasert', NULL, 'Somchai', '1982-01-21', 'Male', 'AA1234567', NULL, 'TH', '+66812345678', 'somchai.p@example.com', NULL, NULL, 'Bangkok', 'TH', 14);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (26, 'Kim', NULL, 'Min-jun', '1995-07-12', 'Male', 'M12345678', NULL, 'KR', '+821012345678', 'minjun.kim@example.com', NULL, NULL, 'Seoul', 'KR', 15);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (27, 'Nguyễn', 'Văn', 'An', '1995-03-12', 'Male', 'C5678901', '079095001234', 'VN', '+84901234567', 'an.nguyen@example.com', '123 Lê Lợi', 'Phường Bến Thành', 'TP. Hồ Chí Minh', 'VN', 15);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (28, 'Sato', NULL, 'Yuki', '1998-03-03', 'Female', 'TK1234567', NULL, 'JP', '+819012345678', 'yuki.sato@example.com', NULL, NULL, 'Tokyo', 'JP', 16);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (29, 'Sharma', NULL, 'Ravi', '1985-04-18', 'Male', 'P1234567', NULL, 'IN', '+919812345678', 'ravi.sharma@example.com', NULL, NULL, 'New Delhi', 'IN', 18);

insert into passenger (pid, last_name, middle_name, first_name, dob, gender, passport, id_card, nationality, phone, email, street, ward, city, country, fid) values (30, 'Đinh', 'Công', 'Minh', '1980-10-20', 'Male', 'C6789012', '040080001919', 'VN', '+84919191919', 'minh.dinh@example.com', NULL, NULL, 'Nghệ An', 'VN', 19);

-- ticket (30 dòng); date, time, departure, destination khớp với chuyến bay của khách nha

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (1, '12A', '06:00:00', '2026-12-05', 'SGN', 'HAN', 'Economy', 1850000, 'Flown', '2026-11-20 10:15:00', 1);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (2, '12B', '06:00:00', '2026-12-05', 'SGN', 'HAN', 'Economy', 1850000, 'Flown', '2026-11-21 08:00:00', 2);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (3, '3C', '06:00:00', '2026-12-05', 'SGN', 'HAN', 'Business', 4500000, 'Flown', '2026-11-28 19:30:00', 3);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (4, '21C', '07:30:00', '2026-12-08', 'HAN', 'SGN', 'Economy', 1290000, 'Flown', '2026-12-01 21:10:00', 4);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (5, NULL, '07:30:00', '2026-12-08', 'HAN', 'SGN', 'Economy', 1290000, 'Refunded', '2026-11-30 12:00:00', 5);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (6, '5A', '09:00:00', '2026-12-12', 'HAN', 'SGN', 'Business', 5200000, 'Checked-in', '2026-12-02 09:45:00', 6);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (7, '31D', '09:00:00', '2026-12-12', 'HAN', 'SGN', 'Economy', 2100000, 'Checked-in', '2026-12-06 14:20:00', 7);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (8, '32E', '09:00:00', '2026-12-12', 'HAN', 'SGN', 'Economy', 2100000, 'Paid', '2026-12-09 07:05:00', 8);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (9, '8F', '13:15:00', '2026-12-12', 'SGN', 'DAD', 'Economy', 1190000, 'Checked-in', '2026-12-03 20:00:00', 9);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (10, '9A', '13:15:00', '2026-12-12', 'SGN', 'DAD', 'Economy', 1190000, 'Booked', '2026-12-10 22:40:00', 10);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (11, '2A', '08:40:00', '2026-12-14', 'HAN', 'PQC', 'Business', 4800000, 'Paid', '2026-11-25 11:11:00', 11);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (12, '2C', '08:40:00', '2026-12-14', 'HAN', 'PQC', 'Business', 4800000, 'Paid', '2026-11-25 11:12:00', 12);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (13, '14B', '10:20:00', '2026-12-15', 'SGN', 'HPH', 'Economy', 1650000, 'Paid', '2026-12-04 16:30:00', 13);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (14, '6A', '07:00:00', '2026-12-16', 'SGN', 'VCS', 'Economy', 2350000, 'Paid', '2026-12-01 09:00:00', 14);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (15, '20C', '17:00:00', '2026-12-18', 'DAD', 'HAN', 'Economy', 1750000, 'Booked', '2026-12-11 08:30:00', 15);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (16, '17A', '06:15:00', '2026-12-20', 'SGN', 'CXR', 'Economy', 990000, 'Paid', '2026-12-07 13:13:00', 16);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (17, '4C', '08:00:00', '2026-12-20', 'SGN', 'HAN', 'Business', 5200000, 'Paid', '2026-12-02 09:46:00', 17);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (18, '22A', '08:00:00', '2026-12-20', 'SGN', 'HAN', 'Economy', 2300000, 'Booked', '2026-12-11 07:50:00', 18);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (19, '2D', '23:00:00', '2026-12-20', 'SGN', 'CDG', 'Business', 98000000, 'Paid', '2026-10-15 10:00:00', 19);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (20, '25K', '23:00:00', '2026-12-20', 'SGN', 'CDG', 'Premium Economy', 28500000, 'Paid', '2026-11-10 15:45:00', 20);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (21, '40A', '23:00:00', '2026-12-20', 'SGN', 'CDG', 'Economy', 21900000, 'Paid', '2026-11-12 18:00:00', 21);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (22, '36H', '23:30:00', '2026-12-22', 'HAN', 'CDG', 'Economy', 22500000, 'Paid', '2026-11-30 20:20:00', 22);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (23, '31A', '08:45:00', '2026-12-21', 'SGN', 'SIN', 'Economy', 4200000, 'Paid', '2026-12-05 12:12:00', 23);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (24, '32C', '08:45:00', '2026-12-21', 'SGN', 'SIN', 'Economy', 4200000, 'Cancelled', '2026-12-01 10:10:00', 24);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (25, '15A', '11:35:00', '2026-12-22', 'SGN', 'BKK', 'Economy', 3600000, 'Paid', '2026-12-08 09:30:00', 25);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (26, '45B', '23:45:00', '2026-12-23', 'HAN', 'ICN', 'Economy', 8900000, 'Paid', '2026-12-03 22:22:00', 26);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (27, '46C', '23:45:00', '2026-12-23', 'HAN', 'ICN', 'Economy', 8900000, 'Booked', '2026-12-10 10:00:00', 27);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (28, '22K', '08:00:00', '2026-12-24', 'SGN', 'NRT', 'Economy', 11500000, 'Paid', '2026-11-29 14:00:00', 28);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (29, '33F', '21:00:00', '2026-12-28', 'SGN', 'DOH', 'Economy', 15800000, 'Booked', '2026-12-09 16:16:00', 29);

insert into ticket (tid, seat, time, date, departure, destination, type, price, status, issued_date, pid) values (30, '8A', '23:55:00', '2026-12-30', 'SGN', 'DXB', 'Business', 52000000, 'Paid', '2026-12-06 11:00:00', 30);
