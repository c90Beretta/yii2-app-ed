<?php

namespace app\modelos;

/**
 * Catálogo "Motivos de movilidad" (tabla "MotivoMovilidad").
 */
class MotivoMovilidad extends CatalogoBase {

  public static function tableName() {
    return 'MotivoMovilidad';
  }

  public static function nombreSingular() {
    return 'Motivo de movilidad';
  }

  public static function nombrePlural() {
    return 'Motivos de movilidad';
  }
}
