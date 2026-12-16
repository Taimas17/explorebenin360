<!doctype html>
<html lang="fr"><meta charset="utf-8">
<style>
body {font: 12pt "DejaVu Sans"; margin: 32pt; color: #123b35}
header {border-bottom: 3pt solid #d79b38; padding-bottom: 15pt}
h1 {font-size: 24pt; margin: 35pt 0 8pt}
section {margin-top: 30pt; background: #edf6f3; padding: 18pt}
footer {font-size: 9pt; margin-top: 35pt}
</style>
<header>ExploreBenin360</header>
<h1>Reçu de paiement n° {{ $booking->id }}</h1>
<p>{{ $booking->webhook_processed_at?->format('d/m/Y H:i') }}</p>
<p>{{ $booking->user->name }}</p>
<h2>{{ $booking->offering->title }}</h2>
<p>{{ $booking->start_date->format('d/m/Y') }} @if($booking->end_date) au {{ $booking->end_date->format('d/m/Y') }} @endif</p>
<p>Voyageurs · {{ $booking->guests }}</p>
<section>Montant payé · <strong>{{ number_format($booking->amount, 2, ',', ' ') }} {{ $booking->currency }}</strong></section>
<footer>Paystack · {{ $booking->payment_ref }}</footer>
</html>
