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
        Schema::create('document_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('slug', 100);
            $table->text('description')->nullable();
            $table->string('builtin_key', 40)->nullable();
            $table->unsignedSmallInteger('minutes_per_document')->default(5);
            $table->json('business_rules')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'slug']);
            $table->unique(['user_id', 'builtin_key']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_types');
    }
};
