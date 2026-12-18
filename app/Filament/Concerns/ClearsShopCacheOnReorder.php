<?php

namespace App\Filament\Concerns;

use App\Support\ShopCache;

/**
 * Drag-to-reorder saves with a single UPDATE query, which skips model events,
 * so the shop cache for this resource's model is cleared here instead.
 */
trait ClearsShopCacheOnReorder
{
    public function reorderTable(array $order): void
    {
        parent::reorderTable($order);

        ShopCache::forgetFor(static::getResource()::getModel());
    }
}
