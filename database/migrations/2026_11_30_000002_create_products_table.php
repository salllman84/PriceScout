<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('normalized_title', 500);
            $table->string('brand')->nullable();
            $table->string('model_number')->nullable();
            $table->string('image_url', 1000)->nullable();
            $table->timestamps();

            $table->index(['brand', 'model_number'], 'idx_products_brand_model');
            $table->index('normalized_title', 'idx_products_normalized_title');

            if (Schema::getConnection()->getDriverName() !== 'sqlite') {
                $table->fullText(['normalized_title', 'brand', 'model_number'], 'idx_products_search');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
