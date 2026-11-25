<?php

namespace app\modelos;

/**
 * Catálogo "Países" (tabla "Pais").
 */
class Pais extends CatalogoBase {

  public static function tableName() {
    return 'Pais';
  }

  public static function nombreSingular() {
    return 'País';
  }

  public static function nombrePlural() {
    return 'Países';
  }
}
