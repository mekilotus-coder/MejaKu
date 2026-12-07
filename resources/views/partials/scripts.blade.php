<script src="{{ asset('assets/vendor/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('assets/vendor/sweetalert2.all.min.js') }}"></script>
@php
    $pesanFlash = [
        'sukses' => session('sukses'),
        'gagal' => session('gagal') ?? ($errors->any() ? $errors->first() : null),
        'peringatan' => session('peringatan'),
    ];
@endphp
<script>
    window.pesanFlash = {{ \Illuminate\Support\Js::from($pesanFlash) }};
</script>
<script src="{{ asset('assets/js/app.js') }}?v=4"></script>
@stack('scripts')
