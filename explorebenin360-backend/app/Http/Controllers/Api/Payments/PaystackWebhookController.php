<?php

namespace App\Http\Controllers\Api\Payments;

use App\Http\Controllers\Controller;
use App\Mail\BookingConfirmed;
use App\Models\Booking;
use App\Notifications\BookingStatusChangeNotification;
use App\Services\BookingInventory;
use App\Services\PaystackClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PaystackWebhookController extends Controller
{
    public function handle(Request $request)
    {
        if (!PaystackClient::verifySignature($request->getContent(), $request->header('x-paystack-signature'))) {
            return response()->json(['message' => 'Invalid signature'], 400);
        }

        $event = $request->input('event');
        $data = $request->input('data', []);
        if (!in_array($event, ['refund.processed', 'refund.failed', 'refund.needs-attention', 'charge.success', 'charge.failed'], true)) {
            return response()->json(['message' => 'ignored']);
        }
        $refund = str_starts_with($event, 'refund.');
        $reference = $refund ? ($data['transaction_reference'] ?? $data['transaction']['reference'] ?? null)
            : ($data['reference'] ?? null);
        if (!is_string($reference) || $reference === '') {
            return response()->json(['message' => 'No reference'], 400);
        }

        try {
            [$message, $booking, $previous] = DB::transaction(function () use ($reference, $event, $data, $refund) {
                $row = Booking::where('payment_ref', $reference)->lockForUpdate()->first();
                if (!$row) {
                    return ['Unknown reference', null, null];
                }
                $previous = $row->status;
                if ($event === 'charge.failed') {
                    if (in_array($previous, ['pending', 'authorized'], true)) {
                        $row->status = 'cancelled';
                        $row->payment_status = 'failed';
                        $row->save();
                    }
                    return ['ok', null, null];
                }
                $awaitingRefund = in_array($row->payment_status, ['refund_pending', 'refund_review'], true);
                $settled = in_array($previous, ['confirmed', 'refunded'], true)
                    || $row->payment_status === 'late_payment' || $awaitingRefund;
                if ($refund ? !$awaitingRefund : $settled) {
                    return ['Already handled', null, null];
                }
                // Refund amounts may be strings. Accept only an exact integer in minor units.
                $amount = $data['amount'] ?? null;
                $expected = (int) round($row->amount * 100);
                if ((!is_int($amount) && !is_string($amount)) || (string) $amount !== (string) $expected
                    || ($data['currency'] ?? null) !== $row->currency
                    || (!$refund && ($data['status'] ?? null) !== 'success')) {
                    return ['Payment mismatch', null, null];
                }
                if ($refund) {
                    if ($event !== 'refund.processed') {
                        $row->payment_status = 'refund_review';
                    } else {
                        $row->status = $row->payment_status = 'refunded';
                        $row->commission_amount = 0;
                    }
                } elseif ($previous === 'cancelled' || ($previous === 'pending'
                    && $row->created_at->lte(now()->subMinutes(BookingInventory::HOLD_MINUTES)))) {
                    $row->status = 'cancelled';
                    $row->payment_status = 'late_payment';
                } else {
                    $row->status = 'confirmed';
                    $row->payment_status = 'success';
                    $pct = $row->meta['commission_percent'] ?? config('payments.commission_percent', 12);
                    $row->commission_amount = round($row->amount * $pct / 100, 2);
                }
                $row->webhook_processed_at = now();
                $row->save();
                return ['ok', $row, $previous];
            }, 5);

            if ($booking?->status === 'confirmed') {
                Mail::to($booking->user->email)->cc($booking->offering->provider->email)
                    ->queue(new BookingConfirmed($booking));
            } elseif ($booking?->status === 'refunded') {
                $booking->user->notify(new BookingStatusChangeNotification($booking, $previous));
            }
            return response()->json(['message' => $message], $message === 'Payment mismatch' ? 422 : 200);
        } catch (\Throwable $e) {
            Log::error('Webhook processing failed', ['reference' => $reference, 'error' => $e->getMessage()]);
            return response()->json(['message' => 'Processing failed'], 500);
        }
    }
}
