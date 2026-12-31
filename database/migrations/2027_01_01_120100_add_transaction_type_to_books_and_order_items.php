<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        // Existing catalog entries and historical order lines continue to be rentals.
        Schema::table('books', function (Blueprint $table) {
            $table->enum('transaction_type', ['rent', 'sale'])->default('rent');
        });
        Schema::table('order_items', function (Blueprint $table) {
            $table->enum('transaction_type', ['rent', 'sale'])->default('rent');
            $table->date('return_date')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Removing the snapshot would turn sales into rentals and invalidate
        // their missing return dates. Preserve historical records.
        throw new RuntimeException('This additive migration must not be rolled back after use.');
    }
};
