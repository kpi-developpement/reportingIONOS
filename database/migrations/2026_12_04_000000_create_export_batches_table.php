<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Totaux des exports, copiés depuis export_batches du serveur interne (même id).
     * Seules les colonnes lues par l'espace utilisateur : pas de lignes détaillées, pas de fichiers.
     */
    public function up(): void
    {
        Schema::create('export_batches', function (Blueprint $table) {
            $table->id();
            $table->string('societe', 20);
            $table->string('type', 10);
            $table->string('original_filename');
            $table->unsignedBigInteger('row_count')->default(0);
            $table->decimal('total', 18, 2)->default(0);
            $table->decimal('total_brut', 18, 2)->default(0);
            $table->decimal('materiel', 15, 2)->nullable();
            $table->decimal('cq', 8, 2)->default(100);
            $table->decimal('mt_facture', 15, 2)->nullable();
            $table->longText('period_totals')->nullable();
            $table->timestamps();

            $table->index(['societe', 'type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('export_batches');
    }
};
