<?php

namespace app\modelos;

use DateTimeImmutable;

/**
 * Persona registrada en algún albergue. Sus ingresos están en Estancia.
 *
 * @property string $id
 * @property string $nombre
 * @property string|null $primerApellido
 * @property string|null $segundoApellido
 * @property string|null $curp
 * @property string|null $idTipoDocumento
 * @property string|null $numeroDocumento
 * @property string|null $fechaNacimiento
 * @property int|null $edadAproximada
 * @property string|null $idSexo
 * @property string|null $idNacionalidad
 * @property string|null $idIdioma
 * @property string|null $idEstadoCivil
 * @property string|null $idEscolaridad
 * @property string|null $idOcupacion
 * @property string|null $idPaisOrigen
 * @property string|null $domicilio
 * @property string|null $idEstado
 * @property string|null $idMunicipio
 * @property string|null $telefono
 * @property string|null $idUsuarioCreador
 * @property string|null $idUsuarioModificador
 * @property string|null $creado
 * @property string|null $modificado
 * @property string|null $eliminado
 *
 * @property-read int|null $edad
 * @property-read string $nombreCompleto
 * @property Estancia[] $estancias
 * @property Municipio|null $municipio
 */
class Persona extends ModeloBase {

  public const PATRON_CURP = '/^[A-Z][AEIOUX][A-Z]{2}\d{2}(0[1-9]|1[0-2])(0[1-9]|[12]\d|3[01])[HMX](AS|BC|BS|CC|CL|CM|CS|CH|DF|DG|GT|GR|HG|JC|MC|MN|MS|NT|NL|OC|PL|QT|QR|SP|SL|SR|TC|TS|TL|VZ|YN|ZS|NE)[B-DF-HJ-NP-TV-Z]{3}[A-Z\d]\d$/';
  public const EDAD_MAXIMA = 120;

  /**
   * Columna de referencia => modelo del catálogo.
   */
  private const REFERENCIAS = [
    'idTipoDocumento' => TipoDocumento::class,
    'idSexo' => Sexo::class,
    'idNacionalidad' => Nacionalidad::class,
    'idIdioma' => Idioma::class,
    'idEstadoCivil' => EstadoCivil::class,
    'idEscolaridad' => Escolaridad::class,
    'idOcupacion' => Ocupacion::class,
    'idPaisOrigen' => Pais::class,
    'idEstado' => Estado::class,
    'idMunicipio' => Municipio::class,
  ];

  public static function tableName() {
    return 'Persona';
  }

  public static function nombreSingular() {
    return 'Persona';
  }

  public static function nombrePlural() {
    return 'Personas';
  }

