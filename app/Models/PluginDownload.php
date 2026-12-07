<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Cada clique em "Baixar plugin" (visitante: user_id nulo) */
#[Fillable(['user_id'])]
class PluginDownload extends Model
{
    public const UPDATED_AT = null;
}
