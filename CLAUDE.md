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
- **Never write Message content.** Do not author, generate, choose or seed
  paraphrases, doctrinal statements, or questions about the Message. The
  Message shelf is filled by the family's steward through the product. Sermon
  text appears only as exact quotation from the approved sermon library (see
  the plan), always with its reference; you build the tools that quote it, you
  do not select or edit it. Bible starter content is limited to plain factual
  questions answered directly by the cited KJV verse.
- **Nothing leaves the install.** No third-party scripts, fonts, analytics or
  requests to other hosts on any page.
- **Never weaken a test to pass.** Earlier milestones' tests must stay green
  unmodified unless the plan changed the behaviour.
- If a milestone cannot be done as written, stop and report. Do not substitute
  a different design or make a product decision the plan leaves to the owner;
  use the stated default and say so.

The existing games are self-contained static pages (no build step, no
packages). Keep them that way.
