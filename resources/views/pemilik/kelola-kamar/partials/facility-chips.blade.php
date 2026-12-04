<div class="d-flex flex-wrap gap-1 mt-2" aria-label="Pilihan cepat fasilitas kamar">
    @foreach(['AC', 'Kamar Mandi Dalam', 'WiFi', 'Kasur', 'Lemari', 'Meja Belajar', 'Water Heater'] as $item)
        <button type="button" class="facility-chip-btn" data-facility="{{ $item }}">+ {{ $item }}</button>
    @endforeach
</div>

@once
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var textarea = document.getElementById('fasilitas');
    if (!textarea) return;
    document.querySelectorAll('.facility-chip-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var fac = btn.getAttribute('data-facility');
            var current = textarea.value.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
            if (fac && !current.includes(fac)) {
                current.push(fac);
                textarea.value = current.join(', ');
            }
        });
    });
});
</script>
@endpush
@endonce
