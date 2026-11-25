<?php

namespace app\modelos;

/**
 * Catálogo "Alimentos" (tabla "Alimento").
 */
class Alimento extends CatalogoBase {

  public static function tableName() {
    return 'Alimento';
  }

  public static function nombreSingular() {
    return 'Alimento';
  }

  public static function nombrePlural() {
    return 'Alimentos';
  }
}
