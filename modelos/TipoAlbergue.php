<?php

namespace app\modelos;

/**
 * Catálogo "Tipos de albergue" (tabla "TipoAlbergue").
 */
class TipoAlbergue extends CatalogoBase {

  public const FAMILIAR = 'FAMILIAR';
  public const HOSPITALARIO = 'HOSPITALARIO';

  public static function tableName() {
    return 'TipoAlbergue';
  }

  public static function nombreSingular() {
    return 'Tipo de albergue';
  }

  public static function nombrePlural() {
    return 'Tipos de albergue';
  }
}
