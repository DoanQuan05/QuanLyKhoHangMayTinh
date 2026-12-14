<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'users.manage' => 'Quản lý tài khoản người dùng',
            'products.manage' => 'Thêm, sửa, xóa sản phẩm',
            'suppliers.manage' => 'Thêm, sửa, xóa nhà cung cấp',
            'customers.manage' => 'Thêm, sửa, xóa khách hàng',
            'inbounds.create' => 'Tạo phiếu nhập kho',
            'inbounds.cancel' => 'Hủy phiếu nhập kho',
            'outbounds.create' => 'Tạo phiếu xuất kho',
            'outbounds.cancel' => 'Hủy phiếu xuất kho',
            'stock_check.adjust' => 'Kiểm kê và điều chỉnh tồn kho',
            'reports.view' => 'Xem báo cáo thống kê kho',
        ];

        $permissionIds = [];
        foreach ($permissions as $code => $description) {
            $permission = Permission::updateOrCreate(
                ['code' => $code],
                ['description' => $description]
            );
            $permissionIds[$code] = $permission->id;
        }

        $roleDefinitions = [
            'admin' => [
                'description' => 'Quản trị viên hệ thống (toàn quyền)',
                'permissions' => array_keys($permissions),
            ],
            'manager' => [
                'description' => 'Quản lý kho (nghiệp vụ kho, không quản lý tài khoản)',
                'permissions' => [
                    'products.manage',
                    'suppliers.manage',
                    'customers.manage',
                    'inbounds.create',
                    'inbounds.cancel',
                    'outbounds.create',
                    'outbounds.cancel',
                    'stock_check.adjust',
                    'reports.view',
                ],
            ],
            'staff' => [
                'description' => 'Nhân viên kho (nhập/xuất kho và xem báo cáo)',
                'permissions' => [
                    'inbounds.create',
                    'outbounds.create',
                    'reports.view',
                ],
            ],
        ];

        foreach ($roleDefinitions as $roleName => $data) {
            $role = Role::updateOrCreate(
                ['name' => $roleName],
                ['description' => $data['description']]
            );

            $syncIds = array_map(fn (string $code) => $permissionIds[$code], $data['permissions']);
            $role->permissions()->sync($syncIds);
        }

        // Đồng bộ các user hiện có sang bảng user_roles
        $rolesByName = Role::pluck('id', 'name');
        User::query()->each(function (User $user) use ($rolesByName) {
            if (isset($rolesByName[$user->role])) {
                $user->roles()->syncWithoutDetaching([$rolesByName[$user->role]]);
            }
        });
    }
}
