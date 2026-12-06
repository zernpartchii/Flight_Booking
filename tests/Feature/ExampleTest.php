<?php

namespace Tests\Feature;

use App\Models\Feedback;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsFlightData;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use BuildsFlightData;
    use RefreshDatabase;

    public function test_public_pages_render(): void
    {
        $this->schedule($this->flight());

        foreach (['/', '/flights', '/flights?to=CEB', '/about', '/contact', '/login', '/register', '/forgot-password', '/admin/login', '/appointments/schedule', '/appointments/manage'] as $page) {
            $this->get($page)->assertOk();
        }
    }

    public function test_homepage_shows_only_real_data(): void
    {
        // No published feedback: no testimonials section.
        $this->get('/')->assertOk()->assertDontSee('What travellers tell us');

        $f = Feedback::create(['name' => 'Lea Santos', 'email' => 'lea@example.com', 'rating' => 5, 'message' => 'Smooth booking from start to finish.']);
        $f->is_published = true;
        $f->save();

        $this->get('/')->assertSee('What travellers tell us')->assertSee('Smooth booking from start to finish.');
    }

    public function test_legacy_urls_redirect(): void
    {
        $this->get('/index')->assertRedirect('/');
        $this->get('/feedback')->assertRedirect('/contact');
        $this->get('/user/my_flight')->assertRedirect('/my-bookings');
        $this->get('/admin/list_flights')->assertRedirect('/admin/flights');
        $this->get('/resetPassword')->assertRedirect('/forgot-password');
    }

    public function test_contact_form_stores_message(): void
    {
        $this->post('/contact', ['name' => 'Ana', 'email' => 'ana@example.com', 'message' => 'Short'])->assertSessionHasErrors('message');
        $this->post('/contact', ['name' => 'Ana', 'email' => 'ana@example.com', 'message' => 'I would like to ask about baggage.'])->assertSessionHas('success');
        $this->assertDatabaseCount('feedback', 1);
    }
}
