<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->date('date')->index();
            $table->string('type', 32)->index();
            $table->string('party');
            $table->string('description');
            $table->unsignedBigInteger('amount')->default(0);
            $table->boolean('paid')->default(true);
            $table->string('item')->nullable();
            $table->decimal('quantity', 16, 3)->nullable();
            $table->string('unit', 32)->nullable();
            $table->string('block', 64)->nullable();
            $table->string('movement', 8)->nullable();
            $table->string('image_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receipts');
    }
};
