<?php

namespace app\modelos;

/**
 * Catálogo "Insumos entregados" (tabla "Insumo").
 */
class Insumo extends CatalogoBase {

  public static function tableName() {
    return 'Insumo';
  }

  public static function nombreSingular() {
    return 'Insumo';
  }

  public static function nombrePlural() {
    return 'Insumos entregados';
  }
}
