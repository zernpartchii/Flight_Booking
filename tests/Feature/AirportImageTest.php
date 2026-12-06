<?php

namespace Tests\Feature;

use App\Models\Airport;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsFlightData;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AirportImageTest extends TestCase
{
    use BuildsFlightData;
    use RefreshDatabase;

    /** A 1×1 PNG. */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->actingAs($this->admin());
    }

    private function payload(Airport $airport, array $extra): array
    {
        return ['code' => $airport->code, 'name' => $airport->name, 'city' => $airport->city, 'country' => 'Philippines', 'is_active' => 1] + $extra;
    }

    public function test_pasted_image_link_is_downloaded_and_stored(): void
    {
        Http::fake(['93.184.216.34/*' => Http::response(base64_decode(self::PNG), 200, ['Content-Type' => 'image/png'])]);
        $airport = $this->airport('CEB', 'Cebu');

        $this->put("/admin/airports/{$airport->id}", $this->payload($airport, ['image_url' => 'https://93.184.216.34/cebu.png']))
            ->assertSessionHasNoErrors();

        $path = $airport->fresh()->image_path;
        $this->assertStringStartsWith('airports/', $path);
        $this->assertStringEndsWith('.png', $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_redirects_are_followed(): void
    {
        Http::fake([
            '93.184.216.34/start' => Http::response('', 302, ['Location' => '/final.png']),
            '93.184.216.34/final.png' => Http::response(base64_decode(self::PNG), 200, ['Content-Type' => 'image/png']),
        ]);
        $airport = $this->airport('CEB', 'Cebu');

        $this->put("/admin/airports/{$airport->id}", $this->payload($airport, ['image_url' => 'https://93.184.216.34/start']))
            ->assertSessionHasNoErrors();
        $this->assertNotNull($airport->fresh()->image_path);
    }

    public function test_local_and_private_addresses_are_refused(): void
    {
        Http::fake();
        $airport = $this->airport('CEB', 'Cebu');

        foreach (['http://127.0.0.1/a.png', 'http://192.168.1.10/a.png', 'http://10.0.0.5/a.png', 'http://169.254.169.254/latest', 'ftp://93.184.216.34/a.png'] as $url) {
            $this->put("/admin/airports/{$airport->id}", $this->payload($airport, ['image_url' => $url]))->assertSessionHasErrors('image_url');
        }

        Http::assertNothingSent();
        $this->assertNull($airport->fresh()->image_path);
    }

    public function test_redirect_to_private_address_is_refused(): void
    {
        Http::fake(['93.184.216.34/*' => Http::response('', 302, ['Location' => 'http://127.0.0.1/secret'])]);
        $airport = $this->airport('CEB', 'Cebu');

        $this->put("/admin/airports/{$airport->id}", $this->payload($airport, ['image_url' => 'https://93.184.216.34/x']))
            ->assertSessionHasErrors(['image_url' => 'Links to private or local network addresses are not allowed.']);
    }

    public function test_web_pages_and_non_images_are_refused(): void
    {
        Http::fake([
            '93.184.216.34/page' => Http::response('<html></html>', 200, ['Content-Type' => 'text/html; charset=UTF-8']),
            '93.184.216.34/fake.png' => Http::response('not really an image', 200, ['Content-Type' => 'image/png']),
        ]);
        $airport = $this->airport('CEB', 'Cebu');

        $this->put("/admin/airports/{$airport->id}", $this->payload($airport, ['image_url' => 'https://93.184.216.34/page']))
            ->assertSessionHasErrors('image_url');
        $this->put("/admin/airports/{$airport->id}", $this->payload($airport, ['image_url' => 'https://93.184.216.34/fake.png']))
            ->assertSessionHasErrors(['image_url' => 'That link did not return a JPG, PNG or WebP image.']);
        $this->assertNull($airport->fresh()->image_path);
    }

    public function test_file_and_link_together_are_refused(): void
    {
        $airport = $this->airport('CEB', 'Cebu');

        $this->put("/admin/airports/{$airport->id}", $this->payload($airport, [
            'image' => UploadedFile::fake()->createWithContent('cebu.png', base64_decode(self::PNG)),
            'image_url' => 'https://93.184.216.34/cebu.png',
        ]))->assertSessionHasErrors(['image_url' => 'Choose a file or paste a link, not both.']);
    }
}
