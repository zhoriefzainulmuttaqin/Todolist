<?php

use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ConnectController;
use App\Http\Controllers\DirectiveController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\WeeklyReportController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/tasks?view=today');
Route::get('integrations/openapi.json', [ConnectController::class, 'openApi'])->name('connect.openapi');

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:6,1');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    // Tasks
    Route::middleware('permission:tasks.view')->group(function () {
        Route::get('directives', [DirectiveController::class, 'index'])->name('directives.index');
        Route::get('directives/import', [DirectiveController::class, 'create'])->middleware('permission:tasks.create')->name('directives.create');
        Route::post('directives/import', [DirectiveController::class, 'store'])->middleware('permission:tasks.create')->name('directives.store');
        Route::get('directives/{id}', [DirectiveController::class, 'show'])->whereNumber('id')->name('directives.show');
        Route::get('directives/{id}/review', [DirectiveController::class, 'review'])->whereNumber('id')->middleware('permission:tasks.create')->name('directives.review');
        Route::patch('directives/{id}/review', [DirectiveController::class, 'updateDraft'])->whereNumber('id')->middleware('permission:tasks.create')->name('directives.draft.update');
        Route::post('directives/{id}/publish', [DirectiveController::class, 'publish'])->whereNumber('id')->middleware('permission:tasks.create')->name('directives.publish');
        Route::post('directives/{id}/revision', [DirectiveController::class, 'revise'])->whereNumber('id')->middleware('permission:tasks.create')->name('directives.revise');
        Route::delete('directives/{id}/revision', [DirectiveController::class, 'cancelRevision'])->whereNumber('id')->middleware('permission:tasks.create')->name('directives.revision.cancel');
        Route::get('projects', [ProjectController::class, 'index'])->name('projects.index');
        Route::post('projects', [ProjectController::class, 'store'])->middleware('permission:tasks.create')->name('projects.store');
        Route::patch('projects/{project}', [ProjectController::class, 'update'])->whereNumber('project')->middleware('permission:tasks.update')->name('projects.update');
        Route::get('tasks/archive', [TaskController::class, 'archive'])->name('tasks.archive');
        Route::get('tasks/signature', [TaskController::class, 'signature'])->name('tasks.signature');
        Route::delete('tasks/completed', [TaskController::class, 'clearCompleted'])->name('tasks.clear');
        Route::get('tasks', [TaskController::class, 'index'])->name('tasks.index');
        Route::post('tasks', [TaskController::class, 'store'])->middleware('permission:tasks.create')->name('tasks.store');
        Route::get('tasks/{task}', [TaskController::class, 'show'])->whereNumber('task')->name('tasks.show');
        Route::get('tasks/{task}/edit', [TaskController::class, 'edit'])->name('tasks.edit');
        Route::put('tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
        Route::get('tasks/{task}/history', [TaskController::class, 'history'])->name('tasks.history');
        Route::patch('tasks/{task}/status', [TaskController::class, 'status'])->name('tasks.status');
        Route::patch('tasks/{task}/due-date', [TaskController::class, 'reschedule'])->name('tasks.reschedule');
        Route::patch('tasks/{task}/focus', [TaskController::class, 'focus'])->name('tasks.focus');
        Route::patch('tasks/{task}/restore', [TaskController::class, 'restore'])->name('tasks.restore');
        Route::patch('tasks/{task}/toggle', [TaskController::class, 'toggle'])->name('tasks.toggle');
        Route::patch('tasks/{task}/completions/{activity}/undo', [TaskController::class, 'undoCompletion'])->whereNumber('activity')->name('tasks.completion.undo');
        Route::patch('tasks/{task}/evidence', [TaskController::class, 'storeEvidence'])->name('tasks.evidence.store');
        Route::delete('tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');
        Route::get('reports/weekly', WeeklyReportController::class)->name('reports.weekly');
    });

    // AI connector (per-user token)
    Route::middleware('permission:mcp.use')->group(function () {
        Route::get('connect', [ConnectController::class, 'show'])->name('connect');
        Route::post('connect/token', [ConnectController::class, 'regenerate'])->name('connect.token');
        Route::delete('connect/token', [ConnectController::class, 'revoke'])->name('connect.revoke');
    });

    // Administration
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', UserController::class)->except('show')->middleware('permission:users.manage');
        Route::resource('roles', RoleController::class)->only(['index', 'store', 'update', 'destroy'])
            ->middleware('permission:roles.manage');
    });
});
