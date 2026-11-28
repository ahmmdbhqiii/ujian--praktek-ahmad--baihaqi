<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('nis', 30)->unique();
            $table->string('nama', 120);
            $table->string('kelas', 50);
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->string('no_hp', 30)->nullable();
            $table->text('alamat')->nullable();
            $table->timestamps();

            $table->index('kelas');
            $table->index('nama');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};