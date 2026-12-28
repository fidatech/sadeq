<?php

namespace Tests\Feature;

use App\Http\Middleware\OncePerForm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** A form that arrives twice is saved once; a corrected or different one is saved. */
class OncePerFormTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = '0123456789abcdef0123456789abcdef';

    private int $saved = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Route::middleware('web')->post('/once-test', function (Request $request) {
            $this->assertFalse($request->has(OncePerForm::FIELD));
            $request->validate(['amount' => 'required|numeric']);
            if ($request->input('amount') > 1000) {
                return redirect('/dashboard')->with('error', 'Too much');
            }
            $this->saved++;

            return $request->expectsJson() ? response()->json(['id' => $this->saved], 201) : redirect('/dashboard')->with('success', 'Saved');
        });
    }

    public function test_the_same_form_is_saved_once(): void
    {
        $this->actingAs(\App\Models\User::first());
        $form = ['amount' => '100', '_once' => self::KEY];
        $this->post('/once-test', $form)->assertRedirectContains('/dashboard');
        $this->post('/once-test', $form)->assertRedirectContains('/dashboard')->assertSessionHas('success', __('ui.already_saved'));
        $this->assertSame(1, $this->saved);
    }

    public function test_other_values_or_another_key_are_other_papers(): void
    {
        $this->actingAs(\App\Models\User::first());
        $this->post('/once-test', ['amount' => '100', '_once' => self::KEY]);
        $this->post('/once-test', ['amount' => '200', '_once' => self::KEY]);
        $this->post('/once-test', ['amount' => '100', '_once' => strrev(self::KEY)]);
        $this->assertSame(3, $this->saved);
    }

    public function test_a_refused_form_is_not_remembered(): void
    {
        $this->actingAs(\App\Models\User::first());
        foreach (['', '5000'] as $amount) {
            $this->from('/dashboard')->post('/once-test', ['amount' => $amount, '_once' => self::KEY]);
            $again = $this->from('/dashboard')->post('/once-test', ['amount' => $amount, '_once' => self::KEY]);
            $amount === '' ? $again->assertSessionHasErrors('amount') : $again->assertSessionHas('error', 'Too much');
        }
        $this->post('/once-test', ['amount' => '100', '_once' => self::KEY])->assertSessionMissing('error');
        $this->assertSame(1, $this->saved);
    }

    public function test_the_pop_up_gets_its_first_answer_again(): void
    {
        $this->actingAs(\App\Models\User::first());
        $form = ['amount' => '100', '_once' => self::KEY];
        $this->postJson('/once-test', $form)->assertCreated()->assertJson(['id' => 1]);
        $this->postJson('/once-test', $form)->assertCreated()->assertJson(['id' => 1]);
        $this->assertSame(1, $this->saved);
    }

    public function test_a_copy_that_arrives_while_the_first_is_being_saved_waits(): void
    {
        $this->actingAs(\App\Models\User::first());
        Route::middleware('web')->post('/once-test-slow', function (Request $request) {
            // the copy arrives here, before the first one has answered
            $copy = $request->duplicate();
            $copy->setUserResolver($request->getUserResolver());
            $copy->request->set(OncePerForm::FIELD, self::KEY);

            return (new OncePerForm)->handle($copy, function () {
                $this->saved++;

                return response()->json([]);
            });
        });
        $this->postJson('/once-test-slow', ['amount' => '100', '_once' => self::KEY])->assertStatus(409);
        $this->assertSame(0, $this->saved);
    }

    public function test_two_people_do_not_share_a_key(): void
    {
        $this->actingAs(\App\Models\User::first());
        $this->post('/once-test', ['amount' => '100', '_once' => self::KEY]);
        $other = \App\Models\User::first()->replicate();
        $other->forceFill(['username' => 'other', 'email' => 'other@test.test'])->save();
        $this->actingAs($other);
        $this->post('/once-test', ['amount' => '100', '_once' => self::KEY]);
        $this->assertSame(2, $this->saved);
    }
}
