<?php

namespace app\modelos;

/**
 * Catálogo "Servicios otorgados" (tabla "Servicio").
 */
class Servicio extends CatalogoBase {

  public static function tableName() {
    return 'Servicio';
  }

  public static function nombreSingular() {
    return 'Servicio';
  }

  public static function nombrePlural() {
    return 'Servicios otorgados';
  }
}
