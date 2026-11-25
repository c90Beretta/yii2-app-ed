<?php

namespace app\modelos;

/**
 * Catálogo "Sexos / géneros" (tabla "Sexo").
 */
class Sexo extends CatalogoBase {

  public static function tableName() {
    return 'Sexo';
  }

  public static function nombreSingular() {
    return 'Sexo / género';
  }

  public static function nombrePlural() {
    return 'Sexos / géneros';
  }
}
