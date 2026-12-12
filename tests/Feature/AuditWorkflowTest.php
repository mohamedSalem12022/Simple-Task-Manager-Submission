<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuditWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_workflow_and_sidebar_query_cost(): void
    {
        $this->actingAs($user = User::factory()->create());
        $this->post('/tasks', ['title' => 'Review'])->assertRedirect(route('tasks.index'));
        $task = $user->tasks()->firstOrFail();
        $this->put("/tasks/{$task->id}", ['title' => 'Reviewed'])->assertRedirect();
        $this->get('/tasks')->assertOk()->assertSee('Reviewed');
        $this->get('/dashboard')->assertOk();
        DB::enableQueryLog();
        $samples = [];
        for ($i = 0; $i < 9; $i++) {
            DB::flushQueryLog();
            $start = hrtime(true);
            $this->get('/dashboard')->assertOk();
            $samples[] = (hrtime(true) - $start) / 1e6;
        }
        sort($samples);
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();
        fwrite(STDERR, sprintf("dashboard queries=%d median_ms=%.2f peak_php_bytes=%d\n", $queries, $samples[4], memory_get_peak_usage(true)));
        $this->delete("/tasks/{$task->id}")->assertRedirect();
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_category_deletion_preserves_task_and_cleans_pivot(): void
    {
        $this->actingAs($user = User::factory()->create());
        $task = $user->tasks()->create(['title' => 'Keep']);
        $category = $user->categories()->create(['name' => 'Work', 'color' => '#123456']);
        $task->categories()->attach($category);
        DB::enableQueryLog();
        $this->delete("/categories/{$category->id}")->assertRedirect();
        $deletes = collect(DB::getQueryLog())->filter(fn ($q) => str_starts_with(strtolower($q['query']), 'delete'))->count();
        DB::disableQueryLog();
        fwrite(STDERR, "category delete statements=$deletes\n");
        $this->assertDatabaseHas('tasks', ['id' => $task->id]);
        $this->assertDatabaseMissing('category_task', ['category_id' => $category->id]);
    }

    public function test_calendar_rejects_invalid_dates(): void
    {
        $this->actingAs(User::factory()->create())->getJson('/tasks/calendar?start=invalid')->assertUnprocessable();
    }
}
