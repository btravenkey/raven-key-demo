#!/usr/bin/env python3
# Copyright (c) 2026 RavenKey LLC. All rights reserved.
# Use of this source code is governed by the Business Source License 1.1
# included in the LICENSE file at the root of this repository.
# Author: RavenKey LLC
"""Discover Nulato archive candidates and optionally import approved records.

The harvester is intentionally review-first. It queries public institutional
APIs, normalizes records to the RavenKey/Omeka metadata model, and writes a
manifest that an editor can approve before anything is published.
"""

from __future__ import annotations

import argparse
import hashlib
import json
import mimetypes
import os
import re
import sys
import time
from dataclasses import dataclass
from datetime import datetime, timezone
from pathlib import Path
from typing import Any
from urllib.error import HTTPError, URLError
from urllib.parse import quote, urlencode
from urllib.request import Request, urlopen


ROOT = Path(__file__).resolve().parents[1]
DEFAULT_OUT = ROOT / "ravenkey-autonomous" / "05-status" / "nulato-harvest-manifest.json"
DEFAULT_DOWNLOAD_DIR = ROOT / "ravenkey-autonomous" / "05-status" / "nulato-harvest-media"

USER_AGENT = "RavenKey-Nulato-Harvester/0.1 (+https://ravenkey.org)"
VILLAGE = {
    "name": "Nulato",
    "village_key": "nulato",
    "region": "Yukon-Koyukuk / Koyukuk River",
    "description": (
        "Review collection for externally discovered Nulato records from "
        "verifiable public institutions."
    ),
}
QUERY_TERMS = [
    '"Nulato"',
    '"Nulato Alaska"',
    '"Nulato River"',
    '"Nulato Hills"',
]
MEDIA_EXTENSIONS = {
    ".aac",
    ".aif",
    ".aiff",
    ".flac",
    ".gif",
    ".jpeg",
    ".jpg",
    ".m4a",
    ".mov",
    ".mp3",
    ".mp4",
    ".oga",
    ".ogg",
    ".pdf",
    ".png",
    ".tif",
    ".tiff",
    ".wav",
    ".webm",
}


@dataclass
class Candidate:
    provider: str
    source_id: str
    source_url: str
    title: str
    description: str
    record_type: str = "Document"
    date: str = ""
    creator: str = ""
    contributor: str = ""
    subject: str = "Nulato"
    rights: str = "Rights require editorial review before reuse."
    license_url: str = ""
    media: list[dict[str, Any]] | None = None
    confidence: float = 0.5
    notes: list[str] | None = None

    def to_manifest_record(self) -> dict[str, Any]:
        stable = f"{self.provider}:{self.source_id or self.source_url}"
        return {
            "candidate_id": hashlib.sha256(stable.encode("utf-8")).hexdigest()[:16],
            "review_status": "needs_review",
            "village_key": VILLAGE["village_key"],
            "village_name": VILLAGE["name"],
            "provider": self.provider,
            "source_id": self.source_id,
            "source_url": self.source_url,
            "title": clean_text(self.title) or "Untitled Nulato record",
            "description": clean_text(self.description),
            "record_type": self.record_type,
            "date": clean_text(self.date),
            "creator": clean_text(self.creator),
            "contributor": clean_text(self.contributor),
            "subject": clean_text(self.subject) or "Nulato",
            "rights": clean_text(self.rights),
            "license_url": self.license_url,
            "reuse_recommendation": reuse_recommendation(self.rights, self.license_url),
            "confidence": round(self.confidence, 2),
            "media": self.media or [],
            "notes": self.notes or [],
        }


def now_utc() -> str:
    return datetime.now(timezone.utc).isoformat(timespec="seconds")


def clean_text(value: Any) -> str:
    if isinstance(value, list):
        value = "; ".join(clean_text(item) for item in value if item)
    if value is None:
        return ""
    return re.sub(r"\s+", " ", str(value)).strip()


