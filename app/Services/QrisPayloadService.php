<?php

namespace App\Services;

use InvalidArgumentException;

class QrisPayloadService
{
    /**
     * @return array<string, string>
     */
    public function parse(string $payload): array
    {
        $payload = trim($payload);

        if ($payload === '') {
            throw new InvalidArgumentException('Payload QRIS kosong.');
        }

        $length = strlen($payload);
        $offset = 0;
        $tags = [];

        while ($offset < $length) {
            if ($length - $offset < 4) {
                throw new InvalidArgumentException('Struktur TLV QRIS tidak valid (data terpotong).');
            }

            $tag = substr($payload, $offset, 2);
            $lengthPart = substr($payload, $offset + 2, 2);

            if (! ctype_digit($tag) || ! ctype_digit($lengthPart)) {
                throw new InvalidArgumentException('Struktur TLV QRIS tidak valid (tag/panjang bukan angka).');
            }

            $valueLength = (int) $lengthPart;
            $value = substr($payload, $offset + 4, $valueLength);

            if (strlen($value) !== $valueLength) {
                throw new InvalidArgumentException("Nilai tag {$tag} tidak sesuai panjang yang dideklarasikan.");
            }

            if (array_key_exists($tag, $tags)) {
                throw new InvalidArgumentException("Tag QRIS ganda ditemukan: {$tag}.");
            }

            $tags[$tag] = $value;
            $offset += 4 + $valueLength;
        }

        return $tags;
    }

    public function validate(string $payload): void
    {
        $payload = trim($payload);
        $tags = $this->parse($payload);

        foreach (['00', '52', '53', '58', '59', '60', '63'] as $required) {
            if (! array_key_exists($required, $tags)) {
                throw new InvalidArgumentException("Tag wajib QRIS {$required} tidak ditemukan.");
            }
        }

        if ($tags['00'] !== '01') {
            throw new InvalidArgumentException('Payload Format Indicator (tag 00) harus bernilai 01.');
        }

        if (isset($tags['01']) && ! in_array($tags['01'], ['11', '12'], true)) {
            throw new InvalidArgumentException('Point of Initiation Method (tag 01) tidak dikenali.');
        }

        if (! preg_match('/^\d{4}$/', $tags['52'])) {
            throw new InvalidArgumentException('Merchant Category Code (tag 52) harus 4 digit.');
        }

        if ($tags['53'] !== '360') {
            throw new InvalidArgumentException('Mata uang QRIS (tag 53) harus 360 (IDR).');
        }

        if (strlen($tags['58']) !== 2) {
            throw new InvalidArgumentException('Kode negara (tag 58) harus 2 karakter.');
        }

        if (trim($tags['59']) === '' || trim($tags['60']) === '') {
            throw new InvalidArgumentException('Nama merchant (tag 59) dan kota (tag 60) wajib terisi.');
        }

        if (isset($tags['54']) && ! preg_match('/^\d{1,13}$/', $tags['54'])) {
            throw new InvalidArgumentException('Nominal transaksi (tag 54) harus berupa angka rupiah tanpa desimal.');
        }

        if (strlen($tags['63']) !== 4) {
            throw new InvalidArgumentException('CRC (tag 63) harus 4 karakter.');
        }

        $totalLength = strlen($payload);

        if ($totalLength < 8 || substr($payload, -8, 4) !== '6304') {
            throw new InvalidArgumentException('Tag CRC (63) harus berada di akhir payload dengan panjang 04.');
        }

        $expected = $this->crc16(substr($payload, 0, -4));

        if (strtoupper($tags['63']) !== $expected) {
            throw new InvalidArgumentException('CRC QRIS tidak valid. Pastikan QRIS statis yang dimasukkan benar.');
        }
    }

    public function generateDynamic(string $staticPayload, float|int $amount): string
    {
        $staticPayload = trim($staticPayload);
        $this->validate($staticPayload);

        $amount = (int) round((float) $amount);

        if ($amount < 1) {
            throw new InvalidArgumentException('Nominal QRIS minimal Rp 1.');
        }

        if (strlen((string) $amount) > 13) {
            throw new InvalidArgumentException('Nominal QRIS terlalu besar.');
        }

        $tags = $this->parse($staticPayload);

        unset($tags['54'], $tags['55'], $tags['56'], $tags['57'], $tags['63']);

        $tags['01'] = '12';
        $tags['54'] = (string) $amount;

        ksort($tags, SORT_STRING);

        $body = '';

        foreach ($tags as $tag => $value) {
            if (strlen($value) > 99) {
                throw new InvalidArgumentException("Nilai tag {$tag} melebihi 99 karakter.");
            }

            $body .= $tag.str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT).$value;
        }

        $body .= '6304';

        return $body.$this->crc16($body);
    }

    /**
     * @return array{merchant_name: string, merchant_city: string, nmid: ?string, existing_amount: ?string, is_dynamic: bool}
     */
    public function extractInfo(string $payload): array
    {
        $payload = trim($payload);
        $this->validate($payload);
        $tags = $this->parse($payload);

        $nmid = null;

        foreach (['51', '50', '49', '48', '47', '46', '45', '44', '43', '42', '41', '40', '39', '38', '37', '36', '35', '34', '33', '32', '31', '30', '29', '28', '27', '26'] as $accountTag) {
            if (! isset($tags[$accountTag])) {
                continue;
            }

            $nested = $this->parseNested($tags[$accountTag]);

            if (isset($nested['02']) && preg_match('/^[A-Za-z0-9]+$/', $nested['02'])) {
                $nmid = $nested['02'];
                break;
            }
        }

        return [
            'merchant_name' => $tags['59'],
            'merchant_city' => $tags['60'],
            'nmid' => $nmid,
            'existing_amount' => $tags['54'] ?? null,
            'is_dynamic' => ($tags['01'] ?? '11') === '12',
        ];
    }

    public function crc16(string $data): string
    {
        $crc = 0xFFFF;
        $length = strlen($data);

        for ($i = 0; $i < $length; $i++) {
            $crc ^= ord($data[$i]) << 8;

            for ($bit = 0; $bit < 8; $bit++) {
                if (($crc & 0x8000) !== 0) {
                    $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
                } else {
                    $crc = ($crc << 1) & 0xFFFF;
                }
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }

    /**
     * @return array<string, string>
     */
    private function parseNested(string $value): array
    {
        $result = [];
        $offset = 0;
        $length = strlen($value);

        while ($offset + 4 <= $length) {
            $tag = substr($value, $offset, 2);
            $lengthPart = substr($value, $offset + 2, 2);

            if (! ctype_digit($tag) || ! ctype_digit($lengthPart)) {
                break;
            }

            $valueLength = (int) $lengthPart;
            $subValue = substr($value, $offset + 4, $valueLength);

            if (strlen($subValue) !== $valueLength) {
                break;
            }

            $result[$tag] = $subValue;
            $offset += 4 + $valueLength;
        }

        return $result;
    }
}
