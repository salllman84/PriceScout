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
        Schema::table('stores', function (Blueprint $table) {
            $table->decimal('cpc_rate_pkr', 8, 2)->default(0.00)->after('affiliate_url_template');
            $table->boolean('is_verified_partner')->default(false)->after('cpc_rate_pkr');
            $table->boolean('use_proxy')->default(false)->after('is_verified_partner');
            $table->string('shipping_summary', 160)->nullable()->after('use_proxy');
            $table->string('warranty_summary', 160)->nullable()->after('shipping_summary');
            $table->string('partner_contact_email', 255)->nullable()->after('warranty_summary');
        });

        Schema::table('scrape_logs', function (Blueprint $table) {
            $table->string('status', 20)->default('success')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('scrape_logs', function (Blueprint $table) {
            $table->enum('status', ['success', 'failed'])->change();
        });

        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn([
                'cpc_rate_pkr',
                'is_verified_partner',
                'use_proxy',
                'shipping_summary',
                'warranty_summary',
                'partner_contact_email',
            ]);
        });
    }
};
