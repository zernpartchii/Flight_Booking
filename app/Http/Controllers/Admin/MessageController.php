<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Contact form messages; rated ones can be published as homepage testimonials. */
class MessageController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('filter', 'all');

        $messages = Feedback::query()
            ->when($filter === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->when($filter === 'published', fn ($q) => $q->where('is_published', true))
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$t}%")->orWhere('email', 'like', "%{$t}%")->orWhere('message', 'like', "%{$t}%")))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.messages.index', compact('messages', 'filter'));
    }

    public function update(Request $request, Feedback $message)
    {
        $action = $request->validate(['action' => ['required', Rule::in(['read', 'unread', 'publish', 'unpublish'])]])['action'];

        match ($action) {
            'read' => $message->read_at = now(),
            'unread' => $message->read_at = null,
            'publish' => $message->is_published = true,
            'unpublish' => $message->is_published = false,
        };
        if ($action === 'publish') {
            $message->read_at ??= now();
        }
        $message->save();

        return back()->with('success', match ($action) {
            'publish' => 'Shown on the homepage as a testimonial.',
            'unpublish' => 'Removed from the homepage.',
            default => 'Message updated.',
        });
    }

    public function destroy(Feedback $message)
    {
        $message->delete();

        return back()->with('success', 'Message deleted.');
    }
}
