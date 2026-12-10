# Documentation Directory Contract

## Purpose

`docs/` contains navigable technical references for the ThunderfamEats backend. It describes
the supported source-code contracts and keeps hand-off material, including generated PDFs,
alongside the Markdown source that is authoritative.

## Ownership

- `README.md` is the section index and architecture entry point.
- `<source filename>.md` files document important repository files.
- Topic guides such as `external-api.md` document workflows across multiple source files.
- Generated hand-off artifacts such as `ThunderfamEats-External-API.pdf` must be regenerated
  from their Markdown source whenever that source changes.
- PHP source remains authoritative when documentation and implementation disagree. Record
  discrepancies and update the guide; do not silently infer undocumented behavior.

## Local Contracts

- Link every new reference from `README.md` and link its implementation sources and owning
  `AGENTS.md` files from the document itself.
- Preserve exact public action names, request keys, auth requirements, response behavior, and
  known limitations. Distinguish verified behavior from examples and recommendations.
- Do not include real API keys, tokens, credentials, personal data, production URLs containing
  secrets, or database exports in documentation or generated artifacts.
- Do not edit application behavior from a documentation task unless the user requests the code
  change; report implementation defects with source references.

## Work Guidance

- Before documenting an API, inspect the controller action, its access rules, input parsing,
  and any related identity/component behavior.
- Label request transport per action: decoded JSON (`$this->data`), PHP form fields
  (`input->post()` / `request->getPost()`), query string, or no body.
- Keep sample values synthetic and clearly replaceable. State which fields are required,
  optional, conditional, or only accepted by legacy behavior.
- For PDFs, generate from the checked-in Markdown file, keep the PDF beside its source, and
  verify extracted text/page count before delivery.
- Update this contract only when documentation ownership or workflow changes. Update the root
  `AGENTS.md` Child DOX Index when this folder contract changes or is introduced.

## Verification

- Check relative Markdown links and confirm each referenced source file exists.
- For generated PDFs, confirm the artifact opens and contains key expected endpoint names and
  request fields.
- No automated documentation test framework is configured yet.

## Child DOX Index

- [`README.md`](README.md) — documentation navigation and architecture index.
- [`external-api.md`](external-api.md) — external customer and merchant API contract.
- [`ThunderfamEats-External-API.pdf`](ThunderfamEats-External-API.pdf) — printable API hand-off.
- [`InterfaceController.php.md`](InterfaceController.php.md) — customer API controller reference.
- [`InterfacemerchantController.php.md`](InterfacemerchantController.php.md) — merchant API controller reference.
- [`tableorder-addon.md`](tableorder-addon.md) — Smart Table Ordering add-on integration and install guide.
- [`../CLAUDE.md`](../CLAUDE.md) — append-only engineering journal.
