<?php

namespace app\modelos;

/**
 * Catálogo "Parentescos" (tabla "Parentesco").
 */
class Parentesco extends CatalogoBase {

  public static function tableName() {
    return 'Parentesco';
  }

  public static function nombreSingular() {
    return 'Parentesco';
  }

  public static function nombrePlural() {
    return 'Parentescos';
  }
}
