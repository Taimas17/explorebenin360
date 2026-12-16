<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\MessageThread;
use App\Models\Message;
use App\Models\User;
use App\Models\Booking;
use App\Models\Offering;

class MessageController extends Controller
{
    public function providers(Request $request)
    {
        $providers = User::active()->where('provider_status', 'approved')
            ->whereKeyNot($request->user()->id)
            ->whereHas('offerings', fn ($query) => $query->where('status', 'published'))
            ->orderBy('business_name')->orderBy('name')->get(['id', 'name', 'business_name']);

        return response()->json(['data' => $providers]);
    }

    public function listThreads(Request $request)
    {
        $data = $request->validate([
            'status' => ['nullable', 'in:open,closed'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);
        
        $userId = $request->user()->id;
        $perPage = $data['per_page'] ?? 15;
        
        $query = MessageThread::query()
            ->where(function($q) use ($userId) {
                $q->where('traveler_id', $userId)
                  ->orWhere('provider_id', $userId);
            })
            ->with([
                'traveler:id,name',
                'provider:id,name,business_name',
                'messages' => function($q) {
                    $q->latest('created_at')->latest('id')->limit(1);
                }
            ])
            ->withCount(['messages as unread_count' => fn ($q) => $q
                ->where('sender_id', '!=', $userId)->whereNull('read_at')])
            ->orderByDesc('last_message_at')->orderByDesc('id');
        
        if (isset($data['status'])) {
            $query->where('status', $data['status']);
        }
        
        $threads = $query->paginate($perPage);
        
        $transformed = $threads->getCollection()->map(function($thread) use ($userId) {
            return [
                'id' => $thread->id,
                'subject' => $thread->subject,
                'status' => $thread->status,
                'traveler' => [
                    'id' => $thread->traveler->id,
                    'name' => $thread->traveler->name,
                ],
                'provider' => [
                    'id' => $thread->provider->id,
                    'name' => $thread->provider->name,
                    'business_name' => $thread->provider->business_name,
                ],
                'unread_count' => $thread->unread_count,
                'last_message_preview' => \Illuminate\Support\Str::limit($thread->messages->first()?->body ?? '', 100),
                'last_message_at' => $thread->last_message_at?->toISOString(),
                'created_at' => $thread->created_at->toISOString(),
            ];
        });
        
        return response()->json([
            'data' => $transformed,
            'meta' => [
                'current_page' => $threads->currentPage(),
                'per_page' => $threads->perPage(),
                'total' => $threads->total(),
                'last_page' => $threads->lastPage(),
            ]
        ]);
    }

    public function show(Request $request, int $id)
    {
        $thread = MessageThread::with([
            'messages.sender:id,name',
            'traveler:id,name',
            'provider:id,name,business_name',
            'booking',
            'offering'
        ])->findOrFail($id);
        
        $this->authorize('view', $thread);
        
        if (in_array($request->user()->id, [$thread->traveler_id, $thread->provider_id], true)) {
            $thread->messages()->whereKey($thread->messages->modelKeys())
                ->where('sender_id', '!=', $request->user()->id)
                ->whereNull('read_at')->update(['read_at' => now()]);
        }
        
        return response()->json([
            'data' => [
                'id' => $thread->id,
                'subject' => $thread->subject,
                'status' => $thread->status,
                'created_at' => $thread->created_at->toISOString(),
                'participants' => [
                    'traveler' => $thread->traveler,
                    'provider' => $thread->provider,
                ],
                'booking' => $thread->booking ? [
                    'id' => $thread->booking->id,
                    'offering_title' => $thread->booking->offering->title ?? 'N/A',
                    'start_date' => $thread->booking->start_date,
                ] : null,
                'offering' => $thread->offering ? [
                    'id' => $thread->offering->id,
                    'title' => $thread->offering->title,
                    'slug' => $thread->offering->slug,
                ] : null,
                'messages' => $thread->messages->map(function($msg) {
                    return [
                        'id' => $msg->id,
                        'sender' => [
                            'id' => $msg->sender->id,
                            'name' => $msg->sender->name,
                        ],
                        'body' => $msg->body,
                        'read_at' => $msg->read_at?->toISOString(),
                        'created_at' => $msg->created_at->toISOString(),
                    ];
                })->sortBy('created_at')->values(),
            ]
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('create', MessageThread::class);
        
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'provider_id' => ['required', 'exists:users,id'],
            'booking_id' => ['nullable', 'exists:bookings,id'],
            'offering_id' => ['nullable', 'exists:offerings,id'],
            'initial_message' => ['required', 'string', 'max:5000'],
        ]);
        
        $provider = User::findOrFail($data['provider_id']);
        if (!$provider->isProvider() || $provider->account_status !== 'active' || $provider->is($request->user())) {
            return response()->json(['message' => 'User is not a provider'], 422);
        }
        
        if (isset($data['booking_id'])) {
            $booking = Booking::where('user_id', $request->user()->id)
                ->whereHas('offering', fn ($q) => $q->where('provider_id', $provider->id))
                ->find($data['booking_id']);
            abort_unless($booking && (!isset($data['offering_id']) ||
                (int) $data['offering_id'] === $booking->offering_id), 422, 'Réservation incompatible.');
        } elseif (isset($data['offering_id'])) {
            abort_unless(Offering::where('provider_id', $provider->id)
                ->where('status', 'published')->whereKey($data['offering_id'])->exists(), 422, 'Offre indisponible.');
        }

        $thread = MessageThread::create([
            'subject' => $data['subject'],
            'traveler_id' => $request->user()->id,
            'provider_id' => $data['provider_id'],
            'booking_id' => $data['booking_id'] ?? null,
            'offering_id' => $data['offering_id'] ?? null,
            'last_message_at' => now(),
        ]);
        
        $message = Message::create([
            'thread_id' => $thread->id,
            'sender_id' => $request->user()->id,
            'body' => $data['initial_message'],
        ]);
        
        $provider->notify(new \App\Notifications\MessageReceivedNotification($thread, $message));
        
        return response()->json(['data' => $thread->load('traveler:id,name', 'provider:id,name,business_name')], 201);
    }

    public function reply(Request $request, int $id)
    {
        $thread = MessageThread::findOrFail($id);
        
        $this->authorize('reply', $thread);
        
        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);
        
        if ($thread->status === 'closed') {
            return response()->json(['message' => 'Thread is closed'], 422);
        }
        
        $message = Message::create([
            'thread_id' => $thread->id,
            'sender_id' => $request->user()->id,
            'body' => $data['body'],
        ]);
        
        $thread->update(['last_message_at' => now()]);
        
        $recipientId = $thread->traveler_id === $request->user()->id 
            ? $thread->provider_id 
            : $thread->traveler_id;
        
        $recipient = User::find($recipientId);
        if ($recipient) {
            $recipient->notify(new \App\Notifications\MessageReceivedNotification($thread, $message));
        }
        
        return response()->json(['data' => $message->load('sender:id,name')], 201);
    }

    public function close(Request $request, int $id)
    {
        $thread = MessageThread::findOrFail($id);
        
        $this->authorize('update', $thread);
        
        $thread->update(['status' => 'closed']);
        
        return response()->json(['message' => 'Thread closed']);
    }
}
