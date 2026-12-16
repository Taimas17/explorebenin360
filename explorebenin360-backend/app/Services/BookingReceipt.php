<?php

namespace App\Services;

use App\Models\Booking;
use Dompdf\Dompdf;

class BookingReceipt
{
    public static function pdf(Booking $booking): string
    {
        $pdf = new Dompdf(['isRemoteEnabled' => false, 'isPhpEnabled' => false]);
        $pdf->loadHtml(view('receipts.booking', compact('booking'))->render(), 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();

        return $pdf->output();
    }
}
