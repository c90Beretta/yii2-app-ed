<?php

namespace app\modelos;

/**
 * Catálogo "Condiciones de vulnerabilidad" (tabla "CondicionVulnerabilidad").
 */
class CondicionVulnerabilidad extends CatalogoBase {

  public static function tableName() {
    return 'CondicionVulnerabilidad';
  }

  public static function nombreSingular() {
    return 'Condición de vulnerabilidad';
  }

  public static function nombrePlural() {
    return 'Condiciones de vulnerabilidad';
  }
}
