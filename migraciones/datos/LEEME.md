# Datos de catálogos geográficos

- `estados_inegi.csv`: las 32 entidades federativas con su clave INEGI (`cve_ent`).
- `municipios_inegi.csv`: municipios vigentes por entidad (clave de entidad y nombre).

Fuente: Catálogo Único de Claves de Áreas Geoestadísticas Estatales, Municipales y
Localidades (AGEEML) del INEGI, tomado del repositorio
`cisnerosnow/json-estados-municipios-mexico` (actualizado el 28/02/2026 con la API
oficial del INEGI). Esa fuente no incluye la clave de municipio, por lo que
`Municipio.clave` queda vacía; puede completarse importando el catálogo oficial.

En Oaxaca existen dos municipios llamados "San Juan Mixtepec" y dos llamados
"San Pedro Mixtepec" (de distritos distintos). Sin la clave municipal no se pueden
distinguir, así que se carga una sola entrada de cada uno (2,476 registros para
2,478 municipios).

Los usa la migración `m261125_100000_catalogos_registro`.
