# Complementario · Diagrama de despliegue

> **Proyecto:** Sistema de Gestión Escolar (SGE) · **Modelo:** C4 · Diagrama complementario de despliegue · **Estado:** configuración de `v1.2.0`

## 1. Objetivo

Mostrar **dónde se ejecuta** cada contenedor del [nivel 2](Nivel2-DiagramadeContenedores.md) en staging y con qué servicios externos se relaciona.

## 2. Diagrama

![Diagrama de despliegue del SGE](../img/despliegue.png)

> Fuente editable: [`img/fuentes/despliegue.archify.json`](../img/fuentes/despliegue.archify.json) · versión interactiva: [`despliegue.html`](../img/fuentes/despliegue.html)

La flecha `docker pull` representa la descarga de las dos imágenes, `sge-web` y `sge-app`. Redis guarda sesiones, caché y limitadores.

## 3. Detalle

Proveedor, servicios, componentes y tamaños: [plataforma de despliegue](../07-integracion-y-despliegue/README.md#plataforma-de-despliegue). Cómo llega una versión al servidor: [integración y despliegue continuos](../07-integracion-y-despliegue/README.md#integración-y-despliegue-continuos).
