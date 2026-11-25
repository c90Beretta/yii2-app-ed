<?php

namespace app\modelos;

/**
 * Catálogo "Estados civiles" (tabla "EstadoCivil").
 */
class EstadoCivil extends CatalogoBase {

  public static function tableName() {
    return 'EstadoCivil';
  }

  public static function nombreSingular() {
    return 'Estado civil';
  }

  public static function nombrePlural() {
    return 'Estados civiles';
  }
}