def first_text(*values: Any) -> str:
    for value in values:
        text = clean_text(value)
        if text:
            return text
    return ""


def request_json(url: str, *, headers: dict[str, str] | None = None, timeout: int = 30) -> Any:
    merged_headers = {"Accept": "application/json", "User-Agent": USER_AGENT}
    if headers:
        merged_headers.update(headers)
    request = Request(url, headers=merged_headers)
    with urlopen(request, timeout=timeout) as response:
        return json.loads(response.read().decode("utf-8"))


def request_bytes(url: str, *, timeout: int = 60) -> tuple[bytes, str]:
    request = Request(url, headers={"User-Agent": USER_AGENT})
    with urlopen(request, timeout=timeout) as response:
        return response.read(), response.headers.get("Content-Type", "")


def reuse_recommendation(rights: str, license_url: str = "") -> str:
    value = f"{rights} {license_url}".lower()
    if "public domain" in value or "no known restrictions" in value or "creativecommons.org/publicdomain" in value:
        return "metadata_and_media_ok_after_review"
    if "creativecommons.org/licenses/by" in value or "cc by" in value:
        return "metadata_and_media_ok_with_attribution_after_review"
    if "open access" in value and "smithsonian" in value:
        return "metadata_and_media_ok_after_review"
    return "metadata_only_until_rights_cleared"


def infer_type(record: dict[str, Any], media: list[dict[str, Any]] | None = None) -> str:
    haystack = " ".join(
        clean_text(record.get(key))
        for key in ("type", "original_format", "format", "medium", "genre", "description", "title")
    ).lower()
    if any(word in haystack for word in ("sound", "audio", "oral history", "interview")):
        return "Audio"
    if any(word in haystack for word in ("moving image", "video", "film")):
        return "Video"
    if any(word in haystack for word in ("photograph", "photo", "image", "negative", "slide")):
        return "Photograph"
    if media:
        media_types = " ".join(clean_text(item.get("media_type")) for item in media).lower()
        if "audio" in media_types:
            return "Audio"
        if "video" in media_types:
            return "Video"
        if "image" in media_types:
            return "Photograph"
    return "Document"


def confidence_for(text: str, provider: str) -> float:
    value = text.lower()
    score = 0.45
    if "nulato alaska" in value:
        score += 0.25
    if "nulato" in value:
        score += 0.2
    if "nulato river" in value or "nulato hills" in value:
        score += 0.1
    if provider in {"Library of Congress", "National Archives", "Smithsonian", "Internet Archive"}:
        score += 0.05
    return min(score, 0.98)


def media_from_url(url: str, label: str = "") -> dict[str, Any]:
    ext = Path(url.split("?", 1)[0]).suffix.lower()
    guessed = mimetypes.guess_type(url)[0] or ""
    if guessed.startswith("image/"):
        media_type = "image"
    elif guessed.startswith("audio/"):
        media_type = "audio"
    elif guessed.startswith("video/"):
        media_type = "video"
    elif ext == ".pdf":
        media_type = "document"
    else:
        media_type = "unknown"
    return {
        "url": url,
        "label": label,
        "media_type": media_type,
        "mime_type": guessed,
        "download_status": "not_downloaded",
        "local_path": "",
        "sha256": "",
    }


