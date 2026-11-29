# Game audit

Milestone 4 registered the 31 existing games in the game library. This file
lists every one, with its shelf, its minimum age and what it teaches, so the
owner can see at a glance that each game earns its place.

- **Shelves** follow the build plan: `ark`, `charades`, `who-am-i`,
  `scramble`, `bible` and `pilgrim` are on the Bible shelf; every other game
  is on the Learning shelf. No existing game is on the Message shelf.
- **Titles, players and minimum ages** are taken from each game's card: the
  landing page for the Bible games and Connect Four, and the three age pages
  for the learning games. Bible Connect Four, The Pilgrim's Path and Connect
  Four state no age; their minimum age is left empty ("any age") until a
  steward sets one.
- **What it teaches** comes from the game itself: the learning games each
  have a "What it teaches" panel, quoted here; for the Bible games it is
  described from their content, with some of the KJV references the game
  shows.
- **Flagged** marks a game that teaches nothing in particular. A flagged game
  stays published on the Learning shelf until the owner decides (build plan,
  section 7). Stewards can unpublish or move any game at `/steward/games`.

| Slug | Title | Shelf | From age | What it teaches | Flag |
|------|-------|-------|----------|-----------------|------|
| `ark` | Noah’s Ark Animal Match | Bible | 5 | Memory, and the animals that went into the ark (Genesis 7:9); each animal comes with a verse where it appears in Scripture (Genesis 8:11, Daniel 6:22 and others). | |
| `charades` | Bible Story Charades | Bible | 5 | Bible stories, acted out, each card with its reference (Exodus 14:21, 1 Samuel 17:49, Daniel 6:22 and others). | |
| `who-am-i` | Who Am I? Bible Characters | Bible | 5 | Bible characters, from clues that carry their references (1 Samuel 1:20, 16:11, 17:49 and others). | |
| `scramble` | Scripture Scramble Relay | Bible | 5 | Memorising KJV verses word by word (Genesis 1:1, Psalm 23:1, John 3:16 and others). | |
| `bible` | Bible Connect Four | Bible | any | 24 Bible characters: the winner's character's story is told, with a verse (Genesis 9:13, Exodus 3:12, John 11:35 and others). | |
| `pilgrim` | The Pilgrim’s Path | Bible | any | Six scripture scenes in order, from the Garden to Emmaus (Genesis 2:8, 11:4, Exodus 14:21, Daniel 6:22, Luke 24:27), and spatial puzzle-solving. | |
| `scavenger` | Colour & Shape Scavenger Hunt | Learning | 3 | Colours, shapes, comparing words, counting. | |
| `letter-hop` | Letter Hop | Learning | 3 | Phonics, letters, numbers, adding. | |
| `feely-bag` | Mystery Feely Bag | Learning | 3 | Describing words, the senses, using clues. | |
| `sink-float` | Sink or Float? | Learning | 3 | Predicting, watching closely, tally counting. | |
| `pattern-train` | Pattern Train | Learning | 3 | Patterns, early maths, paying attention. | |
| `story-chain` | Picture Story Chain | Learning | 3 | Sequencing, vocabulary, listening, imagination. | |
| `simon-says` | Simon Says: Positions & Opposites | Learning | 3 | Position words, opposites, listening. | |
| `count-toss` | Count-and-Toss | Learning | 3 | Counting, adding, number sentences. | |
| `paper-bridge` | Paper Bridge Challenge | Learning | 8 | Engineering, teamwork, testing and improving a design. | |
| `multiplication-war` | Multiplication War | Learning | 8 | Times tables, adding, fractions, quick thinking. | |
| `secret-code` | Secret Code Treasure Hunt | Learning | 8 | Logic, patterns, spelling, teamwork. | |
| `quiz-bowl` | Family Quiz Bowl | Learning | 8 | General knowledge, Canada and the world, the Bible, family heritage. | |
| `continent-corners` | Continent Corners | Learning | 8 | Geography, the continents, world facts. | |
| `science-lab` | Kitchen Science Lab | Learning | 8 | The scientific method: predicting, observing, explaining. | |
| `reporter` | Reporter for a Day | Learning | 8 | Listening, note-taking, writing, family history. | |
| `cookie-mystery` | Who Ate the Cookie? | Learning | 8 | Deduction, logic grids, careful reading, teamwork. | |
| `escape-box` | Escape Box | Learning | 12 | Problem-solving, teamwork, logic, Bible look-up skills. | |
| `dictionary` | The Dictionary Game | Learning | 12 | Vocabulary, persuasive writing, word roots. | |
| `debate` | Switch-Sides Debate | Learning | 12 | Reasoning, listening, seeing the other view, speaking up. | |
| `budget` | Budget Challenge | Learning | 12 | Budgeting, needs and wants, saving, giving. | |
| `family-history` | Family History Timeline | Learning | 12 | History, geography, interviewing, family stories. | |
| `fermi` | Fermi Estimation Olympics | Learning | 12 | Estimating, step-by-step reasoning, big numbers. | |
| `mock-trial` | Mock Trial | Learning | 12 | Argument, public speaking, fairness, listening. | |
| `spymaster` | Spymaster | Learning | 12 | Vocabulary, lateral thinking, teamwork. | |
| `connect4` | Connect Four | Learning | any | Nothing in particular: the plain two-player game, with no Bible or learning content. It practises planning a move ahead, as any strategy game does. | **Flagged** for the owner: keep, move or unpublish? |

## Decisions waiting for the owner

- **Connect Four** (`connect4`). Default until decided: stays published on the
  Learning shelf. Bible Connect Four (`bible`) is the same game with a Bible
  character and verse after each win, so the family loses nothing if the
  plain one goes.

No other game was flagged. Spymaster was the closest call: it is a word game
with no set subject, but its own page names vocabulary and lateral thinking,
and choosing one word that links several others does exercise both.

## Scores (Milestone 8)

Every game page now carries one more line, `<script src="scores.js"
defer></script>`, which tells the platform when the game is finished so it
earns league points. Nothing else in the pages changed. A game is "finished"
when it opens its end sheet (`#final` or `#result`, which 29 games show when
a game is over) or, for The Pilgrim's Path, when it says "Journey complete".
**Family History Timeline** has no end (it is a record the family keeps
adding to), so it never reports a finished game and earns no points.

## Bible and Message games (Milestone 11)

Six games made for the platform, each a page of its own at `/games/{slug}`
(not in `public/classic/`, and not part of the static site), played from
items that stewards review one by one (steward screens, **Game items**).
Minimum ages are a default: 10 for the Message games, whose questions are
written for a child of ten, and 8 for the Bible games.

| Slug | Title | Shelf | From age | What it teaches |
|------|-------|-------|----------|-----------------|
| `finish-the-quote` | Finish the Quote | Message | 10 | Reading the sermons' own words closely, and where a quote comes from. |
| `which-sermon` | Which Sermon? | Message | 10 | Sermon titles and subjects, with their dates and places. |
| `where-preached` | Where Was It Preached? | Message | 10 | The places of the ministry, from the catalogue. |
| `sermon-timeline` | Sermon Timeline | Message | 10 | Putting things in order by date; sermon titles and years. |
| `verse-builder` | Verse Builder | Bible | 8 | Learning King James verses word for word. |
| `bible-journeys` | Bible Journeys | Bible | 8 | Bible places and journeys in order, each fact from its verse. |
