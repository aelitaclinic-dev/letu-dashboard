#!/usr/bin/env python3
"""Migrate SINKO STYLING WooCommerce catalog from maat-impera.ru to sinkostyling.ru.

Rules:
- Only SINKO STYLING (brand attribute, plus oxidizers missing brand but named SINKO STYLING)
- Match existing target cards by SKU (idempotent create/update)
- Preserve source publication status and catalog visibility
- Special cases: empty-SKU #2037 → draft; four SPLEX drafts stay draft
- Ambiguous placeholder pairs on sinkostyling are only remapped when confirmed
"""

from __future__ import annotations

import argparse
import base64
import json
import os
import sys
import time
import urllib.error
import urllib.parse
import urllib.request
from collections import Counter
from pathlib import Path
from typing import Any

MAAT_BASE = "https://maat-impera.ru"
SINKO_BASE = "https://sinkostyling.ru"

# Placeholder SKUs already on sinkostyling.ru → maat factory SKUs (confirmed only)
CONFIRMED_SKU_PAIRS = {
    "MOR-500": "C151611",  # Moringa shampoo 500 ml, same price
    "ARG-500": "C151609",  # Argan shampoo 500 ml, same price
    "TT-100": "SKTS100",  # Tea Tree spray 100 ml, same price
    "CURLY-S12": "C102258",  # Healthy Curly S1+S2, same price / name
}
# FM-FREE-500 (6830 ₽) vs SKUK502 (3000) / SKUK502-1 (4200) — leave for manual review
REVIEW_PLACEHOLDER_SKUS = {"FM-FREE-500"}

SOURCE_META_KEY = "_maat_source_id"
BRAND_META_KEY = "_sinko_migrated_brand"


class WcClient:
    def __init__(self, base: str, user: str, password: str, label: str):
        self.base = base.rstrip("/")
        self.label = label
        token = base64.b64encode(f"{user}:{password}".encode()).decode()
        self._auth = f"Basic {token}"

    def request(
        self,
        method: str,
        path: str,
        body: dict | list | None = None,
        query: dict | None = None,
        retries: int = 4,
    ) -> tuple[int, Any, dict]:
        q = urllib.parse.urlencode({k: v for k, v in (query or {}).items() if v is not None})
        url = f"{self.base}{path}"
        if q:
            url = f"{url}?{q}"
        data = None if body is None else json.dumps(body, ensure_ascii=False).encode("utf-8")
        headers = {
            "Authorization": self._auth,
            "Content-Type": "application/json",
            "Accept": "application/json",
            "User-Agent": "sinko-wc-catalog-migrate/1.0",
        }
        last_err: Exception | None = None
        for attempt in range(retries):
            req = urllib.request.Request(url, data=data, headers=headers, method=method)
            try:
                with urllib.request.urlopen(req, timeout=120) as resp:
                    raw = resp.read()
                    payload = json.loads(raw.decode()) if raw else None
                    return resp.status, payload, dict(resp.headers)
            except urllib.error.HTTPError as e:
                raw = e.read()
                try:
                    payload = json.loads(raw.decode()) if raw else {"message": str(e)}
                except Exception:
                    payload = {"message": raw[:500].decode("utf-8", "replace")}
                if e.code in (429, 500, 502, 503, 504) and attempt < retries - 1:
                    time.sleep(2 ** attempt)
                    last_err = e
                    continue
                return e.code, payload, dict(e.headers or {})
            except Exception as e:  # noqa: BLE001
                last_err = e
                if attempt < retries - 1:
                    time.sleep(2 ** attempt)
                    continue
                raise
        raise RuntimeError(f"{self.label} request failed: {last_err}")

    def paginate(self, path: str, query: dict | None = None) -> list[dict]:
        page = 1
        out: list[dict] = []
        while True:
            q = dict(query or {})
            q.update({"per_page": 100, "page": page})
            status, data, headers = self.request("GET", path, query=q)
            if status >= 400:
                raise RuntimeError(f"{self.label} GET {path} failed {status}: {data}")
            if not isinstance(data, list):
                raise RuntimeError(f"{self.label} unexpected payload for {path}: {data}")
            out.extend(data)
            total_pages = int(headers.get("X-WP-TotalPages") or 1)
            if page >= total_pages or not data:
                break
            page += 1
        return out


