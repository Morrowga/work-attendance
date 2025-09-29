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
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->tinyInteger('clock_in')->default(0);
            $table->time('clock_in_time')->nullable();
            $table->longText('clock_in_description')->nullable();
            $table->integer('total_breaks')->default(0);
            $table->integer('total_hours')->default(0);
            $table->tinyInteger('clock_out')->default(0);
            $table->time('clock_out_time')->nullable();
            $table->longText('clock_out_description')->nullable();
            $table->enum('status', ['work', 'break', 'leave', 'off','holiday','overtime','not_started'])->default('not_started');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'date']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
