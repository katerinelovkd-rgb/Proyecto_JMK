<?php

namespace App\Policies;

use App\Models\User;
use App\Models\EstadoPedido;

class EstadoPedidoPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, EstadoPedido $estado): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->esAdmin();
    }

    public function update(User $user, EstadoPedido $estado): bool
    {
        return $user->esAdmin();
    }

    public function delete(User $user, EstadoPedido $estado): bool
    {
        return $user->esAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->esAdmin();
    }
}