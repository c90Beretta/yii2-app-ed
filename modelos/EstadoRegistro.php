<?php

namespace app\modelos;

/**
 * Catálogo "Estados del registro" (tabla "EstadoRegistro").
 */
class EstadoRegistro extends CatalogoBase {

  public const ACTIVO = 'ACTIVO';
  public const EGRESADO = 'EGRESADO';
  public const SUSPENDIDO = 'SUSPENDIDO';
  public const DUPLICADO = 'DUPLICADO';
  public const SEGUIMIENTO = 'SEGUIMIENTO';

  public static function tableName() {
    return 'EstadoRegistro';
  }

  public static function nombreSingular() {
    return 'Estado del registro';
  }

  public static function nombrePlural() {
    return 'Estados del registro';
  }
}
