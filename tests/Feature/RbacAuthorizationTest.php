<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function createUserWithRole(string $username, string $roleName): User
    {
        $user = User::create([
            'username' => $username,
            'password' => 'password',
            'full_name' => ucfirst($roleName).' User',
            'role' => $roleName,
            'status' => true,
        ]);

        $role = Role::where('name', $roleName)->firstOrFail();
        $user->roles()->attach($role->id);

        return $user;
    }

    public function test_staff_bi_chan_403_khi_truy_cap_chuc_nang_quan_tri_va_quan_ly(): void
    {
        // Arrange
        $staff = $this->createUserWithRole('staff_rbac', 'staff');
        $this->actingAs($staff);

        // Act & Assert (Bị từ chối 403 theo Least Privilege)
        $this->get(route('users.index'))->assertStatus(403);
        $this->get(route('stock-check.index'))->assertStatus(403);
        $this->post(route('products.store'), [])->assertStatus(403);
        $this->post(route('inbounds.cancel', 1))->assertStatus(403);
    }

    public function test_staff_duoc_phep_truy_cap_chuc_nang_nhap_xuat_va_bao_cao(): void
    {
        // Arrange
        $staff = $this->createUserWithRole('staff_allowed', 'staff');
        $this->actingAs($staff);

        // Act & Assert (Được phép 200)
        $this->get(route('inbounds.create'))->assertStatus(200);
        $this->get(route('outbounds.create'))->assertStatus(200);
        $this->get(route('reports.low-stock'))->assertStatus(200);
    }

    public function test_manager_duoc_kiem_ke_nhung_bi_chan_403_quan_ly_user(): void
    {
        // Arrange
        $manager = $this->createUserWithRole('manager_rbac', 'manager');
        $this->actingAs($manager);

        // Act & Assert
        $this->get(route('stock-check.index'))->assertStatus(200);
        $this->get(route('users.index'))->assertStatus(403);
    }

    public function test_admin_co_toan_quyen_quan_ly_nguoi_dung_va_kho(): void
    {
        // Arrange
        $admin = $this->createUserWithRole('admin_rbac', 'admin');
        $this->actingAs($admin);

        // Act & Assert
        $this->get(route('users.index'))->assertStatus(200);
        $this->get(route('stock-check.index'))->assertStatus(200);
    }

    public function test_kiem_tra_many_to_many_va_thu_hoi_quyen_khi_go_role(): void
    {
        // Arrange: User có 2 role (staff + manager)
        $user = $this->createUserWithRole('multi_role_user', 'staff');
        $managerRole = Role::where('name', 'manager')->firstOrFail();
        $user->roles()->attach($managerRole->id);

        // Assert: Có quyền của manager nhưng không có quyền users.manage của admin
        $this->assertTrue($user->hasPermission('stock_check.adjust'));
        $this->assertFalse($user->hasPermission('users.manage'));

        // Act: Thu hồi role manager
        $user->roles()->detach($managerRole->id);

        // Assert: Mất quyền stock_check.adjust ngay lập tức
        $this->assertFalse($user->hasPermission('stock_check.adjust'));
        $this->assertTrue($user->hasPermission('inbounds.create'));
    }
}
