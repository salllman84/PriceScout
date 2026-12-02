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
        Schema::create('comparison_logs', function (Blueprint $table) {
            $table->id();
            $table->string('slug_a', 255);
            $table->string('slug_b', 255);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['slug_a', 'slug_b'], 'idx_comparison_logs_pair');
            $table->index('created_at', 'idx_comparison_logs_created_at');
        });

        Schema::create('price_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('email', 255)->index('idx_price_alerts_email');
            $table->unsignedBigInteger('target_price_pkr');
            $table->string('unsubscribe_token', 64)->unique();
            $table->string('status', 20)->default('active')->index('idx_price_alerts_status');
            $table->timestamp('triggered_at')->nullable();
            $table->unsignedBigInteger('triggered_price_pkr')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'status', 'target_price_pkr'], 'idx_price_alerts_eval');
        });

        Schema::create('buying_guides', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->string('slug', 255)->unique();
            $table->string('department_slug', 64)->nullable()->index('idx_buying_guides_dept');
            $table->text('excerpt');
            $table->longText('body_markdown');
            $table->string('meta_title', 255)->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->string('status', 20)->default('draft')->index('idx_buying_guides_status');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('price_reports', function (Blueprint $table) {
            $table->text('resolution_notes')->nullable()->after('merchant_responded_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('price_reports', function (Blueprint $table) {
            $table->dropColumn('resolution_notes');
        });

        Schema::dropIfExists('buying_guides');
        Schema::dropIfExists('price_alerts');
        Schema::dropIfExists('comparison_logs');
    }
};
