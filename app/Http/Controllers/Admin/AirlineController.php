<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Airline;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AirlineController extends Controller
{
    public function index(Request $request)
    {
        $airlines = Airline::withCount('flights')
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%{$t}%")->orWhere('code', 'like', "%{$t}%")))
            ->orderBy('name')
            ->get();

        return view('admin.airlines.index', compact('airlines'));
    }

    public function store(Request $request)
    {
        Airline::create($this->validated($request));

        return back()->with('success', 'Airline added.');
    }

    public function update(Request $request, Airline $airline)
    {
        $airline->update($this->validated($request, $airline));

        return back()->with('success', 'Airline updated.');
    }

    public function destroy(Airline $airline)
    {
        if ($airline->flights()->exists()) {
            return back()->with('error', "{$airline->name} has flights and cannot be deleted. Deactivate it instead.");
        }

        $airline->delete();

        return back()->with('success', 'Airline deleted.');
    }

    private function validated(Request $request, ?Airline $airline = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $data = $request->validateWithBag($airline ? "airline{$airline->airline_id}" : 'airline', [
            'code' => ['required', 'regex:/^[A-Z0-9]{2,3}$/', Rule::unique('airline', 'code')->ignore($airline?->airline_id, 'airline_id')],
            'name' => ['required', 'string', 'max:255'],
            'seats' => ['required', 'integer', 'min:1', 'max:1000'],
        ], ['code.regex' => 'Use a 2–3 character airline code.'], ['seats' => 'default seat capacity']);

        return $data + ['is_active' => $request->boolean('is_active')];
    }
}
