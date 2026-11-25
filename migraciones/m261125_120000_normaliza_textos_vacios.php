<?php

use yii\db\Migration;

/**
 * Convierte en NULL los textos vacíos ('') que se guardaron en columnas
 * opcionales: las reglas de los modelos aplicaban "default => null" antes de
 * "trim", y trim volvía a dejar ''. En las claves y la CURP eso además chocaba
 * con los índices únicos (dos registros con clave '').
 */
class m261125_120000_normaliza_textos_vacios extends Migration {

  private const CATALOGOS = [
    'TipoAlbergue', 'Pais', 'Nacionalidad', 'Idioma', 'Sexo', 'EstadoCivil',
    'TipoDocumento', 'TipoPersonaMovilidad', 'MotivoMovilidad',
    'CondicionVulnerabilidad', 'TipoDiscapacidad', 'Servicio',
    'InstitucionCanalizacion', 'TipoIngreso', 'MotivoEgreso', 'TipoEspacio',
    'EstadoOcupacion', 'EstadoRegistro', 'Parentesco', 'Escolaridad',
    'Ocupacion', 'EstatusMigratorio', 'TipoAtencionMedica', 'Diagnostico',
    'Insumo', 'MedioTransporte', 'PrioridadAtencion', 'TipoComida', 'Alimento',
    'Estado', 'TipoApoyo',
  ];

  private const OTRAS_COLUMNAS = [
    'Albergue' => ['ubicacion', 'responsable'],
    'Espacio' => ['observaciones'],
    'TrabajadorSocial' => ['curp'],
    'Municipio' => ['clave'],
    'Persona' => ['primerApellido', 'segundoApellido', 'curp', 'numeroDocumento', 'domicilio', 'telefono'],
    'Estancia' => [
      'motivoIngreso', 'contactoNombre', 'contactoTelefono', 'expediente',
      'clasificacion', 'nombrePaciente', 'camaServicio', 'diagnosticoDetalle',
      'observaciones',
    ],
  ];

  public function safeUp() {
    $columnas = self::OTRAS_COLUMNAS;
    foreach (self::CATALOGOS as $tabla) {
      $columnas[$tabla] = ['clave', 'descripcion'];
    }

    foreach ($columnas as $tabla => $campos) {
      foreach ($campos as $campo) {
        $this->update($tabla, [$campo => null], ['TRIM(' . $this->db->quoteColumnName($campo) . ')' => '']);
      }
    }
  }

  public function safeDown() {
    // No hay nada que revertir: un texto vacío y NULL significan lo mismo.
    return true;
  }
}
