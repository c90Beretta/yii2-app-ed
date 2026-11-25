<?php

namespace app\modelos;

/**
 * Catálogo "Nacionalidades" (tabla "Nacionalidad").
 */
class Nacionalidad extends CatalogoBase {

  public static function tableName() {
    return 'Nacionalidad';
  }

  public static function nombreSingular() {
    return 'Nacionalidad';
  }

  public static function nombrePlural() {
    return 'Nacionalidades';
  }
}
