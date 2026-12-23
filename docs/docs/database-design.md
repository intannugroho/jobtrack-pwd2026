# Database Design & Audit — JobTrack

## Ringkasan Skema
- Tabel utama: `users`, `companies`, `applications`, `interviews`, `tags`, `application_tags`.
- Referensi migrasi: `backend/database/migrations/` dan model di `backend/app/Models/`.

## Stored Procedure Statistik
- Prosedur: `sp_statistik_lamaran` (`2026_12_05_160908_create_application_statistics_procedure.php`).
- Catatan: ada guard untuk driver `mysql`/`mariadb`; perlu dipastikan bagian `down()` membersihkan prosedur dengan `DROP PROCEDURE IF EXISTS`.

## Catatan Audit & Tindak Lanjut
- Cek kesesuaian kolom/relasi dengan `DatabaseSeeder.php` dan endpoint API terkait.
