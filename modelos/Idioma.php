<?php

namespace app\modelos;

/**
 * Catálogo "Idiomas" (tabla "Idioma").
 */
class Idioma extends CatalogoBase {

  public static function tableName() {
    return 'Idioma';
  }

  public static function nombreSingular() {
    return 'Idioma';
  }

  public static function nombrePlural() {
    return 'Idiomas';
  }
}
