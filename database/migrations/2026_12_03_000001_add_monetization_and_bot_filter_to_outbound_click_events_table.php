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
        Schema::table('outbound_click_events', function (Blueprint $table) {
            $table->string('channel', 32)->default('utm_referral')->after('product_id');
            $table->boolean('is_valid_billable')->default(true)->after('channel');
            $table->string('filter_reason', 64)->nullable()->after('is_valid_billable');
            $table->string('ip_hash', 64)->nullable()->after('filter_reason');

            $table->index(['is_valid_billable', 'clicked_at'], 'idx_click_events_billable_date');
            $table->index(['channel', 'clicked_at'], 'idx_click_events_channel_date');
            $table->index(['store_listing_id', 'ip_hash', 'clicked_at'], 'idx_click_events_dedupe');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('outbound_click_events', function (Blueprint $table) {
            $table->dropIndex('idx_click_events_billable_date');
            $table->dropIndex('idx_click_events_channel_date');
            $table->dropIndex('idx_click_events_dedupe');
            $table->dropColumn(['channel', 'is_valid_billable', 'filter_reason', 'ip_hash']);
        });
    }
};
