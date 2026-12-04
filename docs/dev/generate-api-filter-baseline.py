#!/usr/bin/env python3
"""Capture the baseline source declarations and production OpenAPI query metadata."""

import json
import re
import subprocess
import sys
from collections import Counter
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
OUTPUT = ROOT / "docs/dev/api-filter-migration-inventory.json"
ATTRIBUTE = re.compile(
    r"#\[(?:ApiFilter|Api(?:Analysis|MediaObject|StratigraphicUnit)SubresourceFilters)\b"
    r"|\bnew\s+QueryParameter\s*\("
)


def php_code_mask(text):
    result = list(text)
    i = 0
    while i < len(text):
        start = i
        if text[i] in ("'", '"'):
            quote = text[i]
            i += 1
            while i < len(text):
                if text[i] == "\\":
                    i += 2
                elif text[i] == quote:
                    i += 1
                    break
                else:
                    i += 1
        elif text.startswith("//", i) or (text[i] == "#" and not text.startswith("#[", i)):
            end = text.find("\n", i)
            i = len(text) if end < 0 else end
        elif text.startswith("/*", i):
            end = text.find("*/", i + 2)
            if end < 0:
                raise ValueError(f"Unterminated comment at character {i}")
            i = end + 2
        else:
            i += 1
            continue
        for j in range(start, min(i, len(text))):
            if text[j] != "\n":
                result[j] = " "
    return "".join(result)


def declaration(text, start, opening, closing):
    pos = text.index(opening, start)
    depth = 0
    quote = None
    escaped = False
    for i in range(pos, len(text)):
        char = text[i]
        if quote:
            if escaped:
                escaped = False
            elif char == "\\":
                escaped = True
            elif char == quote:
                quote = None
        elif char in ("'", '"'):
            quote = char
        elif char == opening:
            depth += 1
        elif char == closing:
            depth -= 1
            if depth == 0:
                return text[start : i + 1]
    raise ValueError(f"Unterminated declaration at character {start}")


