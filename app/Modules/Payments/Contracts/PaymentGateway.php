<?php

namespace App\Modules\Payments\Contracts;

use App\Modules\Payments\Data\PaymentChargeRequest;
use App\Modules\Payments\Data\QrisCharge;

/** Kontrak netral-provider; aplikasi hanya mengikat satu adapter pada satu waktu. */
interface PaymentGateway
{
    public function createQrisCharge(PaymentChargeRequest $request): QrisCharge;

    public function name(): string;

    public function isSandbox(): bool;
}
