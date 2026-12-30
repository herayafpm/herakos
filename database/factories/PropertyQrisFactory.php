<?php

namespace Database\Factories;

use App\Models\Property;
use App\Models\PropertyQris;
use App\Services\QrisPayloadService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PropertyQris>
 */
class PropertyQrisFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'payload' => self::staticPayload(),
            'merchant_name' => 'Kos Melati Jaya',
            'merchant_city' => 'Semarang',
            'nmid' => 'ID1020000000001',
            'is_active' => true,
            'verified_at' => now(),
            'updated_by' => null,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    /**
     * Build a valid static QRIS payload (EMVCo TLV + CRC16) for testing.
     */
    public static function staticPayload(string $merchantName = 'Kos Melati Jaya', string $merchantCity = 'Semarang', string $nmid = 'ID1020000000001'): string
    {
        $tlv = static fn (string $tag, string $value): string => $tag.str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT).$value;

        $merchantAccount = $tlv('00', 'ID.CO.QRIS.WWW')
            .$tlv('01', '936000140000000001')
            .$tlv('02', $nmid)
            .$tlv('03', 'UMI');

        $body = $tlv('00', '01')
            .$tlv('01', '11')
            .$tlv('26', $merchantAccount)
            .$tlv('52', '5812')
            .$tlv('53', '360')
            .$tlv('58', 'ID')
            .$tlv('59', $merchantName)
            .$tlv('60', $merchantCity)
            .$tlv('61', '50135')
            .'6304';

        return $body.(new QrisPayloadService)->crc16($body);
    }
}
