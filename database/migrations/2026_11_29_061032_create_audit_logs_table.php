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
    Schema::create('audit_logs', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
        $table->string('aksi'); // contoh: login_success, login_failed, delete_spj, update_spj
        $table->text('deskripsi'); // detail aktivitas
        $table->string('ip_address', 45)->nullable();
        $table->string('user_agent')->nullable(); // info browser/device
        $table->json('metadata')->nullable(); // data tambahan (misal data yg diubah)
        $table->timestamps();
    });
}   

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
