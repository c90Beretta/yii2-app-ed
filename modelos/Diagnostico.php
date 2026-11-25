<?php

namespace app\modelos;

/**
 * Catálogo "Diagnósticos o padecimientos frecuentes" (tabla "Diagnostico").
 */
class Diagnostico extends CatalogoBase {

  public static function tableName() {
    return 'Diagnostico';
  }

  public static function nombreSingular() {
    return 'Diagnóstico';
  }

  public static function nombrePlural() {
    return 'Diagnósticos o padecimientos frecuentes';
  }
}
