# Linter Translations - Extraction Notes

Fecha: 2026-03-18

## Objetivo

Extraer a package reusable la funcionalidad de gestión de traducciones prototipada inicialmente dentro de una app consumidora Linter / Filament.

Nombre del package:

- `pardalsalcap/linter-translations`

Namespace PHP:

- `Pardalsalcap\LinterTranslations`

Ubicación actual de trabajo:

- `/Users/pardalsalcap/Development/pardalsalcap/packages/linter/linter-translations`

## Alcance actual del package

El núcleo ya extraído al package cubre:

1. Persistencia de traducciones en tabla `language_lines`
2. Sincronización desde:
    - `lang/{locale}/*.php`
    - `lang/{locale}.json`
    - `lang/vendor/*/{locale}/*.php`
3. Runtime override con prioridad de BD sobre ficheros usando `spatie/laravel-translation-loader`
4. Soporte para traducciones con namespace tipo `vendor::group.key`
5. Recurso Filament para gestionar `language_lines`
6. Comando de sync del package:
    - `php artisan linter-translations:sync`

## Decisiones funcionales importantes

### Sync conservador

La sincronización desde fichero es conservadora por defecto:

- crea claves nuevas
- rellena idiomas faltantes
- no pisa valores existentes en `language_lines`

Sólo sobrescribe si se usa explícitamente `--overwrite`.

Motivo:

- no perder cambios hechos desde el panel o en producción

### Runtime

Si una traducción existe en fichero y en `language_lines`, prevalece la de BD.

Esto permite:

- editar traducciones desde CMS
- mantener cambios operativos sin tocar repo
- soportar overrides de producción

### Namespaces

Se soportan grupos como:

- `linter::about`
- `vendor::group`

No sólo grupos locales tipo `messages` o `anfibic`.

## Qué sigue fuera del package

Todavía NO se ha movido al package:

1. Export/import por Excel de contenidos e idiomas
2. Jobs de import/export
3. Controlador de descarga
4. Rutas web asociadas
5. Cualquier lógica acoplada a modelos de negocio como:
    - `Content`
    - `Block`
    - `User`
    - `Media`

Razón:

- esa parte sigue muy específica de la app consumidora
- no pertenece al núcleo reusable del translation manager

## Integración actual en la app consumidora

La app consumidora ya usa el package desde path local externo.

Ruta actual del package consumido:

- `/Users/pardalsalcap/Development/pardalsalcap/packages/linter/linter-translations`

El package se registra en el panel Filament de la app mediante plugin.

Se mantiene compatibilidad con el comando antiguo vía alias:

- `app:translations-sync`

Comando principal real:

- `linter-translations:sync`

## Estado de validación al extraer

Validado desde la app consumidora:

- tests del prototipo en verde
- `6 passed`
- `36 assertions`

Cobertura validada:

1. Sync desde ficheros a `language_lines`
2. No sobreescritura sin `--overwrite`
3. Prioridad de BD en runtime, incluyendo namespaces vendor

## Estado técnico esperado del package

El package debería quedar autosuficiente para:

- registrar su `ServiceProvider`
- registrar su comando
- publicar o registrar su migración
- configurar internamente `translation-loader.model`
- configurar internamente `translation-loader.translation_manager`
- exponer su recurso Filament como plugin reusable

## Siguientes pasos recomendados

1. Revisar la estructura final del package
2. Añadir tests propios del package
3. Añadir `README.md`
4. Añadir metadata final de Composer si hace falta
5. Crear o conectar repo git del package
6. Sustituir consumo por `path repository` por consumo desde repo real
7. Revisar si hace falta publicar config o migraciones con tags específicos

## Riesgos / puntos a revisar

1. Confirmar que la UX del recurso Filament es suficientemente genérica para cualquier app Linter
2. Revisar si el package debe depender directamente de Filament o si se quiere hacer esa parte opcional
3. Confirmar naming final:
    - carpeta
    - repo
    - package name
    - provider
4. Decidir si el export a ficheros debe quedar:
    - fuera del package
    - dentro del package como integración opcional

## Resumen corto

El núcleo reusable del translation manager ya está extraído y funcionando como package local.

El siguiente trabajo ya no es de prototipo en app, sino de endurecimiento del package:

- tests propios
- documentación
- repo git
- publicación / distribución

