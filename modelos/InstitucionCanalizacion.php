<?php

namespace app\modelos;

/**
 * Catálogo "Instituciones de canalización" (tabla "InstitucionCanalizacion").
 */
class InstitucionCanalizacion extends CatalogoBase {

  public static function tableName() {
    return 'InstitucionCanalizacion';
  }

  public static function nombreSingular() {
    return 'Institución de canalización';
  }

  public static function nombrePlural() {
    return 'Instituciones de canalización';
  }
}
