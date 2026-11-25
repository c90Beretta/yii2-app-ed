<?php

namespace app\modelos;

/**
 * Catálogo "Estados" (tabla "Estado").
 */
class Estado extends CatalogoBase {

  public static function tableName() {
    return 'Estado';
  }

  public static function nombreSingular() {
    return 'Estado';
  }

  public static function nombrePlural() {
    return 'Estados';
  }
}
