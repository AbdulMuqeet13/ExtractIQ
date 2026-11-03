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
        Schema::table('document_types', function (Blueprint $table) {
            $table->boolean('webhook_enabled')->default(false)->after('business_rules');
            $table->string('webhook_url', 2048)->nullable()->after('webhook_enabled');
            $table->text('webhook_secret')->nullable()->after('webhook_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('document_types', function (Blueprint $table) {
            $table->dropColumn(['webhook_enabled', 'webhook_url', 'webhook_secret']);
        });
    }
};
