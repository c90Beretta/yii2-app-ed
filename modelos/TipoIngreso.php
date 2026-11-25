<?php

namespace app\modelos;

/**
 * Catálogo "Tipos de ingreso" (tabla "TipoIngreso").
 */
class TipoIngreso extends CatalogoBase {

  public static function tableName() {
    return 'TipoIngreso';
  }

  public static function nombreSingular() {
    return 'Tipo de ingreso';
  }

  public static function nombrePlural() {
    return 'Tipos de ingreso';
  }
}
