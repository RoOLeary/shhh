import json
import unicodedata
import re
from pathlib import Path

root = Path("database/imports")

wp = json.loads(
    (root / "rnal-wordpress-content.json").read_text()
)

local = json.loads(
    (root / "laravel-programmes-production.json").read_text()
)

def normalise(value):
    value = unicodedata.normalize("NFKD", value or "")
    value = "".join(
        c for c in value if not unicodedata.combining(c)
    )
    return re.sub(r"[^a-z0-9]+", "-", value.lower()).strip("-")

sources = {p["slug"]: p for p in wp["programmes"]}

for slot in wp["schedule"]:
    slug = slot["programme_slug"]
    if slug not in sources:
        sources[slug] = {
            "slug": slug,
            "title": slot["title"],
            "wordpress_id": None,
        }


aliases = {
    "feisteas-an-s-lae": 15,
    "lasmuigh-den-aer": 18,
    "ceol-clasaiceach-le-conal": 25,
    "failte-an-aingil": 12,
    "an-seomra-coire-2": 29,
    "chuile-chearn": 33,
    "guth-aduaidh-scoth-raidio-failte": 39,
    "scoth-seachtaine": 41,
    "neuromantek": 44,
}

results = []


for slug, source in sources.items():
    exact = [
        p for p in local
        if any(t["slug"] == slug for t in p["translations"])
    ]

    titles = [
        p for p in local
        if any(
            normalise(t["title"]) == normalise(source["title"])
            for t in p["translations"]
        )
    ]


    alias = aliases.get(slug)

    if alias is not None:
        exact = [p for p in local if p["id"] == alias]
        assert len(exact) == 1, (
            f"Alias {slug} -> {alias}: "
            f"found {len(exact)} matching records"
        )

    candidates = exact or titles

    ids = {p["id"] for p in candidates}

    if len(ids) == 1:
        status = "matched"
        target = next(iter(ids))
        method = "alias" if alias is not None else ("slug" if exact else "title")
    elif len(ids) > 1:
        status = "ambiguous"
        target = None
        method = None
    else:
        status = "unmatched"
        target = None
        method = None

    results.append({
        "wordpress_id": source.get("wordpress_id"),
        "slug": slug,
        "title": source["title"],
        "laravel_id": target,
        "status": status,
        "method": method,
        "candidate_ids": sorted(ids),
    })

for item in results:
    if item["laravel_id"] is not None:
        duplicates = [
            r for r in results
            if r["laravel_id"] == item["laravel_id"]
        ]
        if len(duplicates) > 1:
            for duplicate in duplicates:
                duplicate["status"] = "review-duplicate"

for status in [
    "matched", "unmatched", "ambiguous", "review-duplicate"
]:
    items = [r for r in results if r["status"] == status]

    print(f"\n{status.upper()} ({len(items)})")
    print("-" * 60)

    for r in items:
        print(
            f'{r["title"]} | {r["slug"]}'
            f' -> {r["laravel_id"] or "REVIEW"}'
        )

(root / "wordpress-reconciliation.json").write_text(
    json.dumps(results, ensure_ascii=False, indent=2)
)

print("\nReconciliation file created.")
