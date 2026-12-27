<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private function supportsStoredProcedure(): bool
    {
        if (! in_array(DB::connection()->getDriverName(), [
            'mysql',
            'mariadb',
        ], true)) {
            return false;
        }

        $version = DB::selectOne('SELECT VERSION() AS version');

        return stripos($version->version, 'TiDB') === false;
    }

    public function up(): void
    {
        if (! $this->supportsStoredProcedure()) {
            return;
        }

        DB::unprepared("
            CREATE PROCEDURE sp_statistik_lamaran(
                IN p_user_id BIGINT UNSIGNED
            )
            SQL SECURITY INVOKER
            READS SQL DATA
            BEGIN
                SELECT
                    'status' AS bucket,
                    status AS label,
                    COUNT(*) AS total
                FROM applications
                WHERE user_id = p_user_id
                GROUP BY status

                UNION ALL

                SELECT
                    'month' AS bucket,
                    DATE_FORMAT(tanggal_apply, '%Y-%m') AS label,
                    COUNT(*) AS total
                FROM applications
                WHERE user_id = p_user_id
                    AND tanggal_apply IS NOT NULL
                GROUP BY DATE_FORMAT(tanggal_apply, '%Y-%m');
            END
        ");
    }

    public function down(): void
    {
        if (! $this->supportsStoredProcedure()) {
            return;
        }

        DB::unprepared(
            'DROP PROCEDURE IF EXISTS sp_statistik_lamaran'
        );
    }
};