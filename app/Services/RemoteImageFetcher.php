<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Downloads an image from a pasted link and stores a local copy on the public disk.
 *
 * A copy is kept (rather than hot-linking) because image-search links expire or
 * block embedding. The fetch is guarded so a pasted link cannot be used to reach
 * the server's own network: only http(s), only public IP addresses (re-checked on
 * every redirect and pinned for the connection), a size cap and a real image check.
 */
class RemoteImageFetcher
{
    public const MAX_BYTES = 3 * 1024 * 1024;

    private const MAX_REDIRECTS = 3;

    private const TYPES = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];

    /**
     * @return string the stored path on the public disk
     *
     * @throws InvalidArgumentException with a message safe to show the admin
     */
    public function store(string $url, string $directory): string
    {
        $bytes = $this->download(trim($url));

        $info = @getimagesizefromstring($bytes);
        $extension = $info ? (self::TYPES[$info[2]] ?? null) : null;
        if (! $extension) {
            throw new InvalidArgumentException('That link did not return a JPG, PNG or WebP image.');
        }

        $path = trim($directory, '/') . '/' . Str::random(40) . '.' . $extension;
        Storage::disk('public')->put($path, $bytes);

        return $path;
    }

    private function download(string $url): string
    {
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            [$host, $port, $ip] = $this->target($url);

            try {
                $response = Http::timeout(15)
                    ->connectTimeout(5)
                    ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; FlightBooking image import)', 'Accept' => 'image/webp,image/png,image/jpeg;q=0.9,*/*;q=0.5'] /* only formats we keep; CDNs otherwise send AVIF */)
                    ->withOptions([
                        'allow_redirects' => false,
                        'stream' => true,
                        // Connect to the address we just validated, not a second DNS answer.
                        'curl' => [CURLOPT_RESOLVE => [$host . ':' . $port . ':' . (str_contains($ip, ':') ? "[{$ip}]" : $ip)]],
                    ])
                    ->get($url);
            } catch (ConnectionException) {
                throw new InvalidArgumentException('The image could not be downloaded. Check the link or upload the file instead.');
            }

            if ($response->redirect()) {
                $location = $response->header('Location');
                if ($location === '') {
                    break;
                }
                $url = $this->absolute($location, $url);

                continue;
            }

            if (! $response->successful()) {
                throw new InvalidArgumentException("The image site refused the download (HTTP {$response->status()}). Try another link or upload the file.");
            }

            if (str_contains(strtolower($response->header('Content-Type')), 'text/html')) {
                throw new InvalidArgumentException('That link opens a web page, not an image. Open the picture itself, right-click it and choose "Copy image address".');
            }

            if ((int) $response->header('Content-Length') > self::MAX_BYTES) {
                throw new InvalidArgumentException('That image is larger than 3 MB.');
            }

            $body = $response->toPsrResponse()->getBody();
            $bytes = '';
            while (! $body->eof()) {
                $bytes .= $body->read(65536);
                if (strlen($bytes) > self::MAX_BYTES) {
                    throw new InvalidArgumentException('That image is larger than 3 MB.');
                }
            }

            return $bytes;
        }

        throw new InvalidArgumentException('That link redirects too many times. Try copying the image address directly.');
    }

    /** @return array{0: string, 1: int, 2: string} host, port and a validated public IP */
    private function target(string $url): array
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower(trim($parts['host'] ?? '', '[]'));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '' || isset($parts['user']) || isset($parts['pass'])) {
            throw new InvalidArgumentException('Paste a normal web link starting with http:// or https://.');
        }

        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : $this->resolve($host);

        if ($ips === []) {
            throw new InvalidArgumentException('That website could not be found.');
        }
        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new InvalidArgumentException('Links to private or local network addresses are not allowed.');
            }
        }

        // Prefer IPv4: many local setups have no working IPv6 route.
        usort($ips, fn ($a, $b) => str_contains($a, ':') <=> str_contains($b, ':'));

        return [$host, (int) $port, $ips[0]];
    }

    /** @return list<string> */
    private function resolve(string $host): array
    {
        $records = @dns_get_record($host, DNS_A | DNS_AAAA) ?: [];
        $ips = array_values(array_filter(array_map(fn ($r) => $r['ip'] ?? $r['ipv6'] ?? null, $records)));

        return $ips ?: (gethostbynamel($host) ?: []);
    }

    private function absolute(string $location, string $base): string
    {
        if (preg_match('~^https?://~i', $location)) {
            return $location;
        }

        $b = parse_url($base);
        $origin = $b['scheme'] . '://' . $b['host'] . (isset($b['port']) ? ':' . $b['port'] : '');

        if (str_starts_with($location, '//')) {
            return $b['scheme'] . ':' . $location;
        }
        if (str_starts_with($location, '/')) {
            return $origin . $location;
        }

        return $origin . rtrim(dirname($b['path'] ?? '/'), '/') . '/' . $location;
    }
}
