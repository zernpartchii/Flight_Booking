<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Airport;
use App\Services\RemoteImageFetcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class AirportController extends Controller
{
    public function __construct(private RemoteImageFetcher $images)
    {
    }

    public function index(Request $request)
    {
        $airports = Airport::withCount(['departures', 'arrivals'])
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$t}%")->orWhere('city', 'like', "%{$t}%")->orWhere('code', 'like', "%{$t}%")))
            ->orderBy('city')
            ->paginate(25)
            ->withQueryString();

        return view('admin.airports.index', compact('airports'));
    }

    public function create()
    {
        return view('admin.airports.form', ['airport' => new Airport(['is_active' => true, 'country' => 'Philippines'])]);
    }

    public function store(Request $request)
    {
        $airport = Airport::create($this->validated($request));

        return redirect()->route('admin.airports.index')->with('success', "{$airport->label()} added.");
    }

    public function edit(Airport $airport)
    {
        return view('admin.airports.form', compact('airport'));
    }

    public function update(Request $request, Airport $airport)
    {
        $airport->update($this->validated($request, $airport));

        return redirect()->route('admin.airports.index')->with('success', "{$airport->label()} updated.");
    }

    public function destroy(Airport $airport)
    {
        if ($airport->departures()->exists() || $airport->arrivals()->exists()) {
            return back()->with('error', "{$airport->label()} is used by flights and cannot be deleted. Deactivate it instead.");
        }

        if ($airport->image_path) {
            Storage::disk('public')->delete($airport->image_path);
        }
        $airport->delete();

        return back()->with('success', 'Airport deleted.');
    }

    private function validated(Request $request, ?Airport $airport = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'code' => ['required', 'regex:/^[A-Z]{3}$/', Rule::unique('airports')->ignore($airport?->id)],
            'name' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', 'max:100'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'image_url' => ['nullable', 'url', 'max:2048', 'prohibits:image'],
            'remove_image' => ['nullable', 'boolean'],
        ], [
            'code.regex' => 'Use the 3-letter IATA airport code, e.g. MNL.',
            'image_url.prohibits' => 'Choose a file or paste a link, not both.',
        ]);

        $attributes = collect($data)->only(['code', 'name', 'city', 'country'])->all() + [
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
        ];

        $newImage = null;
        if ($request->hasFile('image')) {
            $newImage = $request->file('image')->store('airports', 'public');
        } elseif (! empty($data['image_url'])) {
            try {
                $newImage = $this->images->store($data['image_url'], 'airports');
            } catch (InvalidArgumentException $e) {
                throw ValidationException::withMessages(['image_url' => $e->getMessage()]);
            }
        }

        if ($newImage || $request->boolean('remove_image')) {
            if ($airport?->image_path) {
                Storage::disk('public')->delete($airport->image_path);
            }
            $attributes['image_path'] = $newImage;
        }

        return $attributes;
    }
}
