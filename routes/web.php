<?php

use App\Http\Controllers\AiUsageController;
use App\Http\Controllers\ApproveDocumentController;
use App\Http\Controllers\BrandingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentFieldsController;
use App\Http\Controllers\DocumentFileController;
use App\Http\Controllers\DocumentTypeController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReceiveWebhookController;
use App\Http\Controllers\RejectDocumentController;
use App\Http\Controllers\ReopenDocumentController;
use App\Http\Controllers\ReprocessDocumentController;
use App\Http\Controllers\RetryWebhookDeliveryController;
use App\Http\Controllers\StartDemoController;
use App\Http\Controllers\WebhookDeliveryController;
use App\Http\Controllers\WebhookInboxController;
use App\Http\Controllers\WebhookSecretController;
use App\Http\Controllers\WebhookSettingsController;
use App\Http\Controllers\WebhookTestController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::post('demo', StartDemoController::class)
    ->middleware(['guest', 'throttle:demo-accounts'])
    ->name('demo.start');

Route::post('webhook-inbox/{token}', ReceiveWebhookController::class)
    ->middleware('throttle:webhook-inbox')
    ->name('webhook-inbox.receive');

Route::middleware('auth')->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::resource('document-types', DocumentTypeController::class)->except('show');
    Route::put('document-types/{document_type}/webhook', WebhookSettingsController::class)->name('document-types.webhook.update');
    Route::post('document-types/{document_type}/webhook/secret', WebhookSecretController::class)->name('document-types.webhook.secret');
    Route::post('document-types/{document_type}/webhook/test', WebhookTestController::class)
        ->middleware('throttle:demo-actions')
        ->name('document-types.webhook.test');

    Route::get('exports', [ExportController::class, 'index'])->name('exports.index');
    Route::get('exports/download', [ExportController::class, 'download'])->name('exports.download');

    Route::get('webhooks', [WebhookDeliveryController::class, 'index'])->name('webhooks.index');
    Route::post('webhooks/{delivery}/retry', RetryWebhookDeliveryController::class)->name('webhooks.retry');
    Route::get('webhooks/inbox', [WebhookInboxController::class, 'show'])->name('webhooks.inbox');
    Route::delete('webhooks/inbox', [WebhookInboxController::class, 'destroy'])->name('webhooks.inbox.clear');

    Route::get('documents/upload', [DocumentController::class, 'create'])->name('documents.create');
    Route::resource('documents', DocumentController::class)
        ->only(['index', 'store', 'show', 'destroy'])
        ->middlewareFor('store', 'throttle:demo-actions');
    Route::get('documents/{document}/file', DocumentFileController::class)->name('documents.file');
    Route::post('documents/{document}/reprocess', [ReprocessDocumentController::class, 'store'])
        ->middleware('throttle:demo-actions')
        ->name('documents.reprocess');
    Route::put('documents/{document}/fields', DocumentFieldsController::class)->name('documents.fields.update');
    Route::post('documents/{document}/approve', ApproveDocumentController::class)->name('documents.approve');
    Route::post('documents/{document}/reject', RejectDocumentController::class)->name('documents.reject');
    Route::post('documents/{document}/reopen', ReopenDocumentController::class)->name('documents.reopen');

    Route::get('admin/usage', AiUsageController::class)->name('admin.usage');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('settings/branding', [BrandingController::class, 'edit'])->name('branding.edit');
    Route::put('settings/branding', [BrandingController::class, 'update'])->name('branding.update');
});
