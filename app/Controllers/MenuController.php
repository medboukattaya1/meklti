<?php
/** Menu management: categories + items (HTML + JSON actions). */
class MenuController
{
    private MenuService $menu;
    private RestaurantService $restaurants;

    public function __construct()
    {
        $this->menu = new MenuService();
        $this->restaurants = new RestaurantService();
    }

    private function mine(): array
    {
        $r = $this->restaurants->forOwner(current_user()['id']);
        if (!$r) redirect('onboarding');
        return $r;
    }

    public function manage(): void
    {
        $r = $this->mine();
        $categories = $this->menu->categories($r['id']);
        $items = $this->menu->items($r['id']);
        $grouped = [];
        foreach ($categories as $c) {
            $grouped[$c['id']] = [];
        }
        foreach ($items as $i) {
            $grouped[$i['categoryId']][] = $i;
        }
        View::render('dashboard/menu', [
            'title' => t('nav.menu'),
            'r' => $r,
            'categories' => $categories,
            'grouped' => $grouped,
        ], 'layouts/dashboard.php');
    }

    private function wantsJson(): bool
    {
        return (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest');
    }

    // ─── Categories ─────────────────────────────────────────────────────

    public function addCategory(): void
    {
        $r = $this->mine();
        $name = trim((string)($_POST['name'] ?? ''));
        if ($name === '') {
            if ($this->wantsJson()) {
                ResponseHelper::error(t('validation.required', ['field' => 'name']));
            } else {
                flash('error', t('validation.required', ['field' => 'name']));
                redirect('dashboard/menu');
            }
            return;
        }
        $cat = $this->menu->addCategory($r['id'], $name);
        if (!$cat) {
            $message = t('dash.error');
            if ($this->wantsJson()) {
                ResponseHelper::error($message, 500);
            }
            flash('error', $message);
            redirect('dashboard/menu');
            return;
        }
        if ($this->wantsJson()) {
            ResponseHelper::ok(['category' => $cat], t('dash.saved'));
        } else {
            flash('success', t('dash.saved'));
            redirect('dashboard/menu');
        }
    }

    public function editCategory(): void
    {
        $r = $this->mine();
        $id = (string)($_POST['id'] ?? '');
        $name = trim((string)($_POST['name'] ?? ''));
        $cat = $this->menu->categoryOwned($id, $r['id']);
        if (!$cat || $name === '') {
            if ($this->wantsJson()) {
                ResponseHelper::error(t('menu.category_not_found'), 404);
            }
            flash('error', t('menu.category_not_found'));
            redirect('dashboard/menu');
            return;
        }
        $active = !empty($_POST['active']);
        $this->menu->updateCategory($id, ['name' => $name, 'active' => $active]);
        if ($this->wantsJson()) {
            ResponseHelper::ok(['category' => $this->menu->category($id)], t('dash.saved'));
        }
        flash('success', t('dash.saved'));
        redirect('dashboard/menu');
    }

    public function deleteCategory(): void
    {
        $r = $this->mine();
        $id = (string)($_POST['id'] ?? '');
        if (!$this->menu->categoryOwned($id, $r['id'])) {
            if ($this->wantsJson()) {
                ResponseHelper::error(t('menu.category_not_found'), 404);
            }
            flash('error', t('menu.category_not_found'));
            redirect('dashboard/menu');
            return;
        }
        $this->menu->deleteCategory($id);
        if ($this->wantsJson()) {
            ResponseHelper::ok([], t('dash.deleted'));
        }
        flash('success', t('dash.deleted'));
        redirect('dashboard/menu');
    }

    public function reorderCategories(): void
    {
        $r = $this->mine();
        $ids = (array)($_POST['ids'] ?? []);
        $ok = $this->menu->reorderCategories($r['id'], $ids);
        $this->wantsJson()
            ? ($ok ? ResponseHelper::ok() : ResponseHelper::error(t('menu.reorder_failed')))
            : redirect('dashboard/menu');
    }

    // ─── Items ──────────────────────────────────────────────────────────

    public function addItem(): void
    {
        $r = $this->mine();
        $errors = $this->validateItem($_POST);
        $categoryId = (string)($_POST['categoryId'] ?? '');
        if (!$this->menu->categoryOwned($categoryId, $r['id'])) {
            $errors['categoryId'] = t('menu.category_not_found');
        }
        $upload = new UploadService();
        $image = '';
        if (!$errors) {
            $image = $upload->image('image', 'menu', $imgErr);
            if ($imgErr) $errors['image'] = t($imgErr);
        }
        if ($errors) {
            if ($this->wantsJson()) ResponseHelper::error(t('validation.failed'), 422, $errors);
            flash('error', t('validation.failed'));
            redirect('dashboard/menu');
            return;
        }
        $item = $this->menu->addItem($r['id'], [
            'categoryId' => $categoryId,
            'name' => trim((string)($_POST['name'] ?? '')),
            'description' => trim((string)($_POST['description'] ?? '')),
            'price' => (float)($_POST['price'] ?? 0),
            'currency' => $r['currency'],
            'image' => $image,
            'available' => !empty($_POST['available']),
            'featured' => !empty($_POST['featured']),
        ]);
        if ($this->wantsJson()) {
            ResponseHelper::ok(['item' => $item], t('dash.saved'));
        }
        flash('success', t('dash.saved'));
        redirect('dashboard/menu');
    }

    public function editItem(): void
    {
        $r = $this->mine();
        $id = (string)($_POST['id'] ?? '');
        $item = $this->menu->itemOwned($id, $r['id']);
        if (!$item) {
            if ($this->wantsJson()) {
                ResponseHelper::error(t('menu.item_not_found'), 404);
            }
            flash('error', t('menu.item_not_found'));
            redirect('dashboard/menu');
            return;
        }
        $errors = $this->validateItem($_POST);
        $categoryId = (string)($_POST['categoryId'] ?? $item['categoryId']);
        if (!$this->menu->categoryOwned($categoryId, $r['id'])) {
            $errors['categoryId'] = t('menu.category_not_found');
        }
        $upload = new UploadService();
        $image = '';
        if (!$errors) {
            $image = $upload->image('image', 'menu', $imgErr);
            if ($imgErr) $errors['image'] = t($imgErr);
        }
        if ($errors) {
            if ($this->wantsJson()) ResponseHelper::error(t('validation.failed'), 422, $errors);
            flash('error', t('validation.failed'));
            redirect('dashboard/menu');
            return;
        }
        $changes = [
            'categoryId' => $categoryId,
            'name' => trim((string)($_POST['name'] ?? '')),
            'description' => trim((string)($_POST['description'] ?? '')),
            'price' => round((float)($_POST['price'] ?? 0), 2),
            'available' => !empty($_POST['available']),
            'featured' => !empty($_POST['featured']),
        ];
        if ($image) {
            $upload->remove($item['image']);
            $changes['image'] = $image;
        }
        $this->menu->updateItem($id, $changes);
        if ($this->wantsJson()) {
            ResponseHelper::ok(['item' => $this->menu->item($id)], t('dash.saved'));
        }
        flash('success', t('dash.saved'));
        redirect('dashboard/menu');
    }

    public function toggleItem(): void
    {
        $r = $this->mine();
        $id = (string)($_POST['id'] ?? '');
        $item = $this->menu->itemOwned($id, $r['id']);
        if (!$item) {
            $this->wantsJson() ? ResponseHelper::error(t('menu.item_not_found'), 404) : redirect('dashboard/menu');
            return;
        }
        $this->menu->updateItem($id, ['available' => !$item['available']]);
        if ($this->wantsJson()) {
            ResponseHelper::ok(['available' => !$item['available']]);
        }
        redirect('dashboard/menu');
    }

    public function deleteItem(): void
    {
        $r = $this->mine();
        $id = (string)($_POST['id'] ?? '');
        $item = $this->menu->itemOwned($id, $r['id']);
        if (!$item) {
            if ($this->wantsJson()) {
                ResponseHelper::error(t('menu.item_not_found'), 404);
            }
            redirect('dashboard/menu');
            return;
        }
        (new UploadService())->remove($item['image']);
        $this->menu->deleteItem($id);
        if ($this->wantsJson()) {
            ResponseHelper::ok([], t('dash.deleted'));
        }
        flash('success', t('dash.deleted'));
        redirect('dashboard/menu');
    }

    public function reorderItems(): void
    {
        $r = $this->mine();
        $ids = (array)($_POST['ids'] ?? []);
        $ok = $this->menu->reorderItems($r['id'], $ids);
        if ($this->wantsJson()) {
            if ($ok) {
                ResponseHelper::ok();
            }
            ResponseHelper::error(t('menu.reorder_failed'));
        }
        redirect('dashboard/menu');
    }

    private function validateItem(array $data): array
    {
        $errors = [];
        if (trim((string)($data['name'] ?? '')) === '') $errors['name'] = t('validation.required', ['field' => 'name']);
        if ($msg = ValidationHelper::price($data['price'] ?? '')) $errors['price'] = $msg;
        return $errors;
    }
}
