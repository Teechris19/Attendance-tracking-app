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
        Schema::create('attendance_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->onDelete('cascade');
            $table->string('name');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->integer('grace_period_minutes')->default(15);
            $table->boolean('require_checkin')->default(1);
            $table->boolean('require_checkout')->default(0);
            $table->boolean('allow_self_checkin')->default(1);
            $table->boolean('is_active')->default(1);
            $table->json('day_of_week')->nullable(); // ["Monday", "Wednesday", ...]
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->index('organization_id');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_rules');
    }
};