def discover_loc(limit: int) -> list[Candidate]:
    candidates: list[Candidate] = []
    per_term = max(1, limit)
    for term in QUERY_TERMS:
        params = {
            "fo": "json",
            "c": str(per_term),
            "at": "results",
            "query": term,
            "fa": "location:alaska",
        }
        url = f"https://www.loc.gov/search/?{urlencode(params)}"
        data = request_json(url)
        for row in data.get("results", []):
            item_url = first_text(row.get("url"), row.get("id"))
            media = []
            for image_url in row.get("image_url") or []:
                if image_url:
                    media.append(media_from_url(image_url, "Library of Congress image"))
            title = first_text(row.get("title"))
            description = first_text(row.get("description"), row.get("item", {}).get("summary"))
            combined = " ".join([title, description, clean_text(row.get("subject")), clean_text(row.get("location"))])
            if "nulato" not in combined.lower():
                continue
            candidates.append(
                Candidate(
                    provider="Library of Congress",
                    source_id=first_text(row.get("id"), item_url),
                    source_url=item_url,
                    title=title,
                    description=description or f"Library of Congress record discovered by query {term}.",
                    date=first_text(row.get("date")),
                    creator=first_text(row.get("contributor")),
                    subject=first_text(row.get("subject"), "Nulato"),
                    rights=first_text(row.get("rights"), row.get("access_restricted"), "Rights require editorial review before reuse."),
                    media=media,
                    record_type=infer_type(row, media),
                    confidence=confidence_for(combined, "Library of Congress"),
                )
            )
    return candidates


def discover_internet_archive(limit: int) -> list[Candidate]:
    query = '(title:"Nulato" OR description:"Nulato" OR subject:"Nulato" OR text:"Nulato")'
    fields = ["identifier", "title", "description", "creator", "date", "subject", "mediatype", "licenseurl", "rights"]
    params: list[tuple[str, str]] = [
        ("q", query),
        ("rows", str(limit)),
        ("page", "1"),
        ("output", "json"),
    ]
    params.extend(("fl[]", field) for field in fields)
    data = request_json(f"https://archive.org/advancedsearch.php?{urlencode(params)}")
    docs = data.get("response", {}).get("docs", [])
    candidates: list[Candidate] = []
    for row in docs:
        identifier = clean_text(row.get("identifier"))
        if not identifier:
            continue
        media: list[dict[str, Any]] = []
        try:
            metadata = request_json(f"https://archive.org/metadata/{quote(identifier)}")
            for file_info in metadata.get("files", []):
                name = clean_text(file_info.get("name"))
                ext = Path(name).suffix.lower()
                if ext in MEDIA_EXTENSIONS:
                    media.append(
                        media_from_url(
                            f"https://archive.org/download/{quote(identifier)}/{quote(name)}",
                            first_text(file_info.get("title"), name),
                        )
                    )
        except (HTTPError, URLError, TimeoutError, json.JSONDecodeError) as err:
            media.append(
                {
                    "url": f"https://archive.org/details/{identifier}",
                    "label": "Internet Archive item page",
                    "media_type": "unknown",
                    "mime_type": "",
                    "download_status": "metadata_error",
                    "local_path": "",
                    "sha256": "",
                    "error": str(err),
                }
            )
        title = first_text(row.get("title"), identifier)
        description = first_text(row.get("description"), f"Internet Archive record {identifier}.")
        combined = " ".join([title, description, clean_text(row.get("subject"))])
        candidates.append(
            Candidate(
                provider="Internet Archive",
                source_id=identifier,
                source_url=f"https://archive.org/details/{identifier}",
                title=title,
                description=description,
                date=first_text(row.get("date")),
                creator=first_text(row.get("creator")),
                subject=first_text(row.get("subject"), "Nulato"),
                rights=first_text(row.get("rights"), row.get("licenseurl"), "Rights require editorial review before reuse."),
                license_url=first_text(row.get("licenseurl")),
                media=media,
                record_type=infer_type(row, media),
                confidence=confidence_for(combined, "Internet Archive"),
            )
        )
    return candidates


