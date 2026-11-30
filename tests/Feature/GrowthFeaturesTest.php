<?php

namespace Tests\Feature;

use App\Http\Middleware\RejectSpam;
use App\Models\Destination;
use App\Models\Tour;
use App\Models\TripRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GrowthFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function tripPayload(array $extra = []): array
    {
        return array_merge([
            'name' => 'Sara',
            'email' => 'sara@example.com',
            'phone' => '01000000000',
            'destinations' => ['luxor'],
            'days' => 3,
            'adults' => 2,
            'children' => 0,
            'budget' => 'any',
            'interests' => ['history'],
            'start_date' => now()->addMonth()->format('Y-m-d'),
            'locale' => 'en',
        ], $extra);
    }

    public function test_duration_filter_splits_tours_by_length(): void
    {
        $destination = Destination::factory()->create();
        Tour::factory()->create(['destination_id' => $destination->id, 'duration_days' => 1]);
        Tour::factory()->create(['destination_id' => $destination->id, 'duration_days' => 3]);
        Tour::factory()->create(['destination_id' => $destination->id, 'duration_days' => 5]);

        foreach (['day' => 1, '2-3' => 1, '4+' => 1] as $value => $count) {
            $this->get('/tours?duration='.urlencode($value))
                ->assertInertia(fn (Assert $page) => $page->has('tours', $count)->where('filters.duration', $value));
        }

        $this->get('/tours?duration=nonsense')
            ->assertInertia(fn (Assert $page) => $page->has('tours', 3)->where('filters.duration', ''));
    }

    public function test_spam_shield_blocks_bots_and_lets_people_through(): void
    {
        $this->seed();
        config(['app.spam_guard' => true]);

        // A bot that fills the hidden field is told "done" but nothing is saved.
        $this->post('/plan-your-trip', $this->tripPayload(['website' => 'http://spam.example', 'form_token' => RejectSpam::token()]))
            ->assertRedirect();
        // No token at all (a script that never loaded the page).
        $this->post('/plan-your-trip', $this->tripPayload())->assertRedirect()->assertSessionHas('error');
        // A token that is too fresh (posted in under 3 seconds).
        $this->post('/plan-your-trip', $this->tripPayload(['form_token' => RejectSpam::token()]))->assertSessionHas('error');
        $this->assertSame(0, TripRequest::count());

        // A person who took a few seconds.
        $old = Crypt::encryptString((string) (time() - 10));
        $this->post('/plan-your-trip', $this->tripPayload(['form_token' => $old]))->assertSessionHasNoErrors();
        $this->assertSame(1, TripRequest::count());
    }

    public function test_pages_carry_their_own_search_and_share_tags(): void
    {
        $destination = Destination::factory()->create();
        $tour = Tour::factory()->create(['destination_id' => $destination->id, 'title_ar' => 'رحلة الأهرامات', 'title_en' => 'Pyramids Day']);

        $this->get('/tours/'.$tour->slug)
            ->assertOk()
            ->assertSee('<title inertia>رحلة الأهرامات - Pyramids Day', false)
            ->assertSee('<link rel="canonical"', false)
            ->assertSee('twitter:image', false);

        $this->get('/login')->assertSee('noindex', false);
        $this->get('/')->assertDontSee('noindex', false);
    }

    public function test_sitemap_and_robots_are_served(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertSee('<urlset', false);
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap:', false)->assertSee('/tours/*/book', false);
    }
}
