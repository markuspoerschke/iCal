# AGENTS.md

## Changelog

In `CHANGELOG.md`, link only to the pull request that was merged for the change.
Until it is merged, leave the entry without a reference. Omit issue links and superseded pull requests.

## Commit messages

- Write in English. Separate subject, body and footer with blank lines.
- Start the subject with a capitalized imperative verb. Use at most 72 characters and no final period.
- Explain what changed and why. Skip implementation details. Wrap at 72 characters.
- Put references only in the footer, one per line. Use `Closes` for issues and `Supersedes` for replaced PRs.

## Pull requests

Write the PR as the squash commit that will land on the target branch.
Follow the commit message rules above. Use the subject as the PR title
and the body and footer as the PR description.

Explain what the whole PR changes and why. For a multi-commit PR, bring
the changes together in one message. Include more context than any
individual commit when useful. Omit headings and template text.