def discover_nara(limit: int) -> list[Candidate]:
    api_key = os.environ.get("NARA_API_KEY", "")
    if not api_key:
        return []
    params = {
        "availableOnline": "true",
        "q": "Nulato OR \"Nulato Alaska\" OR \"Nulato River\" OR \"Nulato Hills\"",
        "rows": str(limit),
    }
    headers = {"x-api-key": api_key, "Content-Type": "application/json"}
    data = request_json(f"https://catalog.archives.gov/api/v2/records/search?{urlencode(params)}", headers=headers)
    rows = data.get("body", {}).get("hits", {}).get("hits", []) or data.get("records", [])
    candidates: list[Candidate] = []
    for row in rows:
        source = row.get("_source", row)
        record = source.get("record", source)
        description = record.get("description", record)
        naid = first_text(description.get("naId"), description.get("naid"), row.get("_id"))
        title = first_text(description.get("title"), record.get("title"))
        scope = first_text(description.get("scopeAndContentNote"), description.get("scopeContent"), description.get("description"))
        object_url = f"https://catalog.archives.gov/id/{naid}" if naid else "https://catalog.archives.gov/"
        media = []
        for obj in record.get("objects", []) or description.get("objects", []):
            url = first_text(obj.get("url"), obj.get("objectUrl"), obj.get("fileUrl"))
            if url:
                media.append(media_from_url(url, first_text(obj.get("title"), "National Archives digital object")))
        combined = " ".join([title, scope])
        if "nulato" not in combined.lower():
            continue
        candidates.append(
            Candidate(
                provider="National Archives",
                source_id=naid,
                source_url=object_url,
                title=title,
                description=scope or "National Archives Catalog record discovered by Nulato search.",
                date=first_text(description.get("inclusiveStartDate"), description.get("productionDateArray")),
                creator=first_text(description.get("creators")),
                subject=first_text(description.get("subjects"), "Nulato"),
                rights="National Archives record. Reuse rights require editorial review.",
                media=media,
                record_type=infer_type(description, media),
                confidence=confidence_for(combined, "National Archives"),
            )
        )
    return candidates


def discover_smithsonian(limit: int) -> list[Candidate]:
    api_key = os.environ.get("SMITHSONIAN_API_KEY", "")
    if not api_key:
        return []
    params = {"api_key": api_key, "q": "Nulato", "rows": str(limit), "start": "0"}
    data = request_json(f"https://api.si.edu/openaccess/api/v1.0/search?{urlencode(params)}")
    rows = data.get("response", {}).get("rows", [])
    candidates: list[Candidate] = []
    for row in rows:
        content = row.get("content", {})
        descriptive = content.get("descriptiveNonRepeating", {})
        indexed = content.get("indexedStructured", {})
        freetext = content.get("freetext", {})
        title = first_text(descriptive.get("title"), row.get("title"))
        source_id = first_text(row.get("id"), descriptive.get("record_ID"))
        source_url = first_text(descriptive.get("record_link"), f"https://www.si.edu/object/{source_id}")
        description = first_text(freetext.get("notes"), freetext.get("summary"), descriptive.get("data_source"))
        media = []
        online_media = descriptive.get("online_media", {}).get("media") or []
        for media_row in online_media:
            url = first_text(media_row.get("content"), media_row.get("thumbnail"))
            if url:
                media.append(media_from_url(url, first_text(media_row.get("caption"), "Smithsonian media")))
        rights = first_text(freetext.get("creditLine"), freetext.get("dataSource"), "Smithsonian record. Rights require editorial review.")
        combined = " ".join([title, description, clean_text(indexed)])
        if "nulato" not in combined.lower():
            continue
        candidates.append(
            Candidate(
                provider="Smithsonian",
                source_id=source_id,
                source_url=source_url,
                title=title,
                description=description or "Smithsonian record discovered by Nulato search.",
                date=first_text(freetext.get("date")),
                creator=first_text(freetext.get("name")),
                subject=first_text(indexed.get("topic"), indexed.get("place"), "Nulato"),
                rights=rights,
                media=media,
                record_type=infer_type(row, media),
                confidence=confidence_for(combined, "Smithsonian"),
            )
        )
    return candidates


def dedupe(candidates: list[Candidate]) -> list[dict[str, Any]]:
    records: dict[str, dict[str, Any]] = {}
    for candidate in candidates:
        record = candidate.to_manifest_record()
        key = record["candidate_id"]
        if key not in records or record["confidence"] > records[key]["confidence"]:
            records[key] = record
    return sorted(records.values(), key=lambda item: (-item["confidence"], item["provider"], item["title"]))


