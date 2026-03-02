<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date_checked');
            $table->string('doctor_name')->nullable();
            // Mata kanan (Right)
            $table->decimal('r_sph', 5, 2)->nullable();
            $table->decimal('r_cyl', 5, 2)->nullable();
            $table->decimal('r_axis', 5, 2)->nullable();
            $table->decimal('r_add', 5, 2)->nullable();
            // Mata kiri (Left)
            $table->decimal('l_sph', 5, 2)->nullable();
            $table->decimal('l_cyl', 5, 2)->nullable();
            $table->decimal('l_axis', 5, 2)->nullable();
            $table->decimal('l_add', 5, 2)->nullable();
            // Pupillary Distance
            $table->decimal('pd_right', 4, 1)->nullable();
            $table->decimal('pd_left', 4, 1)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prescriptions');
    }
};
