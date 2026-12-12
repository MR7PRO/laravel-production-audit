<?php

namespace Tests\Feature;

use App\Models\Chirp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ChirpTest extends TestCase
{
    use RefreshDatabase;

    private function publish(User $author, string $message = 'Original'): Chirp
    {
        return $author->chirps()->create(['message' => $message]);
    }

    public function test_guests_must_log_in(): void
    {
        $this->get(route('chirps.index'))->assertRedirect(route('login'));
        $this->post(route('chirps.store'), ['message' => 'Guest'])->assertRedirect(route('login'));
        $this->assertDatabaseCount('chirps', 0);
    }

    public function test_unverified_accounts_are_redirected_to_verification(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->get(route('chirps.index'))->assertRedirect(route('verification.notice'));
        $this->post(route('chirps.store'), ['message' => 'Pending'])->assertRedirect(route('verification.notice'));
        $this->assertDatabaseCount('chirps', 0);
    }

    public function test_owner_policy_allows_update_and_delete_only_for_author(): void
    {
        $author = User::factory()->create();
        $reader = User::factory()->create();
        $chirp = $this->publish($author);
        foreach (['update', 'delete'] as $ability) {
            $this->assertTrue($author->can($ability, $chirp));
            $this->assertFalse($reader->can($ability, $chirp));
        }
    }

    public function test_reader_cannot_open_another_authors_editor(): void
    {
        $chirp = $this->publish(User::factory()->create());
        $this->actingAs(User::factory()->create())->get(route('chirps.edit', $chirp))->assertForbidden();
    }

    public function test_reader_cannot_change_another_authors_message(): void
    {
        $chirp = $this->publish(User::factory()->create());
        $this->actingAs(User::factory()->create())
            ->patch(route('chirps.update', $chirp), ['message' => 'Changed'])->assertForbidden();
        $this->assertSame('Original', $chirp->refresh()->message);
    }

    public function test_reader_cannot_remove_another_authors_message(): void
    {
        $chirp = $this->publish(User::factory()->create());
        $this->actingAs(User::factory()->create())->delete(route('chirps.destroy', $chirp))->assertForbidden();
        $this->assertModelExists($chirp);
    }

    public function test_author_can_create_read_edit_and_delete(): void
    {
        $author = User::factory()->create();
        $text = str_repeat('م', 255);
        $this->actingAs($author)->post(route('chirps.store'), ['message' => $text])
            ->assertRedirect(route('chirps.index'))->assertSessionHasNoErrors();
        $chirp = $author->chirps()->sole();
        $this->get(route('chirps.index'))->assertOk()->assertSeeText($text);
        $this->get(route('chirps.edit', $chirp))->assertOk()->assertSeeText($text);
        $this->patch(route('chirps.update', $chirp), ['message' => 'Updated'])
            ->assertRedirect(route('chirps.index'));
        $this->assertSame('Updated', $chirp->refresh()->message);
        $this->delete(route('chirps.destroy', $chirp))->assertRedirect(route('chirps.index'));
        $this->assertModelMissing($chirp);
    }

    public function test_owner_is_derived_from_the_session_and_text_is_escaped(): void
    {
        $author = User::factory()->create();
        $other = User::factory()->create();
        $message = '<b>Tea & coffee</b>';
        $this->actingAs($author)->post(route('chirps.store'), [
            'message' => $message, 'user_id' => $other->id,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('chirps', ['user_id' => $author->id, 'message' => $message]);
        $this->get(route('chirps.index'))->assertSee($message)->assertDontSee($message, false);
    }

    public function test_invalid_text_cannot_create_or_replace_a_message(): void
    {
        $author = User::factory()->create();
        $chirp = $this->publish($author);
        $this->actingAs($author);
        foreach (['   ', str_repeat('م', 256), ['unexpected']] as $value) {
            $this->post(route('chirps.store'), ['message' => $value])->assertSessionHasErrors('message');
            $this->patch(route('chirps.update', $chirp), ['message' => $value])->assertSessionHasErrors('message');
        }
        $this->assertSame('Original', $chirp->refresh()->message);
        $this->assertDatabaseCount('chirps', 1);
    }

    public function test_deleted_message_returns_not_found(): void
    {
        $author = User::factory()->create();
        $chirp = $this->publish($author);
        $chirp->delete();
        $this->actingAs($author)->get(route('chirps.edit', $chirp))->assertNotFound();
    }

    public function test_equal_timestamps_have_stable_pages_with_no_overlap(): void
    {
        $this->freezeTime();
        $author = User::factory()->create();
        foreach (range(1, 21) as $i) {
            $this->publish($author, "record-$i.");
        }
        $this->actingAs($author)->get(route('chirps.index'))->assertOk()
            ->assertSeeTextInOrder(['record-21.', 'record-2.'])
            ->assertDontSeeText('record-1.')->assertSee('page=2', false);
        $this->get(route('chirps.index', ['page' => 2]))->assertOk()
            ->assertSeeText('record-1.')->assertDontSeeText('record-2.');
    }

    public function test_feed_eager_loads_only_id_and_name_in_two_queries(): void
    {
        $authors = User::factory()->count(6)->create();
        foreach ($authors as $author) {
            $this->publish($author);
        }
        $this->actingAs($authors->first());
        DB::flushQueryLog();
        DB::enableQueryLog();
        $response = $this->get(route('chirps.index'))->assertOk();
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        $this->assertCount(2, $queries);
        $first = $response->viewData('chirps')->first();
        $this->assertTrue($first->relationLoaded('user'));
        $this->assertEqualsCanonicalizing(['id', 'name'], array_keys($first->user->getAttributes()));
    }
}
