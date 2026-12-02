<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tables du bundle « congés », dans la base de chaque organisation où il est activé :
 *  - timeoff_demandes : période de chaque demande et son statut, tenus à jour par le bundle (chevauchement, solde, absences) ;
 *  - timeoff_reglages : réglages clé/valeur (quota annuel facultatif).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('timeoff_demandes', function (Blueprint $table) {
            // Identifiant de la demande du noyau : pas de clé étrangère, la table du noyau n'est pas la propriété du bundle.
            $table->unsignedBigInteger('demande_id')->primary();
            $table->unsignedBigInteger('user_id');
            $table->date('debut');
            $table->date('fin');
            $table->string('statut', 20);

            $table->index(['user_id', 'statut', 'debut', 'fin']);
        });

        Schema::create('timeoff_reglages', function (Blueprint $table) {
            $table->string('cle', 60)->primary();
            $table->string('valeur')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timeoff_reglages');
        Schema::dropIfExists('timeoff_demandes');
    }
};
