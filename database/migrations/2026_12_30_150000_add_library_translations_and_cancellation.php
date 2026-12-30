<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('name_en', 100)->nullable()->change();
        });
        Schema::table('authors', function (Blueprint $table) {
            $table->string('name_en', 120)->nullable();
            $table->text('bio_en')->nullable();
        });
        Schema::table('books', function (Blueprint $table) {
            $table->string('title_en', 200)->nullable();
            $table->text('description_en')->nullable();
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('status', ['preparing', 'sent', 'received', 'cancelled'])->default('preparing')->change();
        });
        // Existing payment history provides the actual timestamp; never guess from creation time.
        DB::table('orders')->where('payment_status', 'paid')->whereNull('paid_at')->orderBy('id')->chunkById(200, function ($orders) {
            foreach ($orders as $order) {
                $paidAt = DB::table('order_status_histories')->where('order_id', $order->id)
                    ->where('field', 'payment_status')->where('to_value', 'paid')->max('created_at');
                if ($paidAt !== null) {
                    DB::table('orders')->where('id', $order->id)->whereNull('paid_at')->update(['paid_at' => $paidAt]);
                }
            }
        });
    }

    public function down(): void
    {
        // Reverting would discard merchant-entered translations or invalidate recorded cancellations.
        throw new RuntimeException('This additive migration must not be rolled back after use.');
    }
};
