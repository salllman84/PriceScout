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
        Schema::create('partner_leads', function (Blueprint $table) {
            $table->id();
            $table->string('store_name', 160);
            $table->string('website_url', 500);
            $table->string('contact_name', 120);
            $table->string('contact_email', 255);
            $table->string('contact_phone', 50)->nullable();
            $table->unsignedInteger('monthly_catalog_size')->nullable();
            $table->string('interest_type', 40)->default('store_listing');
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('new')->index('idx_partner_leads_status');
            $table->text('internal_notes')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('partner_leads');
    }
};
