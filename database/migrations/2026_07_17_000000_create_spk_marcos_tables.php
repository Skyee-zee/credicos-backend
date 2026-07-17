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
        // Tabel Kriteria
        Schema::create('criterias', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Contoh: Pendapatan, Uang Muka, Jumlah Tanggungan
            $table->enum('type', ['benefit', 'cost']); 
            $table->float('weight'); // Bobot kriteria
            $table->timestamps();
        });

        // Tabel Nasabah (Alternatif)
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('nik')->unique();
            $table->string('phone')->nullable();
            $table->timestamps();
        });

        // Tabel Evaluasi (Nilai Matriks Keputusan)
        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('criteria_id')->constrained('criterias')->cascadeOnDelete();
            $table->float('value'); // Nilai asli dari nasabah untuk kriteria tertentu
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evaluations');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('criterias');
    }
};