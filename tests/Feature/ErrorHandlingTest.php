<?php

namespace Tests\Feature;

use App\Models\AnalysisRule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ErrorHandlingTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_form_on_put_redirects_with_303_so_browser_switches_to_get(): void
    {
        // В тестах CSRF-проверка отключена, поэтому исключение бросает сам маршрут.
        Route::middleware('web')->put('/_test/expired', fn () => throw new TokenMismatchException);

        $this->from('/rules')
            ->put('/_test/expired')
            ->assertStatus(303)
            ->assertRedirect('/rules')
            ->assertSessionHas('error');
    }

    public function test_errors_are_rendered_by_the_app_error_page_when_debug_is_off(): void
    {
        config(['app.debug' => false]);
        $analyst = User::factory()->create();
        $rule = AnalysisRule::factory()->create();

        $this->actingAs($analyst)->get('/dialogs/999999')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404));

        $this->actingAs($analyst)->get("/rules/{$rule->id}/edit")
            ->assertForbidden()
            ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 403));
    }

    public function test_flash_messages_carry_an_id_only_when_present(): void
    {
        $admin = User::factory()->admin()->create();
        $rule = AnalysisRule::factory()->create();

        $this->actingAs($admin)->get('/rules')
            ->assertInertia(fn (Assert $page) => $page->where('flash.id', null));

        $this->actingAs($admin)
            ->withSession(['success' => 'Готово'])
            ->get('/rules')
            ->assertInertia(fn (Assert $page) => $page
                ->where('flash.success', 'Готово')
                ->where('flash.id', fn ($id) => is_string($id) && $id !== '')
            );
    }
}
