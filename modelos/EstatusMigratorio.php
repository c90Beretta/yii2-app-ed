<?php

namespace app\modelos;

/**
 * Catálogo "Estatus migratorios" (tabla "EstatusMigratorio").
 */
class EstatusMigratorio extends CatalogoBase {

  public static function tableName() {
    return 'EstatusMigratorio';
  }

  public static function nombreSingular() {
    return 'Estatus migratorio';
  }

  public static function nombrePlural() {
    return 'Estatus migratorios';
  }
}
