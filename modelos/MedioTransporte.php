<?php

namespace app\modelos;

/**
 * Catálogo "Medios de transporte" (tabla "MedioTransporte").
 */
class MedioTransporte extends CatalogoBase {

  public static function tableName() {
    return 'MedioTransporte';
  }

  public static function nombreSingular() {
    return 'Medio de transporte';
  }

  public static function nombrePlural() {
    return 'Medios de transporte';
  }
}
