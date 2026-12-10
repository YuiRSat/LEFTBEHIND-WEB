<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('local_sensor_scans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('device_id', 120)->index();
            $table->double('distance_cm')->nullable();
            $table->double('threshold_cm')->default(20);
            $table->boolean('present')->default(false);
            $table->string('source', 20)->default('supabase');
            $table->string('remote_id', 64)->nullable();
            $table->timestamp('scanned_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['source', 'remote_id']);
            $table->index(['processed_at', 'id']);
        });

        Schema::create('sensor_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('device_id', 120);
            $table->string('label')->nullable();
            $table->foreignId('belonging_id')->nullable()->constrained()->nullOnDelete();
            $table->double('threshold_cm')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'device_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sensor_devices');
        Schema::dropIfExists('local_sensor_scans');
    }
};
