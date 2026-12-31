<?php

namespace App\Models;

use App\Services\CardioCoach;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

// Protocole du coach tapis réalisé (historique cardio)
#[Fillable(['client_id', 'protocol', 'performed_on', 'duration_seconds'])]
class CardioLog extends Model
{
    protected function casts(): array
    {
        return ['performed_on' => 'date'];
    }

    public function name(): string
    {
        return CardioCoach::PROTOCOLS[$this->protocol]['name'];
    }
}
