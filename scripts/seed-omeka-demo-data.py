# Copyright (c) 2026 RavenKey. All rights reserved.
# Use of this source code is governed by the Business Source License 1.1
# included in the LICENSE file at the root of this repository.
# Author: RavenKey Engineering Team
#!/usr/bin/env python3
"""Seed Omeka S with example village collections and items."""

from __future__ import annotations

import argparse
import json
import sys
from pathlib import Path
from typing import Any
from urllib.parse import urlencode
from urllib.request import Request, urlopen


def api_request(base_url: str, path: str, *, params: dict[str, Any] | None = None, method: str = "GET", payload: dict[str, Any] | None = None) -> Any:
    url = f"{base_url.rstrip('/')}/api/{path.lstrip('/')}"
    if params:
        query = urlencode(params, doseq=True)
        url = f"{url}?{query}"

    headers = {"Accept": "application/json"}
    data = None
    if payload is not None:
        headers["Content-Type"] = "application/json"
        data = json.dumps(payload).encode("utf-8")

    request = Request(url, data=data, headers=headers, method=method)
    with urlopen(request) as response:
        return json.loads(response.read().decode("utf-8"))


def lookup_term(base_url: str, resource: str, term: str, auth: dict[str, str]) -> dict[str, Any]:
    result = api_request(base_url, resource, params={"term": term, **auth})
    if not result:
        raise RuntimeError(f"Unable to find {resource} term {term}")
    return result[0]


def literal_value(property_id: int, text: str) -> dict[str, Any]:
    return {
        "type": "literal",
        "property_id": property_id,
        "@value": text,
    }


def build_item_set_payload(village: dict[str, Any], property_ids: dict[str, int]) -> dict[str, Any]:
    title = f"{village['name']} Digital Archive"
    return {
        "o:is_public": True,
        "dcterms:title": [literal_value(property_ids["title"], title)],
        "dcterms:description": [literal_value(property_ids["description"], village["description"])],
        "dcterms:spatial": [literal_value(property_ids["spatial"], village["name"])],
        "dcterms:identifier": [literal_value(property_ids["identifier"], village["village_key"])],
        "dcterms:subject": [literal_value(property_ids["subject"], village["region"])],
    }


def build_item_payload(item: dict[str, Any], village_name: str, item_set_id: int, property_ids: dict[str, int]) -> dict[str, Any]:
    payload = {
        "o:is_public": True,
        "o:item_set": [{"o:id": item_set_id}],
        "dcterms:title": [literal_value(property_ids["title"], item["title"])],
        "dcterms:description": [literal_value(property_ids["description"], item["description"])],
        "dcterms:spatial": [literal_value(property_ids["spatial"], village_name)],
        "dcterms:identifier": [literal_value(property_ids["identifier"], item["village_key"])],
        "dcterms:subject": [literal_value(property_ids["subject"], item["subject"])],
        "dcterms:type": [literal_value(property_ids["type"], item["record_type"])],
        "dcterms:rights": [literal_value(property_ids["rights"], item["rights"])],
        "dcterms:date": [literal_value(property_ids["date"], item["date"])],
    }
    creator = item.get("creator", "")
    if creator:
        payload["dcterms:creator"] = [literal_value(property_ids["creator"], creator)]
    contributor = item.get("contributor", "")
    if contributor:
        payload["dcterms:contributor"] = [literal_value(property_ids["contributor"], contributor)]
    return payload


def seed(base_url: str, fixture_path: Path, auth: dict[str, str]) -> None:
    fixture = json.loads(fixture_path.read_text())
    property_ids = {
        "title": lookup_term(base_url, "properties", "dcterms:title", auth)["o:id"],
        "description": lookup_term(base_url, "properties", "dcterms:description", auth)["o:id"],
        "spatial": lookup_term(base_url, "properties", "dcterms:spatial", auth)["o:id"],
        "identifier": lookup_term(base_url, "properties", "dcterms:identifier", auth)["o:id"],
        "type": lookup_term(base_url, "properties", "dcterms:type", auth)["o:id"],
        "date": lookup_term(base_url, "properties", "dcterms:date", auth)["o:id"],
        "rights": lookup_term(base_url, "properties", "dcterms:rights", auth)["o:id"],
        "subject": lookup_term(base_url, "properties", "dcterms:subject", auth)["o:id"],
        "creator": lookup_term(base_url, "properties", "dcterms:creator", auth)["o:id"],
        "contributor": lookup_term(base_url, "properties", "dcterms:contributor", auth)["o:id"],
    }

    for village in fixture["villages"]:
        item_set_payload = build_item_set_payload(village, property_ids)
        item_set = api_request(base_url, "item_sets", params=auth, method="POST", payload=item_set_payload)
        item_set_id = item_set["o:id"]
        print(f"Created item set {item_set_id}: {item_set['o:title']}")

        for item in village["items"]:
            item = {**item, "village_key": village["village_key"]}
            payload = build_item_payload(item, village["name"], item_set_id, property_ids)
            created = api_request(base_url, "items", params=auth, method="POST", payload=payload)
            print(f"  Created item {created['o:id']}: {created['o:title']}")


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(description="Seed Omeka S with Ravenkey demo village data.")
    parser.add_argument("--base-url", required=True, help="Omeka S base URL, for example http://104.155.130.7")
    parser.add_argument("--key-identity", required=True, help="Omeka API key identity")
    parser.add_argument("--key-credential", required=True, help="Omeka API key credential")
    parser.add_argument(
        "--fixture",
        default="docs/alaska-demo-data.json",
        help="Path to the fixture JSON file",
    )
    return parser.parse_args()


def main() -> int:
    args = parse_args()
    auth = {
        "key_identity": args.key_identity,
        "key_credential": args.key_credential,
    }
    fixture_path = Path(args.fixture)
    seed(args.base_url, fixture_path, auth)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
