<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Master Data Seeder
 *
 * Mengisi record default "unassigned" (id = 1) untuk semua tabel master
 * employee. Id 1 dipakai EmployeeDefault sebagai penanda "belum di-assign"
 * dan ditolak oleh aturan aktivasi employee — padanan fixtures minimum
 * di proyek Yii3.
 */
final class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $changeLog = [
            'change_log' => [
                'created_at' => null,
                'created_by' => null,
                'deleted_at' => null,
                'deleted_by' => null,
                'updated_at' => null,
                'updated_by' => null,
            ],
        ];

        $statusActive = 1; // RecordStatus::ACTIVE

        // Employee Division
        DB::table('employee_division')->insertOrIgnore([
            'id' => 1,
            'name' => 'Unassigned',
            'code' => 'unassigned',
            'status' => $statusActive,
            'detail_info' => json_encode($changeLog),
            'sync_mdb' => null,
            'lock_version' => 1,
        ]);

        // Employee Position
        DB::table('employee_position')->insertOrIgnore([
            'id' => 1,
            'name' => 'Unassigned',
            'status' => $statusActive,
            'detail_info' => json_encode($changeLog),
            'sync_mdb' => null,
            'lock_version' => 1,
        ]);

        // Employee Type
        DB::table('employee_type')->insertOrIgnore([
            'id' => 1,
            'name' => 'Unassigned',
            'status' => $statusActive,
            'detail_info' => json_encode($changeLog),
            'sync_mdb' => null,
            'lock_version' => 1,
        ]);

        // Employee Grade
        DB::table('employee_grade')->insertOrIgnore([
            'id' => 1,
            'name' => 'Unassigned',
            'level' => 0,
            'status' => $statusActive,
            'detail_info' => json_encode($changeLog),
            'sync_mdb' => null,
            'lock_version' => 1,
        ]);

        // Branch
        DB::table('employee_branches')->insertOrIgnore([
            'id' => 1,
            'name' => 'Head Office',
            'code' => 'HQ',
            'address' => null,
            'branch_type' => 1,
            'attendance_policies_id' => null,
            'work_pattern_id' => null,
            'status' => $statusActive,
            'detail_info' => json_encode([
                'attendance_policies' => null,
                'work_pattern' => null,
                ...$changeLog,
            ]),
            'sync_mdb' => null,
            'lock_version' => 1,
        ]);

        // Reset sequence PostgreSQL agar insert berikutnya tidak bentrok id 1
        foreach ([
            'employee_division',
            'employee_position',
            'employee_type',
            'employee_grade',
            'employee_branches',
        ] as $table) {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement(
                    "SELECT setval(pg_get_serial_sequence('{$table}', 'id'), (SELECT COALESCE(MAX(id), 1) FROM {$table}))"
                );
            }
        }
    }
}
