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
        Schema::create('extracted_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('document_type_field_id')->nullable()->constrained()->nullOnDelete();
            $table->string('key', 60);
            $table->string('label', 80);
            $table->string('data_type', 20);
            $table->unsignedSmallInteger('position')->default(0);
            $table->json('columns')->nullable();
            $table->json('ai_value')->nullable();
            $table->json('value')->nullable();
            $table->string('confidence', 10)->nullable();
            $table->text('source_snippet')->nullable();
            $table->json('issues')->nullable();
            $table->boolean('was_edited')->default(false);
            $table->timestamps();

            $table->unique(['document_id', 'key']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('extracted_fields');
    }
};