def main():
    export = subprocess.run(
        ["docker", "compose", "exec", "-T", "php", "bin/console", "api:openapi:export", "-e", "prod"],
        cwd=ROOT, check=True, stdout=subprocess.PIPE, text=True,
    )
    openapi = json.loads(export.stdout)
    routes = json.loads(subprocess.check_output(
        ["docker", "compose", "exec", "-T", "php", "bin/console", "debug:router", "--format=json", "-e", "prod"],
        cwd=ROOT, text=True,
    ))
    route_classes = {}
    for route in routes.values():
        defaults = route.get("defaults") or {}
        resource_class = defaults.get("_api_resource_class") if isinstance(defaults, dict) else None
        if resource_class:
            for method in route["method"].split("|"):
                path = route["path"].replace(".{_format}", "")
                route_classes.setdefault((path, method), set()).add(resource_class)
    operations = []
    definitions = []
    definition_ids = {}
    for path, path_item in sorted(openapi["paths"].items()):
        for method, operation in sorted(path_item.items()):
            if method not in {"get", "post", "put", "patch", "delete", "head", "options", "trace"}:
                continue
            parameters = [p for p in path_item.get("parameters", []) + operation.get("parameters", []) if p.get("in") == "query"]
            refs = []
            for parameter in parameters:
                key = json.dumps(parameter, sort_keys=True, ensure_ascii=False)
                if key not in definition_ids:
                    definition_ids[key] = len(definitions)
                    definitions.append(parameter)
                refs.append(definition_ids[key])
            operations.append({
                "path": path,
                "method": method.upper(),
                "operationId": operation.get("operationId"),
                "tags": operation.get("tags", []),
                "resourceClasses": sorted(route_classes.get((path, method.upper()), set())),
                "queryParameterRefs": refs,
            })

    sources = []
    for base in (ROOT / "api/src/Entity", ROOT / "api/src/Metadata"):
        for file in sorted(base.rglob("*.php")):
            text = file.read_text()
            matches = list(ATTRIBUTE.finditer(php_code_mask(text)))
            if not matches:
                continue
            entries = []
            for match in matches:
                bracketed = match.group().startswith("#[")
                entries.append({
                    "line": text.count("\n", 0, match.start()) + 1,
                    "declaration": declaration(text, match.start(), "[" if bracketed else "(", "]" if bracketed else ")"),
                })
            sources.append({
                "path": file.relative_to(ROOT).as_posix(),
                "filterImports": [line for line in text.splitlines() if line.startswith("use ") and ("Filter" in line or "QueryParameter" in line)],
                "declarations": entries,
            })

    result = {
        "sourceCommit": subprocess.check_output(["git", "rev-parse", "HEAD"], cwd=ROOT, text=True).strip(),
        "openapiVersion": openapi["openapi"],
        "parameterDefinitions": definitions,
        "operations": operations,
        "sourceDeclarations": sources,
    }
    if sys.argv[1:] == ["--check"]:
        baseline = json.loads(OUTPUT.read_text())
        old_operations = {(o["path"], o["method"]): o for o in baseline["operations"]}
        new_operations = {(o["path"], o["method"]): o for o in operations}
        missing_operations = sorted(old_operations.keys() - new_operations.keys())
        added_operations = sorted(new_operations.keys() - old_operations.keys())
        name_differences = []
        schema_differences = []
        description_differences = []
        other_differences = Counter()
        other_values = Counter()
        explode_by_key = Counter()
        other_examples = {}
        for key in sorted(old_operations.keys() | new_operations.keys()):
            old = old_operations.get(key, {})
            new = new_operations.get(key, {})
            old_parameters = {baseline["parameterDefinitions"][i]["name"]: baseline["parameterDefinitions"][i] for i in old.get("queryParameterRefs", [])}
            new_parameters = {definitions[i]["name"]: definitions[i] for i in new.get("queryParameterRefs", [])}
            if old_parameters.keys() != new_parameters.keys():
                name_differences.append((key, sorted(old_parameters.keys() - new_parameters.keys()), sorted(new_parameters.keys() - old_parameters.keys())))
            for name in old_parameters.keys() & new_parameters.keys():
                if old_parameters[name].get("schema") != new_parameters[name].get("schema"):
                    schema_differences.append((key, name, old_parameters[name].get("schema"), new_parameters[name].get("schema")))
                if old_parameters[name].get("description") != new_parameters[name].get("description"):
                    description_differences.append((key, name, old_parameters[name].get("description"), new_parameters[name].get("description")))
                for field in (old_parameters[name].keys() | new_parameters[name].keys()) - {"name", "schema", "description"}:
                    if old_parameters[name].get(field) != new_parameters[name].get(field):
                        other_differences[field] += 1
                        other_values[(field, repr(old_parameters[name].get(field)), repr(new_parameters[name].get(field)))] += 1
                        if field == "explode":
                            explode_by_key[("array" if name.endswith("[]") else "scalar", repr(old_parameters[name].get(field)), repr(new_parameters[name].get(field)))] += 1
                        other_examples.setdefault(field, (key, name, old_parameters[name].get(field), new_parameters[name].get(field)))
        print(f"Compared {len(old_operations)} baseline and {len(new_operations)} current operations")
        print(f"Missing operations: {len(missing_operations)}; added operations: {len(added_operations)}")
        print(f"Name differences: {len(name_differences)} operations; schema differences: {len(schema_differences)} parameters")
        print(f"Description differences: {len(description_differences)} parameters")
        print(f"Other parameter field differences: {dict(other_differences)}")
        for field, example in other_examples.items():
            print(f"{field}: {example}")
        for (field, old, new), count in other_values.most_common():
            print(f"{count} {field}: {old} -> {new}")
        print(f"Explode differences by key: {dict(explode_by_key)}")
        description_summary = Counter((old, new is None or new == "") for _, _, old, new in description_differences)
        for (old, _), count in description_summary.most_common(10):
            print(f"{count} previous descriptions: {old!r}")
        summary = Counter((json.dumps(old, sort_keys=True), json.dumps(new, sort_keys=True)) for _, _, old, new in schema_differences)
        for (old, new), count in summary.most_common():
            example = next((key, name) for key, name, before, after in schema_differences if json.dumps(before, sort_keys=True) == old and json.dumps(after, sort_keys=True) == new)
            print(f"{count} schema differences: {old} -> {new}; example: {example}")
        for key, missing, added in name_differences:
            print(f"{key}: missing={missing}, added={added}")
        for entry in schema_differences[:20]:
            print(entry)
        for entry in description_differences[:5]:
            print(entry)
        if missing_operations or added_operations or name_differences or schema_differences or other_differences:
            sys.exit(1)
        return
    if sys.argv[1:]:
        raise SystemExit("Usage: python3 docs/dev/generate-api-filter-baseline.py [--check]")
    OUTPUT.write_text(json.dumps(result, ensure_ascii=False, indent=2) + "\n")
    print(f"Wrote {len(operations)} operations and {sum(len(s['declarations']) for s in sources)} declarations to {OUTPUT.relative_to(ROOT)}")


if __name__ == "__main__":
    main()