#!/usr/bin/env bash
# Crea los atributos globales de WooCommerce necesarios para la ficha de producto
# vintage de SurfVintage: pa_estado (condición) y pa_decada (era).
#
# NO crea pa_marca: la marca usa la taxonomía nativa product_brand ya decidida
# en la Fase 3 (ver docs/SURFVINTAGE-ARQUITECTURAINUCIAL (1).xlsx, pestaña woocomerce).
# NO crea nada para medidas ni régimen fiscal: esos son meta-campos, no atributos
# (ver htdocs/wp-content/mu-plugins/surfvintage-vintage-fields.php).
#
# Idempotente: se puede volver a ejecutar sin duplicar atributos ni términos.
#
# Uso:
#   ./setup-vintage-attributes.sh
#   CONTAINER=otro-nombre ./setup-vintage-attributes.sh

set -euo pipefail

CONTAINER="${CONTAINER:-surfvintage-wordpress}"
WP_USER="${WP_USER:-1}"

wpcli() {
  docker exec "$CONTAINER" wp "$@" --user="$WP_USER" --allow-root
}

echo "== Verificando conexión a $CONTAINER =="
wpcli option get blogname

create_attribute_if_missing() {
  local name="$1" slug="$2"
  local existing_id
  existing_id=$(wpcli wc product_attribute list --format=csv 2>/dev/null | awk -F',' -v s="pa_$slug" '$3==s {print $1}')
  if [[ -n "$existing_id" ]]; then
    echo "Atributo pa_$slug ya existe (id=$existing_id), no se recrea."
    echo "$existing_id"
    return
  fi
  local new_id
  new_id=$(wpcli wc product_attribute create --name="$name" --slug="$slug" --type="select" --order_by="menu_order" --has_archives=false --porcelain)
  echo "Creado atributo pa_$slug -> id=$new_id"
  echo "$new_id"
}

create_term_if_missing() {
  local attribute_id="$1" term_name="$2"
  local existing
  existing=$(wpcli wc product_attribute_term list "$attribute_id" --format=csv 2>/dev/null | awk -F',' -v n="$term_name" '$2==n {print $1}')
  if [[ -n "$existing" ]]; then
    echo "  Término '$term_name' ya existe (id=$existing)."
    return
  fi
  local new_term_id
  new_term_id=$(wpcli wc product_attribute_term create "$attribute_id" --name="$term_name" --porcelain)
  echo "  Creado término '$term_name' -> id=$new_term_id"
}

echo ""
echo "== 1. Atributo Estado / Condición (pa_estado) =="
ESTADO_ID=$(create_attribute_if_missing "Estado" "estado" | tail -1)
for term in "Grade A - Excelente" "Grade B - Muy bueno" "Grade C - Bueno, con detalles" "Vintage Distressed"; do
  create_term_if_missing "$ESTADO_ID" "$term"
done

echo ""
echo "== 2. Atributo Década / Era (pa_decada) =="
DECADA_ID=$(create_attribute_if_missing "Decada" "decada" | tail -1)
for term in "Años 60" "Años 70" "Años 80" "Años 90" "Y2K (2000s)"; do
  create_term_if_missing "$DECADA_ID" "$term"
done

echo ""
echo "== 3. Ajustes globales de inventario =="
wpcli option update woocommerce_manage_stock yes
echo "woocommerce_manage_stock = yes (gestión de stock activada globalmente)"
echo "Nota: WooCommerce no tiene un ajuste global para 'stock por defecto = 1' ni"
echo "'vendido individualmente por defecto'; eso se resuelve por producto nuevo"
echo "mediante el mu-plugin surfvintage-vintage-fields.php (filtro default_post_metadata)."

echo ""
echo "== Hecho. Recuerda: NO se ha tocado product_cat ni product_brand (Fase 3 sigue pendiente de tu confirmación aparte) =="
