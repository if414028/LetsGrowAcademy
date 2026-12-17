<?php

namespace Tests\Feature;

use App\Models\Contest;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ContestInstallationDateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        foreach ([
            '0001_01_01_000000_create_users_table.php',
            '2026_01_03_065641_create_permission_tables.php',
            '2026_01_03_090852_create_products_table.php',
            '2026_01_03_090906_create_customers_table.php',
            '2026_01_03_090907_create_sales_orders_table.php',
            '2026_01_03_090908_create_sales_order_items_table.php',
            '2026_01_03_090948_create_contests_table.php',
            '2026_01_03_091001_create_contest_participants_table.php',
            '2026_02_02_064926_add_type_and_description_to_products_table.php',
            '2026_02_10_072111_add_deleted_at_to_contests_table.php',
            '2026_02_23_153042_add_rules_to_contests_table.php',
            '2026_03_16_130058_add_max_install_date_to_contests_table.php',
            '2026_07_30_000001_create_subscriptions_table.php',
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
        // The full bundle migration uses MySQL-specific index inspection.
        Schema::table('sales_order_items', function (Blueprint $table) {
            $table->foreignId('parent_item_id')->nullable();
        });
        $this->withoutVite();
    }

    public function test_contest_counts_completed_orders_by_installation_date(): void
    {
        $adminRole = Role::findOrCreate('Head Admin', 'web');
        $admin = User::factory()->create()->assignRole($adminRole);
        $planner = User::factory()->create(['name' => 'Johan'])->assignRole(Role::findOrCreate('Health Planner', 'web'));
        $contest = Contest::create([
            'title' => 'Year End Incentives',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-18',
            'max_install_date' => '2026-12-18',
            'target_unit' => 3,
            'created_by_user_id' => $admin->id,
            'created_by_role_id' => $adminRole->id,
            'status' => 'active',
        ]);
        $contest->participants()->attach($planner);

        $customerId = DB::table('customers')->insertGetId(['full_name' => 'Customer']);
        $productId = DB::table('products')->insertGetId(['sku' => 'NS-1', 'product_name' => 'Product']);
        foreach ([
            ['2026-11-29', '2026-12-01', 'selesai'],
            ['2026-12-06', '2026-12-09', 'selesai'],
            ['2026-12-07', '2026-12-09', 'selesai'],
            ['2026-11-28', '2026-11-30', 'selesai'],
            ['2026-12-17', '2026-12-19', 'selesai'],
            ['2026-12-08', '2026-12-10', 'dijadwalkan'],
            ['2026-12-08', null, 'selesai'],
        ] as $index => [$keyIn, $install, $status]) {
            $orderId = DB::table('sales_orders')->insertGetId([
                'order_no' => 'SO-'.$index,
                'sales_user_id' => $planner->id,
                'customer_id' => $customerId,
                'key_in_at' => $keyIn.' 10:00:00',
                'install_date' => $install,
                'status' => $status,
            ]);
            DB::table('sales_order_items')->insert(['sales_order_id' => $orderId, 'product_id' => $productId]);
        }

        $url = route('contests.show', $contest);
        $response = $this->actingAs($admin)->get($url)->assertOk();
        $this->assertSame(3, $response->viewData('rows')[0]['done']);
        $this->assertSame(100, $response->viewData('rows')[0]['pct']);

        $contest->update(['max_install_date' => '2026-12-20']);
        $response = $this->get($url)->assertOk();
        $this->assertSame(3, $response->viewData('rows')[0]['done']);

        $contest->update(['max_install_date' => '2026-12-01']);
        $response = $this->get($url)->assertOk();
        $this->assertSame(1, $response->viewData('rows')[0]['done']);
    }
}
