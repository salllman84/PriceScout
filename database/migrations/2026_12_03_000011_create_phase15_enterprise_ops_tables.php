<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webhook_endpoints', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('provider', 32)->default('generic_json');
            $table->string('url', 1000);
            $table->string('secret', 255)->nullable();
            $table->json('events');
            $table->boolean('is_active')->default(true)->index('idx_webhook_active');
            $table->timestamp('last_triggered_at')->nullable();
            $table->unsignedSmallInteger('last_status_code')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });

        Schema::create('currency_rates', function (Blueprint $table) {
            $table->id();
            $table->string('currency_code', 10)->unique();
            $table->decimal('rate_to_pkr', 10, 4);
            $table->decimal('spread_percent', 5, 2)->default(0.00);
            $table->string('source', 32)->default('manual');
            $table->timestamp('fetched_at')->nullable();
            $table->timestamps();
        });

        Schema::create('brand_aliases', function (Blueprint $table) {
            $table->id();
            $table->string('alias', 100)->unique();
            $table->string('canonical_brand', 100);
            $table->boolean('is_active')->default(true)->index('idx_brand_alias_active');
            $table->timestamps();
        });

        Schema::create('catalog_quarantine_rules', function (Blueprint $table) {
            $table->id();
            $table->string('department_slug', 64)->nullable()->index('idx_quarantine_dept');
            $table->string('category_slug', 64)->nullable()->index('idx_quarantine_cat');
            $table->string('rule_type', 32);
            $table->string('rule_value', 255);
            $table->boolean('is_active')->default(true)->index('idx_quarantine_active');
            $table->timestamps();
        });

        Schema::table('scrape_logs', function (Blueprint $table) {
            $table->unsignedInteger('items_skipped')->default(0)->after('items_failed');
        });

        $now = now();

        DB::table('currency_rates')->insertOrIgnore([
            ['currency_code' => 'GBP', 'rate_to_pkr' => 350.0000, 'spread_percent' => 0.00, 'source' => 'manual', 'fetched_at' => null, 'created_at' => $now, 'updated_at' => $now],
            ['currency_code' => 'USD', 'rate_to_pkr' => 278.5000, 'spread_percent' => 0.00, 'source' => 'manual', 'fetched_at' => null, 'created_at' => $now, 'updated_at' => $now],
            ['currency_code' => 'AED', 'rate_to_pkr' => 75.8000, 'spread_percent' => 0.00, 'source' => 'manual', 'fetched_at' => null, 'created_at' => $now, 'updated_at' => $now],
            ['currency_code' => 'EUR', 'rate_to_pkr' => 302.0000, 'spread_percent' => 0.00, 'source' => 'manual', 'fetched_at' => null, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('brand_aliases')->insertOrIgnore([
            ['alias' => 'mi', 'canonical_brand' => 'Xiaomi', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['alias' => 'redmi', 'canonical_brand' => 'Xiaomi', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['alias' => 'poco', 'canonical_brand' => 'Xiaomi', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['alias' => 'micro-star', 'canonical_brand' => 'MSI', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['alias' => 'msi gaming', 'canonical_brand' => 'MSI', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['alias' => 'asus rog', 'canonical_brand' => 'ASUS', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['alias' => 'hp omen', 'canonical_brand' => 'HP', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['alias' => 'lenovo legion', 'canonical_brand' => 'Lenovo', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        if (DB::table('catalog_quarantine_rules')->count() === 0) {
            DB::table('catalog_quarantine_rules')->insert([
                ['department_slug' => 'mobiles', 'category_slug' => null, 'rule_type' => 'min_price_pkr', 'rule_value' => '8000', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['department_slug' => 'laptops', 'category_slug' => null, 'rule_type' => 'min_price_pkr', 'rule_value' => '25000', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['department_slug' => 'mobiles', 'category_slug' => null, 'rule_type' => 'blocked_keyword', 'rule_value' => 'back cover', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['department_slug' => 'mobiles', 'category_slug' => null, 'rule_type' => 'blocked_keyword', 'rule_value' => 'tempered glass', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['department_slug' => 'mobiles', 'category_slug' => null, 'rule_type' => 'blocked_keyword', 'rule_value' => 'screen protector', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('scrape_logs', function (Blueprint $table) {
            $table->dropColumn('items_skipped');
        });

        Schema::dropIfExists('catalog_quarantine_rules');
        Schema::dropIfExists('brand_aliases');
        Schema::dropIfExists('currency_rates');
        Schema::dropIfExists('webhook_endpoints');
    }
};
