<?php

namespace app\modelos;

/**
 * Catálogo "Tipos de discapacidad" (tabla "TipoDiscapacidad").
 */
class TipoDiscapacidad extends CatalogoBase {

  public static function tableName() {
    return 'TipoDiscapacidad';
  }

  public static function nombreSingular() {
    return 'Tipo de discapacidad';
  }

  public static function nombrePlural() {
    return 'Tipos de discapacidad';
  }
}
