@extends('layouts.public-explorer')
@section('title', 'Demo kos 3D')
@section('content')
@php
    $demoRooms = [];
    foreach (range(1,3) as $floor) {
        foreach (range(0,2) as $slot) {
            $demoRooms[] = ['id'=>'demo-'.$floor.'-'.$slot,'name'=>'Kamar '.$floor.'0'.($slot+1),'floor'=>$floor,'slot'=>$slot,'size'=>'3 × 4 m (contoh)','price'=>950000 + $floor*100000 + $slot*50000,'status'=>$slot===2 && $floor===2?'terisi':'tersedia','facilities'=>['kasur','meja','lemari','jendela','ac','wifi'],'color'=>'#e5eff2','match'=>true];
        }
    }
@endphp
<header class="sk-demo-header tour-studio-header">
    <div><p class="sk-page-kicker">SmartKos / 3D studio</p><h1>Intip kamar, <em>sebelum pindah.</em></h1><p>Kenali ruangnya dari berbagai sudut. Pilih kamar, lihat interior, lalu masuk virtual jika perangkat mendukung.</p></div>
    <a class="btn-secondary" href="{{ route('rooms.index') }}"><x-ui-icon name="arrow-left" size="18" /> Kembali ke katalog</a>
</header>
<div class="sk-demo-layout tour-studio" x-data="{rooms: {{ Js::from($demoRooms) }}, selected: 'demo-1-0', floor: 1, mode: 'loading', renderer: '', timer: null, lite: false,
    init(){this.watch()}, destroy(){clearInterval(this.timer)},
    watch(){clearInterval(this.timer);let tries=0;this.timer=setInterval(()=>{let v=this.$refs.viewer;if(v?.dataset.mode && v.dataset.mode!=='loading'){this.mode=v.dataset.mode;this.renderer=v.dataset.renderer||'';clearInterval(this.timer)}else if(++tries>100){this.mode='error';clearInterval(this.timer)}},250)},
    get room(){return this.rooms.find(r=>r.id===this.selected)||this.rooms[0]},
    choose(id){this.selected=id;this.floor=this.room.floor;if(!['loading','error'].includes(this.mode))this.go('dollhouse')},
    go(view){$dispatch('kos-goto',{id:this.selected,view})}, reset(){$dispatch('kos-reset')},
    toggleLite(){let v=this.$refs.viewer;this.lite=this.renderer!=='software';v.toggleAttribute('data-lite',this.lite);this.mode='loading';v.retry();this.watch()}
}" @kos-state.window="mode=$event.detail.mode;renderer=$event.detail.renderer||$refs.viewer.dataset.renderer||'';if($event.detail.roomId){selected=$event.detail.roomId;floor=room.floor}">
    <section class="sk-demo-viewport tour-studio-viewport">
        <div class="sk-demo-windowbar"><span><x-ui-icon name="cube" size="19" /> Studio Meruya <small>MODEL CONTOH</small></span><span class="tour-mode-label" role="status" x-text="mode==='loading'?'Memuat model':mode==='error'?'Model belum tersedia':mode==='inside'?'Di dalam kamar':mode==='dollhouse'?'Interior · '+room.name:'Tampak gedung'"></span></div>
        <div class="sk-viewer-stage sk-demo-stage"><kos-viewer x-ref="viewer" data-rooms="{{ json_encode($demoRooms) }}"></kos-viewer>
            <div class="sk-tour-loading" x-show="mode==='loading'">Memuat model…</div>
            <div class="tour-error-overlay" x-show="mode==='error'" x-cloak><img src="{{ asset('images/metro-building.png') }}" alt="Ilustrasi gedung contoh"><p>Model belum bisa dimuat. Coba mode ringan.</p><button type="button" class="btn-primary" @click="toggleLite()">Coba lagi</button></div>
            <div class="sk-tour-move" x-show="mode==='inside'" x-cloak>@foreach(['forward'=>'arrow-up','left'=>'arrow-left','back'=>'arrow-down','right'=>'arrow-right'] as $dir=>$icon)<button type="button" aria-label="{{ ['forward'=>'Maju','left'=>'Geser kiri','back'=>'Mundur','right'=>'Geser kanan'][$dir] }}" @pointerdown.prevent="$dispatch('kos-move',{dir:'{{ $dir }}',on:true})" @pointerup="$dispatch('kos-move',{dir:'{{ $dir }}',on:false})" @pointerleave="$dispatch('kos-move',{dir:'{{ $dir }}',on:false})" @pointercancel="$dispatch('kos-move',{dir:'{{ $dir }}',on:false})"><x-ui-icon :name="$icon" size="20" /></button>@endforeach</div>
        </div>
        <div class="sk-demo-toolbar tour-studio-tools" role="group" aria-label="Kontrol model">
            <button type="button" class="btn-secondary" :aria-pressed="mode==='overview'" @click="reset()" :disabled="mode==='loading'||mode==='error'"><x-ui-icon name="home" size="18"/> Gedung</button>
            <button type="button" class="btn-secondary" :aria-pressed="mode==='dollhouse'" @click="go('dollhouse')" :disabled="mode==='loading'||mode==='error'"><x-ui-icon name="cube" size="18"/> Interior</button>
            <button type="button" class="btn-secondary" :aria-pressed="mode==='inside'" x-show="renderer==='webgl'" x-cloak @click="go('inside')" :disabled="['loading','error','entering','leaving'].includes(mode)">Masuk virtual</button>
            <div class="sk-demo-zoom" x-show="mode==='overview'||mode==='dollhouse'"><button type="button" class="btn-secondary" aria-label="Perbesar" @click="$dispatch('kos-zoom',{factor:.8})"><x-ui-icon name="plus" size="18"/></button><button type="button" class="btn-secondary" aria-label="Perkecil" @click="$dispatch('kos-zoom',{factor:1.25})"><x-ui-icon name="minus" size="18"/></button></div>
        </div>
        <div class="tour-studio-footer"><p x-text="mode==='inside'?'Geser untuk menoleh. Gunakan WASD atau tombol arah untuk berjalan.':'Geser untuk memutar. Pilih kamar dari daftar atau ketuk model.'"></p><button type="button" class="tour-lite-button" @click="toggleLite()" :disabled="mode==='loading'" x-text="renderer==='software'?'Coba WebGL':'Mode ringan'"></button></div>
        <noscript><p>Aktifkan JavaScript untuk memutar model. Berikut tampak gedung contoh.</p><img src="{{ asset('images/metro-building.png') }}" alt="Gedung kos contoh"></noscript>
    </section>
    <aside class="sk-demo-panel tour-studio-panel">
        <p class="sk-page-kicker">01 / Pilih kamar</p><h2>Temukan ruangmu.</h2><p class="sk-demo-note">Properti fiktif · harga dan ukuran hanya ilustrasi.</p>
        <div class="tour-floor-tabs" role="group" aria-label="Pilih lantai">@foreach(range(1,3) as $f)<button type="button" :aria-pressed="floor==={{ $f }}" @click="floor={{ $f }}">Lantai {{ $f }}</button>@endforeach</div>
        @foreach(range(1,3) as $f)
        <div class="sk-demo-room-grid" x-show="floor==={{ $f }}" @if($f!==1) x-cloak @endif>@foreach(collect($demoRooms)->where('floor',$f) as $room)<button type="button" :aria-pressed="selected==='{{ $room['id'] }}'" @click="choose('{{ $room['id'] }}')"><strong>{{ $room['name'] }}</strong><small class="{{ $room['status']==='tersedia'?'tour-free':'tour-taken' }}">{{ ucfirst($room['status']) }}</small></button>@endforeach</div>
        @endforeach
        <div class="sk-demo-selected tour-selected"><p class="sk-page-kicker">02 / Detail kamar</p><h3 x-text="room.name"></h3><p class="tour-room-meta"><span x-text="room.size"></span> · Lantai <span x-text="room.floor"></span></p><strong x-text="new Intl.NumberFormat('id-ID',{style:'currency',currency:'IDR',maximumFractionDigits:0}).format(room.price)"></strong><small> / bulan (contoh)</small><p class="tour-facility-heading">Fasilitas contoh</p><div class="tour-facilities">@foreach(['Kasur','Meja','Lemari','Jendela','AC','Wi-Fi'] as $facility)<span><x-ui-icon name="check" size="14"/> {{ $facility }}</span>@endforeach</div><button type="button" class="btn-primary tour-room-cta" @click="go('dollhouse')" :disabled="mode==='loading'||mode==='error'">Lihat interior <x-ui-icon name="arrow-right" size="17"/></button></div>
    </aside>
</div>
@endsection
