<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Offering;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingInventory
{
    public const HOLD_MINUTES = 30;

    public function reserve(int $userId, array $data): Booking
    {
        return DB::transaction(function () use ($userId, $data) {
            // Serialize competing checkouts on the same offering, including its first booking.
            $offer = Offering::where('status', 'published')->lockForUpdate()->findOrFail($data['offering_id']);
            $start = $data['start_date'];
            $end = $data['end_date'] ?? $start;
            $guests = (int) ($data['guests'] ?? 1);
            $days = (int) CarbonImmutable::parse($start)->diffInDays($end) + 1;
            abort_if($guests > $offer->capacity, 422, 'Capacité dépassée.');
            foreach ($offer->availability_json['blocks'] ?? [] as $date) {
                abort_if($date >= $start && $date <= $end, 409, 'Date indisponible.');
            }

            $cutoff = now()->subMinutes(self::HOLD_MINUTES);
            $all = Booking::where('offering_id', $offer->id);
            (clone $all)->where('status', 'pending')->where('created_at', '<=', $cutoff)
                ->update(['status' => 'cancelled', 'payment_status' => 'expired']);

            $existing = $all->whereIn('status', ['pending', 'authorized', 'confirmed'])
                ->whereDate('start_date', '<=', $end)
                ->whereRaw('COALESCE(end_date, start_date) >= ?', [$start])
                ->without(['user', 'offering'])->lockForUpdate()->get();

            // Count the peak occupancy, not the sum of non-overlapping stays.
            $changes = [];
            foreach ($existing as $row) {
                $from = $row->start_date->toDateString();
                $to = ($row->end_date ?? $row->start_date)->toDateString();
                abort_if($row->user_id == $userId && $from === $start && $to === $end,
                    409, 'Une réservation existe déjà pour ces dates.');
                $after = CarbonImmutable::parse($to)->addDay()->toDateString();
                $changes[$from] = ($changes[$from] ?? 0) + $row->guests;
                $changes[$after] = ($changes[$after] ?? 0) - $row->guests;
            }
            ksort($changes);
            $used = 0;
            foreach ($changes as $delta) {
                $used += $delta;
                abort_if($used + $guests > $offer->capacity, 409, 'Places insuffisantes.');
            }

            $minor = (int) round($offer->price * 100) * $days * $guests;
            abort_if($minor <= 0 || $minor > 9999999999, 422, 'Montant invalide.');
            abort_if(strtoupper($offer->currency) === 'XOF' && $minor % 100 !== 0, 422, 'Montant XOF non entier.');
            $rate = config('payments.commission_percent');
            abort_unless(is_numeric($rate) && $rate >= 0 && $rate <= 100, 500, 'Commission invalide.');

            return Booking::forceCreate([
                'user_id' => $userId, 'offering_id' => $offer->id,
                'start_date' => $start, 'end_date' => $data['end_date'] ?? null,
                'guests' => $guests, 'amount' => $minor / 100, 'currency' => strtoupper($offer->currency),
                'status' => 'pending', 'payment_status' => 'initializing',
                'payment_ref' => 'EB360-'.Str::uuid(),
                'meta' => ['commission_percent' => (float) $rate],
            ]);
        }, 5);
    }
}