def build_manifest(limit: int, providers: set[str]) -> dict[str, Any]:
    candidates: list[Candidate] = []
    errors: list[dict[str, str]] = []
    provider_funcs = {
        "loc": discover_loc,
        "internet_archive": discover_internet_archive,
        "nara": discover_nara,
        "smithsonian": discover_smithsonian,
    }
    for name, func in provider_funcs.items():
        if name not in providers:
            continue
        try:
            candidates.extend(func(limit))
            time.sleep(0.25)
        except (HTTPError, URLError, TimeoutError, json.JSONDecodeError) as err:
            errors.append({"provider": name, "error": str(err)})
    records = dedupe(candidates)
    return {
        "generated_at_utc": now_utc(),
        "mode": "discovery_manifest",
        "village": VILLAGE,
        "queries": QUERY_TERMS,
        "provider_notes": {
            "loc": "Uses the Library of Congress public JSON search endpoint.",
            "internet_archive": "Uses Internet Archive advancedsearch and metadata endpoints.",
            "nara": "Uses the National Archives Catalog API when NARA_API_KEY is set.",
            "smithsonian": "Uses Smithsonian Open Access API when SMITHSONIAN_API_KEY is set.",
        },
        "editorial_policy": {
            "default_review_status": "needs_review",
            "import_rule": "Only records marked review_status=approved are imported unless --allow-unreviewed is supplied.",
            "media_rule": "Download or mirror media only after rights are cleared; otherwise import metadata and source links.",
        },
        "summary": {
            "candidate_count": len(records),
            "providers_attempted": sorted(providers),
            "providers_with_errors": errors,
        },
        "records": records,
    }


def write_json(path: Path, payload: dict[str, Any]) -> None:
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_text(f"{json.dumps(payload, indent=2, ensure_ascii=False)}\n", encoding="utf-8")


def download_media(manifest_path: Path, out_dir: Path, *, approved_only: bool) -> None:
    manifest = json.loads(manifest_path.read_text(encoding="utf-8"))
    out_dir.mkdir(parents=True, exist_ok=True)
    changed = False
    for record in manifest.get("records", []):
        if approved_only and record.get("review_status") != "approved":
            continue
        candidate_dir = out_dir / record["candidate_id"]
        candidate_dir.mkdir(parents=True, exist_ok=True)
        for media in record.get("media", []):
            if media.get("download_status") == "downloaded" and media.get("sha256"):
                continue
            url = media.get("url", "")
            if not url or media.get("media_type") == "unknown":
                continue
            try:
                body, content_type = request_bytes(url)
                suffix = Path(url.split("?", 1)[0]).suffix.lower() or mimetypes.guess_extension(content_type) or ".bin"
                target = candidate_dir / f"{hashlib.sha256(url.encode('utf-8')).hexdigest()[:12]}{suffix}"
                target.write_bytes(body)
                media["download_status"] = "downloaded"
                media["local_path"] = str(target.relative_to(ROOT))
                media["sha256"] = hashlib.sha256(body).hexdigest()
                if content_type:
                    media["mime_type"] = content_type
                changed = True
            except (HTTPError, URLError, TimeoutError) as err:
                media["download_status"] = "download_error"
                media["error"] = str(err)
                changed = True
    if changed:
        write_json(manifest_path, manifest)
    print(f"NULATO_MEDIA_DOWNLOAD_COMPLETE {manifest_path}")


def omeka_request(base_url: str, path: str, auth: dict[str, str], *, method: str = "GET", payload: dict[str, Any] | None = None) -> Any:
    params = urlencode(auth)
    url = f"{base_url.rstrip('/')}/api/{path.lstrip('/')}"
    url = f"{url}?{params}" if params else url
    headers = {"Accept": "application/json", "User-Agent": USER_AGENT}
    data = None
    if payload is not None:
        headers["Content-Type"] = "application/json"
        data = json.dumps(payload).encode("utf-8")
    request = Request(url, data=data, headers=headers, method=method)
    with urlopen(request) as response:
        return json.loads(response.read().decode("utf-8"))


