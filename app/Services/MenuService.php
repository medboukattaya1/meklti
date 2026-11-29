<?php
/** Menu categories + items, all ownership-validated server side. */

class MenuService
{
    private JsonStorage $items;
    private JsonStorage $categories;

    public function __construct()
    {
        $this->items = new JsonStorage('menu_items.json');
        $this->categories = new JsonStorage('categories.json');
    }

    // ─── Categories ─────────────────────────────────────────────────────

    public function categories(string $restaurantId): array
    {
        $rows = $this->categories->filter(fn($c) => ($c['restaurantId'] ?? '') === $restaurantId);
        usort($rows, fn($a, $b) => ($a['order'] ?? 0) <=> ($b['order'] ?? 0));
        return $rows;
    }

    public function category(string $id): ?array
    {
        return $this->categories->find($id);
    }

    public function categoryOwned(string $id, string $restaurantId): ?array
    {
        $c = $this->category($id);
        return ($c && ($c['restaurantId'] ?? '') === $restaurantId) ? $c : null;
    }

    public function addCategory(string $restaurantId, string $name): ?array
    {
        $order = count($this->categories($restaurantId));
        $c = [
            'id' => uid('category'),
            'restaurantId' => $restaurantId,
            'name' => trim($name),
            'order' => $order,
            'active' => true,
            'createdAt' => gmdate('c'),
        ];
        return $this->categories->insert($c) ? $c : null;
    }

    public function updateCategory(string $id, array $changes): bool
    {
        return $this->categories->update($id, $changes);
    }

    public function deleteCategory(string $id): bool
    {
        $this->items->deleteWhere(fn($i) => ($i['categoryId'] ?? '') === $id);
        return $this->categories->delete($id);
    }

    public function reorderCategories(string $restaurantId, array $orderedIds): bool
    {
        $order = 0;
        $ok = true;
        foreach ($orderedIds as $id) {
            $c = $this->categoryOwned($id, $restaurantId);
            if (!$c) {
                $ok = false;
                continue;
            }
            $this->categories->update($id, ['order' => $order++]);
        }
        return $ok;
    }

    // ─── Items ──────────────────────────────────────────────────────────

    public function items(string $restaurantId, bool $onlyAvailable = false): array
    {
        $rows = $this->items->filter(function ($i) use ($restaurantId, $onlyAvailable) {
            if (($i['restaurantId'] ?? '') !== $restaurantId)
                return false;
            if ($onlyAvailable && empty($i['available']))
                return false;
            return true;
        });
        usort($rows, fn($a, $b) => ($a['order'] ?? 0) <=> ($b['order'] ?? 0));
        return $rows;
    }

    public function itemsByCategory(string $restaurantId, string $categoryId, bool $onlyAvailable = false): array
    {
        return array_values(array_filter(
            $this->items($restaurantId, $onlyAvailable),
            fn($i) => ($i['categoryId'] ?? '') === $categoryId
        ));
    }

    public function item(string $id): ?array
    {
        return $this->items->find($id);
    }

    public function itemOwned(string $id, string $restaurantId): ?array
    {
        $i = $this->item($id);
        return ($i && ($i['restaurantId'] ?? '') === $restaurantId) ? $i : null;
    }

    public function addItem(string $restaurantId, array $f): array
    {
        $order = count($this->items($restaurantId));
        $item = [
            'id' => uid('item'),
            'restaurantId' => $restaurantId,
            'categoryId' => $f['categoryId'],
            'name' => trim($f['name']),
            'description' => trim($f['description'] ?? ''),
            'price' => round((float) $f['price'], 2),
            'currency' => $f['currency'] ?? DEFAULT_CURRENCY,
            'image' => $f['image'] ?? '',
            'available' => !empty($f['available']),
            'featured' => !empty($f['featured']),
            'order' => $order,
            'createdAt' => gmdate('c'),
        ];
        $this->items->insert($item);
        return $item;
    }

    public function updateItem(string $id, array $changes): bool
    {
        return $this->items->update($id, $changes);
    }

    public function deleteItem(string $id): bool
    {
        return $this->items->delete($id);
    }

    public function reorderItems(string $restaurantId, array $orderedIds): bool
    {
        $order = 0;
        $ok = true;
        foreach ($orderedIds as $id) {
            $i = $this->itemOwned($id, $restaurantId);
            if (!$i) {
                $ok = false;
                continue;
            }
            $this->items->update($id, ['order' => $order++]);
        }
        return $ok;
    }

    /** Delete all categories/items for a restaurant (used on restaurant delete). */
    public function deleteForRestaurant(string $restaurantId): void
    {
        foreach ($this->items->filter(fn($i) => ($i['restaurantId'] ?? '') === $restaurantId) as $i) {
            $this->items->delete($i['id']);
        }
        foreach ($this->categories->filter(fn($c) => ($c['restaurantId'] ?? '') === $restaurantId) as $c) {
            $this->categories->delete($c['id']);
        }
    }
}
