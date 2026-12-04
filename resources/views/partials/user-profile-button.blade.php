@php
    $profileUser = Auth::user();
    $isProfileActive = request()->routeIs('profile.*');
@endphp
<a href="{{ route('profile.edit') }}"
   class="nk-user-pill {{ $isProfileActive ? 'active' : '' }}"
   aria-label="Profil saya, {{ $profileUser->name }}"
   @if($isProfileActive) aria-current="page" @endif
   title="Profil saya &amp; pengaturan akun">
    <span class="nk-user-avatar" aria-hidden="true">{{ $profileUser->initials }}</span>
    <span class="nk-user-name d-none d-sm-inline">{{ $profileUser->name }}</span>
</a>
