@php
    $noticeHeading = $heading ?? 'Properti Diblacklist Admin';
    $noticeReason = $kos->alasan_blacklist ?: 'Properti ini dinonaktifkan sementara oleh admin.';
    $noticeTime = $kos->blacklisted_at ? $kos->blacklisted_at->format('d M Y, H:i') : null;
    $noticeActor = $showActor ?? false ? ($kos->blacklistedBy->name ?? 'Admin') : null;
@endphp
<div class="nk-blacklist-panel small {{ $class ?? '' }}" role="status">
    <strong class="d-block mb-1">{{ $noticeHeading }}</strong>
    <div class="{{ ($noticeTime || ! empty($footnote)) ? 'mb-1' : '' }}">{{ $noticeReason }}</div>
    @if($noticeTime)
        <div class="font-mono {{ ! empty($footnote) ? 'mb-1' : '' }}" style="font-size: 0.74rem;">
            {{ $noticeActor ? "Dicatat pada {$noticeTime} oleh {$noticeActor}" : "Sejak {$noticeTime}" }}
        </div>
    @endif
    @if(! empty($footnote))
        <div style="font-size: 0.76rem;">{{ $footnote }}</div>
    @endif
</div>
