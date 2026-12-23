<?php

namespace App\Modules\Payments\Gateways;

use App\Modules\Payments\Contracts\PaymentGateway;
use App\Modules\Payments\Data\PaymentChargeRequest;
use App\Modules\Payments\Data\QrisCharge;
use Illuminate\Support\Str;

/** Adapter simulasi lokal. Payload QR ini untuk demonstrasi, bukan QR merchant produksi. */
final class FakeQrisGateway implements PaymentGateway
{
    public function createQrisCharge(PaymentChargeRequest $request): QrisCharge
    {
        $reference = 'FAKE-'.strtoupper(Str::random(20));
        $fields = $this->tlv('00', '01')
            .$this->tlv('01', '12')
            .$this->tlv('52', '0000')
            .$this->tlv('53', '360')
            .$this->tlv('54', (string) $request->amount)
            .$this->tlv('58', 'ID')
            .$this->tlv('59', 'KASIRKU DEMO')
            .$this->tlv('60', 'INDONESIA')
            .$this->tlv('62', $this->tlv('05', substr($request->reference, 0, 25)));
        $base = $fields.'6304';

        return new QrisCharge($reference, $base.$this->crc16($base), now()->addSeconds($request->expiresInSeconds));
    }

    public function name(): string { return 'fake-qris-sandbox'; }

    public function isSandbox(): bool { return true; }

    private function tlv(string $id, string $value): string
    {
        return $id.str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT).$value;
    }

    private function crc16(string $data): string
    {
        $crc = 0xFFFF;
        foreach (str_split($data) as $char) {
            $crc ^= ord($char) << 8;
            for ($i = 0; $i < 8; $i++) {
                $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
                $crc &= 0xFFFF;
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }
}
