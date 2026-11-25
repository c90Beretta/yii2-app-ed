<?php

namespace app\modelos;

/**
 * Catálogo "Tipos de atención médica" (tabla "TipoAtencionMedica").
 */
class TipoAtencionMedica extends CatalogoBase {

  public static function tableName() {
    return 'TipoAtencionMedica';
  }

  public static function nombreSingular() {
    return 'Tipo de atención médica';
  }

  public static function nombrePlural() {
    return 'Tipos de atención médica';
  }
}
