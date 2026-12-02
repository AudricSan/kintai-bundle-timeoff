<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Kintai\Bundles\Timeoff\Http\ReglagesController;

// Chargé dans le groupe du noyau : préfixe /extensions/timeoff, noms bundle.timeoff.*, middlewares web, auth et bundle.
// Le dépôt et le traitement des demandes sont les écrans du moteur de demandes du noyau (/demandes).
Route::get('/reglages', [ReglagesController::class, 'afficher'])->middleware('permission:timeoff.configure')->name('reglages');
Route::post('/reglages', [ReglagesController::class, 'enregistrer'])->middleware('permission:timeoff.configure')->name('reglages.enregistrer');