def is_sinko_product(product: dict) -> bool:
    for attr in product.get("attributes") or []:
        slug = (attr.get("slug") or "").lower()
        name = (attr.get("name") or "").lower()
        if slug == "pa_brand" or name in {"бренд", "brand"}:
            if any("sinko" in (opt or "").lower() for opt in (attr.get("options") or [])):
                return True
    blob = " ".join(
        [
            product.get("name") or "",
            product.get("slug") or "",
            product.get("sku") or "",
        ]
    ).lower()
    # Oxidizers on maat missing brand attribute but clearly SINKO STYLING
    if "sinko" in blob and (product.get("sku") or "").upper().startswith("SKDV"):
        return True
    return False


def effective_status(product: dict) -> str:
    """Preserve source status; force draft when SKU and price are both empty."""
    status = product.get("status") or "draft"
    sku = (product.get("sku") or "").strip()
    price = (product.get("regular_price") or product.get("price") or "").strip()
    if not sku and not price:
        return "draft"
    return status


def strip_html_meta(meta_data: list[dict] | None) -> list[dict]:
    """Keep portable meta; drop Elementor/Yoast/local counters."""
    keep_prefixes = ("_",)
    drop_keys = {
        "_edit_lock",
        "_edit_last",
        "_wp_old_slug",
        "ekit_post_views_count",
        "_elementor_global_class_usage_indexed",
    }
    drop_prefixes = (
        "_yoast_",
        "_elementor",
        "rank_math_",
        "_wpml_",
        "_wcml_",
    )
    out = []
    for item in meta_data or []:
        key = item.get("key") or ""
        if key in drop_keys:
            continue
        if any(key.startswith(p) for p in drop_prefixes):
            continue
        if key.startswith(keep_prefixes) and key not in {SOURCE_META_KEY, BRAND_META_KEY}:
            # Skip internal Woo keys that WC sets itself
            if key.startswith(
                (
                    "_price",
                    "_regular_price",
                    "_sale_price",
                    "_sku",
                    "_stock",
                    "_manage_stock",
                    "_tax",
                    "_wc_",
                    "_product_",
                    "_thumbnail_id",
                    "_product_image_gallery",
                )
            ):
                continue
        out.append({"key": key, "value": item.get("value")})
    return out


def export_catalog(maat: WcClient, out_path: Path) -> dict:
    products_all = maat.paginate("/wp-json/wc/v3/products", {"status": "any"})
    products = [p for p in products_all if is_sinko_product(p)]
    categories_all = maat.paginate(
        "/wp-json/wc/v3/products/categories", {"hide_empty": "false"}
    )
    used_ids = {c["id"] for p in products for c in (p.get("categories") or [])}
    by_id = {c["id"]: c for c in categories_all}
    needed = set(used_ids)
    for cid in list(used_ids):
        cur = by_id.get(cid)
        while cur and cur.get("parent"):
            needed.add(cur["parent"])
            cur = by_id.get(cur["parent"])
    categories = [c for c in categories_all if c["id"] in needed]
    attributes = maat.paginate("/wp-json/wc/v3/products/attributes")
    attr_terms = {}
    for attr in attributes:
        attr_terms[attr["id"]] = maat.paginate(
            f"/wp-json/wc/v3/products/attributes/{attr['id']}/terms",
            {"hide_empty": "false"},
        )
    payload = {
        "exported_at": time.strftime("%Y-%m-%dT%H:%M:%SZ", time.gmtime()),
        "source": MAAT_BASE,
        "product_count": len(products),
        "category_count": len(categories),
        "products": products,
        "categories": categories,
        "attributes": attributes,
        "attribute_terms": attr_terms,
        "status_counts": dict(Counter(effective_status(p) for p in products)),
    }
    out_path.parent.mkdir(parents=True, exist_ok=True)
    out_path.write_text(json.dumps(payload, ensure_ascii=False, indent=2), encoding="utf-8")
    return payload


def backup_target(sinko: WcClient, out_path: Path) -> dict:
    products = sinko.paginate("/wp-json/wc/v3/products", {"status": "any"})
    categories = sinko.paginate(
        "/wp-json/wc/v3/products/categories", {"hide_empty": "false"}
    )
    payload = {
        "backed_up_at": time.strftime("%Y-%m-%dT%H:%M:%SZ", time.gmtime()),
        "target": SINKO_BASE,
        "products": products,
        "categories": categories,
    }
    out_path.parent.mkdir(parents=True, exist_ok=True)
    out_path.write_text(json.dumps(payload, ensure_ascii=False, indent=2), encoding="utf-8")
    return payload


