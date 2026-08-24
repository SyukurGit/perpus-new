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
        Schema::create('status', function (Blueprint $table) {
            $table->id(); // primary key

            // ID member (string dari API / NIM)
            $table->string('member_id')->index();

            // Nama member (snapshot)
            $table->string('member_name');

            // Status proses
            $table->string('status')->default('pending');

            // Snapshot periode
            $table->string('id_periode')->nullable();

            // Snapshot total denda
            $table->decimal('total_denda', 15, 2)->default(0);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('status');
    }
};
