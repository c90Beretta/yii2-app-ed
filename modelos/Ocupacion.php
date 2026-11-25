<?php

namespace app\modelos;

/**
 * Catálogo "Ocupaciones" (tabla "Ocupacion").
 */
class Ocupacion extends CatalogoBase {

  public static function tableName() {
    return 'Ocupacion';
  }

  public static function nombreSingular() {
    return 'Ocupación';
  }

  public static function nombrePlural() {
    return 'Ocupaciones';
  }
}
