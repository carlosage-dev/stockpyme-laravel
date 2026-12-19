<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Importacion extends Model
{
    protected $table = 'importaciones';
    protected $primaryKey = 'id_importacion';
    public $timestamps = false;
    protected $fillable = ['nombre_archivo', 'fecha', 'filas_ok', 'filas_error', 'id_usuario'];

    protected function casts(): array
    {
        return ['fecha' => 'datetime'];
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }
}
