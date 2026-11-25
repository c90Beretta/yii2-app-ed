<?php

namespace app\modelos;

/**
 * Catálogo "Tipos de persona en movilidad" (tabla "TipoPersonaMovilidad").
 */
class TipoPersonaMovilidad extends CatalogoBase {

  public static function tableName() {
    return 'TipoPersonaMovilidad';
  }

  public static function nombreSingular() {
    return 'Tipo de persona en movilidad';
  }

  public static function nombrePlural() {
    return 'Tipos de persona en movilidad';
  }
}
