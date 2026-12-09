<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_opname_sessions', function (Blueprint $table) {
            $table->foreignId('warehouse_location_id')
                ->nullable()
                ->after('warehouse_id')
                ->constrained('warehouse_locations')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('stock_opname_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('warehouse_location_id');
        });
    }
};
