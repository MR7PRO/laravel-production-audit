<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\Paginator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FeedPaginationTest extends TestCase
{
    use RefreshDatabase;

    public static function feedSizes(): array
    {
        return [
            'empty feed' => [0],
            'one post' => [1],
            'one short of a page' => [19],
            'exactly one page' => [20],
            'one post on page two' => [21],
            'exactly two pages' => [40],
            'one post on page three' => [41],
        ];
    }

    #[DataProvider('feedSizes')]
    public function test_every_post_appears_once_in_order_across_all_pages(int $size): void
    {
        $this->freezeTime();
        $authors = User::factory()->count(3)->create();
        $this->actingAs($authors->first());
        $messages = [];
        for ($i = 0; $i < $size; $i++) {
            $post = $authors[$i % 3]->chirps()->create(['message' => "pagination-item-{$i}."]);
            $messages[$post->getKey()] = $post->message;
        }

        // Every timestamp ties. The expected order comes from the saved IDs, independently of the feed query.
        $expected = array_reverse(array_keys($messages));
        $pages = array_chunk($expected, 20) ?: [[]];
        $url = route('chirps.index');
        $seen = [];

        foreach ($pages as $i => $expectedIds) {
            $response = $this->get($url)->assertOk();
            $feed = $response->viewData('chirps');
            $this->assertInstanceOf(Paginator::class, $feed);
            $this->assertSame($i + 1, $feed->currentPage());
            $ids = $feed->getCollection()->modelKeys();
            $this->assertSame($expectedIds, $ids);
            $this->assertSame([], array_intersect($seen, $ids));
            array_push($seen, ...$ids);

            preg_match_all('/pagination-item-\d+\./', $response->getContent(), $rendered);
            $this->assertSame(array_map(fn ($id) => $messages[$id], $expectedIds), $rendered[0]);

            $next = $feed->nextPageUrl();
            if ($i === count($pages) - 1) {
                $this->assertNull($next);
            } else {
                $this->assertNotNull($next);
                $response->assertSee($next);
                $url = $next;
            }
        }

        $this->assertSame($expected, $seen);
        $this->assertCount($size, array_unique($seen));
    }

    public function test_creation_time_takes_priority_over_id_when_timestamps_differ(): void
    {
        $this->freezeTime();
        $author = User::factory()->create();
        $newer = $author->chirps()->create(['message' => 'Newer with a lower ID']);
        $this->travelTo($newer->created_at->copy()->subDay());
        $older = $author->chirps()->create(['message' => 'Older with a higher ID']);

        $response = $this->actingAs($author)->get(route('chirps.index'))->assertOk();
        $response->assertSeeTextInOrder([$newer->message, $older->message]);
        $this->assertSame(
            [$newer->getKey(), $older->getKey()],
            $response->viewData('chirps')->getCollection()->modelKeys()
        );
    }
}
