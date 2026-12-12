<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Task;
use App\Policies\CategoryPolicy;
use App\Policies\TaskPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Task::class, TaskPolicy::class);
        Gate::policy(Category::class, CategoryPolicy::class);
        Paginator::useBootstrapFive();

        \Illuminate\Support\Facades\View::composer('layouts.app', function ($view) {
            $user = request()->user();
            if (! $user) {
                return;
            }

            $today = today()->toDateString();
            $counts = $user->tasks()->where('is_completed', false)
                ->selectRaw('COUNT(CASE WHEN due_date < ? THEN 1 END) AS overdue', [$today])
                ->selectRaw('COUNT(CASE WHEN due_date < ? THEN 1 END) AS due_today', [today()->addDay()->toDateString()])
                ->selectRaw('COUNT(CASE WHEN due_date IS NULL THEN 1 END) AS inbox')
                ->toBase()->first();

            $view->with([
                'overdueCount' => $counts->overdue,
                'todayCount' => $counts->due_today,
                'inboxCount' => $counts->inbox,
            ]);
        });
    }
}
