<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->timestamp('edited_at')->nullable()->after('sold_at');
        });

        // Mark sales that were edited before this column existed
        DB::statement("
            UPDATE sales SET edited_at = (
                SELECT MAX(created_at) FROM audit_logs
                WHERE model_type = 'Sale' AND model_id = sales.id AND action = 'sale_updated'
            )
        ");
    }

    public function down(): void
    {
        Schema::table('sales', fn (Blueprint $table) => $table->dropColumn('edited_at'));
    }
};
