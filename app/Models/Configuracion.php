<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Configuracion extends Model
{
    protected $table = 'configuracion';
    public $timestamps = false;

    protected $fillable = [
        'nombre_empresa',
        'ruc',
        'logo',
        'moneda',
        'igv',
        'direccion',
        'telefono',
        'correo',
        'lema',
        'light_theme',
    ];

    protected $casts = [
        'light_theme' => 'array',
    ];

    public function logoUrl(): ?string
    {
        if (! $this->logo) {
            return null;
        }

        if (str_starts_with($this->logo, 'http://') || str_starts_with($this->logo, 'https://') || str_starts_with($this->logo, '/')) {
            return $this->logo;
        }

        return asset($this->logo);
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/u', trim((string) $this->nombre_empresa), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $initials = collect($words)
            ->map(fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->take(2)
            ->implode('');

        return $initials !== '' ? $initials : 'EM';
    }

    public static function lightThemeDefaults(): array
    {
        return [
            'enabled' => false,
            'accent' => '#0d6efd',
            'header_from' => '#ffffff', 'header_to' => '#eef4ff', 'header_gradient' => true,
            'sidebar_from' => '#ffffff', 'sidebar_to' => '#f4f7fb', 'sidebar_gradient' => false,
            'footer_from' => '#ffffff', 'footer_to' => '#eef4ff', 'footer_gradient' => false,
            'table_from' => '#b8cce6', 'table_to' => '#a9c0df', 'table_gradient' => false,
            'modal_from' => '#ffffff', 'modal_to' => '#eef4ff', 'modal_gradient' => false,
        ];
    }
}
