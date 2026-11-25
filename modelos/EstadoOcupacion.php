<?php

namespace app\modelos;

/**
 * Catálogo "Estados de ocupación" (tabla "EstadoOcupacion").
 */
class EstadoOcupacion extends CatalogoBase {

  public const DISPONIBLE = 'DISPONIBLE';
  public const OCUPADO = 'OCUPADO';
  public const MANTENIMIENTO = 'MANTENIMIENTO';
  public const RESERVADO = 'RESERVADO';

  public static function tableName() {
    return 'EstadoOcupacion';
  }

  public static function nombreSingular() {
    return 'Estado de ocupación';
  }

  public static function nombrePlural() {
    return 'Estados de ocupación';
  }
}
