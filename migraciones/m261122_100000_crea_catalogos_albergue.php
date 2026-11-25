<?php

use Ramsey\Uuid\Uuid;
use yii\db\Expression;
use yii\db\Migration;

/**
 * Crea los catálogos de lista del sistema de albergues, una tabla por catálogo,
 * y carga los valores definidos en la especificación técnica.
 */
class m261122_100000_crea_catalogos_albergue extends Migration {

  public function safeUp() {
    foreach ($this->catalogos() as $tabla => $valores) {
      $this->crearCatalogo($tabla);
      $this->insertarValores($tabla, $valores);
    }

    $this->createTable('TrabajadorSocial', [
      'id' => $this->string(36)->notNull(),
      'nombre' => $this->string(200)->notNull(),
      'curp' => $this->string(18),
      'activo' => $this->boolean()->notNull()->defaultValue(true),
      'idUsuarioCreador' => $this->string(36),
      'idUsuarioModificador' => $this->string(36),
      'creado' => 'timestamp(0) with time zone DEFAULT CURRENT_TIMESTAMP',
      'modificado' => $this->timestamp()->append('with time zone'),
      'eliminado' => $this->timestamp()->append('with time zone'),
    ]);
    $this->addPrimaryKey('TrabajadorSocialPK', 'TrabajadorSocial', 'id');
    $this->addForeignKey('TrabajadorSocialIdUsuarioCreadorFK', 'TrabajadorSocial', 'idUsuarioCreador', 'Usuario', 'id');
    $this->addForeignKey('TrabajadorSocialIdUsuarioModificadorFK', 'TrabajadorSocial', 'idUsuarioModificador', 'Usuario', 'id');
    $this->execute('CREATE UNIQUE INDEX "TrabajadorSocialCurpUnico" ON "TrabajadorSocial" (upper("curp")) WHERE "eliminado" IS NULL AND "curp" IS NOT NULL');
  }

  public function safeDown() {
    $this->dropTable('TrabajadorSocial');

    foreach (array_reverse(array_keys($this->catalogos())) as $tabla) {
      $this->dropTable($tabla);
    }
  }

  private function crearCatalogo(string $tabla): void {
    $this->createTable($tabla, [
      'id' => $this->string(36)->notNull(),
      'clave' => $this->string(50),
      'nombre' => $this->string(150)->notNull(),
      'descripcion' => $this->string(500),
      'activo' => $this->boolean()->notNull()->defaultValue(true),
      'idUsuarioCreador' => $this->string(36),
      'idUsuarioModificador' => $this->string(36),
      'creado' => 'timestamp(0) with time zone DEFAULT CURRENT_TIMESTAMP',
      'modificado' => $this->timestamp()->append('with time zone'),
      'eliminado' => $this->timestamp()->append('with time zone'),
    ]);
    $this->addPrimaryKey("{$tabla}PK", $tabla, 'id');
    $this->addForeignKey("{$tabla}IdUsuarioCreadorFK", $tabla, 'idUsuarioCreador', 'Usuario', 'id');
    $this->addForeignKey("{$tabla}IdUsuarioModificadorFK", $tabla, 'idUsuarioModificador', 'Usuario', 'id');
    $this->execute("CREATE UNIQUE INDEX \"{$tabla}NombreUnico\" ON \"{$tabla}\" (lower(\"nombre\")) WHERE \"eliminado\" IS NULL");
    $this->execute("CREATE UNIQUE INDEX \"{$tabla}ClaveUnica\" ON \"{$tabla}\" (\"clave\") WHERE \"eliminado\" IS NULL AND \"clave\" IS NOT NULL");
  }

  /**
   * @param array<string, string> $valores clave => nombre
   */
  private function insertarValores(string $tabla, array $valores): void {
    $ahora = new Expression('now()');

    foreach ($valores as $clave => $nombre) {
      $this->insert($tabla, [
        'id' => Uuid::uuid4()->toString(),
        'clave' => $clave,
        'nombre' => $nombre,
        'activo' => true,
        'creado' => $ahora,
      ]);
    }
  }

