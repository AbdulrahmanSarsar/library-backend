<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('babel_shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->string('reference', 40)->unique();
            $table->string('state', 20);
            $table->string('awb', 96)->nullable()->unique();
            $table->unsignedSmallInteger('weight_kg');
            $table->string('pickup_type', 10);
            $table->decimal('cod_amount', 10, 2);
            $table->boolean('is_new_syp');
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->string('carrier_status', 40)->nullable();
            $table->timestamp('tracking_checked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('babel_shipments');
    }
};
