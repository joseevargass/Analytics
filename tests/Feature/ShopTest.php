<?php

namespace Tests\Feature;

use App\Enums\AnalyticKey;
use App\Enums\OrderStatus;
use App\Models\Analytic;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Analytics;
use App\Services\FunnelReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    private const SHIPPING = [
        'shipping_name' => 'Ana', 'address' => 'Calle 1', 'city' => 'Madrid', 'postal_code' => '28001', 'country' => 'España',
    ];

    public function test_search_filters_and_sorting(): void
    {
        $category = Category::factory()->create(['slug' => 'audio']);
        Product::factory()->create(['name' => 'Altavoz azul', 'category_id' => $category->id, 'price_cents' => 5000]);
        Product::factory()->create(['name' => 'Silla roja', 'price_cents' => 2000, 'stock' => 0]);
        Product::factory()->create(['name' => 'Producto oculto', 'is_active' => false]);

        $this->get('/')->assertOk()->assertSee('Altavoz azul')->assertSee('Silla roja')->assertDontSee('Producto oculto');
        $this->get('/?q=altavoz')->assertSee('Altavoz azul')->assertDontSee('Silla roja');
        $this->get('/?q=%25')->assertSee('0 resultado(s)');
        $this->get('/?category=audio')->assertSee('Altavoz azul')->assertDontSee('Silla roja');
        $this->get('/?max_price=30')->assertSee('Silla roja')->assertDontSee('Altavoz azul');
        $this->get('/?in_stock=1')->assertDontSee('Silla roja');
        $this->get('/?sort=price_asc')->assertSeeInOrder(['Silla roja', 'Altavoz azul']);
        $this->get('/?min_price=abc&q[]=1&sort=drop')->assertOk();

        $this->assertDatabaseHas('analytics', ['key' => AnalyticKey::ProductSearch->value]);
        $this->assertDatabaseHas('analytics', ['key' => AnalyticKey::ProductFiltered->value]);
    }

    public function test_inactive_product_page_is_not_found(): void
    {
        $product = Product::factory()->create(['is_active' => false]);

        $this->get("/productos/{$product->slug}")->assertNotFound();
        $this->assertDatabaseCount('exceptions', 0);
    }

    public function test_full_funnel_from_anonymous_visit_to_purchase(): void
    {
        $product = Product::factory()->create(['price_cents' => 1500, 'stock' => 5]);
        $user = User::factory()->create();

        // Anónimo: listado y ficha.
        $cookie = $this->get('/')->assertOk()->getCookie(Analytics::VISITOR_COOKIE);
        $this->withCookie(Analytics::VISITOR_COOKIE, $cookie->getValue());
        $this->get("/productos/{$product->slug}")->assertOk();

        // Inicia sesión y compra.
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post("/carrito/{$product->slug}", ['quantity' => 2])->assertRedirect('/carrito');
        $this->get('/carrito')->assertOk()->assertSee($product->name);
        $this->get('/checkout')->assertOk();
        $this->post('/pedidos', self::SHIPPING)->assertSessionHasNoErrors();

        $order = Order::sole();
        $this->assertSame(3000, $order->total_cents);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(3, $product->refresh()->stock);
        $this->assertDatabaseCount('cart_items', 0);

        foreach (AnalyticKey::funnel() as $key) {
            $this->assertDatabaseHas('analytics', [
                'key' => $key->value, 'product_id' => $product->id, 'visitor_id' => $cookie->getValue(),
            ]);
        }

        $this->assertSame(array_fill(0, 5, 1), array_values(app(FunnelReport::class)->steps()));
        $row = app(FunnelReport::class)->products()->find($product->id);
        $this->assertEquals(1, $row->{FunnelReport::column(AnalyticKey::ProductPurchased)});

        $this->get('/pedidos')->assertOk()->assertSee('Pendiente');
        $this->get("/pedidos/{$order->id}")->assertOk()->assertSee($product->name);
    }

    public function test_cart_respects_stock(): void
    {
        $product = Product::factory()->create(['stock' => 2]);
        $this->actingAs(User::factory()->create());

        $this->post("/carrito/{$product->slug}", ['quantity' => 3])->assertSessionHasErrors('quantity');
        $this->post("/carrito/{$product->slug}", ['quantity' => 2])->assertSessionHasNoErrors();
        $this->post("/carrito/{$product->slug}", ['quantity' => 1])->assertSessionHasErrors('quantity');

        // El stock baja antes de confirmar: no hay pedido y el carrito se conserva.
        $product->update(['stock' => 1]);
        $this->post('/pedidos', self::SHIPPING)->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertSame(1, $product->refresh()->stock);
        $this->assertSame(0, Analytic::where('key', AnalyticKey::ProductPurchased->value)->count());
    }

    public function test_cart_update_and_remove_are_private_and_tracked(): void
    {
        $product = Product::factory()->create();
        $owner = User::factory()->create();
        $this->actingAs($owner)->post("/carrito/{$product->slug}", ['quantity' => 1]);
        $item = $owner->cart->items()->sole();

        $this->actingAs(User::factory()->create());
        $this->patch("/carrito/lineas/{$item->id}", ['quantity' => 5])->assertNotFound();
        $this->delete("/carrito/lineas/{$item->id}")->assertNotFound();

        $this->actingAs($owner);
        $this->patch("/carrito/lineas/{$item->id}", ['quantity' => 4]);
        $this->assertSame(4, $item->refresh()->quantity);
        $this->delete("/carrito/lineas/{$item->id}");
        $this->assertModelMissing($item);

        $this->assertDatabaseHas('analytics', ['key' => AnalyticKey::CartUpdated->value]);
        $this->assertDatabaseHas('analytics', ['key' => AnalyticKey::CartRemoved->value]);
    }

    public function test_orders_are_private_and_survive_account_deletion(): void
    {
        $product = Product::factory()->create();
        $user = User::factory()->create();
        $this->actingAs($user)->post("/carrito/{$product->slug}", ['quantity' => 1]);
        $this->post('/pedidos', self::SHIPPING);
        $order = Order::sole();

        $this->actingAs(User::factory()->create())->get("/pedidos/{$order->id}")->assertNotFound();

        $this->actingAs($user)->delete('/cuenta', ['password' => 'password']);
        $this->assertNull($order->refresh()->user_id);
    }

    public function test_order_status_transitions_and_restock(): void
    {
        $product = Product::factory()->create(['stock' => 5]);
        $this->actingAs(User::factory()->create())->post("/carrito/{$product->slug}", ['quantity' => 2]);
        $this->post('/pedidos', self::SHIPPING);
        $order = Order::sole();

        $order->transitionTo(OrderStatus::Cancelled);
        $this->assertSame(5, $product->refresh()->stock);
        $this->assertDatabaseHas('analytics', ['key' => AnalyticKey::OrderStatusChanged->value, 'order_id' => $order->id]);

        $this->expectException(InvalidArgumentException::class);
        $order->transitionTo(OrderStatus::Shipped);
    }

    public function test_guests_cannot_use_the_cart(): void
    {
        $product = Product::factory()->create();

        $this->post("/carrito/{$product->slug}", ['quantity' => 1])->assertRedirect('/login');
        $this->get('/carrito')->assertRedirect('/login');
    }
}
