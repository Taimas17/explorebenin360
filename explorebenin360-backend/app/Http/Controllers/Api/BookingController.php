<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Mail\BookingCancelled;
use App\Models\Booking;
use App\Notifications\BookingStatusChangeNotification;
use App\Notifications\NewBookingNotification;
use App\Services\BookingInventory;
use App\Services\BookingReceipt;
use App\Services\PaystackClient;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class BookingController extends Controller
{
    public function createCheckoutSession(Request $request, PaystackClient $paystack, BookingInventory $inventory)
    {
        $data = $request->validate([
            'offering_id' => ['required','exists:offerings,id'],
            'start_date' => ['required','date_format:Y-m-d','after_or_equal:today'],
            'end_date' => ['nullable','date_format:Y-m-d','after_or_equal:start_date'],
            'guests' => ['nullable','integer','min:1'],
        ]);
        $user = $request->user();
        $paystack->ensureConfigured();
        $booking = $inventory->reserve($user->id, $data);
        try {
            $tx = $paystack->initializeTransaction([
                'amount' => (int) round($booking->amount * 100),
                'email' => $user->email,
                'reference' => $booking->payment_ref,
                'callback_url' => config('payments.paystack.callback_url'),
                'currency' => $booking->currency,
                'metadata' => ['booking_id' => $booking->id, 'offering_id' => $booking->offering_id],
            ]);
            if (!preg_match('~^https://checkout\.paystack\.co/~i', $tx['authorization_url'] ?? '')) {
                throw new \RuntimeException('Payment URL missing');
            }
        } catch (\Throwable $e) {
            Booking::whereKey($booking->id)->where('payment_status', 'initializing')
                ->update(['status' => 'cancelled', 'payment_status' => 'initialization_failed']);
            report($e);
            return response()->json(['message' => 'Paiement indisponible. Réessayez plus tard.'], 502);
        }
        Booking::whereKey($booking->id)->where('status', 'pending')->where('payment_status', 'initializing')
            ->update(['payment_status' => 'initialized']);
        $booking->refresh();
        abort_if($booking->status === 'cancelled', 409);
        rescue(fn () => $booking->offering->provider?->notify(new NewBookingNotification($booking)));

        return response()->json([
            'booking_id' => $booking->id,
            'authorization_url' => $tx['authorization_url'],
            'reference' => $booking->payment_ref,
        ], 201);
    }

    public function receipt(Request $request, int $id)
    {
        $booking = Booking::findOrFail($id);
        $this->authorize('view', $booking);
        abort_unless($booking->status === 'confirmed' && $booking->payment_status === 'success', 409);

        return response(BookingReceipt::pdf($booking), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="recu-'.$id.'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function myIndex(Request $request)
    {
        $query = Booking::with([
            'offering:id,provider_id,title,slug,price,currency,cover_image_url',
            'offering.provider:id,name,business_name',
            'user:id,name,email',
        ])
        ->where('user_id', $request->user()->id)
        ->orderByDesc('id');
        $perPage = $this->filterBookings($request, $query);
        return BookingResource::collection($query->paginate($perPage));
    }

    public function show(Request $request, int $id)
    {
        $booking = Booking::with([
            'offering:id,provider_id,title,slug,description,price,currency,cover_image_url',
            'offering.provider:id,name,email,business_name,phone',
            'user:id,name,email',
        ])->findOrFail($id);
        $this->authorize('view', $booking);
        if ($booking->status === 'confirmed' && $booking->payment_status === 'success') {
            $booking->receipt_url = "/api/v1/bookings/$id/receipt";
        }
        return response()->json(['data' => $booking]);
    }

    public function cancel(Request $request, int $id)
    {
        return $this->transition($id, 'cancelled', 'cancel');
    }

    public function providerIndex(Request $request)
    {
        $user = $request->user();
        if (!$user->hasRole('provider') && !$user->hasRole('admin')) {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        $query = Booking::with([
            'offering:id,provider_id,title,slug',
            'user:id,name,email',
        ])
        ->whereHas('offering', fn($q) => $q->where('provider_id', $user->id))
        ->orderByDesc('id');

        $perPage = $this->filterBookings($request, $query);
        $totals = (clone $query)->reorder()->without(['offering', 'user'])->where('status', 'confirmed')
            ->selectRaw('currency, COUNT(*) as confirmed, SUM(amount) as gross, SUM(commission_amount) as commission')
            ->groupBy('currency')->orderBy('currency')->get();
        return response()->json(['data' => $query->paginate($perPage), 'totals' => $totals]);
    }

    public function adminIndex(Request $request)
    {
        $user = $request->user();
        if (!$user->hasRole('admin')) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $query = Booking::with([
            'offering:id,provider_id,title,slug',
            'offering.provider:id,name,business_name',
            'user:id,name,email',
        ])
        ->orderByDesc('id');

        $perPage = $this->filterBookings($request, $query);
        $search = trim($request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '');
        if ($search !== '') {
            $query->where(function (Builder $filter) use ($search) {
                $filter->whereHas('offering', fn ($q) => $q->where('title', 'like', "%$search%"))
                    ->orWhereHas('user', fn ($q) => $q->where('name', 'like', "%$search%"));
                if (ctype_digit(ltrim($search, '#'))) {
                    $filter->orWhere('id', (int) ltrim($search, '#'));
                }
            });
        }
        return response()->json(['data' => $query->paginate($perPage)]);
    }

    private function filterBookings(Request $request, Builder $query): int
    {
        $data = $request->validate([
            'status' => 'nullable|in:pending,authorized,confirmed,cancelled,refunded',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d'.($request->filled('from') ? '|after_or_equal:from' : ''),
            'period' => 'nullable|in:all,past,upcoming',
            'per_page' => 'nullable|integer|min:1|max:50',
            'page' => 'nullable|integer|min:1',
        ]);
        if (!empty($data['status'])) {
            $query->where('status', $data['status']);
        }
        if (!empty($data['to'])) {
            $query->whereDate('start_date', '<=', $data['to']);
        }
        if (!empty($data['from'])) {
            $query->whereRaw('COALESCE(end_date, start_date) >= ?', [$data['from']]);
        }
        if (($data['period'] ?? 'all') !== 'all') {
            $operator = $data['period'] === 'past' ? '<' : '>=';
            $query->whereRaw("COALESCE(end_date, start_date) $operator ?", [today()->toDateString()]);
        }
        return $data['per_page'] ?? 20;
    }

    public function adminUpdate(Request $request, int $id, PaystackClient $paystack)
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        $status = $request->validate(['status' => 'required|in:authorized,cancelled,refunded'])['status'];
        if ($status !== 'refunded') {
            return $this->transition($id, $status, 'update');
        }

        $paystack->ensureConfigured();
        $booking = DB::transaction(function () use ($id) {
            $booking = Booking::lockForUpdate()->findOrFail($id);
            abort_unless(in_array($booking->status, ['confirmed', 'cancelled'], true)
                && in_array($booking->payment_status, ['success', 'late_payment'], true)
                && $booking->payment_ref, 409, 'Remboursement impossible ou déjà demandé.');
            $booking->payment_status = 'refund_pending';
            $booking->save();
            return $booking;
        });

        // Never retry an ambiguous monetary operation automatically.
        try {
            $paystack->refund($booking->payment_ref);
        } catch (\Throwable $e) {
            report($e);
            Booking::whereKey($id)->where('payment_status', 'refund_pending')
                ->update(['payment_status' => 'refund_review']);
            return response()->json(['message' => 'Vérifiez la transaction dans Paystack avant toute nouvelle action.'], 502);
        }
        return response()->json(['data' => $booking->refresh()], 202);
    }

    public function providerUpdate(Request $request, int $id)
    {
        $status = $request->validate(['status' => 'required|in:authorized,cancelled'])['status'];
        return $this->transition($id, $status, 'update');
    }

    private function transition(int $id, string $status, string $ability)
    {
        $booking = DB::transaction(function () use ($id, $status, $ability) {
            $booking = Booking::lockForUpdate()->findOrFail($id);
            $this->authorize($ability, $booking);
            $previous = $booking->status;
            abort_unless($previous === 'pending' || ($previous === 'authorized' && $status === 'cancelled'),
                409, 'Transition impossible.');
            if ($status === 'authorized') {
                abort_if($booking->created_at->lte(now()->subMinutes(BookingInventory::HOLD_MINUTES)), 409);
            }
            $booking->status = $status;
            $booking->save();
            DB::afterCommit(function () use ($booking, $previous, $status) {
                if ($status === 'cancelled') {
                    Mail::to($booking->user->email)->cc($booking->offering->provider->email)
                        ->queue(new BookingCancelled($booking));
                }
                $booking->user->notify(new BookingStatusChangeNotification($booking, $previous));
            });
            return $booking;
        });
        return response()->json(['data' => $booking]);
    }
}
