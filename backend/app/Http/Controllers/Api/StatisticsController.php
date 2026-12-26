<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Application;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StatisticsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user('api')->id;

        $rows = $this->getStatistics($userId);

        $byStatus = array_fill_keys(
            Application::STATUSES,
            0
        );

        $byMonth = [];

        foreach ($rows as $row) {
            if (
                $row->bucket === 'status' &&
                array_key_exists($row->label, $byStatus)
            ) {
                $byStatus[$row->label] = (int) $row->total;
            }

            if ($row->bucket === 'month') {
                $byMonth[$row->label] = (int) $row->total;
            }
        }

        ksort($byMonth);

        $monthlyStatistics = [];

        foreach ($byMonth as $month => $total) {
            $monthlyStatistics[] = [
                'month' => $month,
                'total' => $total,
            ];
        }

        return response()->json([
            'data' => [
                'total_applications' => array_sum($byStatus),
                'by_status' => $byStatus,
                'by_month' => $monthlyStatistics,
            ],
        ]);
    }

    private function getStatistics(int $userId): array
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            $monthExpression = "strftime('%Y-%m', tanggal_apply)";
        } else {
            $version = DB::selectOne('SELECT VERSION() AS version');

            if (stripos($version->version, 'TiDB') === false) {
                return DB::select(
                    'CALL sp_statistik_lamaran(?)',
                    [$userId]
                );
            }

            $monthExpression = "DATE_FORMAT(tanggal_apply, '%Y-%m')";
        }

        return DB::select("
            SELECT
                'status' AS bucket,
                status AS label,
                COUNT(*) AS total
            FROM applications
            WHERE user_id = ?
            GROUP BY status

            UNION ALL

            SELECT
                'month' AS bucket,
                {$monthExpression} AS label,
                COUNT(*) AS total
            FROM applications
            WHERE user_id = ?
                AND tanggal_apply IS NOT NULL
            GROUP BY {$monthExpression}
        ", [$userId, $userId]);
    }
}
