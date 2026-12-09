<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_opname_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('session_number')->unique();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->date('session_date');
            $table->enum('status', ['draft', 'in_progress', 'completed', 'adjusted'])->default('draft')->index();
            $table->string('title');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('adjusted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('adjusted_at')->nullable();
            $table->integer('total_items_checked')->default(0);
            $table->integer('total_system_stock')->default(0);
            $table->integer('total_physical_stock')->default(0);
            $table->integer('total_discrepancy_units')->default(0);
            $table->decimal('total_discrepancy_value', 14, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('stock_opname_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_opname_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('warehouse_location_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('system_stock')->default(0);
            $table->integer('physical_count')->nullable();
            $table->integer('difference_units')->default(0);
            $table->decimal('cost_price', 12, 2)->default(0);
            $table->decimal('difference_value', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->boolean('is_adjusted')->default(false);
            $table->timestamps();

            $table->unique(
                ['stock_opname_session_id', 'product_variant_id', 'warehouse_location_id'],
                'so_session_variant_loc_unique'
            );
        });

        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('adjustment_number')->unique();
            $table->foreignId('stock_opname_session_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->date('adjustment_date');
            $table->text('reason');
            $table->foreignId('approved_by')->constrained('users')->cascadeOnDelete();
            $table->integer('total_variance_units')->default(0);
            $table->decimal('total_variance_value', 14, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('stock_adjustment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_adjustment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('warehouse_location_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('stock_before');
            $table->integer('stock_after');
            $table->integer('difference'); // after - before
            $table->decimal('cost_price', 12, 2)->default(0);
            $table->decimal('variance_value', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustment_items');
        Schema::dropIfExists('stock_adjustments');
        Schema::dropIfExists('stock_opname_items');
        Schema::dropIfExists('stock_opname_sessions');
    }
};
