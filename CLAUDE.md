# Family Fun: notes for coding agents

Family Fun is becoming a self-hostable platform for one Christian family per
install to play and learn together across time zones.

- **The plan is `docs/BUILD-PLAN.md`.** When asked to "Complete Milestone N",
  read that file in full, then do exactly that milestone: its Build list, its
  Acceptance list, and every rule in "Rules for every milestone". Finish by
  updating the status table in the plan.
- **The design is the prototype**: `index.html` and `platform.html` (from
  Milestone 1 onward, `docs/prototype/`). Open it in a browser before building
  a screen. Match it.
- **Message content is yours to write, and it must be grounded.** You choose
  quotes, write Message questions and build games that draw on the Message.
  Every item quotes the sermon word for word from the approved library with
  its code, title and paragraph number, is answerable from the quoted words
  alone, and adds no interpretation or doctrinal statement of your own. If you
  cannot ground an item that way, leave it out. `scripts/verify-quotes` must
  pass. Bible starter content is limited to plain factual questions answered
  directly by the cited KJV verse.
- **Review never blocks a launch.** Content ships live and "not yet reviewed";
  stewards review and flag afterwards. Do not wait for review to finish a
  milestone, and do list what you wrote in `docs/CONTENT-REVIEW.md`.
- **Nothing leaves the install.** No third-party scripts, fonts, analytics or
  requests to other hosts on any page.
- **Never weaken a test to pass.** Earlier milestones' tests must stay green
  unmodified unless the plan changed the behaviour.
- If a milestone cannot be done as written, stop and report. Do not substitute
  a different design or make a product decision the plan leaves to the owner;
  use the stated default and say so.

The existing games are self-contained static pages (no build step, no
packages). Keep them that way.