def lookup_property_ids(base_url: str, auth: dict[str, str]) -> dict[str, int]:
    terms = [
        "dcterms:title",
        "dcterms:description",
        "dcterms:spatial",
        "dcterms:identifier",
        "dcterms:type",
        "dcterms:date",
        "dcterms:rights",
        "dcterms:creator",
        "dcterms:contributor",
        "dcterms:subject",
        "dcterms:source",
        "dcterms:license",
    ]
    ids: dict[str, int] = {}
    for term in terms:
        result = omeka_request(base_url, "properties", auth | {"term": term})
        if result:
            ids[term] = int(result[0]["o:id"])
    return ids


def literal(property_id: int, text: str) -> dict[str, Any]:
    return {"type": "literal", "property_id": property_id, "@value": text}


def add_value(payload: dict[str, Any], property_ids: dict[str, int], term: str, text: str) -> None:
    if not text or term not in property_ids:
        return
    payload.setdefault(term, []).append(literal(property_ids[term], text))


def find_or_create_item_set(base_url: str, auth: dict[str, str], property_ids: dict[str, int]) -> int:
    result = omeka_request(base_url, "item_sets", auth | {"property[0][property]": str(property_ids["dcterms:identifier"]), "property[0][text]": VILLAGE["village_key"]})
    if result:
        return int(result[0]["o:id"])
    payload: dict[str, Any] = {"o:is_public": False}
    add_value(payload, property_ids, "dcterms:title", "Nulato External Discovery Review")
    add_value(payload, property_ids, "dcterms:description", VILLAGE["description"])
    add_value(payload, property_ids, "dcterms:spatial", VILLAGE["name"])
    add_value(payload, property_ids, "dcterms:identifier", VILLAGE["village_key"])
    add_value(payload, property_ids, "dcterms:subject", VILLAGE["region"])
    created = omeka_request(base_url, "item_sets", auth, method="POST", payload=payload)
    return int(created["o:id"])


def import_omeka(args: argparse.Namespace) -> None:
    manifest = json.loads(Path(args.manifest).read_text(encoding="utf-8"))
    auth = {"key_identity": args.key_identity, "key_credential": args.key_credential}
    property_ids = lookup_property_ids(args.base_url, auth)
    required = {"dcterms:title", "dcterms:description", "dcterms:spatial", "dcterms:identifier", "dcterms:type", "dcterms:rights", "dcterms:source"}
    missing = sorted(required - set(property_ids))
    if missing:
        raise RuntimeError(f"Missing Omeka properties: {', '.join(missing)}")
    item_set_id = find_or_create_item_set(args.base_url, auth, property_ids)
    imported = 0
    skipped = 0
    for record in manifest.get("records", []):
        if record.get("review_status") != "approved" and not args.allow_unreviewed:
            skipped += 1
            continue
        payload: dict[str, Any] = {
            "o:is_public": bool(args.public),
            "o:item_set": [{"o:id": item_set_id}],
        }
        add_value(payload, property_ids, "dcterms:title", record["title"])
        add_value(payload, property_ids, "dcterms:description", record["description"])
        add_value(payload, property_ids, "dcterms:spatial", record["village_name"])
        add_value(payload, property_ids, "dcterms:identifier", record["village_key"])
        add_value(payload, property_ids, "dcterms:type", record["record_type"])
        add_value(payload, property_ids, "dcterms:date", record.get("date", ""))
        add_value(payload, property_ids, "dcterms:rights", record.get("rights", ""))
        add_value(payload, property_ids, "dcterms:creator", record.get("creator", ""))
        add_value(payload, property_ids, "dcterms:contributor", record.get("contributor", ""))
        add_value(payload, property_ids, "dcterms:subject", record.get("subject", "Nulato"))
        add_value(payload, property_ids, "dcterms:source", record.get("source_url", ""))
        add_value(payload, property_ids, "dcterms:license", record.get("license_url", ""))
        if args.dry_run:
            imported += 1
            continue
        created = omeka_request(args.base_url, "items", auth, method="POST", payload=payload)
        imported += 1
        if args.attach_remote_media:
            for media in record.get("media", []):
                if record.get("reuse_recommendation", "").startswith("metadata_only"):
                    continue
                url = media.get("url")
                if not url:
                    continue
                media_payload = {
                    "o:item": {"o:id": created["o:id"]},
                    "o:ingester": "url",
                    "ingest_url": url,
                    "dcterms:title": [literal(property_ids["dcterms:title"], media.get("label") or record["title"])],
                }
                omeka_request(args.base_url, "media", auth, method="POST", payload=media_payload)
    print(f"NULATO_OMEKA_IMPORT_COMPLETE imported={imported} skipped={skipped} dry_run={args.dry_run}")


