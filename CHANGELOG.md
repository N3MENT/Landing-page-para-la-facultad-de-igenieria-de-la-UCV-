# CHANGELOG - Mejoras Arquitectónicas y de Seguridad (Facultad de Ingeniería UCV)

Registro histórico de refactorizaciones y mejoras de nivel senior implementadas en el sistema.

## [1.1.0] - 2026-03-31 (Sprint 1: Hardening de Seguridad Crítica)

### 🔒 Seguridad Implementada
- **Hash de Contraseñas (Bcrypt):** Reemplazada la comparación de contraseñas en texto plano por `password_hash()` / `password_verify()` soportando `ADMIN_PASS_HASH` en `config/config.php`.
- **Protección de Directorios Sensibles:** Creados archivos `.htaccess` en `data/` y `config/` para denegar cualquier acceso web directo a archivos JSON de contenido, inscripciones y credenciales (`Deny from all` / `Require all denied`).
- **Middleware de Autenticación Robustecido (`includes/auth.php`):**
  - Validación estricta de sesiones de administrador.
  - Regeneración automática de ID de sesión (`session_regenerate_id(true)`) cada 30 minutos para mitigar ataques de *Session Fixation*.
  - Control estricto de inactividad (`SESSION_TTL`).
  - Tokens CSRF seguros basados en criptografía o hashes únicos por sesión.
- **Auditoría de Eventos de Seguridad:** Implementado el helper `security_log()` que registra intentos fallidos de login, accesos y violaciones de CSRF en `data/security.log`.
- **Mitigación de Errores Silenciosos:** Corrección de la integración del login en `admin/login.php` para utilizar las nuevas rutinas de seguridad sin romper la compatibilidad heredada.

---
*Próximos Sprints planeados:*
- **Sprint 2:** Arquitectura de Bootstrap único para optimizar el ciclo de vida de peticiones.
- **Sprint 3:** Caché en memoria con TTL para almacenamiento JSON y optimización de I/O.
- **Sprint 4:** Accesibilidad WCAG 2.1 AA y peticiones asíncronas (AJAX / Fetch) en formularios públicos.
