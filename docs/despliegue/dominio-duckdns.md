# Dominio principal en DuckDNS (v1.2.0)

`sge-peru.duckdns.org` pasa a ser el nombre principal de staging y `sge-peru.chilecentral.cloudapp.azure.com`
redirige a él con 301. DuckDNS apunta a la IP estática `57.156.62.36`: **no se usa el token** ni ningún
cliente de actualización, y el token nunca se guarda en el repositorio ni en el servidor.

Los comandos los ejecuta el responsable. Los pasos 0 a 6 se ejecutaron el 05/12/2026
([resultados](../07-integracion-y-despliegue/README.md#verificación-en-el-servidor)); el paso 7 queda para
después de la presentación. Cada bloque indica el usuario: `azureuser` (tiene sudo) o `sge` (dueño de
`/opt/sge`). Hacer un paso cada vez y no seguir si falla.

## 0. Comprobaciones previas

```bash
# azureuser
getent hosts sge-peru.duckdns.org        # 57.156.62.36
getent hosts sge-peru.chilecentral.cloudapp.azure.com        # la misma IP
sudo certbot certificates
```

La etiqueta `v1.2.0` debe estar publicada y el workflow `release` en verde.

## 1. Desplegar v1.2.0 (sin tocar el .env)

```bash
# sge
cd /opt/sge && ./deploy/deploy.sh v1.2.0
```

El sitio sigue en el nombre de Azure. La novedad es que el puerto 80 ya responde el desafío ACME para el
nombre nuevo. Comprobarlo:

```bash
# azureuser
sudo mkdir -p /var/www/certbot/.well-known/acme-challenge
echo prueba | sudo tee /var/www/certbot/.well-known/acme-challenge/prueba
curl -i http://sge-peru.duckdns.org/.well-known/acme-challenge/prueba    # 200 y "prueba"
sudo rm /var/www/certbot/.well-known/acme-challenge/prueba
```

## 2. Emitir el certificado para los dos nombres

El certificado se llama como el nombre principal (`--cert-name`), porque nginx lo lee de
`/etc/letsencrypt/live/<FQDN>/`. El certificado anterior, de Azure, no se toca todavía.

```bash
# azureuser: primero el ensayo, que no gasta cupo de Let's Encrypt
sudo certbot certonly --dry-run --webroot -w /var/www/certbot \
  --cert-name sge-peru.duckdns.org \
  -d sge-peru.duckdns.org \
  -d sge-peru.chilecentral.cloudapp.azure.com

# azureuser: solo si el ensayo terminó bien
sudo certbot certonly --webroot -w /var/www/certbot \
  --cert-name sge-peru.duckdns.org \
  -d sge-peru.duckdns.org \
  -d sge-peru.chilecentral.cloudapp.azure.com

sudo certbot certificates    # el certificado sge-peru.duckdns.org debe listar los DOS nombres
```

No se detiene el sitio.

## 3. Cambiar el .env

```bash
# sge
cd /opt/sge
cp -p .env .env.antes-duckdns          # conserva permisos 600; contiene secretos, no copiarlo fuera
sed -i 's|^FQDN=.*|FQDN=sge-peru.duckdns.org|' .env
sed -i 's|^APP_URL=.*|APP_URL=https://sge-peru.duckdns.org|' .env
sed -i '/^FQDN_REDIRECT=/d' .env
sed -i '/^FQDN=/a FQDN_REDIRECT=sge-peru.chilecentral.cloudapp.azure.com' .env
grep -E '^(FQDN|FQDN_REDIRECT|APP_URL)=' .env
```

## 4. Reconfigurar y verificar

```bash
# sge: recrea app y web; hay un corte breve
cd /opt/sge && ./deploy/deploy.sh --reconfigurar
./deploy/deploy.sh --estado

curl -s https://sge-peru.duckdns.org/up                       # version v1.2.0
curl -sI http://sge-peru.duckdns.org/up                       # 301 a https://sge-peru.duckdns.org/up
curl -sI http://sge-peru.chilecentral.cloudapp.azure.com/up      # 301 a https://sge-peru.duckdns.org/up
curl -sI "https://sge-peru.chilecentral.cloudapp.azure.com/login?a=1"   # 301, conserva ruta y consulta
```

En el navegador: iniciar sesión en el nombre nuevo. Las sesiones abiertas en el nombre de Azure no se
trasladan (la cookie es por nombre).

## 5. Renovación automática

El certificado emitido con `--webroot` guarda ese método para los dos nombres; `certbot.timer` y el gancho
que recarga nginx ya existen.

```bash
# azureuser
systemctl list-timers certbot.timer
sudo grep -A4 -E '^(authenticator|\[\[webroot_map\]\])' /etc/letsencrypt/renewal/sge-peru.duckdns.org.conf
sudo certbot renew --dry-run --cert-name sge-peru.duckdns.org
ls -l /etc/letsencrypt/renewal-hooks/deploy/sge-recargar-nginx.sh
```

## 6. Variable de la prueba de carga (en tu PC)

El workflow `carga` toma su objetivo de la variable de repositorio `STAGING_URL`. Con el nombre de Azure
fallaría su comprobación inicial, porque ahora responde 301.

```bash
gh variable set STAGING_URL --body https://sge-peru.duckdns.org
```

## 7. Retirar el certificado antiguo

Solo cuando todo lo anterior esté verificado y no se vaya a volver atrás. Evita renovar dos certificados.

```bash
# azureuser: confirmar que se borra el de Azure, NO el de DuckDNS
sudo certbot delete --cert-name sge-peru.chilecentral.cloudapp.azure.com
```

## Volver atrás

Mientras exista el certificado antiguo (antes del paso 7):

```bash
# sge
cd /opt/sge && cp -p .env.antes-duckdns .env && ./deploy/deploy.sh --reconfigurar
```

y restaurar `STAGING_URL` si se cambió. Si además se vuelve a `v1.1.0` conservando el nombre de DuckDNS, el
nombre de Azure deja de responder y la renovación del certificado de dos nombres falla: volver primero el
`.env`.
