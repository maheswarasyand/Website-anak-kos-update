@extends('layouts.app')
@section('title','Ajukan sewa')
@section('content')
<div class="desk-rental">
    <a href="{{ route('rooms.index',['kos'=>$room->kos_id]) }}" class="desk-back"><x-ui-icon name="arrow-left" /> Kembali ke katalog</a>
    <div class="desk-heading"><div><span class="desk-code">HUNIAN / PENGAJUAN</span><h2>Ajukan sewa</h2></div></div>
    @include('rentals.messages')
    <div class="desk-rental-grid">
        <section class="desk-window"><header class="desk-windowbar"><x-ui-icon name="cube" /> Ringkasan kamar</header><div class="desk-windowbody"><h3>{{ $room->kos->name }}</h3><p>{{ $room->kos->area }}, {{ $room->kos->city }}</p><img class="desk-room-img" src="{{ asset('images/aqua-room.svg') }}" alt="Ilustrasi kamar, bukan foto asli"><h4>{{ $room->name }} · Lantai {{ $room->floor }}</h4><p class="desk-amount">Rp {{ number_format($room->price,0,',','.') }}<small> / bulan</small></p><p>{{ $room->size ?: 'Ukuran belum dicatat' }}</p><p>Konfirmasi kondisi, identitas pengelola dan syarat sewa sebelum menyetujui pembayaran.</p></div></section>
        <section class="desk-window"><header class="desk-windowbar">Informasi pengajuan</header><div class="desk-windowbody"><form method="POST" action="{{ route('rentals.store',$room) }}" class="desk-form">@csrf<label for="move-in">Rencana mulai sewa</label><input class="input" type="date" id="move-in" name="move_in" min="{{ today()->toDateString() }}" value="{{ old('move_in',today()->toDateString()) }}" required><p>Pengajuan belum mengunci kamar. Admin akan memeriksa ketersediaan dan harga, lalu membuat tagihan jika disetujui.</p><button class="btn-primary" type="submit">Kirim pengajuan <x-ui-icon name="arrow-right" /></button></form><p class="desk-notice">Tidak ada uang yang dipindahkan saat pengajuan.</p></div></section>
    </div>
</div>
@endsection