def ensure_attributes(sinko: WcClient, source_attrs: list[dict], report: dict) -> dict[str, int]:
    existing = sinko.paginate("/wp-json/wc/v3/products/attributes")
    by_slug = {a.get("slug"): a for a in existing}
    by_name = {(a.get("name") or "").lower(): a for a in existing}
    mapping: dict[str, int] = {}
    for attr in source_attrs:
        slug = attr.get("slug") or ""
        name = attr.get("name") or slug
        found = by_slug.get(slug) or by_name.get(name.lower())
        if found:
            mapping[slug] = found["id"]
            continue
        status, created, _ = sinko.request(
            "POST",
            "/wp-json/wc/v3/products/attributes",
            {
                "name": name,
                "slug": slug.replace("pa_", "") if slug.startswith("pa_") else slug,
                "type": attr.get("type") or "select",
                "order_by": attr.get("order_by") or "menu_order",
                "has_archives": bool(attr.get("has_archives")),
            },
        )
        if status >= 400:
            raise RuntimeError(f"create attribute {name} failed: {created}")
        mapping[slug] = created["id"]
        by_slug[created.get("slug")] = created
        report["attributes_created"].append({"name": name, "id": created["id"]})
    return mapping


def ensure_attribute_terms(
    sinko: WcClient,
    attr_id: int,
    options: list[str],
) -> None:
    if not options:
        return
    existing = sinko.paginate(
        f"/wp-json/wc/v3/products/attributes/{attr_id}/terms",
        {"hide_empty": "false"},
    )
    have = {(t.get("name") or "").lower() for t in existing}
    for opt in options:
        if not opt or opt.lower() in have:
            continue
        status, created, _ = sinko.request(
            "POST",
            f"/wp-json/wc/v3/products/attributes/{attr_id}/terms",
            {"name": opt},
        )
        if status >= 400 and status != 400:
            # 400 often means term exists
            raise RuntimeError(f"create term {opt} on attr {attr_id}: {created}")
        have.add(opt.lower())


def ensure_categories(
    sinko: WcClient, source_cats: list[dict], report: dict
) -> dict[int, int]:
    """Return map source_category_id → target_category_id."""
    existing = sinko.paginate(
        "/wp-json/wc/v3/products/categories", {"hide_empty": "false"}
    )
    by_slug = {c.get("slug"): c for c in existing}
    # parents first
    ordered = sorted(source_cats, key=lambda c: (c.get("parent") or 0, c.get("id") or 0))
    id_map: dict[int, int] = {}
    # First pass may need two rounds for parent links
    for _ in range(3):
        progress = False
        for cat in ordered:
            src_id = cat["id"]
            if src_id in id_map:
                continue
            parent_src = cat.get("parent") or 0
            if parent_src and parent_src not in id_map:
                continue
            slug = cat.get("slug")
            found = by_slug.get(slug)
            parent_target = id_map.get(parent_src, 0) if parent_src else 0
            image_payload = None
            if cat.get("image") and cat["image"].get("src"):
                image_payload = {
                    "src": cat["image"]["src"],
                    "name": cat["image"].get("name") or slug,
                    "alt": cat["image"].get("alt") or cat.get("name") or "",
                }
            body = {
                "name": cat.get("name"),
                "slug": slug,
                "parent": parent_target,
                "description": cat.get("description") or "",
                "display": cat.get("display") or "default",
                "menu_order": cat.get("menu_order") or 0,
            }
            if image_payload:
                body["image"] = image_payload
            if found:
                # Update parent/description if needed; keep id
                status, updated, _ = sinko.request(
                    "PUT",
                    f"/wp-json/wc/v3/products/categories/{found['id']}",
                    body,
                )
                if status >= 400:
                    raise RuntimeError(f"update category {slug} failed: {updated}")
                id_map[src_id] = found["id"]
                report["categories_updated"].append(
                    {"slug": slug, "id": found["id"], "source_id": src_id}
                )
            else:
                status, created, _ = sinko.request(
                    "POST", "/wp-json/wc/v3/products/categories", body
                )
                if status >= 400:
                    raise RuntimeError(f"create category {slug} failed: {created}")
                id_map[src_id] = created["id"]
                by_slug[slug] = created
                report["categories_created"].append(
                    {"slug": slug, "id": created["id"], "source_id": src_id}
                )
            progress = True
        if len(id_map) == len(source_cats):
            break
        if not progress:
            missing = [c for c in source_cats if c["id"] not in id_map]
            raise RuntimeError(f"category parent cycle/missing: {missing}")
    return id_map


