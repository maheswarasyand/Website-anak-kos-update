@extends('layouts.app')
@section('title','Sewa & pembayaran')
@section('content')
<div class="desk-rental">
    <x-cloud-feature-header group="Hunian" title="Sewa & pembayaran" subtitle="Pantau pengajuan, tagihan, dan hasil verifikasi tanpa ribet." icon="key" />
    @include('rentals.messages')

    @if($rentals->isEmpty())
    <section class="desk-rental-intro" aria-label="Ringkasan alur sewa">
        <div class="desk-rental-glance">
            <div>
                <span class="desk-pill">PUBLIC SEARCH → PRIVATE FLOW</span>
                <h3>Cari kos di landing page, kelola sewanya di sini.</h3>
                <p>Begitu kamu cocok dengan kosnya, seluruh proses lanjutannya tinggal dipantau dari dashboard. Jadi area publik tetap fokus untuk eksplor, sementara area akun fokus untuk urusan sewa.</p>
            </div>
            <div class="desk-rental-actions">
                <a href="{{ route('rooms.index') }}" class="btn-primary">Jelajahi katalog <x-ui-icon name="arrow-right" size="16" /></a>
                <a href="{{ route('rooms.demo') }}" class="btn-secondary">Coba demo 3D <x-ui-icon name="arrow-right" size="16" /></a>
            </div>
        </div>

        <div class="desk-steps" aria-label="Proses penyewaan">
            <span>
                <small>01 / MULAI</small>
                <b>Ajukan kamar</b>
                <p>Pilih kamar dari katalog lalu kirim pengajuan sewa.</p>
            </span>
            <span>
                <small>02 / REVIEW</small>
                <b>Persetujuan admin</b>
                <p>Admin memeriksa ketersediaan, harga, dan detail hunian.</p>
            </span>
            <span>
                <small>03 / TAGIHAN</small>
                <b>Tagihan sewa</b>
                <p>Tagihan muncul kalau pengajuan disetujui dan sewa aktif.</p>
            </span>
            <span>
                <small>04 / STATUS</small>
                <b>Verifikasi pembayaran</b>
                <p>Kamu lapor bayar, admin verifikasi, lalu status diperbarui.</p>
            </span>
        </div>
    </section>

    @endif
    <p class="desk-notice">Pembayaran dicatat secara manual setelah dilakukan di luar SmartKos. Aplikasi tidak memproses uang atau meminta PIN, OTP, atau nomor kartu.</p>

    @forelse($rentals as $rental)
    <section class="desk-window desk-rental-record">
        <header class="desk-windowbar"><x-ui-icon name="cube" /> Sewa #{{ $rental->id }} <span class="desk-status">{{ \App\Models\Rental::LABELS[$rental->status] }}</span></header>
        <div class="desk-windowbody">
            <div class="desk-heading">
                <div>
                    <h3>{{ $rental->kos_name }} / {{ $rental->room_name }}</h3>
                    <p>Mulai {{ $rental->move_in->translatedFormat('d M Y') }}</p>
                </div>
                <strong class="desk-amount">Rp {{ number_format($rental->monthly_price,0,',','.') }}<small> / bulan</small></strong>
            </div>
            @if($rental->status==='pending')
                <p>Pengajuan sedang diperiksa. Belum ada tagihan.</p>
                <form method="POST" action="{{ route('rentals.cancel',$rental) }}">@csrf<button class="btn-secondary" type="submit">Batalkan pengajuan</button></form>
            @endif
            @foreach($rental->invoices as $invoice)
                <article class="desk-invoice">
                    <div class="desk-heading">
                        <div><span class="desk-code">TAGIHAN #{{ $invoice->id }}</span><h4>{{ $invoice->period->translatedFormat('F Y') }}</h4><p>Jatuh tempo {{ $invoice->due_date->translatedFormat('d M Y') }}</p></div>
                        <div><span class="desk-status">{{ \App\Models\RentalInvoice::LABELS[$invoice->status] }}</span><p class="desk-amount">Rp {{ number_format($invoice->amount,0,',','.') }}</p></div>
                    </div>
                    @if($invoice->status==='unpaid' && $rental->status==='active')
                        <details>
                            <summary>Laporkan pembayaran yang sudah dilakukan</summary>
                            <form class="desk-form" method="POST" action="{{ route('rentals.report',$invoice) }}">
                                @csrf
                                <label for="ref-{{ $invoice->id }}">Referensi transaksi (bukan nomor rekening/kartu)</label>
                                <input id="ref-{{ $invoice->id }}" name="reference" class="input" maxlength="100" required>
                                <label for="paid-{{ $invoice->id }}">Tanggal pembayaran</label>
                                <input id="paid-{{ $invoice->id }}" name="paid_on" type="date" class="input" max="{{ today()->toDateString() }}" required>
                                <button type="submit" class="btn-primary">Kirim untuk verifikasi</button>
                            </form>
                        </details>
                    @endif
                    @if($invoice->status==='paid')
                        <p>Diverifikasi {{ $invoice->paid_at?->translatedFormat('d M Y, H:i') }}. Simpan bukti asli pembayaran dari penyedia pembayaran.</p>
                    @endif
                    @if($invoice->reports->isNotEmpty())
                        <details>
                            <summary>Riwayat laporan ({{ $invoice->reports->count() }})</summary>
                            @foreach($invoice->reports as $report)
                                <div class="desk-report"><b>{{ \App\Models\RentalPaymentReport::LABELS[$report->status] }}</b><span>{{ $report->paid_on->translatedFormat('d M Y') }} · Ref. {{ $report->reference }}</span>@if($report->review_note)<p>{{ $report->review_note }}</p>@endif</div>
                            @endforeach
                        </details>
                    @endif
                </article>
            @endforeach
        </div>
    </section>
    @empty
    <section class="desk-window desk-rental-empty-window">
        <header class="desk-windowbar">Hunianmu</header>
        <div class="desk-windowbody desk-empty">
            <x-ui-icon name="cube" size="48" />
            <h3>Belum ada pengajuan sewa</h3>
            <p>Pilih kamar di katalog untuk memulai. Kamu juga bisa lihat versi 3D dulu supaya lebih kebayang sebelum lanjut.</p>
            <div class="desk-empty-points">
                <span><x-ui-icon name="search" size="15" /> Cari kos</span>
                <span><x-ui-icon name="cube" size="15" /> Coba demo 3D</span>
                <span><x-ui-icon name="key" size="15" /> Ajukan sewa</span>
            </div>
            <a href="{{ route('rooms.index') }}" class="btn-primary">Jelajahi katalog</a>
            <a href="{{ route('rooms.demo') }}" class="desk-back">Coba demo 3D</a>
        </div>
    </section>
    @endforelse

    {{ $rentals->links() }}
</div>
@endsection
