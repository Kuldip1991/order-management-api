<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProductService
{
    public function list(User $user, array $filters): LengthAwarePaginator
    {
        $query = Product::query()->orderBy('id');

        if (! $user->isAdmin()) {
            $query->where('status', true);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        return $query->paginate(min((int) ($filters['per_page'] ?? 15), 100));
    }
}
