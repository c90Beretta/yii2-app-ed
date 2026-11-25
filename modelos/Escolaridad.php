<?php

namespace app\modelos;

/**
 * Catálogo "Escolaridades" (tabla "Escolaridad").
 */
class Escolaridad extends CatalogoBase {

  public static function tableName() {
    return 'Escolaridad';
  }

  public static function nombreSingular() {
    return 'Escolaridad';
  }

  public static function nombrePlural() {
    return 'Escolaridades';
  }
}
