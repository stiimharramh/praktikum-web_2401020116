USE praktikum_web_2401020116;

INSERT INTO program_studi (nama_prodi) VALUES
('Teknik Informatika'),
('Teknik Sipil');

INSERT INTO mahasiswa
(nim, nama, email, usia, program_studi_id)
VALUES
('2401020101', 'Rina Amelia', 'rina.amelia@gmail.com', 20, 1),
('2401020102', 'Fajar Ramadhan', 'fajar.ramadhan@gmail.com', 21, 1),
('2401020103', 'Nadia Putri', 'nadia.putri@gmail.com', 19, 2),
('2401020199', 'Data Sementara', 'sementara@gmail.com', 20, 2);

UPDATE mahasiswa
SET email = 'rina.amelia2005@gmail.com'
WHERE nim = '2401020101';

DELETE FROM mahasiswa
WHERE nim = '2401020199';

SELECT
    m.nim,
    m.nama,
    m.email,
    m.usia,
    p.nama_prodi
FROM mahasiswa AS m
JOIN program_studi AS p
    ON p.id = m.program_studi_id
ORDER BY m.nim;