def build_product_index(products: list[dict]) -> tuple[dict[str, dict], dict[str, dict]]:
    by_sku: dict[str, dict] = {}
    by_source: dict[str, dict] = {}
    for p in products:
        sku = (p.get("sku") or "").strip()
        if sku:
            by_sku[sku] = p
        for meta in p.get("meta_data") or []:
            if meta.get("key") == SOURCE_META_KEY and meta.get("value") is not None:
                by_source[str(meta.get("value"))] = p
    return by_sku, by_source


def map_product_payload(
    source: dict,
    cat_map: dict[int, int],
    attr_map: dict[str, int],
    sinko: WcClient,
) -> dict:
    categories = []
    for cat in source.get("categories") or []:
        tid = cat_map.get(cat["id"])
        if tid:
            categories.append({"id": tid})

    attributes = []
    for attr in source.get("attributes") or []:
        slug = attr.get("slug") or ""
        options = list(attr.get("options") or [])
        # Ensure brand Sinko Styling on oxidizers
        if slug == "pa_brand" or (attr.get("name") or "").lower() in {"бренд", "brand"}:
            if not any("sinko" in (o or "").lower() for o in options):
                options = ["Sinko Styling"]
        target_attr_id = attr_map.get(slug)
        if target_attr_id and options:
            ensure_attribute_terms(sinko, target_attr_id, options)
            attributes.append(
                {
                    "id": target_attr_id,
                    "visible": bool(attr.get("visible", True)),
                    "variation": bool(attr.get("variation", False)),
                    "options": options,
                }
            )
        elif options:
            attributes.append(
                {
                    "name": attr.get("name") or slug,
                    "visible": bool(attr.get("visible", True)),
                    "variation": bool(attr.get("variation", False)),
                    "options": options,
                }
            )

    # If source lacked brand attr entirely, add it
    has_brand = any(
        (a.get("id") and attr_map.get("pa_brand") == a.get("id"))
        or (a.get("name") or "").lower() in {"бренд", "brand"}
        for a in attributes
    )
    if not has_brand and attr_map.get("pa_brand"):
        ensure_attribute_terms(sinko, attr_map["pa_brand"], ["Sinko Styling"])
        attributes.insert(
            0,
            {
                "id": attr_map["pa_brand"],
                "visible": True,
                "variation": False,
                "options": ["Sinko Styling"],
            },
        )

    images = []
    for img in source.get("images") or []:
        src = img.get("src")
        if not src:
            continue
        images.append(
            {
                "src": src,
                "name": img.get("name") or source.get("slug") or f"product-{source['id']}",
                "alt": img.get("alt") or source.get("name") or "",
            }
        )

    meta = strip_html_meta(source.get("meta_data"))
    meta.append({"key": SOURCE_META_KEY, "value": str(source["id"])})
    meta.append({"key": BRAND_META_KEY, "value": "SINKO STYLING"})

    status = effective_status(source)
    payload = {
        "name": source.get("name"),
        "slug": source.get("slug"),
        "type": source.get("type") or "simple",
        "status": status,
        "featured": bool(source.get("featured")),
        "catalog_visibility": source.get("catalog_visibility") or "visible",
        "description": source.get("description") or "",
        "short_description": source.get("short_description") or "",
        "sku": (source.get("sku") or "").strip(),
        "regular_price": source.get("regular_price") or "",
        "sale_price": source.get("sale_price") or "",
        "date_on_sale_from": source.get("date_on_sale_from"),
        "date_on_sale_to": source.get("date_on_sale_to"),
        "virtual": bool(source.get("virtual")),
        "downloadable": bool(source.get("downloadable")),
        "tax_status": source.get("tax_status") or "taxable",
        "tax_class": source.get("tax_class") or "",
        "manage_stock": bool(source.get("manage_stock")),
        "stock_quantity": source.get("stock_quantity"),
        "stock_status": source.get("stock_status") or "instock",
        "backorders": source.get("backorders") or "no",
        "sold_individually": bool(source.get("sold_individually")),
        "weight": source.get("weight") or "",
        "dimensions": source.get("dimensions") or {"length": "", "width": "", "height": ""},
        "reviews_allowed": bool(source.get("reviews_allowed", True)),
        "purchase_note": source.get("purchase_note") or "",
        "categories": categories,
        "tags": [{"name": t.get("name")} for t in (source.get("tags") or []) if t.get("name")],
        "images": images,
        "attributes": attributes,
        "menu_order": source.get("menu_order") or 0,
        "meta_data": meta,
    }
    # WooCommerce rejects empty sku on update sometimes — omit if blank
    if not payload["sku"]:
        payload.pop("sku")
    return payload


