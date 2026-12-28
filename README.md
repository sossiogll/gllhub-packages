# gllHub packages

Everything [gllHub](https://github.com/sossiogll/gll-hub/tree/dev) talks to, and every kind of content it
holds, comes from a package. The core knows none of them by name; each package depends only on
`gllhub/contracts`, which lives with the core.

| Package | What it adds |
| --- | --- |
| [`portfolio`](portfolio) | Content types for a personal site: project, idea, article, page, resume |
| [`medium`](medium) | Source: a Medium author's latest articles, from their RSS feed |
| [`github`](github) | Source and webhook: an account's showcase repositories, as projects |
| [`json-resume`](json-resume) | Source: a CV from a JSON Resume file |

Writing a package: read [`CLAUDE.md`](CLAUDE.md).

## Releasing

Work goes to `dev`, and **a merge of `dev` into `main` is a release**, as for gllHub. Every pull request into `dev` carries one
label, and together they give the version: `breaking` a major, `feature` a minor, `fix` a patch, `chore` alone no release. An
"Upgrade notes" section in a pull request ends up in the notes of the release.

- All the packages are released together, at one version. Each goes to a repository of its own, which only the release writes
  and Packagist reads: `gllhub/medium` to `gllhub-medium`, one commit per release, without the history of this one.
- The pull request from `dev` to `main` says the version, and fails if Composer cannot install the packages together on the
  released gllHub. So a package that needs a newer contract waits for gllHub to be released first.
- If a package fails to publish, **Re-run failed jobs**. Those already published stay as they are; a published version never
  changes.
- After a `breaking`, the packages that need another of these have to ask for its new major, or the check refuses.

For a new package, once: an empty repository named as above, with a deploy key that can write there; its private half goes in
the secret `KEY_<FOLDER>` of the environment `release`, which only runs from `main` can read; then its address on Packagist.
