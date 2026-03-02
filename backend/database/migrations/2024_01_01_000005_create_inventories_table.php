<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->integer('quantity')->default(0);
            $table->integer('reserved_quantity')->default(0);
            $table->integer('reorder_level')->default(10);
            $table->integer('reorder_quantity')->default(50);
            $table->string('warehouse_location')->nullable();
            $table->timestamp('last_restocked_at')->nullable();
            $table->integer('predicted_demand')->nullable();
            $table->float('prediction_confidence')->nullable();
            $table->date('next_reorder_date')->nullable();
            $table->timestamps();

            $table->index('tenant_id');
            $table->index('quantity');
            $table->index('reorder_level');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventories');
    }
};
