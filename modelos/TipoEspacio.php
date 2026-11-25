<?php

namespace app\modelos;

/**
 * Catálogo "Tipos de espacio" (tabla "TipoEspacio").
 */
class TipoEspacio extends CatalogoBase {

  public const CAMA = 'CAMA';

  public static function tableName() {
    return 'TipoEspacio';
  }

  public static function nombreSingular() {
    return 'Tipo de espacio';
  }

  public static function nombrePlural() {
    return 'Tipos de espacio';
  }
}
