<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('whatsapp_notifications_enabled')->default(false);
            $table->timestamp('whatsapp_verified_at')->nullable();
        });

        Schema::create('phone_otp_challenges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('purpose', 32);
            $table->string('phone', 20);
            $table->string('nonce', 64);
            $table->string('code_hash', 64);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('delivery_attempted_at')->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamps();
            $table->unique(['user_id', 'purpose']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phone_otp_challenges');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['whatsapp_notifications_enabled', 'whatsapp_verified_at']);
        });
    }
};
