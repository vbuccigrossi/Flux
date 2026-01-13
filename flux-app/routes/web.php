<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\CycleController;
use App\Http\Controllers\RoadmapController;
use App\Http\Controllers\WorkloadController;
use App\Http\Controllers\AutomationController;
use App\Http\Controllers\GitController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\LabelController;
use App\Http\Controllers\SavedViewController;
use App\Http\Controllers\WatcherController;
use App\Http\Controllers\TimeEntryController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Middleware\IsAdmin;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', function () {
    $user = auth()->user();

    // Get user's teams with project count
    $teams = $user->teams()->withCount('projects')->get();

    // Get tickets assigned to this user
    $assignedTickets = \App\Models\Ticket::where('assignee_id', $user->id)
        ->with(['project', 'reporter'])
        ->orderBy('updated_at', 'desc')
        ->limit(10)
        ->get();

    // Get recently updated tickets from user's teams
    $recentActivity = \App\Models\Ticket::whereHas('project.team', function ($query) use ($user) {
        $query->whereHas('users', function ($q) use ($user) {
            $q->where('users.id', $user->id);
        });
    })
    ->with(['project', 'assignee', 'reporter'])
    ->orderBy('updated_at', 'desc')
    ->limit(10)
    ->get();

    return Inertia::render('Dashboard', [
        'teams' => $teams,
        'assignedTickets' => $assignedTickets,
        'recentActivity' => $recentActivity,
    ]);
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Teams
    Route::resource('teams', TeamController::class);
    Route::post('teams/{team}/members', [TeamController::class, 'addMember'])->name('teams.addMember');
    Route::delete('teams/{team}/members/{user}', [TeamController::class, 'removeMember'])->name('teams.removeMember');

    // Projects
    Route::resource('projects', ProjectController::class);

    // Tickets
    Route::resource('tickets', TicketController::class);
    Route::post('tickets/bulk-update', [TicketController::class, 'bulkUpdate'])->name('tickets.bulkUpdate');

    // Boards
    Route::get('projects/{project}/boards/{board}', [BoardController::class, 'show'])->name('boards.show');
    Route::post('projects/{project}/boards', [BoardController::class, 'store'])->name('boards.store');
    Route::patch('projects/{project}/boards/{board}', [BoardController::class, 'update'])->name('boards.update');
    Route::post('projects/{project}/boards/{board}/move-ticket', [BoardController::class, 'moveTicket'])->name('boards.moveTicket');

    // Comments
    Route::post('tickets/{ticket}/comments', [CommentController::class, 'store'])->name('comments.store');
    Route::patch('tickets/{ticket}/comments/{comment}', [CommentController::class, 'update'])->name('comments.update');
    Route::delete('tickets/{ticket}/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');

    // Cycles
    Route::get('projects/{project}/cycles', [CycleController::class, 'index'])->name('cycles.index');
    Route::post('projects/{project}/cycles', [CycleController::class, 'store'])->name('cycles.store');
    Route::get('projects/{project}/cycles/{cycle}', [CycleController::class, 'show'])->name('cycles.show');
    Route::patch('projects/{project}/cycles/{cycle}', [CycleController::class, 'update'])->name('cycles.update');
    Route::delete('projects/{project}/cycles/{cycle}', [CycleController::class, 'destroy'])->name('cycles.destroy');

    // Roadmap
    Route::get('projects/{project}/roadmap', [RoadmapController::class, 'index'])->name('roadmap.index');
    Route::post('projects/{project}/roadmap', [RoadmapController::class, 'store'])->name('roadmap.store');
    Route::patch('projects/{project}/roadmap/{roadmapItem}', [RoadmapController::class, 'update'])->name('roadmap.update');
    Route::delete('projects/{project}/roadmap/{roadmapItem}', [RoadmapController::class, 'destroy'])->name('roadmap.destroy');

    // Workload
    Route::get('projects/{project}/workload', [WorkloadController::class, 'index'])->name('workload.index');

    // Automations
    Route::get('projects/{project}/automations', [AutomationController::class, 'index'])->name('automations.index');
    Route::post('projects/{project}/automations', [AutomationController::class, 'store'])->name('automations.store');
    Route::patch('projects/{project}/automations/{automationRule}', [AutomationController::class, 'update'])->name('automations.update');
    Route::post('projects/{project}/automations/{automationRule}/toggle', [AutomationController::class, 'toggle'])->name('automations.toggle');
    Route::delete('projects/{project}/automations/{automationRule}', [AutomationController::class, 'destroy'])->name('automations.destroy');

    // Git Links
    Route::post('tickets/{ticket}/git-links', [GitController::class, 'store'])->name('git-links.store');

    // Notifications
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.markAsRead');
    Route::post('notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.markAllAsRead');
    Route::delete('notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');
    Route::delete('notifications', [NotificationController::class, 'clearAll'])->name('notifications.clearAll');
    Route::delete('tickets/{ticket}/git-links/{gitLink}', [GitController::class, 'destroy'])->name('git-links.destroy');

    // Search
    Route::get('/search', [SearchController::class, 'index'])->name('search.index');

    // Labels
    Route::get('projects/{project}/labels', [LabelController::class, 'index'])->name('labels.index');
    Route::post('projects/{project}/labels', [LabelController::class, 'store'])->name('labels.store');
    Route::patch('projects/{project}/labels/{label}', [LabelController::class, 'update'])->name('labels.update');
    Route::delete('projects/{project}/labels/{label}', [LabelController::class, 'destroy'])->name('labels.destroy');
    Route::post('tickets/{ticket}/labels', [LabelController::class, 'attachToTicket'])->name('tickets.labels.attach');
    Route::delete('tickets/{ticket}/labels/{label}', [LabelController::class, 'detachFromTicket'])->name('tickets.labels.detach');

    // Watchers
    Route::post('tickets/{ticket}/watch', [WatcherController::class, 'toggle'])->name('tickets.watch.toggle');
    Route::get('tickets/{ticket}/watchers', [WatcherController::class, 'index'])->name('tickets.watchers.index');
    Route::post('tickets/{ticket}/watchers', [WatcherController::class, 'store'])->name('tickets.watchers.store');
    Route::delete('tickets/{ticket}/watchers/{userId}', [WatcherController::class, 'destroy'])->name('tickets.watchers.destroy');

    // Time Tracking
    Route::get('tickets/{ticket}/time-entries', [TimeEntryController::class, 'index'])->name('time-entries.index');
    Route::post('tickets/{ticket}/time-entries', [TimeEntryController::class, 'store'])->name('time-entries.store');
    Route::patch('tickets/{ticket}/time-entries/{timeEntry}', [TimeEntryController::class, 'update'])->name('time-entries.update');
    Route::delete('tickets/{ticket}/time-entries/{timeEntry}', [TimeEntryController::class, 'destroy'])->name('time-entries.destroy');
    Route::post('tickets/{ticket}/time-entries/start', [TimeEntryController::class, 'startTimer'])->name('time-entries.start');
    Route::post('tickets/{ticket}/time-entries/{timeEntry}/stop', [TimeEntryController::class, 'stopTimer'])->name('time-entries.stop');
    Route::get('time-entries/running', [TimeEntryController::class, 'getRunningTimer'])->name('time-entries.running');

    // Saved Views
    Route::get('saved-views', [SavedViewController::class, 'index'])->name('saved-views.index');
    Route::post('saved-views', [SavedViewController::class, 'store'])->name('saved-views.store');
    Route::patch('saved-views/{savedView}', [SavedViewController::class, 'update'])->name('saved-views.update');
    Route::delete('saved-views/{savedView}', [SavedViewController::class, 'destroy'])->name('saved-views.destroy');
    Route::post('saved-views/{savedView}/default', [SavedViewController::class, 'setDefault'])->name('saved-views.setDefault');

    // Analytics
    Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
});

// Admin routes
Route::middleware(['auth', IsAdmin::class])->group(function () {
    Route::get('/admin', [AdminController::class, 'index'])->name('admin.index');
    Route::post('/admin/users/{user}/toggle-admin', [AdminController::class, 'toggleAdmin'])->name('admin.toggleAdmin');
    Route::post('/admin/users/create', [AdminController::class, 'createAdmin'])->name('admin.createAdmin');
    Route::delete('/admin/users/{user}', [AdminController::class, 'deleteUser'])->name('admin.deleteUser');
});

// Webhook endpoint (no auth middleware)
Route::post('/webhooks/github', [GitController::class, 'githubWebhook'])->name('webhooks.github');

require __DIR__.'/auth.php';
