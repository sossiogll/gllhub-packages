# gllhub/github

Brings an account's showcase repositories into gllHub as `project` entries (defined by `gllhub/portfolio`).

## Source: `repositories`

| Setting | |
| --- | --- |
| `account` | the GitHub account, written exactly as GitHub writes it |

| Credential | |
| --- | --- |
| `token` | a token with read access to public repositories and to Projects (`read:project`) |

- Lists the account's **public** repositories, forks included, and keeps those with the `showcase` topic. The listing
  is complete, so a repository that loses the topic or goes private leaves the site.
- Reads the version of the **latest release**, or the default branch for a repository without releases. A showcase
  added after the latest release is read from the next one.
- Runs every six hours by default, and at once when the webhook names a repository.

### `.github/showcase/`

```
.github/showcase/
  settings.yml        the language of the original, and what every language shares
  showcase.en.md      what English says
  showcase.it.md      what Italian says
  cover.png
```

`settings.yml`:

```yaml
language: en              # required: the original, which the other languages translate
color: "#D4FF3A"
cover: .github/showcase/cover.png
since: 2022
demo: video               # widget | video | image
demo_media: docs/demo.mp4 # for video and image
# demo_widget: playground # for widget: the name of a widget of the site, which gllHub does not read
milestone: v1.0
related: [Another project]
```

`showcase.<language>.md`:

```markdown
---
title: my-project
claim: One line that says why it exists.
summary: One line that says what it is.
features:
  - title: It does this
    text: In this way.
    icon: shapes
decisions:
  - what: A choice
    why: The reason.
---

The free text: why it was made.
```

- **The languages are the files.** One is enough: the others can be written in gllHub. What a translation leaves out
  comes from the original.
- Each file holds only the keys shown above for it, and any other makes it refused. The curated fields are gllHub's, and
  what comes from GitHub (`stars`, `releases`, `docs`…) is not written by hand.
- `title` and `summary` are optional: without them, the repository's name and description.
- `milestone` must name a milestone of the repository.
- `demo: widget` needs `demo_widget`.
- `related` names projects by title or by slug. A name counts once it is in slug form, so `b5srl.eu` finds a project
  with that title, whose slug is `b5srleu`, and `b5srl-eu` does not.
- The body is kept as it is, HTML comments included: a frontend may give them a meaning.

Not under `docs/`, because every Markdown file there becomes a page of the project's documentation.

**From `.github/showcase.md`.** That file and `.github/showcase.it.md` are no longer read. A repository gets the folder,
and a release if it has releases, before this version of the package is installed: until then it would be read as one
without a showcase.

**A file that cannot be accepted changes nothing.** The source sends that language as refused, with the reason, which
reaches the admin as the source's `last_error` while the old content stays. It also logs the reason as
`Showcase file refused`. Settings, or an original, that cannot be read refuse every language.

### Without the folder

The language is English, which can be corrected in gllHub. The title is the repository's name, the summary and claim its description, the body the README's first paragraph and
the cover the README's first image that is not a badge. Without a description, the claim is that first paragraph. A
repository with neither has no claim: the core refuses it and reports it.

### Images

`cover`, `demo_media` and the README's first image go to the media library. Relative images in the body and in the
README are made absolute in the text and sent as `images`, so the core copies them too; serving those copies in place
of the links in the text is the job of whoever serves the text. Relative paths start at the root of the repository. A
reference-style Markdown image (`![alt][id]`) is left as it is.

## What comes from GitHub

- **Milestones**, each with its issues and pull requests in `items`.
- **Docs**: every Markdown file under `docs/`, at the version it reads, at most 100. The title is the first `#` heading,
  or the file name. Relative images start at the file's folder. Links between pages are left as they are.
- **Discussions**, all of them, each with its comments; replies to a comment are only counted (`reply_count`). They are
  a read-only copy: answering happens on GitHub.
- **Boards**: the public, open GitHub Projects linked to the repository, with what is still open on them (issues, pull
  requests, drafts) and each one's `Status`. An item of a private repository stays out even if the token can read it.

A list that cannot be read to its end fails the run: a shorter list would look like things were removed.

## Webhook: `repository`

Serve it at `POST {publicUrl}/webhooks/gllhub/github/repository`, with content type `application/json`, the `secret`
credential as its secret, and the events `push`, `release`, `milestone`, `discussion`, `discussion_comment`, `issues`
and `pull_request`. GitHub has no webhook for a personal account: it is set on each repository.

Of `issues` and `pull_request`, only a change of milestone counts. A change on a Project sends no repository webhook:
boards refresh with the periodic sync.

The signature in `X-Hub-Signature-256` is checked, and without a configured secret nothing is accepted. A push to a
branch other than the default one is ignored.

An event refreshes the whole source, since only the folder knows which languages a project has now. gllHub joins the
events that arrive while a refresh is waiting.

## Not yet

- Setting the repository's Website field: the contract has no way for a source to write back.
