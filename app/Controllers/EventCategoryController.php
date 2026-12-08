<?php

namespace App\Controllers;

use App\Models\EventCategoryModel;
use App\Services\ActivityLogService;

class EventCategoryController extends BaseController
{
    public function index()
    {
        return view('admin/categories/index', [
            'title'      => 'Kategori Acara — TIKETIN',
            'categories' => (new EventCategoryModel())->orderBy('id', 'ASC')->findAll(),
        ]);
    }

    public function store()
    {
        if (!$this->validate(['category_name' => 'required|min_length[3]|max_length[100]'])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $name = trim((string) $this->request->getPost('category_name'));
        $slug = url_title($name, '-', true) . '-' . substr(bin2hex(random_bytes(2)), 0, 4);

        (new EventCategoryModel())->insert([
            'category_name' => $name,
            'slug'          => $slug,
            'icon'          => trim((string) $this->request->getPost('icon')) ?: 'bi-calendar-event',
            'description'   => trim((string) $this->request->getPost('description')),
        ]);

        (new ActivityLogService())->log($this->currentUserId(), 'CATEGORY_CREATED', "Menambah kategori acara: {$name}");
        return redirect()->to('/admin/categories')->with('success', 'Kategori acara berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $model = new EventCategoryModel();
        if (!$model->find($id)) {
            return redirect()->to('/admin/categories')->with('error', 'Kategori tidak ditemukan.');
        }

        $model->update($id, [
            'category_name' => trim((string) $this->request->getPost('category_name')),
            'icon'          => trim((string) $this->request->getPost('icon')) ?: 'bi-calendar-event',
            'description'   => trim((string) $this->request->getPost('description')),
        ]);

        return redirect()->to('/admin/categories')->with('success', 'Kategori acara diperbarui.');
    }

    public function delete(int $id)
    {
        (new EventCategoryModel())->delete($id);
        return redirect()->to('/admin/categories')->with('success', 'Kategori acara dihapus.');
    }
}
