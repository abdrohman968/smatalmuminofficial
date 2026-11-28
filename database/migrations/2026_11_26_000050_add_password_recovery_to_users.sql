-- Salinan password awal yang dienkripsi agar admin dapat memberitahukan kembali
-- password siswa/guru tanpa mereset akun. Hash password tetap satu arah.
ALTER TABLE users
    ADD COLUMN password_recovery VARCHAR(512) NULL AFTER password_hash;
