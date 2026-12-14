<?php

namespace Tests\Unit;

use App\Services\InboundService;
use App\Services\ProductService;
use App\Services\StockCardService;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class InboundServiceTest extends TestCase
{
    private InboundService $inboundService;

    protected function setUp(): void
    {
        parent::setUp();

        // Cô lập InboundService bằng Mockery (không phụ thuộc Database thật)
        $mockProductService = Mockery::mock(ProductService::class);
        $mockStockCardService = Mockery::mock(StockCardService::class);

        $this->inboundService = new InboundService($mockProductService, $mockStockCardService);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    #[DataProvider('weightedAverageCostProvider')]
    public function test_tinh_gia_von_binh_quan_gia_quyen_dung_theo_qt6(
        float $oldQty,
        float $oldCost,
        float $inQty,
        float $inPrice,
        float $expectedCost
    ): void {
        // Arrange & Act
        $result = $this->inboundService->tinhGiaVonBinhQuan($oldQty, $oldCost, $inQty, $inPrice);

        // Assert
        $this->assertSame($expectedCost, $result);
    }

    public static function weightedAverageCostProvider(): array
    {
        return [
            'ton_cu_bang_khong_lay_gia_nhap_moi' => [0, 0, 10, 20000000, 20000000.0],
            'binh_quan_gia_quyen_chuan' => [10, 10000000, 10, 14000000, 12000000.0],
            'lam_tron_hai_chu_so_thap_phan' => [3, 10000000, 2, 12500001, 11000000.4],
            'bien_tong_so_luong_khong_duong_tra_ve_gia_nhap' => [0, 10000000, 0, 15000000, 15000000.0],
        ];
    }

    public function test_tinh_tong_tien_danh_sach_rong_tra_ve_khong(): void
    {
        // Arrange
        $items = [];

        // Act
        $total = $this->inboundService->tinhTongTien($items);

        // Assert
        $this->assertSame(0.0, $total);
    }

    public function test_tinh_tong_tien_nhieu_san_pham_tra_ve_tong_chinh_xac(): void
    {
        // Arrange
        $items = [
            ['quantity' => 2, 'import_price' => 15000000],
            ['quantity' => 3, 'import_price' => 8500000],
        ];

        // Act
        $total = $this->inboundService->tinhTongTien($items);

        // Assert
        $this->assertSame(55500000.0, $total);
    }
}
