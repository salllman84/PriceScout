<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('search_logs', function (Blueprint $table) {
            $table->id();
            $table->string('query', 255);
            $table->string('normalized_query', 255);
            $table->unsignedInteger('results_count')->default(0);
            $table->string('department_slug', 64)->nullable();
            $table->unsignedBigInteger('budget_max')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('normalized_query', 'idx_search_logs_norm_query');
            $table->index('created_at', 'idx_search_logs_created_at');
            $table->index(['results_count', 'created_at'], 'idx_search_logs_zero_date');
        });

        Schema::create('search_synonyms', function (Blueprint $table) {
            $table->id();
            $table->string('term', 100)->unique();
            $table->string('replacement', 150);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('is_active', 'idx_search_synonyms_active');
        });

        $now = now();
        $defaults = [
            ['term' => 'grafic card', 'replacement' => 'graphics card'],
            ['term' => 'vga', 'replacement' => 'gpu'],
            ['term' => 'handsfree', 'replacement' => 'earphones'],
            ['term' => 'mobail', 'replacement' => 'mobile'],
            ['term' => 'laptap', 'replacement' => 'laptop'],
            ['term' => 'ssd nvme', 'replacement' => 'nvme ssd'],
        ];

        $rows = array_map(fn (array $row): array => [
            'term' => $row['term'],
            'replacement' => $row['replacement'],
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ], $defaults);

        DB::table('search_synonyms')->insertOrIgnore($rows);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('search_synonyms');
        Schema::dropIfExists('search_logs');
    }
};
