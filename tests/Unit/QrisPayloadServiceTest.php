<?php

namespace Tests\Unit;

use App\Services\QrisPayloadService;
use Database\Factories\PropertyQrisFactory;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class QrisPayloadServiceTest extends TestCase
{
    private QrisPayloadService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new QrisPayloadService;
    }

    public function test_crc16_matches_the_ccitt_false_reference_vector(): void
    {
        $this->assertSame('29B1', $this->service->crc16('123456789'));
        $this->assertSame('FFFF', $this->service->crc16(''));
    }

    public function test_generate_dynamic_sets_amount_and_point_of_initiation_and_recalculates_crc(): void
    {
        $static = PropertyQrisFactory::staticPayload('Kos Melati Jaya', 'Semarang', 'ID1020000000001');
        $staticTags = $this->service->parse($static);

        $this->assertSame('11', $staticTags['01']);
        $this->assertArrayNotHasKey('54', $staticTags);

        $dynamic = $this->service->generateDynamic($static, 300000);
        $tags = $this->service->parse($dynamic);

        $this->assertSame('12', $tags['01']);
        $this->assertSame('300000', $tags['54']);
        $this->assertSame('Kos Melati Jaya', $tags['59']);
        $this->assertSame('Semarang', $tags['60']);
        $this->assertSame('360', $tags['53']);
        $this->assertSame(substr($dynamic, -4), $tags['63']);
        $this->assertNotSame($staticTags['63'], $tags['63']);
        $this->assertStringEndsWith('6304'.$tags['63'], $dynamic);

        $this->service->validate($dynamic);

        $info = $this->service->extractInfo($dynamic);
        $this->assertSame('Kos Melati Jaya', $info['merchant_name']);
        $this->assertSame('Semarang', $info['merchant_city']);
        $this->assertSame('ID1020000000001', $info['nmid']);
        $this->assertSame('300000', $info['existing_amount']);
        $this->assertTrue($info['is_dynamic']);
    }

    public function test_generate_dynamic_removes_existing_amount_and_additional_data_tags(): void
    {
        $tlv = fn (string $tag, string $value): string => $tag.str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT).$value;

        $nestedAccount = $tlv('00', 'ID.CO.QRIS.WWW')
            .$tlv('01', '936000140000000001')
            .$tlv('02', 'ID1020000000001');

        $body = $tlv('00', '01')
            .$tlv('01', '11')
            .$tlv('26', $nestedAccount)
            .$tlv('52', '5812')
            .$tlv('53', '360')
            .$tlv('54', '50000')
            .$tlv('55', '02')
            .$tlv('56', 'REF12345')
            .$tlv('57', 'CUST-01')
            .$tlv('58', 'ID')
            .$tlv('59', 'Kos Uji')
            .$tlv('60', 'Semarang')
            .'6304';

        $static = $body.$this->service->crc16($body);
        $this->service->validate($static);

        $tags = $this->service->parse($this->service->generateDynamic($static, 1250000));

        $this->assertArrayNotHasKey('55', $tags);
        $this->assertArrayNotHasKey('56', $tags);
        $this->assertArrayNotHasKey('57', $tags);
        $this->assertSame('1250000', $tags['54']);
        $this->assertSame('12', $tags['01']);

        $keys = array_keys($tags);
        $sorted = $keys;
        sort($sorted, SORT_STRING);
        $this->assertSame($sorted, $keys, 'Tag QRIS harus terurut menaik.');

        $this->service->validate($this->service->generateDynamic($static, 1250000));
    }

    public function test_generate_dynamic_rounds_amount_to_integer_rupiah_and_is_idempotent(): void
    {
        $static = PropertyQrisFactory::staticPayload();

        $first = $this->service->generateDynamic($static, 1500000.4);
        $this->assertSame('1500000', $this->service->parse($first)['54']);

        $second = $this->service->generateDynamic($first, 2750000);
        $secondTags = $this->service->parse($second);

        $this->assertSame('2750000', $secondTags['54']);
        $this->assertSame('12', $secondTags['01']);
        $this->assertSame(1, substr_count($second, '6304'));
        $this->service->validate($second);

        $same = $this->service->generateDynamic($second, 2750000);
        $this->assertSame($second, $same);
    }

    public function test_generate_dynamic_rejects_amounts_below_one_rupiah(): void
    {
        $static = PropertyQrisFactory::staticPayload();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Nominal QRIS minimal Rp 1.');

        $this->service->generateDynamic($static, 0.4);
    }

    public function test_generate_dynamic_rejects_an_invalid_static_payload(): void
    {
        $static = PropertyQrisFactory::staticPayload();
        $tampered = substr($static, 0, -4).'0000';

        if ($tampered === $static) {
            $tampered = substr($static, 0, -4).'FFFF';
        }

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('CRC QRIS tidak valid');

        $this->service->generateDynamic($tampered, 100000);
    }

    public function test_validate_rejects_tampered_payload(): void
    {
        $static = PropertyQrisFactory::staticPayload();
        $tampered = substr($static, 0, -4).'DEAD';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('CRC QRIS tidak valid');

        $this->service->validate($tampered);
    }

    /**
     * @param  array<string, string>  $replace
     * @param  list<string>  $remove
     */
    #[DataProvider('invalidPayloadProvider')]
    public function test_validate_rejects_structurally_invalid_payloads(array $replace, array $remove, string $expectedMessage): void
    {
        $tlv = fn (string $tag, string $value): string => $tag.str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT).$value;

        $tags = [
            '00' => '01',
            '01' => '11',
            '26' => $tlv('00', 'ID.CO.QRIS.WWW').$tlv('02', 'ID1020000000001'),
            '52' => '5812',
            '53' => '360',
            '58' => 'ID',
            '59' => 'Kos Uji',
            '60' => 'Semarang',
        ];

        foreach ($replace as $tag => $value) {
            $tags[$tag] = $value;
        }

        foreach ($remove as $tag) {
            unset($tags[$tag]);
        }

        ksort($tags, SORT_STRING);

        $body = '';

        foreach ($tags as $tag => $value) {
            $body .= $tlv($tag, $value);
        }

        $body .= '6304';
        $payload = $body.$this->service->crc16($body);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($expectedMessage);

        $this->service->validate($payload);
    }

    /**
     * @return array<string, array{replace: array<string, string>, remove: list<string>, expectedMessage: string}>
     */
    public static function invalidPayloadProvider(): array
    {
        return [
            'missing merchant name' => ['replace' => [], 'remove' => ['59'], 'expectedMessage' => 'Tag wajib QRIS 59'],
            'wrong currency' => ['replace' => ['53' => '840'], 'remove' => [], 'expectedMessage' => 'harus 360 (IDR)'],
            'wrong payload format indicator' => ['replace' => ['00' => '02'], 'remove' => [], 'expectedMessage' => 'harus bernilai 01'],
            'unknown initiation method' => ['replace' => ['01' => '99'], 'remove' => [], 'expectedMessage' => 'Point of Initiation Method'],
            'decimal amount' => ['replace' => ['54' => '1500.50'], 'remove' => [], 'expectedMessage' => 'angka rupiah tanpa desimal'],
            'invalid merchant category code' => ['replace' => ['52' => '58'], 'remove' => [], 'expectedMessage' => 'harus 4 digit'],
            'empty merchant city' => ['replace' => ['60' => '   '], 'remove' => [], 'expectedMessage' => 'wajib terisi'],
        ];
    }

    public function test_parse_rejects_truncated_payload(): void
    {
        $static = PropertyQrisFactory::staticPayload();

        $this->expectException(InvalidArgumentException::class);

        $this->service->parse(substr($static, 0, 30));
    }

    public function test_parse_rejects_duplicate_tags(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Tag QRIS ganda');

        $this->service->parse('000201000201');
    }

    public function test_validate_rejects_payload_without_crc_tag_at_the_end(): void
    {
        $static = PropertyQrisFactory::staticPayload();
        $withoutCrc = substr($static, 0, -8);

        $this->expectException(InvalidArgumentException::class);

        $this->service->validate($withoutCrc);
    }
}
