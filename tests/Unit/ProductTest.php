<?php

namespace Tests\Unit;

use App\Models\Product;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProductTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    #[DataProvider('lowStockProvider')]
    public function test_is_low_stock_kiem_tra_bien_ton_kho(int $quantity, int $minQuantity, bool $expected): void
    {
        // Arrange
        $product = new Product([
            'quantity' => $quantity,
            'min_quantity' => $minQuantity,
        ]);

        // Act
        $result = $product->isLowStock();

        // Assert
        $this->assertSame($expected, $result);
    }

    public static function lowStockProvider(): array
    {
        return [
            'ton_nho_hon_muc_toi_thieu' => [3, 5, true],
            'ton_bang_muc_toi_thieu_bien' => [5, 5, true],
            'ton_bang_khong' => [0, 5, true],
            'ton_lon_hon_muc_toi_thieu' => [6, 5, false],
        ];
    }

    public function test_is_aging_overstock_khong_co_ngay_mo_ban_tra_ve_false(): void
    {
        // Arrange
        $product = new Product([
            'release_date' => null,
            'quantity' => 10,
        ]);

        // Act
        $result = $product->isAgingOverstock(12);

        // Assert
        $this->assertFalse($result);
    }

    public function test_is_aging_overstock_ton_kho_bang_khong_tra_ve_false(): void
    {
        // Arrange
        Carbon::setTestNow(Carbon::create(2026, 12, 1));
        $product = new Product([
            'release_date' => '2024-01-01',
            'quantity' => 0,
        ]);

        // Act
        $result = $product->isAgingOverstock(12);

        // Assert
        $this->assertFalse($result);
    }

    #[DataProvider('agingRiskProvider')]
    public function test_aging_risk_level_va_label_theo_so_thang_mo_ban(
        string $releaseDate,
        int $quantity,
        string $expectedLevel,
        string $expectedLabel
    ): void {
        // Arrange: Cố định thời gian để test lặp lại ổn định (Repeatable - F.I.R.S.T)
        Carbon::setTestNow(Carbon::create(2026, 12, 1));
        $product = new Product([
            'release_date' => $releaseDate,
            'quantity' => $quantity,
        ]);

        // Act
        $level = $product->aging_risk_level;
        $label = $product->aging_risk_label;

        // Assert
        $this->assertSame($expectedLevel, $level);
        $this->assertSame($expectedLabel, $label);
    }

    public static function agingRiskProvider(): array
    {
        return [
            'duoi_6_thang_binh_thuong' => ['2026-09-01', 10, 'normal', 'Bình thường (<6 tháng)'],
            'dung_6_thang_canh_bao' => ['2026-06-01', 10, 'warning', 'Cần lưu ý (>6 tháng)'],
            'tu_6_den_11_thang_canh_bao' => ['2026-02-01', 10, 'warning', 'Cần lưu ý (>6 tháng)'],
            'dung_12_thang_bao_dong' => ['2025-12-01', 10, 'danger', 'Báo động ứ đọng (>12 tháng)'],
            'tren_12_thang_bao_dong' => ['2024-06-01', 5, 'danger', 'Báo động ứ đọng (>12 tháng)'],
        ];
    }

    public function test_inventory_value_tinh_tong_gia_tri_ton_kho_chinh_xac(): void
    {
        // Arrange
        $product = new Product([
            'quantity' => 4,
            'cost_price' => 15500000,
        ]);

        // Act
        $value = $product->inventory_value;

        // Assert
        $this->assertEquals(62000000.0, $value);
    }
}
