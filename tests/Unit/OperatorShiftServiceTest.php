<?php

namespace Tests\Unit;

use App\Services\OperatorShiftService;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class OperatorShiftServiceTest extends TestCase
{
    public function test_build_window_handles_day_shift(): void
    {
        $window = OperatorShiftService::buildWindow(
            CarbonImmutable::create(2026, 12, 14),
            '06:00:00',
            '14:00:00',
            60,
            60,
            30
        );

        $this->assertSame(
            '2026-12-14 06:00:00',
            $window['shift_mulai_at']->format('Y-m-d H:i:s')
        );

        $this->assertSame(
            '2026-12-14 14:00:00',
            $window['shift_selesai_at']->format('Y-m-d H:i:s')
        );

        $this->assertSame(
            '2026-12-14 05:00:00',
            $window['check_in_dibuka_at']->format('Y-m-d H:i:s')
        );

        $this->assertSame(
            '2026-12-14 07:00:00',
            $window['check_in_ditutup_at']->format('Y-m-d H:i:s')
        );

        $this->assertSame(
            '2026-12-14 14:30:00',
            $window['batas_check_out_at']->format('Y-m-d H:i:s')
        );
    }

    public function test_build_window_handles_overnight_shift(): void
    {
        $window = OperatorShiftService::buildWindow(
            CarbonImmutable::create(2026, 12, 14),
            '22:45:00',
            '06:45:00',
            60,
            60,
            30
        );

        $this->assertSame(
            '2026-12-14 22:45:00',
            $window['shift_mulai_at']->format('Y-m-d H:i:s')
        );

        $this->assertSame(
            '2026-12-15 06:45:00',
            $window['shift_selesai_at']->format('Y-m-d H:i:s')
        );

        $this->assertSame(
            '2026-12-14 21:45:00',
            $window['check_in_dibuka_at']->format('Y-m-d H:i:s')
        );

        $this->assertSame(
            '2026-12-14 23:45:00',
            $window['check_in_ditutup_at']->format('Y-m-d H:i:s')
        );

        $this->assertSame(
            '2026-12-15 07:15:00',
            $window['batas_check_out_at']->format('Y-m-d H:i:s')
        );
    }

    public function test_check_in_close_is_capped_by_shift_end(): void
    {
        $window = OperatorShiftService::buildWindow(
            CarbonImmutable::create(2026, 12, 14),
            '08:00:00',
            '08:30:00',
            60,
            120,
            30
        );

        $this->assertSame(
            '2026-12-14 08:30:00',
            $window['check_in_ditutup_at']->format('Y-m-d H:i:s')
        );
    }

    public function test_build_hour_slots_splits_eight_hour_shift(): void
    {
        $slots = OperatorShiftService::buildHourSlots(
            CarbonImmutable::create(2026, 12, 14, 6, 45),
            CarbonImmutable::create(2026, 12, 14, 14, 45)
        );

        $this->assertCount(8, $slots);
        $this->assertSame(1, $slots[0]['jam_ke']);
        $this->assertSame('06:45 - 07:45', $slots[0]['label']);
        $this->assertSame('13:45 - 14:45', $slots[7]['label']);
    }

    public function test_build_hour_slots_clamps_last_partial_hour(): void
    {
        $slots = OperatorShiftService::buildHourSlots(
            CarbonImmutable::create(2026, 12, 14, 8, 0),
            CarbonImmutable::create(2026, 12, 14, 9, 30)
        );

        $this->assertCount(2, $slots);
        $this->assertSame('08:00 - 09:00', $slots[0]['label']);
        $this->assertSame('09:00 - 09:30', $slots[1]['label']);
        $this->assertSame(
            '2026-12-14 09:30:00',
            $slots[1]['selesai']->format('Y-m-d H:i:s')
        );
    }

    public function test_build_hour_slots_crosses_midnight(): void
    {
        $slots = OperatorShiftService::buildHourSlots(
            CarbonImmutable::create(2026, 12, 14, 22, 45),
            CarbonImmutable::create(2026, 12, 15, 6, 45)
        );

        $this->assertCount(8, $slots);
        $this->assertSame(
            '2026-12-15 06:45:00',
            $slots[7]['selesai']->format('Y-m-d H:i:s')
        );
    }

    public function test_build_hour_slots_rejects_empty_range(): void
    {
        $slots = OperatorShiftService::buildHourSlots(
            CarbonImmutable::create(2026, 12, 14, 8, 0),
            CarbonImmutable::create(2026, 12, 14, 8, 0)
        );

        $this->assertSame([], $slots);
    }
}
