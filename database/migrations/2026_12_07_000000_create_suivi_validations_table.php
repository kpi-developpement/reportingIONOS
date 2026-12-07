<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * « MT validé VF » du suivi mensuel (RACC, SAV, B2B RACC, B2B SAV), une ligne par
     * société / type / mois. Copié depuis suivi_mensuels du serveur interne (même id),
     * montants déjà convertis en nombres et MT validé VF déjà calculé.
     */
    public function up(): void
    {
        Schema::create('suivi_validations', function (Blueprint $table) {
            $table->id();
            $table->string('societe', 20);
            $table->string('type', 20);
            $table->unsignedSmallInteger('annee');
            $table->unsignedTinyInteger('mois');
            $table->decimal('mt_attachement', 15, 2)->nullable();
            $table->decimal('montant_facture', 15, 2)->nullable();
            $table->decimal('delta_vf', 15, 2)->nullable();
            $table->decimal('delta_lie', 15, 2)->nullable();
            $table->decimal('delta_wsf', 15, 2)->nullable();
            $table->decimal('mt_valide_vf', 15, 2)->nullable();
            $table->string('etat', 20)->nullable();

            $table->index(['societe', 'annee']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suivi_validations');
    }
};
