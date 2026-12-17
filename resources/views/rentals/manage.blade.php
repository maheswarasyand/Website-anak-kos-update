@extends('layouts.app')
@section('title','Kelola sewa')
@section('content')
<div class="desk-rental">
<x-cloud-feature-header group="Operasional" title="Kelola sewa" subtitle="Tinjau pengajuan, terbitkan tagihan, dan verifikasi pembayaran." icon="key" />
<div class="mb-3"><a class="btn-secondary" href="{{ url('/admin') }}"><x-ui-icon name="arrow-left" size="16" /> Panel admin</a></div>
@include('rentals.messages')
<p class="desk-notice">Verifikasi pembayaran hanya setelah memeriksa transaksi di sistem resmi penyedia pembayaran dan memastikan jumlah serta referensi sesuai. Persetujuan sewa langsung mengubah status kamar menjadi terisi.</p>
@forelse($rentals as $rental)
<section class="desk-window desk-rental-record"><header class="desk-windowbar">Pengajuan #{{ $rental->id }} <span class="desk-status">{{ \App\Models\Rental::LABELS[$rental->status] }}</span></header><div class="desk-windowbody"><h3>{{ $rental->kos_name }} · {{ $rental->room_name }}</h3><p>{{ $rental->user->name }} · Mulai {{ $rental->move_in->translatedFormat('d M Y') }} · Rp {{ number_format($rental->monthly_price,0,',','.') }}/bulan</p>
@if($rental->status==='pending')<form class="desk-actions" method="POST" action="{{ route('rentals.decide',$rental) }}">@csrf<button class="btn-primary" name="decision" value="approve">Setujui & terbitkan tagihan</button><button class="btn-secondary" name="decision" value="reject">Tolak pengajuan</button></form>@elseif($rental->status==='active')<div class="desk-actions">@if($rental->invoices->isNotEmpty())<form method="POST" action="{{ route('rentals.issue',$rental) }}">@csrf<input type="hidden" name="last_invoice_id" value="{{ $rental->invoices->first()->id }}"><button class="btn-primary">Terbitkan tagihan berikutnya</button></form>@endif<form method="POST" action="{{ route('rentals.decide',$rental) }}" onsubmit="return confirm('Tutup sewa dan kembalikan kamar ke status tersedia?')">@csrf<button class="btn-secondary" name="decision" value="close">Akhiri sewa</button></form></div>@endif
@foreach($rental->invoices as $invoice)<article class="desk-invoice"><div class="desk-heading"><div><h4>{{ $invoice->period->translatedFormat('F Y') }}</h4><p>Tagihan #{{ $invoice->id }} · Rp {{ number_format($invoice->amount,0,',','.') }} · Jatuh tempo {{ $invoice->due_date->translatedFormat('d M Y') }}</p></div><span class="desk-status">{{ \App\Models\RentalInvoice::LABELS[$invoice->status] }}</span></div>
@foreach($invoice->reports as $report)<div class="desk-report"><b>Ref. {{ $report->reference }}</b><span>{{ $report->paid_on->translatedFormat('d M Y') }} · {{ \App\Models\RentalPaymentReport::LABELS[$report->status] }}</span>@if($report->review_note)<p>{{ $report->review_note }}</p>@endif
@if($report->status==='pending' && $invoice->status==='review')<form class="desk-form" method="POST" action="{{ route('rentals.verify',[$invoice,$report]) }}">@csrf<label for="review-{{ $report->id }}">Catatan verifikasi (wajib jika ditolak)</label><input class="input" id="review-{{ $report->id }}" name="review_note" maxlength="300"><div class="desk-actions"><button class="btn-primary" name="decision" value="accept">Konfirmasi lunas</button><button class="btn-secondary" name="decision" value="reject">Tolak laporan</button></div></form>@endif</div>@endforeach</article>@endforeach
</div></section>
@empty <p class="desk-notice">Belum ada pengajuan.</p>@endforelse
{{ $rentals->links() }}
</div>
@endsection
