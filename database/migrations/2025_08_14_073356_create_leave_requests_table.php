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
        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->date('leave_start')->nullable();
            $table->date('leave_date')->nullable();
            $table->date('leave_end')->nullable();
            $table->time('leave_start_hour')->nullable();
            $table->time('leave_end_hour')->nullable();
            $table->enum('reason', [
                'sick_leave',
                'annual_leave',
                'personal_leave',
                'emergency_leave',
                'maternity_leave',
                'paternity_leave',
                'bereavement_leave',
                'compensatory_leave',
                'other'
            ]);
            $table->text('description');
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');
            $table->datetime('requested_at');
            $table->datetime('approved_at')->nullable();
            $table->enum('type', ['day', 'hour'])->default('day');
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Foreign key constraints
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');

            // Indexes
            $table->index(['user_id', 'status']);
            $table->index(['leave_start', 'leave_end']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leave_requests');
    }
};
