<?php

namespace Tests\Feature;

use App\Enums\AnalyticKey;
use App\Enums\OrderStatus;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Analytics\Pages\ListAnalytics;
use App\Filament\Resources\Categories\Pages\ManageCategories;
use App\Filament\Resources\Exceptions\Pages\ListExceptions;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Widgets\EventsChart;
use App\Filament\Widgets\FunnelChart;
use App\Filament\Widgets\ProductFunnel;
use App\Filament\Widgets\ShopStats;
use App\Models\Analytic;
use App\Models\Exception;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class AdminAndExceptionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    public function test_unhandled_errors_are_recorded_without_arguments(): void
    {
        Route::get('/boom', fn () => throw new RuntimeException('Algo falló'));

        $this->get('/boom?token=secreto')->assertStatus(500);

        $error = Exception::sole();
        $this->assertSame(RuntimeException::class, $error->class);
        $this->assertSame('Algo falló', $error->message);
        $this->assertStringNotContainsString('secreto', $error->url);
    }

    public function test_query_errors_do_not_store_bound_values(): void
    {
        Route::get('/sql', fn () => DB::table('tabla_inexistente')->where('email', 'dato-privado')->get());

        $this->get('/sql')->assertStatus(500);

        $this->assertStringNotContainsString('dato-privado', Exception::sole()->message);
    }

    public function test_only_admins_reach_the_panel(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $this->actingAs($this->admin())->get('/admin')->assertOk();
    }

    public function test_panel_pages_and_widgets_render_with_data(): void
    {
        $product = Product::factory()->create(['price_cents' => 1999]);
        Analytic::create(['key' => AnalyticKey::ProductViewed, 'product_id' => $product->id, 'visitor_id' => fake()->uuid()]);
        $error = Exception::create(['class' => RuntimeException::class, 'message' => 'x', 'file' => 'a.php', 'line' => 1]);
        $order = Order::create([
            'total_cents' => 1999, 'shipping_name' => 'A', 'address' => 'B', 'city' => 'C', 'postal_code' => '1', 'country' => 'D',
        ]);

        $this->actingAs($this->admin());

        foreach (['/admin', '/admin/analytics', '/admin/exceptions', '/admin/orders', '/admin/products', '/admin/categories', '/admin/products/create'] as $url) {
            $this->get($url)->assertOk();
        }

        Livewire::test(Dashboard::class)->assertOk();
        Livewire::test(ShopStats::class)->assertSee('Visitantes únicos');
        Livewire::test(FunnelChart::class, ['pageFilters' => ['days' => 7]])->assertOk();
        Livewire::test(EventsChart::class)->assertOk();
        Livewire::test(ProductFunnel::class)->assertCanSeeTableRecords([$product]);
        Livewire::test(ListAnalytics::class)->assertCanSeeTableRecords(Analytic::all())
            ->filterTable('product', $product->id)->assertCountTableRecords(1);
        Livewire::test(ListProducts::class)->assertCanSeeTableRecords([$product]);
        Livewire::test(ManageCategories::class)->assertOk();

        Livewire::test(ListExceptions::class)->callTableAction('resolve', $error);
        $this->assertNotNull($error->refresh()->resolved_at);

        Livewire::test(ListOrders::class)->callTableAction('view', $order)->assertOk();
        Livewire::test(ListOrders::class)->callTableAction('to_processing', $order);
        $this->assertSame(OrderStatus::Processing, $order->refresh()->status);

        Livewire::test(EditProduct::class, ['record' => $product->id])
            ->assertFormSet(['price_cents' => 19.99])
            ->fillForm(['price_cents' => 25.50])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(2550, $product->refresh()->price_cents);
    }
}
