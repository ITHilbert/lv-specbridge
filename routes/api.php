<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use ITHilbert\SpecBridge\Domain\ActionId;
use ITHilbert\SpecBridge\Http\Controllers\ActionController;
use ITHilbert\SpecBridge\Http\Controllers\ActionListController;
use ITHilbert\SpecBridge\Http\Controllers\PreviewController;
use ITHilbert\SpecBridge\Http\Controllers\ResolveController;
use ITHilbert\SpecBridge\Http\Controllers\SpecController;
use ITHilbert\SpecBridge\Http\Controllers\SpecListController;
use ITHilbert\SpecBridge\Http\Controllers\StatusController;
use ITHilbert\SpecBridge\Http\Controllers\TemplateController;

/*
 * Wird vom SpecBridgeServiceProvider mit Präfix, Namen "specbridge.*" und den
 * Middlewares EnsureSpecBridgeIsActive + GuardExtensionRequest geladen –
 * bewusst ohne die "web"-Gruppe (keine Session, kein CSRF, keine Auth-Redirects).
 */

Route::get('status', StatusController::class)->name('status');
Route::get('resolve', ResolveController::class)->name('resolve');
Route::get('specs', SpecListController::class)->name('specs.index');
Route::get('spec', [SpecController::class, 'show'])->name('spec.show');
Route::put('spec', [SpecController::class, 'update'])->name('spec.update');
Route::post('spec', [SpecController::class, 'store'])->name('spec.store');
Route::post('preview', PreviewController::class)->name('preview');
Route::get('actions', ActionListController::class)->name('actions.index');
Route::get('actions/{id}', ActionController::class)->where('id', ActionId::PATTERN)->name('actions.show');
Route::post('template', TemplateController::class)->name('template');
