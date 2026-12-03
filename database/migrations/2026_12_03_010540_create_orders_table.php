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
        Schema::create('orders', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');

            $table->id();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->string('email');
            $table->unsignedTinyInteger('quantity');
            $table->unsignedInteger('total_price');
            $table->timestamps();

            $table->unique(['event_id', 'email'], 'orders_event_id_email_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
