<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum AnalyticKey: string implements HasLabel
{
    // Recorrido de un producto hasta la compra
    case ProductImpression = 'product.impression';
    case ProductViewed = 'product.viewed';
    case CartAdded = 'cart.added';
    case CartUpdated = 'cart.updated';
    case CartRemoved = 'cart.removed';
    case CheckoutStarted = 'checkout.started';
    case ProductPurchased = 'product.purchased';

    // Navegación
    case ProductSearch = 'product.search';
    case ProductFiltered = 'product.filtered';
    case CartViewed = 'cart.viewed';

    // Pedidos
    case OrderPlaced = 'order.placed';
    case OrderStatusChanged = 'order.status_changed';

    // Cuenta
    case UserRegistered = 'user.registered';
    case UserLogin = 'user.login';
    case UserLogout = 'user.logout';
    case UserUpdated = 'user.updated';
    case UserDeleted = 'user.deleted';

    public function getLabel(): string
    {
        return match ($this) {
            self::ProductImpression => 'Producto mostrado en listado',
            self::ProductViewed => 'Ficha de producto vista',
            self::CartAdded => 'Añadido al carrito',
            self::CartUpdated => 'Cantidad cambiada en carrito',
            self::CartRemoved => 'Eliminado del carrito',
            self::CheckoutStarted => 'Checkout iniciado',
            self::ProductPurchased => 'Producto comprado',
            self::ProductSearch => 'Búsqueda',
            self::ProductFiltered => 'Filtros aplicados',
            self::CartViewed => 'Carrito visto',
            self::OrderPlaced => 'Pedido realizado',
            self::OrderStatusChanged => 'Cambio de estado de pedido',
            self::UserRegistered => 'Registro',
            self::UserLogin => 'Inicio de sesión',
            self::UserLogout => 'Cierre de sesión',
            self::UserUpdated => 'Datos actualizados',
            self::UserDeleted => 'Cuenta borrada',
        };
    }

    /**
     * Pasos del embudo de compra, en orden.
     *
     * @return list<self>
     */
    public static function funnel(): array
    {
        return [
            self::ProductImpression,
            self::ProductViewed,
            self::CartAdded,
            self::CheckoutStarted,
            self::ProductPurchased,
        ];
    }
}
