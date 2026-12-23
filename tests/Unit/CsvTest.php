<?php

declare(strict_types=1);

use App\Support\Csv;

it('menetralkan sel yang dapat dieksekusi sebagai formula spreadsheet', function (): void {
    expect(Csv::row(['=1+1', '+cmd', '-2+3', '@SUM', "\t=1+1", "\r=1+1", '  =1+1']))
        ->toBe(["'=1+1", "'+cmd", "'-2+3", "'@SUM", "'\t=1+1", "'\r=1+1", "'  =1+1"]);
});

it('mempertahankan nilai CSV yang aman dan tipe non-string', function (): void {
    expect(Csv::row(['Nama Budi', '', 123, 1.5, true, null]))
        ->toBe(['Nama Budi', '', 123, 1.5, true, null]);
});
