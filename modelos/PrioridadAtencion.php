<?php

namespace app\modelos;

/**
 * Catálogo "Prioridades de atención" (tabla "PrioridadAtencion").
 */
class PrioridadAtencion extends CatalogoBase {

  public static function tableName() {
    return 'PrioridadAtencion';
  }

  public static function nombreSingular() {
    return 'Prioridad de atención';
  }

  public static function nombrePlural() {
    return 'Prioridades de atención';
  }
}
