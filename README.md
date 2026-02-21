# Paste2Page (MVP)

Laravel 12 + Inertia (Vue) para convertir una HOME existente (URL o pegado) en un JSON estructurado de demo.

## Stack

- Backend: Laravel 12 (PHP 8.3)
- Frontend: Inertia + Vue 3 + Vite
- DB: MySQL/MariaDB (MVP), tests en SQLite memory
- IA: OpenAI API (configurable)

## Flujo MVP

1. `GET /demos/new`: formulario de importación.
2. `POST /api/import`: importa URL o contenido pegado.
3. Guarda demo + assets en DB/storage.
4. `GET /d/{token}`: preview compartible.
5. `PATCH /api/demos/{token}/quick-edit`: retoques rápidos (H1/subtítulo/CTA).

http://127.0.0.1:8000/


## Estados de importación

- `ok`: import completo.
- `partial`: usable pero incompleto.
- `fallback`: sin salida IA válida o contenido insuficiente.

## Variables `.env`

Revisa `.env.example`:

- DB: `DB_CONNECTION=mysql` ...
- OpenAI: `OPENAI_API_KEY`, `OPENAI_MODEL`, `OPENAI_MAX_TOKENS`, ...
- Import: `IMPORT_TIMEOUT`, `IMPORT_MAX_IMAGES`

## Arranque local

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan storage:link
npm run dev
php artisan serve
```

## Ramas Git

- `main`: producción estable.
- `develop`: integración.
- `server`: ajustes de despliegue/operativa servidor cuando aplique.

## Tests

```bash
php artisan test
```
