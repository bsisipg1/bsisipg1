<?php

namespace App\Enums;

enum Barangay: string
{
    case AgdanganPoblacion = 'agdangan_poblacion';
    case Antipolo = 'antipolo';
    case Bagumbayan = 'bagumbayan';
    case Buluang = 'buluang';
    case Caranday = 'caranday';
    case CristoRey = 'cristo_rey';
    case DelPilar = 'del_pilar';
    case DelRosario = 'del_rosario';
    case Iyagan = 'iyagan';
    case LaMedalla = 'la_medalla';
    case Lourdes = 'lourdes';
    case Nababarera = 'nababarera';
    case Pugay = 'pugay';
    case Sagrada = 'sagrada';
    case Salvacion = 'salvacion';
    case SanFrancisco = 'san_francisco';
    case SanIsidro = 'san_isidro';
    case SanJose = 'san_jose';
    case SanJuan = 'san_juan';
    case SanNicolas = 'san_nicolas';
    case SanRafael = 'san_rafael';
    case SanRamon = 'san_ramon';
    case SanRoque = 'san_roque';
    case SanVicente = 'san_vicente';
    case SantaCruz = 'santa_cruz';
    case SantaEulalia = 'santa_eulalia';
    case SantaIsabel = 'santa_isabel';
    case SantaTeresa = 'santa_teresa';
    case SantaTeresita = 'santa_teresita';
    case Tapol = 'tapol';

    public function label(): string
    {
        return match ($this) {
            self::AgdanganPoblacion => 'Agdangan Poblacion',
            self::Antipolo => 'Antipolo',
            self::Bagumbayan => 'Bagumbayan',
            self::Buluang => 'Buluang',
            self::Caranday => 'Caranday',
            self::CristoRey => 'Cristo Rey',
            self::DelPilar => 'Del Pilar',
            self::DelRosario => 'Del Rosario',
            self::Iyagan => 'Iyagan',
            self::LaMedalla => 'La Medalla',
            self::Lourdes => 'Lourdes',
            self::Nababarera => 'Nababarera',
            self::Pugay => 'Pugay',
            self::Sagrada => 'Sagrada',
            self::Salvacion => 'Salvacion',
            self::SanFrancisco => 'San Francisco',
            self::SanIsidro => 'San Isidro',
            self::SanJose => 'San Jose',
            self::SanJuan => 'San Juan',
            self::SanNicolas => 'San Nicolas',
            self::SanRafael => 'San Rafael',
            self::SanRamon => 'San Ramon',
            self::SanRoque => 'San Roque',
            self::SanVicente => 'San Vicente',
            self::SantaCruz => 'Santa Cruz',
            self::SantaEulalia => 'Santa Eulalia',
            self::SantaIsabel => 'Santa Isabel',
            self::SantaTeresa => 'Santa Teresa',
            self::SantaTeresita => 'Santa Teresita',
            self::Tapol => 'Tapol',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $barangay) => [
                'value' => $barangay->value,
                'label' => $barangay->label(),
            ],
            self::cases(),
        );
    }
}
