<?php

namespace app\modelos;

/**
 * Catálogo "Tipos de documento" (tabla "TipoDocumento").
 */
class TipoDocumento extends CatalogoBase {

  public const SIN_DOCUMENTO = 'SIN_DOCUMENTO';

  public static function tableName() {
    return 'TipoDocumento';
  }

  public static function nombreSingular() {
    return 'Tipo de documento';
  }

  public static function nombrePlural() {
    return 'Tipos de documento';
  }
}
