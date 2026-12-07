<?php

if (! function_exists('rupiah')) {
    function rupiah(int|float|null $angka): string
    {
        return 'Rp '.number_format((float) $angka, 0, ',', '.');
    }
}
