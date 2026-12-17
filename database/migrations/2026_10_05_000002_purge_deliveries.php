<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        if (Schema::hasTable('inventory_logs') && Schema::hasColumn('inventory_logs', 'delivery_id')) {
            // Look up the actual FK constraint name instead of hardcoding it,
            // since MySQL may name it differently across environments.
            $fk = DB::selectOne("
                SELECT CONSTRAINT_NAME
                FROM information_schema.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME   = 'inventory_logs'
                  AND COLUMN_NAME  = 'delivery_id'
                  AND REFERENCED_TABLE_NAME IS NOT NULL
                LIMIT 1
            ");

            if ($fk) {
                DB::statement("ALTER TABLE `inventory_logs` DROP FOREIGN KEY `{$fk->CONSTRAINT_NAME}`, DROP COLUMN `delivery_id`");
            } else {
                Schema::table('inventory_logs', function (Blueprint $table) { $table->dropColumn('delivery_id'); });
            }
        }

        Schema::dropIfExists('delivery_items');
        Schema::dropIfExists('deliveries');
    }

    public function down(): void {
        // Legacy tables are intentionally not recreated.
    }
};