def parse_args(argv: list[str]) -> argparse.Namespace:
    parser = argparse.ArgumentParser(description="Discover and import Nulato archive candidates.")
    sub = parser.add_subparsers(dest="command", required=True)

    discover = sub.add_parser("discover", help="Query trusted sources and write a review manifest.")
    discover.add_argument("--out", default=str(DEFAULT_OUT), help="Manifest output path.")
    discover.add_argument("--limit", type=int, default=25, help="Maximum records to ask each provider for.")
    discover.add_argument(
        "--providers",
        default="loc,internet_archive,nara,smithsonian",
        help="Comma-separated providers: loc,internet_archive,nara,smithsonian.",
    )

    download = sub.add_parser("download-media", help="Download media referenced by a manifest.")
    download.add_argument("--manifest", default=str(DEFAULT_OUT), help="Manifest path.")
    download.add_argument("--out-dir", default=str(DEFAULT_DOWNLOAD_DIR), help="Directory for downloaded files.")
    download.add_argument("--include-unreviewed", action="store_true", help="Download media for unapproved records too.")

    import_cmd = sub.add_parser("import-omeka", help="Import approved manifest records into Omeka.")
    import_cmd.add_argument("--manifest", default=str(DEFAULT_OUT), help="Manifest path.")
    import_cmd.add_argument("--base-url", required=True, help="Omeka base URL.")
    import_cmd.add_argument("--key-identity", required=True, help="Omeka API key identity.")
    import_cmd.add_argument("--key-credential", required=True, help="Omeka API key credential.")
    import_cmd.add_argument("--allow-unreviewed", action="store_true", help="Import records that are not marked approved.")
    import_cmd.add_argument("--public", action="store_true", help="Create public Omeka items.")
    import_cmd.add_argument("--attach-remote-media", action="store_true", help="Ask Omeka to ingest cleared remote media URLs.")
    import_cmd.add_argument("--dry-run", action="store_true", help="Validate and count records without writing.")

    return parser.parse_args(argv)


def main(argv: list[str]) -> int:
    args = parse_args(argv)
    if args.command == "discover":
        providers = {item.strip() for item in args.providers.split(",") if item.strip()}
        manifest = build_manifest(args.limit, providers)
        write_json(Path(args.out), manifest)
        print(f"NULATO_HARVEST_MANIFEST_WRITTEN {args.out} candidates={manifest['summary']['candidate_count']}")
        return 0
    if args.command == "download-media":
        download_media(Path(args.manifest), Path(args.out_dir), approved_only=not args.include_unreviewed)
        return 0
    if args.command == "import-omeka":
        import_omeka(args)
        return 0
    raise RuntimeError(f"Unhandled command {args.command}")


if __name__ == "__main__":
    raise SystemExit(main(sys.argv[1:]))