  /**
   * Catálogos de lista con sus valores iniciales (clave => nombre).
   * Los catálogos sin valores en la especificación se cargan con una lista
   * de partida que el administrador puede ampliar o importar.
   */
  private function catalogos(): array {
    return [
      'TipoAlbergue' => [
        'FAMILIAR' => 'Albergue familiar',
        'HOSPITALARIO' => 'Albergue para familiares de pacientes hospitalizados',
      ],
      'Pais' => [
        'MX' => 'México',
        'GT' => 'Guatemala',
        'HN' => 'Honduras',
        'SV' => 'El Salvador',
        'NI' => 'Nicaragua',
        'CR' => 'Costa Rica',
        'PA' => 'Panamá',
        'BZ' => 'Belice',
        'CU' => 'Cuba',
        'HT' => 'Haití',
        'DO' => 'República Dominicana',
        'JM' => 'Jamaica',
        'VE' => 'Venezuela',
        'CO' => 'Colombia',
        'EC' => 'Ecuador',
        'PE' => 'Perú',
        'BO' => 'Bolivia',
        'CL' => 'Chile',
        'AR' => 'Argentina',
        'UY' => 'Uruguay',
        'PY' => 'Paraguay',
        'BR' => 'Brasil',
        'US' => 'Estados Unidos',
        'CA' => 'Canadá',
      ],
      'Nacionalidad' => [
        'MEXICANA' => 'Mexicana',
        'GUATEMALTECA' => 'Guatemalteca',
        'HONDURENA' => 'Hondureña',
        'SALVADORENA' => 'Salvadoreña',
        'NICARAGUENSE' => 'Nicaragüense',
        'COSTARRICENSE' => 'Costarricense',
        'PANAMENA' => 'Panameña',
        'BELICENA' => 'Beliceña',
        'CUBANA' => 'Cubana',
        'HAITIANA' => 'Haitiana',
        'DOMINICANA' => 'Dominicana',
        'JAMAIQUINA' => 'Jamaiquina',
        'VENEZOLANA' => 'Venezolana',
        'COLOMBIANA' => 'Colombiana',
        'ECUATORIANA' => 'Ecuatoriana',
        'PERUANA' => 'Peruana',
        'BOLIVIANA' => 'Boliviana',
        'CHILENA' => 'Chilena',
        'ARGENTINA' => 'Argentina',
        'URUGUAYA' => 'Uruguaya',
        'PARAGUAYA' => 'Paraguaya',
        'BRASILENA' => 'Brasileña',
        'ESTADOUNIDENSE' => 'Estadounidense',
        'CANADIENSE' => 'Canadiense',
        'APATRIDA' => 'Apátrida',
      ],
      'Idioma' => [
        'ESPANOL' => 'Español',
        'INGLES' => 'Inglés',
        'FRANCES' => 'Francés',
        'CRIOLLO_HAITIANO' => 'Criollo haitiano',
        'PORTUGUES' => 'Portugués',
        'LENGUA_INDIGENA' => 'Lengua indígena',
        'OTRO' => 'Otro',
      ],
      'Sexo' => [
        'HOMBRE' => 'Hombre',
        'MUJER' => 'Mujer',
        'NO_BINARIO' => 'No binario',
        'NO_ESPECIFICA' => 'Prefiere no decir',
      ],
      'EstadoCivil' => [
        'SOLTERO' => 'Soltero(a)',
        'CASADO' => 'Casado(a)',
        'UNION_LIBRE' => 'Unión libre',
        'SEPARADO' => 'Separado(a)',
        'DIVORCIADO' => 'Divorciado(a)',
        'VIUDO' => 'Viudo(a)',
      ],
      'TipoDocumento' => [
        'PASAPORTE' => 'Pasaporte',
        'DOCUMENTO_MIGRATORIO' => 'Documento migratorio',
        'ACTA_NACIMIENTO' => 'Acta de nacimiento',
        'IDENTIFICACION_OFICIAL' => 'Identificación oficial',
        'SIN_DOCUMENTO' => 'Sin documento',
      ],
      'TipoPersonaMovilidad' => [
        'MIGRANTE' => 'Migrante',
        'SOLICITANTE_REFUGIO' => 'Solicitante de refugio',
        'REFUGIADO' => 'Refugiado',
        'DESPLAZADO_INTERNO' => 'Desplazado interno',
        'RETORNADO' => 'Retornado',
        'DEPORTADO' => 'Persona deportada',
      ],
      'MotivoMovilidad' => [
        'ECONOMICO' => 'Económico',
        'VIOLENCIA' => 'Violencia',
        'REUNIFICACION_FAMILIAR' => 'Reunificación familiar',
        'PERSECUCION' => 'Persecución',
        'DESASTRE_NATURAL' => 'Desastre natural',
        'SALUD' => 'Salud',
        'OTRO' => 'Otro',
      ],
      'CondicionVulnerabilidad' => [
        'MENOR_NO_ACOMPANADO' => 'Menor no acompañado',
        'MUJER_EMBARAZADA' => 'Mujer embarazada',
        'ADULTO_MAYOR' => 'Adulto mayor',
        'DISCAPACIDAD' => 'Persona con discapacidad',
        'VICTIMA_VIOLENCIA' => 'Víctima de violencia',
        'VICTIMA_TRATA' => 'Víctima de trata',
        'ENFERMEDAD_CRONICA' => 'Persona con enfermedad crónica',
      ],
      'TipoDiscapacidad' => [
        'FISICA' => 'Física',
        'VISUAL' => 'Visual',
        'AUDITIVA' => 'Auditiva',
        'INTELECTUAL' => 'Intelectual',
        'PSICOSOCIAL' => 'Psicosocial',
        'MULTIPLE' => 'Múltiple',
      ],
      'Servicio' => [
        'ALIMENTACION' => 'Alimentación',
        'HOSPEDAJE' => 'Hospedaje',
        'ATENCION_MEDICA' => 'Atención médica',
        'ATENCION_PSICOLOGICA' => 'Atención psicológica',
        'ASESORIA_LEGAL' => 'Asesoría legal',
        'HIGIENE_PERSONAL' => 'Higiene personal',
        'ROPA_CALZADO' => 'Ropa/calzado',
        'CANALIZACION' => 'Canalización institucional',
      ],
      'InstitucionCanalizacion' => [
        'SALUD' => 'Salud',
        'PROTECCION_CIVIL' => 'Protección civil',
        'DIF' => 'DIF',
        'DERECHOS_HUMANOS' => 'Comisión de derechos humanos',
        'MIGRACION' => 'Instituto de migración',
        'ORGANIZACIONES_CIVILES' => 'Organizaciones civiles',
        'CONSULADOS' => 'Consulados',
      ],
      'TipoIngreso' => [
        'NUEVO' => 'Nuevo ingreso',
        'REINGRESO' => 'Reingreso',
        'TRASLADO' => 'Traslado',
        'CANALIZACION' => 'Canalización',
        'EMERGENCIA' => 'Emergencia',
      ],
      'MotivoEgreso' => [
        'SALIDA_VOLUNTARIA' => 'Salida voluntaria',
        'TRASLADO' => 'Traslado a otro albergue',
        'REUNIFICACION_FAMILIAR' => 'Reunificación familiar',
        'CANALIZACION' => 'Canalización institucional',
        'ABANDONO' => 'Abandono',
        'FIN_ESTANCIA' => 'Fin de estancia',
      ],
      'TipoEspacio' => [
        'AREA_FAMILIAR' => 'Área familiar',
        'AREA_HOMBRES' => 'Área hombres',
        'AREA_MUJERES' => 'Área mujeres',
        'AREA_MENORES' => 'Área menores',
        'DORMITORIO' => 'Dormitorio',
        'HABITACION' => 'Habitación',
        'CAMA' => 'Cama',
      ],
      'EstadoOcupacion' => [
        'DISPONIBLE' => 'Disponible',
        'OCUPADO' => 'Ocupado',
        'MANTENIMIENTO' => 'En mantenimiento',
        'RESERVADO' => 'Reservado',
      ],
      'EstadoRegistro' => [
        'ACTIVO' => 'Activo',
        'EGRESADO' => 'Egresado',
        'SUSPENDIDO' => 'Suspendido',
        'DUPLICADO' => 'Duplicado',
        'SEGUIMIENTO' => 'En seguimiento',
      ],
      'Parentesco' => [
        'PADRE_MADRE' => 'Madre/padre',
        'HIJO' => 'Hijo/a',
        'CONYUGE' => 'Cónyuge',
        'HERMANO' => 'Hermano/a',
        'TUTOR' => 'Tutor',
        'OTRO' => 'Otro',
      ],
      'Escolaridad' => [
        'SIN_ESCOLARIDAD' => 'Sin escolaridad',
        'PREESCOLAR' => 'Preescolar',
        'PRIMARIA' => 'Primaria',
        'SECUNDARIA' => 'Secundaria',
        'BACHILLERATO' => 'Bachillerato',
        'TECNICA' => 'Carrera técnica',
        'LICENCIATURA' => 'Licenciatura',
        'POSGRADO' => 'Posgrado',
      ],
      'Ocupacion' => [
        'EMPLEADO' => 'Empleado(a)',
        'COMERCIANTE' => 'Comerciante',
        'AGRICULTOR' => 'Agricultor(a)',
        'CONSTRUCCION' => 'Trabajador(a) de la construcción',
        'HOGAR' => 'Trabajador(a) del hogar',
        'ESTUDIANTE' => 'Estudiante',
        'DESEMPLEADO' => 'Desempleado(a)',
        'OTRO' => 'Otro',
      ],
      'EstatusMigratorio' => [
        'REGULAR' => 'Regular',
        'IRREGULAR' => 'Irregular',
        'EN_TRAMITE' => 'En trámite',
        'SOLICITANTE_REFUGIO' => 'Solicitante de refugio',
        'DOCUMENTO_TEMPORAL' => 'Con documento temporal',
      ],
      'TipoAtencionMedica' => [
        'CONSULTA_GENERAL' => 'Consulta general',
        'URGENCIA' => 'Urgencia',
        'SEGUIMIENTO' => 'Seguimiento',
        'REFERENCIA_HOSPITALARIA' => 'Referencia hospitalaria',
      ],
      'Diagnostico' => [
        'RESPIRATORIA' => 'Enfermedad respiratoria',
        'LESIONES' => 'Lesiones',
        'EMBARAZO' => 'Embarazo',
        'HIPERTENSION' => 'Hipertensión',
        'DIABETES' => 'Diabetes',
        'DESHIDRATACION' => 'Deshidratación',
        'OTRO' => 'Otro',
      ],
      'Insumo' => [
        'KIT_HIGIENE' => 'Kit de higiene',
        'COBIJA' => 'Cobija',
        'ROPA' => 'Ropa',
        'MEDICAMENTO' => 'Medicamento',
        'ALIMENTO' => 'Alimento',
        'PANALES' => 'Pañales',
      ],
      'MedioTransporte' => [
        'A_PIE' => 'A pie',
        'AUTOBUS' => 'Autobús',
        'TREN' => 'Tren',
        'VEHICULO_PARTICULAR' => 'Vehículo particular',
        'OTRO' => 'Otro',
      ],
      'PrioridadAtencion' => [
        'ALTA' => 'Alta',
        'MEDIA' => 'Media',
        'BAJA' => 'Baja',
      ],
      'TipoComida' => [
        'DESAYUNO' => 'Desayuno',
        'COMIDA' => 'Comida',
        'CENA' => 'Cena',
      ],
      'Alimento' => [],
    ];
  }
}
