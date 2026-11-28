<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Producto;

class ProductoPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Producto $producto): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->esAdmin();
    }

    public function update(User $user, Producto $producto): bool
    {
        return $user->esAdmin();
    }

    public function delete(User $user, Producto $producto): bool
    {
        return $user->esAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->esAdmin();
    }
}