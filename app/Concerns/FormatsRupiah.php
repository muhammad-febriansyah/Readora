<?php

namespace App\Concerns;

trait FormatsRupiah
{
    /**
     * For example 45000 becomes "Rp 45.000".
     */
    protected function rupiah(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }
}