def find_target(
    source: dict,
    by_sku: dict[str, dict],
    by_source: dict[str, dict],
    placeholder_to_target: dict[str, dict],
) -> tuple[dict | None, str]:
    sku = (source.get("sku") or "").strip()
    if sku and sku in by_sku:
        return by_sku[sku], "sku"
    src_id = str(source["id"])
    if src_id in by_source:
        return by_source[src_id], "source_id"
    if sku in placeholder_to_target:
        return placeholder_to_target[sku], "placeholder_pair"
    return None, ""


def migrate(dry_run: bool = False) -> dict:
    maat_user = os.environ["WP_USERNAME"]
    maat_pass = os.environ["WP_APP_PASSWORD"]
    sinko_user = os.environ["SINKO_WP_USERNAME"]
    sinko_pass = os.environ["SINKO_WP_APP_PASSWORD"]

    maat = WcClient(MAAT_BASE, maat_user, maat_pass, "maat")
    sinko = WcClient(SINKO_BASE, sinko_user, sinko_pass, "sinko")

    artifacts = Path("/opt/cursor/artifacts")
    local = Path("/tmp/sinko-migrate")
    local.mkdir(parents=True, exist_ok=True)

    catalog = export_catalog(maat, artifacts / "sinko-styling-catalog.json")
    (local / "sinko-styling-catalog.json").write_text(
        (artifacts / "sinko-styling-catalog.json").read_text(encoding="utf-8"),
        encoding="utf-8",
    )
    backup = backup_target(sinko, artifacts / "sinkostyling-catalog-backup.json")
    (local / "sinkostyling-catalog-backup.json").write_text(
        (artifacts / "sinkostyling-catalog-backup.json").read_text(encoding="utf-8"),
        encoding="utf-8",
    )

    report: dict[str, Any] = {
        "dry_run": dry_run,
        "source_products": catalog["product_count"],
        "source_status_counts": catalog["status_counts"],
        "attributes_created": [],
        "categories_created": [],
        "categories_updated": [],
        "created": [],
        "updated": [],
        "skipped_review": [],
        "errors": [],
    }

    if dry_run:
        report["message"] = "dry-run: export/backup only"
        (artifacts / "sinko-migrate-report.json").write_text(
            json.dumps(report, ensure_ascii=False, indent=2), encoding="utf-8"
        )
        return report

    attr_map = ensure_attributes(sinko, catalog["attributes"], report)
    # Ensure brand attribute exists even if filtered oddly
    if "pa_brand" not in attr_map:
        attr_map.update(
            ensure_attributes(
                sinko,
                [{"name": "Бренд", "slug": "pa_brand", "type": "select", "order_by": "menu_order"}],
                report,
            )
        )
    cat_map = ensure_categories(sinko, catalog["categories"], report)

    target_products = sinko.paginate("/wp-json/wc/v3/products", {"status": "any"})
    by_sku, by_source = build_product_index(target_products)

    # Build reverse map: maat SKU → existing placeholder product (confirmed pairs)
    placeholder_to_target: dict[str, dict] = {}
    for placeholder_sku, maat_sku in CONFIRMED_SKU_PAIRS.items():
        placeholder = by_sku.get(placeholder_sku)
        if not placeholder:
            continue
        # Do not remap if maat SKU already exists as another card
        if maat_sku in by_sku and by_sku[maat_sku]["id"] != placeholder["id"]:
            report["skipped_review"].append(
                {
                    "reason": "maat_sku_already_exists",
                    "placeholder_sku": placeholder_sku,
                    "maat_sku": maat_sku,
                    "existing_id": by_sku[maat_sku]["id"],
                }
            )
            continue
        placeholder_to_target[maat_sku] = placeholder

    for placeholder_sku in REVIEW_PLACEHOLDER_SKUS:
        if placeholder_sku in by_sku:
            report["skipped_review"].append(
                {
                    "reason": "ambiguous_placeholder_price_mismatch",
                    "placeholder_sku": placeholder_sku,
                    "placeholder_id": by_sku[placeholder_sku]["id"],
                    "note": "FM-FREE-500 price 6830 does not match SKUK502/SKUK502-1; left untouched",
                }
            )

    for source in catalog["products"]:
        sku = (source.get("sku") or "").strip() or f"id:{source['id']}"
        try:
            target, match_via = find_target(
                source, by_sku, by_source, placeholder_to_target
            )
            payload = map_product_payload(source, cat_map, attr_map, sinko)
            if target:
                status, updated, _ = sinko.request(
                    "PUT",
                    f"/wp-json/wc/v3/products/{target['id']}",
                    payload,
                )
                if status >= 400:
                    report["errors"].append(
                        {"sku": sku, "action": "update", "status": status, "body": updated}
                    )
                    continue
                entry = {
                    "sku": updated.get("sku") or sku,
                    "id": updated["id"],
                    "status": updated.get("status"),
                    "match_via": match_via,
                    "source_id": source["id"],
                    "images": len(updated.get("images") or []),
                }
                report["updated"].append(entry)
                # refresh indexes
                if updated.get("sku"):
                    by_sku[updated["sku"]] = updated
                by_source[str(source["id"])] = updated
            else:
                status, created, _ = sinko.request(
                    "POST", "/wp-json/wc/v3/products", payload
                )
                if status >= 400:
                    report["errors"].append(
                        {"sku": sku, "action": "create", "status": status, "body": created}
                    )
                    continue
                entry = {
                    "sku": created.get("sku") or sku,
                    "id": created["id"],
                    "status": created.get("status"),
                    "source_id": source["id"],
                    "images": len(created.get("images") or []),
                }
                report["created"].append(entry)
                if created.get("sku"):
                    by_sku[created["sku"]] = created
                by_source[str(source["id"])] = created
        except Exception as e:  # noqa: BLE001
            report["errors"].append({"sku": sku, "action": "exception", "error": str(e)})

    # Final verification snapshot
    final_products = sinko.paginate("/wp-json/wc/v3/products", {"status": "any"})
    report["target_total_after"] = len(final_products)
    report["target_status_after"] = dict(Counter(p.get("status") for p in final_products))
    report["created_count"] = len(report["created"])
    report["updated_count"] = len(report["updated"])
    report["error_count"] = len(report["errors"])

    (artifacts / "sinko-migrate-report.json").write_text(
        json.dumps(report, ensure_ascii=False, indent=2), encoding="utf-8"
    )
    (local / "sinko-migrate-report.json").write_text(
        json.dumps(report, ensure_ascii=False, indent=2), encoding="utf-8"
    )
    return report


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--dry-run", action="store_true", help="Export/backup only")
    args = parser.parse_args()
    required = [
        "WP_USERNAME",
        "WP_APP_PASSWORD",
        "SINKO_WP_USERNAME",
        "SINKO_WP_APP_PASSWORD",
    ]
    missing = [k for k in required if not os.environ.get(k)]
    if missing:
        print("Missing secrets:", ", ".join(missing), file=sys.stderr)
        return 2
    report = migrate(dry_run=args.dry_run)
    print(json.dumps(
        {
            "source_products": report.get("source_products"),
            "source_status_counts": report.get("source_status_counts"),
            "created_count": report.get("created_count"),
            "updated_count": report.get("updated_count"),
            "error_count": report.get("error_count"),
            "skipped_review": report.get("skipped_review"),
            "categories_created": len(report.get("categories_created") or []),
            "categories_updated": len(report.get("categories_updated") or []),
            "target_total_after": report.get("target_total_after"),
            "target_status_after": report.get("target_status_after"),
            "dry_run": report.get("dry_run"),
        },
        ensure_ascii=False,
        indent=2,
    ))
    return 1 if report.get("error_count") else 0


if __name__ == "__main__":
    raise SystemExit(main())
