<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pertanyaans', function (Blueprint $table) {
            // Tambahkan kolom jika belum ada
            if (!Schema::hasColumn('pertanyaans', 'kriteria_1_id')) {
                $table->unsignedBigInteger('kriteria_1_id')->after('id');
            }
            if (!Schema::hasColumn('pertanyaans', 'kriteria_2_id')) {
                $table->unsignedBigInteger('kriteria_2_id')->after('kriteria_1_id');
            }
            if (Schema::hasColumn('pertanyaans', 'pertanyaan')) {
                $table->renameColumn('pertanyaan', 'teks_pertanyaan');
            } elseif (!Schema::hasColumn('pertanyaans', 'teks_pertanyaan')) {
                $table->text('teks_pertanyaan')->after('kriteria_2_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pertanyaans', function (Blueprint $table) {
            $table->dropColumn(['kriteria_1_id', 'kriteria_2_id', 'teks_pertanyaan']);
        });
    }
};