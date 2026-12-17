@props(['user', 'size' => 36])
<span {{ $attributes->class(['sk-user-avatar']) }} style="--avatar-size:{{ (int) $size }}px" aria-hidden="true"><span>{{ mb_strtoupper(mb_substr(trim($user->name ?: 'U'),0,1)) }}</span>@if($user->avatar_path)<img src="{{ route('profile.avatar', $user) }}" alt="" data-avatar-fallback decoding="async">@endif</span>
