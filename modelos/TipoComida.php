<?php

namespace app\modelos;

/**
 * Catálogo "Tipos de comida" (tabla "TipoComida").
 */
class TipoComida extends CatalogoBase {

  public const DESAYUNO = 'DESAYUNO';
  public const COMIDA = 'COMIDA';
  public const CENA = 'CENA';

  public static function tableName() {
    return 'TipoComida';
  }

  public static function nombreSingular() {
    return 'Tipo de comida';
  }

  public static function nombrePlural() {
    return 'Tipos de comida';
  }
}
