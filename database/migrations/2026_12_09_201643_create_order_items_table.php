<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // جدول الفاتورة
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('quantity');
            $table->decimal('unit_price', 10, 2);
            $table->date('return_date');
            $table->timestamp('returned_at')->nullable();
            $table->date('last_reminded_at')->nullable();
            $table->timestamps();

            $table->unique(['order_id', 'book_id']);
            $table->index(['return_date', 'returned_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