  public function rules() {
    $reglas = [
      // trim antes de default: así un texto vacío queda en null y no en ''.
      [['nombre', 'primerApellido', 'segundoApellido', 'curp', 'numeroDocumento', 'domicilio', 'telefono'], 'trim'],
      [[
        'primerApellido',
        'segundoApellido',
        'curp',
        'numeroDocumento',
        'fechaNacimiento',
        'edadAproximada',
        'domicilio',
        'telefono',
      ], 'default', 'value' => null],
      [array_keys(self::REFERENCIAS), 'default', 'value' => null],
      [['id', 'nombre'], 'required'],
      [['curp'], 'filter', 'filter' => 'mb_strtoupper', 'skipOnEmpty' => true],
      [['nombre', 'primerApellido', 'segundoApellido'], 'string', 'max' => 100],
      [['curp'], 'string', 'length' => 18],
      [['curp'], 'match', 'pattern' => self::PATRON_CURP, 'message' => 'La CURP no tiene un formato válido.'],
      [['curp'], 'validarCurpUnica'],
      [['numeroDocumento'], 'string', 'max' => 50],
      [['domicilio'], 'string', 'max' => 300],
      [['telefono'], 'string', 'max' => 30],
      [['fechaNacimiento'], 'date', 'format' => 'php:Y-m-d', 'message' => 'La fecha de nacimiento no es válida.'],
      [['fechaNacimiento'], 'validarFechaNacimiento'],
      [['edadAproximada'], 'integer', 'min' => 0, 'max' => self::EDAD_MAXIMA],
      [['edadAproximada'], 'validarEdadCapturada', 'skipOnEmpty' => false],
      [['idMunicipio'], 'validarMunicipio'],
      [['creado', 'modificado', 'eliminado'], 'safe'],
      [array_merge(['id', 'idUsuarioCreador', 'idUsuarioModificador'], array_keys(self::REFERENCIAS)), 'string', 'max' => 36],
      [['idUsuarioCreador'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['idUsuarioCreador' => 'id']],
      [['idUsuarioModificador'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['idUsuarioModificador' => 'id']],
    ];

    foreach (self::REFERENCIAS as $atributo => $clase) {
      $reglas[] = [[$atributo], 'exist', 'skipOnError' => true, 'targetClass' => $clase, 'targetAttribute' => [$atributo => 'id'], 'filter' => ['eliminado' => null]];
    }

    return $reglas;
  }

  public function validarCurpUnica($atributo): void {
    $query = static::find()
      ->andWhere(['upper([[curp]])' => $this->curp])
      ->andWhere(['eliminado' => null]);

    if (!$this->isNewRecord) {
      $query->andWhere(['!=', 'id', $this->id]);
    }

    if ($query->exists()) {
      $this->addError($atributo, 'Ya hay una persona registrada con esa CURP.');
    }
  }

  public function validarFechaNacimiento($atributo): void {
    if ($this->$atributo > date('Y-m-d')) {
      $this->addError($atributo, 'La fecha de nacimiento no puede ser posterior a hoy.');
      return;
    }

    if ($this->calcularEdad((string)$this->$atributo) > self::EDAD_MAXIMA) {
      $this->addError($atributo, 'La fecha de nacimiento no es válida.');
    }
  }

  /**
   * Se necesita la fecha de nacimiento o, si no se conoce, la edad aproximada.
   */
  public function validarEdadCapturada($atributo): void {
    $sinFecha = $this->fechaNacimiento === null || $this->fechaNacimiento === '';
    $sinEdad = $this->edadAproximada === null || $this->edadAproximada === '';

    if ($sinFecha && $sinEdad) {
      $this->addError($atributo, 'Captura la fecha de nacimiento o la edad aproximada.');
    }
  }

  public function validarMunicipio($atributo): void {
    $municipio = Municipio::findOne(['id' => $this->idMunicipio, 'eliminado' => null]);
    if ($municipio === null) {
      return;
    }

    if ($this->idEstado === null || $this->idEstado === '') {
      $this->idEstado = $municipio->idEstado;
      return;
    }

    if ($municipio->idEstado !== $this->idEstado) {
      $this->addError($atributo, 'El municipio no pertenece al estado seleccionado.');
    }
  }

  /**
   * Edad calculada con la fecha de nacimiento o, si no hay, la aproximada.
   */
  public function getEdad(): ?int {
    if ($this->fechaNacimiento) {
      return $this->calcularEdad((string)$this->fechaNacimiento);
    }

    return $this->edadAproximada === null ? null : (int)$this->edadAproximada;
  }

  public function getNombreCompleto(): string {
    $partes = array_filter([$this->nombre, $this->primerApellido, $this->segundoApellido]);
    return implode(' ', $partes);
  }

  private function calcularEdad(string $fecha): int {
    $nacimiento = new DateTimeImmutable($fecha);
    return $nacimiento->diff(new DateTimeImmutable('today'))->y;
  }

  public function attributeLabels() {
    return [
      'id' => 'ID',
      'nombre' => 'Nombre',
      'primerApellido' => 'Primer apellido',
      'segundoApellido' => 'Segundo apellido',
      'curp' => 'CURP',
      'idTipoDocumento' => 'Tipo de documento',
      'numeroDocumento' => 'Número de documento',
      'fechaNacimiento' => 'Fecha de nacimiento',
      'edadAproximada' => 'Edad aproximada',
      'idSexo' => 'Sexo / género',
      'idNacionalidad' => 'Nacionalidad',
      'idIdioma' => 'Idioma',
      'idEstadoCivil' => 'Estado civil',
      'idEscolaridad' => 'Escolaridad',
      'idOcupacion' => 'Ocupación',
      'idPaisOrigen' => 'País de origen',
      'domicilio' => 'Domicilio',
      'idEstado' => 'Estado',
      'idMunicipio' => 'Municipio',
      'telefono' => 'Teléfono',
      'creado' => 'Creado',
      'modificado' => 'Modificado',
      'eliminado' => 'Eliminado',
    ];
  }

  public function fields() {
    return [
      'id',
      'nombre',
      'primerApellido',
      'segundoApellido',
      'nombreCompleto',
      'curp',
      'idTipoDocumento',
      'numeroDocumento',
      'fechaNacimiento',
      'edadAproximada',
      'edad',
      'idSexo',
      'idNacionalidad',
      'idIdioma',
      'idEstadoCivil',
      'idEscolaridad',
      'idOcupacion',
      'idPaisOrigen',
      'domicilio',
      'idEstado',
      'idMunicipio',
      'telefono',
      'creado',
      'modificado',
    ];
  }

  public function extraFields() {
    return [
      'tipoDocumento',
      'sexo',
      'nacionalidad',
      'idioma',
      'estadoCivil',
      'escolaridad',
      'ocupacion',
      'paisOrigen',
      'estado',
      'municipio',
      'estancias',
      'creador',
      'modificador',
    ];
  }

  public function getTipoDocumento() {
    return $this->hasOne(TipoDocumento::class, ['id' => 'idTipoDocumento']);
  }

  public function getSexo() {
    return $this->hasOne(Sexo::class, ['id' => 'idSexo']);
  }

  public function getNacionalidad() {
    return $this->hasOne(Nacionalidad::class, ['id' => 'idNacionalidad']);
  }

  public function getIdioma() {
    return $this->hasOne(Idioma::class, ['id' => 'idIdioma']);
  }

  public function getEstadoCivil() {
    return $this->hasOne(EstadoCivil::class, ['id' => 'idEstadoCivil']);
  }

  public function getEscolaridad() {
    return $this->hasOne(Escolaridad::class, ['id' => 'idEscolaridad']);
  }

  public function getOcupacion() {
    return $this->hasOne(Ocupacion::class, ['id' => 'idOcupacion']);
  }

  public function getPaisOrigen() {
    return $this->hasOne(Pais::class, ['id' => 'idPaisOrigen']);
  }

  public function getEstado() {
    return $this->hasOne(Estado::class, ['id' => 'idEstado']);
  }

  public function getMunicipio() {
    return $this->hasOne(Municipio::class, ['id' => 'idMunicipio']);
  }

  public function getEstancias() {
    return $this->hasMany(Estancia::class, ['idPersona' => 'id'])
      ->andWhere(['eliminado' => null])
      ->orderBy(['fechaIngreso' => SORT_DESC]);
  }
}
