# Rift Codex

Página para los fans de **League of Legends: Wild Rift**, el MOBA de Riot Games. Permite consultar campeones, habilidades, configuraciones de objetos, enfrentamientos y estadísticas por posición y rango.

[Abrir Rift Codex](https://riftcodex.byethost7.com/riftcodex/login.php?i=1)

## API de estadísticas

El servidor consulta por HTTPS el endpoint de **Wild Rift China** alojado por Tencent, sin una clave de API. Los datos de victorias, selección y veto corresponden al servidor chino. El navegador recibe esos datos a través del endpoint JSON de Rift Codex. El servidor guarda en MySQL la última respuesta válida y normalmente revisa el caché una vez por hora. [Endpoint de estadísticas de Tencent](https://mlol.qt.qq.com/go/lgame_battle_info/hero_rank_list_v2)

Para activar la integración, el hosting necesita acceso HTTPS saliente, PHP con cURL y OpenSSL, y la migración 012 aplicada en MySQL. [Fuentes, requisitos y configuración](riftcodex/README.md#fuente-de-los-datos-y-requisitos-de-la-api)

El código está en [riftcodex/](riftcodex/).
