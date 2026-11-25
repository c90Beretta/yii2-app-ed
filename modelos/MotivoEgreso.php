<?php

namespace app\modelos;

/**
 * Catálogo "Motivos de egreso" (tabla "MotivoEgreso").
 */
class MotivoEgreso extends CatalogoBase {

  public static function tableName() {
    return 'MotivoEgreso';
  }

  public static function nombreSingular() {
    return 'Motivo de egreso';
  }

  public static function nombrePlural() {
    return 'Motivos de egreso';
  }
}
