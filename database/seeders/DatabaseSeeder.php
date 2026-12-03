<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /**
     * Datos de demostración. Las cuentas usan una contraseña conocida, así que
     * nunca se ejecuta en producción.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Los datos de demostración no se pueden cargar en producción.');
        }

        $admin = User::firstOrNew(['email' => 'admin@tienda.test']);
        $admin->forceFill(['name' => 'Administrador', 'password' => 'password', 'is_admin' => true])->save();

        User::firstOrCreate(['email' => 'cliente@tienda.test'], ['name' => 'Cliente Demo', 'password' => 'password']);

        $catalog = [
            'Electrónica' => [
                ['Auriculares inalámbricos', 'Sonora', 5990, 25],
                ['Teclado mecánico', 'Tekla', 7900, 12],
                ['Ratón ergonómico', 'Tekla', 3450, 40],
                ['Altavoz portátil', 'Sonora', 4500, 0],
                ['Monitor 27 pulgadas', 'Vistia', 21900, 8],
            ],
            'Hogar' => [
                ['Lámpara de escritorio', 'Lumo', 2995, 30],
                ['Cafetera italiana', 'Casaviva', 2490, 18],
                ['Juego de sartenes', 'Casaviva', 6490, 10],
                ['Manta de algodón', 'Nube', 3200, 22],
            ],
            'Deporte' => [
                ['Esterilla de yoga', 'Activa', 1990, 50],
                ['Botella térmica', 'Activa', 1750, 60],
                ['Mochila de senderismo', 'Cumbre', 6900, 14],
                ['Bicicleta urbana', 'Cumbre', 34900, 3],
            ],
            'Libros' => [
                ['Cocina sencilla', 'Editorial Alba', 2200, 35],
                ['Atlas ilustrado', 'Editorial Alba', 3990, 9],
            ],
        ];

        foreach ($catalog as $categoryName => $products) {
            $category = Category::firstOrCreate(['slug' => Str::slug($categoryName)], ['name' => $categoryName]);

            foreach ($products as [$name, $brand, $price, $stock]) {
                Product::firstOrCreate(['slug' => Str::slug($name)], [
                    'category_id' => $category->id,
                    'name' => $name,
                    'brand' => $brand,
                    'price_cents' => $price,
                    'stock' => $stock,
                    'description' => "{$name} de {$brand}. Producto de demostración de la categoría {$categoryName}.",
                ]);
            }
        }
    }
}
