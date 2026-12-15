<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfiguracionCatalogo extends Model
{
    protected $table = 'configuracion_catalogo';

    protected $fillable = [
        'nombre_empresa',
        'rubro',
        'logo',
        'telefono',
        'correo',
        'direccion',
        'color_principal',
        'mensaje_bienvenida',
        'texto_boton_whatsapp',
        'redes_sociales',
        'carrusel',
    ];

    protected $casts = [
        'carrusel' => 'array',
        'redes_sociales' => 'array',
    ];

    public function logoUrl(): ?string
    {
        if (! $this->logo) {
            return null;
        }

        if (str_starts_with($this->logo, 'http://') || str_starts_with($this->logo, 'https://') || str_starts_with($this->logo, '/')) {
            return $this->logo;
        }

        if (str_starts_with($this->logo, 'uploads/')) {
            return asset($this->logo);
        }

        return asset('uploads/config/' . ltrim((string) $this->logo, '/'));
    }

    public function carruselUrl(string $imagen): string
    {
        if (str_starts_with($imagen, 'http://') || str_starts_with($imagen, 'https://') || str_starts_with($imagen, '/')) {
            return $imagen;
        }

        if (str_starts_with($imagen, 'uploads/')) {
            return asset($imagen);
        }

        return asset('uploads/catalogo/carrusel/' . ltrim($imagen, '/'));
    }
}
