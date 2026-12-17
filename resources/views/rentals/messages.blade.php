@if(session('rental_success'))<p class="desk-notice" role="status">{{ session('rental_success') }}</p>@endif
@if($errors->any())<div class="desk-notice desk-error" role="alert"><strong>Periksa kembali</strong><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
