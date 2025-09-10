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
        Schema::create('tickets', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('subject');
            $table->text('body');
            $table->enum('status', ['new', 'open', 'pending', 'resolved', 'closed'])->default('new');
            $table->string('category')->nullable();
            $table->text('category_explanation')->nullable();
            $table->decimal('category_confidence', 3, 2)->nullable();
            $table->enum('category_source', ['ai', 'user'])->default('ai');
            $table->text('note')->nullable();
            $table->timestamp('classified_at')->nullable();
            $table->timestamps();

            $table->index(['status']);
            $table->index(['category']);
            $table->index(['created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
