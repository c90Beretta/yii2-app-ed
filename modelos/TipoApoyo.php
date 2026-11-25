<?php

namespace app\modelos;

/**
 * Catálogo "Tipos de apoyo" (tabla "TipoApoyo").
 */
class TipoApoyo extends CatalogoBase {

  public static function tableName() {
    return 'TipoApoyo';
  }

  public static function nombreSingular() {
    return 'Tipo de apoyo';
  }

  public static function nombrePlural() {
    return 'Tipos de apoyo';
  }
}
