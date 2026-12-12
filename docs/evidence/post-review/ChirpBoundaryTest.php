<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ChirpBoundaryTest extends TestCase
{
    use RefreshDatabase;

    public static function inputs(): iterable
    {
        foreach (['create', 'update'] as $action) {
            yield "$action empty" => [$action, 0, false];
            yield "$action 255" => [$action, 255, true];
            yield "$action 256" => [$action, 256, false];
        }
    }

    #[DataProvider('inputs')]
    public function test_message_boundary(string $action, int $size, bool $valid): void
    {
        $author = User::factory()->create();
        $this->actingAs($author);
        $input = ['message' => str_repeat('م', $size)];
        $update = $action === 'update';
        if ($update) {
            $post = $author->chirps()->create(['message' => 'Original']);
            $response = $this->patch(route('chirps.update', $post), $input);
        } else {
            $response = $this->post(route('chirps.store'), $input);
        }
        if ($valid) {
            $response->assertSessionHasNoErrors()->assertRedirect(route('chirps.index'));
        } else {
            $response->assertSessionHasErrors('message');
        }
        $this->assertDatabaseCount('chirps', ($update || $valid) ? 1 : 0);
        if ($update) {
            $this->assertSame($valid ? $input['message'] : 'Original', $post->refresh()->message);
        } elseif ($valid) {
            $this->assertSame($input['message'], $author->chirps()->sole()->message);
        }
    }
}
