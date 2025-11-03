<?php

namespace App\Services;

class SipCalculator {
  public function compute(float $P, float $ratePct, int $years): array {
    $r = $ratePct/100/12;
    $n = $years*12;
    $fv = $P * ((pow(1+$r,$n)-1)/$r) * (1+$r);
    $total = $P*$n;
    return [
      'summary' => [
        'years'=>$years,
        'total_invested'=>round($total,2),
        'corpus'=>round($fv,2),
      ]
    ];
  }
}

