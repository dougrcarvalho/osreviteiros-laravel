<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Notificação recebida de um gateway de pagamento, com o que foi feito dela */
#[Fillable(['gateway', 'plano', 'email', 'status', 'transacao', 'resultado', 'payload'])]
class WebhookEvento extends Model
{
    protected function casts(): array
    {
        return ['payload' => 'array'];
    }
}
