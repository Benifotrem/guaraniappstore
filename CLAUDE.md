# CLAUDE.md · guaraniappstore.com

Sitio corporativo de GUARANI APP STORE E.A.S. UNIPERSONAL, escaparate de sus marcas y centro de bajas común a todas ellas. PHP 8.1+, MySQL y Hostinger compartido.

## Forma de trabajar con el usuario

- **Una sola instrucción por mensaje.** Nunca se le da al usuario más de un paso a la vez: se espera su reporte antes de dar el siguiente. Esto vale para comandos, pasos en paneles web (Google, hPanel) y cualquier otra acción que deba hacer él.
- No se generan informes ni archivos que no haya pedido.

## Regla principal: no inventar nada

- **Ningún texto público puede afirmar algo que no venga de una fuente verificable.** Se prohíben las funcionalidades, el público objetivo, los precios, los plazos, las cláusulas legales, las ubicaciones de proveedores, los datos societarios y los textos de marketing que no estén respaldados.
- **Fuentes válidas, por orden:**
  1. lo que diga el usuario en la conversación;
  2. el README de cada marca (Dígamelo: `digamelo.pro`; ViruSyry: `virusyry.pro`; AutoDiagnosis: `autodiagnosis.pro`), que el usuario aporta;
  3. el comportamiento real del código de este repositorio (por ejemplo, "el GET no da de baja").
- **Si falta un dato, no se rellena.** Se deja vacío en `config.php`, la vista no lo muestra y se anota en "Datos pendientes" (abajo) para pedírselo al usuario.
- **Las interpretaciones de leyes (Ley 4868/2013, Decreto 1165/2014, Ley 7593/2025) no se redactan por cuenta propia.** Se cita el artículo que indique el usuario y nada más. El contenido legal debe revisarlo un abogado.
- **Si un README marca una función como "sin verificar"**, por ejemplo los cobros con Bancard en Dígamelo, no se anuncia en la web.

## Situación comercial (31/12/2026)

- Lo indicó el usuario: **ningún proyecto se cobra ni tiene pasarela de pago**. La web y los textos legales no pueden decir que se comercializan ni anunciar precios o ventas. Si esto cambia, hay que actualizar también el aviso legal y la política de privacidad.

## Idioma

- Español de Paraguay con **voseo** (vos tenés, podés, escribinos), igual que Dígamelo, que pasó a voseo paraguayo el 28/09/2026.
- Nunca se escribe "Dígamelo.pro" junto: la marca es "Dígamelo" y el dominio, "digamelo.pro".

## Datos pendientes (pedir al usuario, no inventar)

- Los datos del objeto social, las ubicaciones de proveedores y los plazos de conservación los aportó el usuario (04/12/2026) y están en `config.example.php`.
- No hay proveedor de campañas: no se menciona ninguno en la web.

## Correo saliente

- Todo el correo sale por el **SMTP autenticado de Hostinger** (`smtp.hostinger.com:465`, SSL) desde `avisos@teinforma.pro`, con Reply-To `contacto@guaraniappstore.com`. Clase `Mailer`, sin Composer.
- **Brevo está eliminado** (ni clase, ni webhook, ni API key, ni include SPF). Nunca se usa `mail()` sin autenticación.

## Convenciones del código

- `config.php` va en la raíz y nunca entra en git. La plantilla es `config.example.php`.
- **Privacidad de los registros:** nunca se registran cuerpos de petición ni emails. `Logger` redacta los emails y los tokens. La lista de exclusión guarda solo el HMAC-SHA256 del email, con el pepper de la configuración.
- **CSP sin `unsafe-inline`:** no se usan atributos `style=""` ni `<script>` en línea sin nonce.
- **Marcas:** las fichas públicas están en `includes/brands.php` (en git), con textos tomados solo del README de cada marca. `config.php → brands` solo sobrescribe campos de una ficha en un servidor. Las capturas van en `public_html/assets/img/marcas/{slug}/`, solo de páginas públicas y sin datos personales.
- **Panel modular:** cada módulo es `includes/modules/{id}/module.php` y se activa en `admin.modules`.
- **Commits** en español, en la rama de trabajo asignada.
