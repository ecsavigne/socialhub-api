# Automatización de Horizon - Limpieza de Redis

## Descripción

Se ha implementado una solución automatizada para limpiar Redis y reiniciar los servicios de Horizon cada 6 horas, integrada directamente con el sistema de programación de tareas de Laravel.

## Implementación

### 1. Comando Artisan Personalizado

**Archivo:** `app/Console/Commands/RestartHorizonCommand.php`

**Comando:** `php artisan horizon:restart-clean`

**Funcionalidad:**
- Limpia la base de datos Redis usando `Redis::flushdb()`
- Termina SOLO el proceso de Horizon de este proyecto usando `php artisan horizon:terminate`
- Reinicia Horizon en segundo plano
- Registra todas las operaciones en los logs de Laravel

**Importante:** Este comando NO afecta otros proyectos de Horizon que puedan estar ejecutándose en el sistema.

### 2. Programación Automática

**Archivo:** `app/Console/Kernel.php`

**Programación:** Cada 6 horas (00:00, 06:00, 12:00, 18:00)

```php
$schedule->command('horizon:restart-clean')->everySixHours();
```

## Uso

### Ejecución Manual

```bash
php artisan horizon:restart-clean
```

### Verificación de la Programación

```bash
php artisan schedule:list
```

### Verificación de Logs

```bash
tail -f storage/logs/laravel.log | grep -i horizon
```

## Ventajas de esta Implementación

1. **Integración Nativa:** Utiliza el sistema de programación de tareas de Laravel
2. **Logging Automático:** Todos los eventos se registran en los logs de Laravel
3. **Manejo de Errores:** Incluye manejo robusto de errores y logging detallado
4. **Sin Dependencias Externas:** No requiere configuración de cron del sistema
5. **Fácil Mantenimiento:** Todo el código está en el proyecto Laravel

## Monitoreo

### Verificar que Horizon esté ejecutándose

```bash
ps aux | grep "shapi.*artisan horizon" | grep -v grep
```

### Verificar logs de ejecución

```bash
grep -i "horizon.*restart" storage/logs/laravel.log
```

### Verificar el estado de Redis

```bash
redis-cli ping
```

## Configuración del Scheduler

Para que la programación funcione, asegúrate de que el scheduler de Laravel esté ejecutándose:

```bash
# En producción, agregar al crontab del sistema:
* * * * * cd /var/www/html/shapi && php artisan schedule:run >> /dev/null 2>&1
```

## Comandos Relacionados

- `php artisan horizon:status` - Ver estado de Horizon
- `php artisan horizon:terminate` - Terminar Horizon manualmente
- `php artisan horizon` - Iniciar Horizon manualmente
- `php artisan schedule:run` - Ejecutar tareas programadas manualmente
